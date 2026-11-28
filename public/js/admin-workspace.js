(() => {
 const form=document.querySelector('[data-live-audit]'),target=document.getElementById('admin-audit-results');let request,timer;
 if(form&&target){
  const update=async(url)=>{request?.abort();const current=request=new AbortController();target.setAttribute('aria-busy','true');try{const r=await fetch(url,{headers:{Accept:'application/json'},signal:current.signal});if(!r.ok)throw new Error('Unable to load matching events. Use Search to retry.');const data=await r.json();if(current!==request)return;target.innerHTML=data.html;}catch(e){if(e.name!=='AbortError'){target.replaceChildren();const p=document.createElement('p');p.className='admin-no-results';p.textContent=e.message;target.append(p);}}finally{if(current===request)target.removeAttribute('aria-busy');}};
  const url=()=>{const u=new URL(form.dataset.endpoint);new FormData(form).forEach((v,k)=>{if(v&&k!=='view'&&k!=='tab')u.searchParams.set(k,v);});return u;};
  form.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>update(url()),250);});form.addEventListener('change',()=>{clearTimeout(timer);update(url());});form.addEventListener('submit',e=>{e.preventDefault();clearTimeout(timer);update(url());});
  target.addEventListener('click',e=>{const link=e.target.closest('a');if(link&&link.closest('nav,.comm-page-controls')){e.preventDefault();const u=new URL(form.dataset.endpoint),source=new URL(link.href);source.searchParams.forEach((v,k)=>u.searchParams.set(k,v));update(u);}});
 }
})();
