/* Progressive case review: server search, one accessible native dialog, scoped document previews. */
(() => {
 const workspace=document.querySelector('[data-application-workspace]'),dialog=document.querySelector('[data-case-dialog]');
 let lastLauncher=null,caseRequest=null,searchRequest=null,timer,progressTimer;
 const switchStep=(root,key,focus=true)=>{
  const panel=[...root.querySelectorAll('[data-case-panel]')].find(p=>p.dataset.casePanel===key);if(!panel)return;
  root.querySelectorAll('[data-case-panel]').forEach(p=>p.hidden=p!==panel);
  root.querySelectorAll('[data-case-step]').forEach(a=>a.dataset.caseStep===key?a.setAttribute('aria-current','step'):a.removeAttribute('aria-current'));
  const stages=root.querySelector('[data-case-stages]');if(stages&&matchMedia('(max-width:700px)').matches)stages.open=false;
  const url=new URL(location.href);url.searchParams.set('step',key);history.replaceState(null,'',url);
  if(focus){panel.focus({preventScroll:true});panel.scrollIntoView({block:'start',behavior:'instant'});}
 };
 const initReview=root=>{
  root.querySelectorAll('[data-case-step]').forEach(link=>link.addEventListener('click',e=>{e.preventDefault();switchStep(root,link.dataset.caseStep);}));
  root.querySelectorAll('[data-go-step]').forEach(button=>button.addEventListener('click',()=>switchStep(root,button.dataset.goStep)));
  const stages=root.querySelector('[data-case-stages]');if(stages&&matchMedia('(max-width:700px)').matches)stages.open=false;
  root.querySelectorAll('[data-document-preview]').forEach(link=>link.addEventListener('click',e=>{
   e.preventDefault();const box=root.querySelector('[data-preview-box]');box.hidden=false;root.querySelector('[data-preview-title]').textContent=link.dataset.previewLabel;
   root.querySelector('[data-document-frame]').src=link.href;root.querySelector('[data-preview-tab]').href=link.href;box.scrollIntoView({block:'nearest',behavior:'instant'});
  }));
  root.addEventListener('invalid',e=>{const panel=e.target.closest('[data-case-panel]');if(panel)switchStep(root,panel.dataset.casePanel,false);},true);
  root.querySelectorAll('form').forEach(form=>form.addEventListener('submit',()=>{try{sessionStorage.setItem('case-action-'+root.dataset.caseId,'submitted');}catch{}form.querySelectorAll('button:not([type]),button[type=submit]').forEach(b=>{b.disabled=true;b.setAttribute('aria-busy','true');b.textContent='Saving…';});}));
  let submitted=false;try{submitted=sessionStorage.getItem('case-action-'+root.dataset.caseId)==='submitted';sessionStorage.removeItem('case-action-'+root.dataset.caseId);}catch{}
  const requested=new URL(location.href).searchParams.get('step');
  const completed=[...root.querySelectorAll('[data-case-step]')].some(link=>link.dataset.caseStep===requested&&link.dataset.stepComplete==='true');
  switchStep(root,(submitted||completed)&&root.dataset.hasErrors!=='true'?root.dataset.nextStep:(requested||root.dataset.nextStep||'overview'),false);
  root.addEventListener('input',()=>root.dataset.dirty='true');root.addEventListener('change',()=>root.dataset.dirty='true');
 };
 const openCase=async(id,launcher)=>{
  if(!dialog)return;caseRequest?.abort();caseRequest=new AbortController();const current=caseRequest;lastLauncher=launcher;
  const content=dialog.querySelector('[data-case-content]');content.textContent='Loading application…';if(!dialog.open)dialog.showModal();document.body.classList.add('ar-modal-open');
  try{const response=await fetch(`${workspace.dataset.reviewBase}/${encodeURIComponent(id)}/review`,{headers:{Accept:'application/json'},signal:current.signal});if(!response.ok)throw new Error('Unable to open this case. Refresh the page or use the full review page.');const data=await response.json();if(current!==caseRequest||current.signal.aborted)return;content.innerHTML=data.html;
   const url=new URL(location.href);url.searchParams.set('case',id);history.replaceState(null,'',url);initReview(content.querySelector('[data-case-review]'));dialog.querySelector('h2').focus?.();
   clearInterval(progressTimer);let progressKey=data.progress_key;
   progressTimer=setInterval(async()=>{
    const root=content.querySelector('[data-case-review]');if(!dialog.open||!root||root.dataset.dirty==='true'||document.hidden||root.contains(document.activeElement)&&document.activeElement.matches('input,select,textarea'))return;
    try{const result=await fetch(`${workspace.dataset.reviewBase}/${encodeURIComponent(id)}/review`,{headers:{Accept:'application/json'},signal:current.signal});if(!result.ok)return;const updated=await result.json();if(current!==caseRequest||!dialog.open||root.dataset.dirty==='true')return;
     if(updated.progress_key!==progressKey){progressKey=updated.progress_key;content.innerHTML=updated.html;const next=content.querySelector('[data-case-review]');initReview(next);switchStep(next,updated.next_step);}
    }catch{}
   },15000);
  }catch(error){if(error.name==='AbortError')return;content.textContent=error.message;const link=document.createElement('a');link.className='wf-button';link.href=`${workspace.dataset.reviewBase}/${encodeURIComponent(id)}/review`;link.textContent='Open full review page';content.append(link);}
 };
 if(workspace){
  workspace.addEventListener('click',e=>{const card=e.target.closest('[data-case-open]');if(card){e.preventDefault();openCase(card.dataset.caseOpen,card);}});
  dialog.querySelector('[data-close-case]').addEventListener('click',()=>dialog.close());
  dialog.addEventListener('close',()=>{clearInterval(progressTimer);caseRequest?.abort();dialog.querySelector('[data-case-content]').replaceChildren();document.body.classList.remove('ar-modal-open');const url=new URL(location.href);url.searchParams.delete('case');url.searchParams.delete('step');history.replaceState(null,'',url);lastLauncher?.focus();});
  const form=workspace.querySelector('[data-live-cases]'),results=workspace.querySelector('#application-results');
  const search=async(url)=>{
   searchRequest?.abort();searchRequest=new AbortController();const current=searchRequest;results.setAttribute('aria-busy','true');
   try{const response=await fetch(url,{headers:{Accept:'application/json'},signal:current.signal});if(!response.ok)throw new Error('Search is unavailable. Use Search to reload the page.');const data=await response.json();if(current!==searchRequest)return;results.innerHTML=data.html;history.replaceState(null,'',url);}
   catch(error){if(error.name!=='AbortError'){const p=document.createElement('p');p.className='ar-no-record';p.textContent=error.message;results.replaceChildren(p);}}
   finally{if(current===searchRequest)results.removeAttribute('aria-busy');}
  };
  const formUrl=()=>{const url=new URL(form.action);new FormData(form).forEach((v,k)=>{if(v)url.searchParams.set(k,v);});return url;};
  form.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>search(formUrl()),250);});
  form.addEventListener('change',()=>{clearTimeout(timer);search(formUrl());});
  form.addEventListener('submit',e=>{e.preventDefault();clearTimeout(timer);search(formUrl());});
  workspace.querySelector('[data-clear-cases]').addEventListener('click',e=>{e.preventDefault();form.querySelector('[name=q]').value='';form.querySelector('[name=status]').value='open';search(formUrl());});
  results.addEventListener('click',e=>{const link=e.target.closest('a');if(link&&!link.hasAttribute('data-case-open')&&link.closest('nav,.comm-page-controls')){e.preventDefault();search(new URL(link.href));}});
  const selected=new URL(location.href).searchParams.get('case');if(selected&&/^\d+$/.test(selected))openCase(selected,null);
 }else document.querySelectorAll('[data-case-review]').forEach(initReview);
})();
