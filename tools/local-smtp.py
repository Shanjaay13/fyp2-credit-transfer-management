#!/usr/bin/env python3
"""Loopback-only SMTP capture for local development. Never relays internet email."""
import asyncio, email, html, json, threading
from email import policy
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from collections import deque
from datetime import datetime
messages=deque(maxlen=100)
lock=threading.Lock()
async def smtp(reader,writer):
    writer.write(b'220 localhost FYP local SMTP capture\r\n');await writer.drain(); data=False; lines=[]; total=0; sender=''; recipients=[]
    try:
      while True:
        line=await asyncio.wait_for(reader.readline(),timeout=60)
        if not line:break
        if data:
          if line==b'.\r\n':
            msg=email.message_from_bytes(b''.join(lines),policy=policy.default)
            body=msg.get_body(preferencelist=('plain','html')) if msg.is_multipart() else msg
            try: content=body.get_content() if body else ''
            except Exception: content='Unable to decode message'
            with lock:messages.appendleft({'time':datetime.now().isoformat(timespec='seconds'),'to':recipients[:],'subject':str(msg.get('Subject','')),'body':str(content)})
            writer.write(b'250 Captured locally; no internet delivery\r\n');data=False;lines=[];total=0;sender='';recipients=[]
          else:
            total+=len(line)
            if total>2*1024*1024:writer.write(b'552 Message too large\r\n');break
            lines.append(line[1:] if line.startswith(b'..') else line)
        else:
          command=line.decode(errors='replace').strip();upper=command.upper()
          if upper.startswith(('EHLO','HELO')):writer.write(b'250-localhost\r\n250 SIZE 2097152\r\n')
          elif upper.startswith('MAIL FROM:'):sender=command[10:];recipients=[];writer.write(b'250 OK\r\n')
          elif upper.startswith('RCPT TO:'):recipients.append(command[8:]);writer.write(b'250 OK\r\n')
          elif upper=='DATA':
            if not sender or not recipients:writer.write(b'503 MAIL and RCPT required\r\n')
            else:data=True;writer.write(b'354 End with dot\r\n')
          elif upper=='RSET':data=False;lines=[];sender='';recipients=[];writer.write(b'250 OK\r\n')
          elif upper=='NOOP':writer.write(b'250 OK\r\n')
          elif upper=='QUIT':writer.write(b'221 Bye\r\n');break
          else:writer.write(b'502 Unsupported command\r\n')
        await writer.drain()
    except (asyncio.TimeoutError,ConnectionError,ValueError):pass
    finally:writer.close()
class Inbox(BaseHTTPRequestHandler):
  def do_GET(self):
    # Block DNS rebinding and cross-origin reads of password reset messages.
    if self.headers.get('Host') not in ('127.0.0.1:8025','localhost:8025') or self.headers.get('Sec-Fetch-Site','none') not in ('none','same-origin','same-site'):self.send_error(403);return
    with lock: current=list(messages)
    esc=lambda v:html.escape(str(v))
    cards=''.join('<article><small>'+esc(m['time'])+' · '+esc(', '.join(m['to']))+'</small><h2>'+esc(m['subject'])+'</h2><pre>'+esc(m['body'])+'</pre></article>' for m in current)
    page='<!doctype html><html lang="en"><meta charset="utf-8"><title>Local test inbox</title><style>body{font:16px system-ui;background:#f5f6fa;color:#192a40;max-width:960px;margin:48px auto;padding:24px}article{background:white;padding:28px;border:1px solid #ddd;border-radius:12px;margin:24px 0}pre{white-space:pre-wrap;overflow-wrap:anywhere;font:14px system-ui}small{color:#526174}</style><h1>Local test inbox</h1><p>Development capture only. Messages are kept in memory on this computer; no email is delivered to real addresses. Refresh to see new messages. Restarting clears all captured messages.</p>'+ (cards or '<article>No captured messages yet. Request a password reset in the portal.</article>')+'</html>'
    self.send_response(200);self.send_header('Content-Type','text/html; charset=utf-8');self.send_header('Cache-Control','no-store');self.send_header('X-Frame-Options','DENY');self.send_header('Content-Security-Policy',"default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'");self.end_headers();self.wfile.write(page.encode())
  def log_message(self,*args):pass
async def main():
  server=await asyncio.start_server(smtp,'127.0.0.1',1025,limit=2097152)
  web=ThreadingHTTPServer(('127.0.0.1',8025),Inbox);threading.Thread(target=web.serve_forever,daemon=True).start()
  print('LOCAL CAPTURE ONLY — SMTP 127.0.0.1:1025, inbox http://127.0.0.1:8025',flush=True)
  async with server:await server.serve_forever()
if __name__=='__main__':
  try:asyncio.run(main())
  except KeyboardInterrupt:pass
