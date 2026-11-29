#!/usr/bin/env python3
"""Start the local university applications without exposing them publicly."""
import argparse, os, shutil, signal, socket, subprocess, sys, time
from pathlib import Path
from urllib.parse import urlparse

def settings(path):
    result={}
    if path.exists():
        for line in path.read_text().splitlines():
            line=line.strip()
            if line and not line.startswith('#') and '=' in line:
                key,value=line.split('=',1);result[key]=value.strip().strip('"').strip("'")
    return result

def listening(port):
    try:
        with socket.create_connection(('127.0.0.1',port),timeout=.3):return True
    except OSError:return False

def main():
    portal=Path(__file__).resolve().parents[1]
    parser=argparse.ArgumentParser(description=__doc__)
    companions = portal / 'companions'
    default_companions = companions if companions.is_dir() else portal.parent
    parser.add_argument('--study-plan-path',type=Path,default=default_companions/'StudyPlan')
    parser.add_argument('--plo-path',type=Path,default=default_companions/'PLO')
    parser.add_argument('--database-dir',type=Path,
                        default=portal.parent/'plo-database' if companions.is_dir() else portal.parents[1]/'plo-database')
    parser.add_argument('--check',action='store_true',help='Check local service ports without starting processes')
    args=parser.parse_args();env=settings(portal/'.env');plo_env=settings(args.plo_path/'.env')
    portal_port=urlparse(env.get('APP_URL','http://127.0.0.1:8765')).port or 8000
    plo_port=urlparse(env.get('PLO_SYSTEM_URL','http://127.0.0.1:8001')).port or 8001
    db_port=int(plo_env.get('DB_PORT','3307'))
    study_url=env.get('STUDY_PLAN_SYSTEM_URL','')
    study_port=urlparse(study_url).port or 8002
    if args.check:
        checks={'Credit Transfer':listening(portal_port),'PLO':listening(plo_port),'PLO database':listening(db_port)}
        if study_url:checks['Study Plan']=listening(study_port)
        for name,ready in checks.items():print(name+': '+('running' if ready else 'not running'))
        return 0 if all(checks.values()) else 1
    if not (portal/'.env').exists() or not (args.plo_path/'.env').exists():parser.error('Configure a private .env in both FYP1 and PLO before starting.')
    if not (portal/'vendor/autoload.php').exists() or not (args.plo_path/'vendor/autoload.php').exists():parser.error('Install Composer dependencies for each application first.')
    php=os.environ.get('PORTAL_PHP_BINARY') or shutil.which('php')
    php_plo=os.environ.get('PLO_PHP_BINARY') or ('/opt/homebrew/opt/php@8.3/bin/php' if Path('/opt/homebrew/opt/php@8.3/bin/php').exists() else shutil.which('php'))
    if not php or not php_plo:parser.error('PHP is required for both applications.')
    processes=[]
    def start(command,cwd):
        process=subprocess.Popen(command,cwd=cwd);processes.append(process);return process
    def ready(port,process):
        for _ in range(80):
            if listening(port):return
            if process.poll() is not None:raise RuntimeError('A service stopped during startup. Check its preceding error.')
            time.sleep(.25)
        raise RuntimeError('A service did not become ready. Check its error log.')
    try:
        host=plo_env.get('DB_HOST','127.0.0.1')
        if host in ('127.0.0.1','localhost') and not listening(db_port):
            compatible_binary=Path('/opt/homebrew/opt/mariadb@10.11/bin/mariadbd')
            binary=os.environ.get('PLO_DATABASE_BINARY') or (str(compatible_binary) if compatible_binary.exists() else shutil.which('mariadbd'))
            if not binary or not Path(binary).exists() or not args.database_dir.is_dir():raise RuntimeError('Start the configured PLO database, or supply --database-dir with a prepared working copy. This launcher never initializes or imports data.')
            process=start([binary,'--no-defaults','--datadir='+str(args.database_dir.resolve()),'--socket=/tmp/fyp-plo.sock','--port='+str(db_port),'--bind-address=127.0.0.1','--pid-file='+str(args.database_dir.resolve()/'server.pid'),'--log-error='+str(args.database_dir.resolve()/'server-error.log')],portal)
            ready(db_port,process)
        if not listening(plo_port):
            version=int(subprocess.check_output([php_plo,'-r','echo PHP_VERSION_ID;'],text=True))
            if not 80100<=version<80500:raise RuntimeError('The supplied PLO lockfile requires PHP 8.1–8.4; set PLO_PHP_BINARY to a compatible executable (recommended: PHP 8.3).')
            ready(plo_port,start([php_plo,'artisan','serve','--host=127.0.0.1','--port='+str(plo_port)],args.plo_path))
        if study_url and not listening(study_port):
            if not (args.study_plan_path/'public/index.html').exists():raise RuntimeError('Study Plan source is missing; supply --study-plan-path to its working copy.')
            ready(study_port,start([sys.executable,'-m','http.server',str(study_port),'--bind','127.0.0.1','--directory',str((args.study_plan_path/'public').resolve())],portal))
        if not listening(portal_port):ready(portal_port,start([php,'artisan','serve','--host=127.0.0.1','--port='+str(portal_port)],portal))
        if env.get('MAIL_LOCAL_CAPTURE','false').lower()=='true' and not listening(1025):
            if listening(8025):raise RuntimeError('Port 8025 is already in use by another service.')
            ready(1025,start([sys.executable,str(portal/'tools/local-smtp.py')],portal))
        print(f'Academic Hub: http://127.0.0.1:{portal_port}/lobby\nPLO: http://127.0.0.1:{plo_port}\nCtrl+C stops only processes started by this launcher.',flush=True)
        if not processes:print('All configured local services are already running.');return 0
        while True:
            for process in processes:
                if process.poll() is not None:raise RuntimeError('A managed service stopped. Check its error output.')
            time.sleep(1)
    except KeyboardInterrupt:return 0
    except (RuntimeError,OSError,ValueError) as error:print(str(error),file=sys.stderr);return 1
    finally:
        for process in reversed(processes):
            if process.poll() is None:process.send_signal(signal.SIGINT)
        for process in processes:
            try:process.wait(timeout=10)
            except subprocess.TimeoutExpired:process.terminate()
if __name__=='__main__':sys.exit(main())
