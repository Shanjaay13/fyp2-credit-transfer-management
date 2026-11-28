/* A viewport-sized, keyboard-accessible worksheet preview, shared by case dialogs and assessment pages. */
(()=>{
 let dialog,frame,launcher;
 const build=()=>{
  dialog=document.createElement('dialog');dialog.className='worksheet-window';dialog.setAttribute('aria-label','Exemption worksheet preview');
  const bar=document.createElement('header');bar.className='worksheet-window-bar';const title=document.createElement('h2');title.textContent='Exemption worksheet';
  const actions=document.createElement('div'),tab=document.createElement('a'),close=document.createElement('button');tab.textContent='Open in new tab';tab.target='_blank';tab.rel='noopener';tab.dataset.worksheetTab='';close.type='button';close.textContent='Close ×';close.setAttribute('aria-label','Close worksheet preview');close.addEventListener('click',()=>dialog.close());actions.append(tab,close);bar.append(title,actions);
  frame=document.createElement('iframe');frame.title='Full-screen exemption assessment worksheet';dialog.append(bar,frame);document.body.append(dialog);
  dialog.addEventListener('close',()=>{frame.src='about:blank';document.body.classList.remove('worksheet-window-open');launcher?.focus();});
 };
 document.addEventListener('click',event=>{
  const link=event.target.closest('a[data-worksheet-window]');if(!link||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
  if(typeof HTMLDialogElement==='undefined'||!HTMLDialogElement.prototype.showModal)return;
  const url=new URL(link.href,location.href);if(url.origin!==location.origin)return;
  event.preventDefault();if(!dialog)build();launcher=link;frame.src=url.href;dialog.querySelector('[data-worksheet-tab]').href=url.href;document.body.classList.add('worksheet-window-open');if(!dialog.open)dialog.showModal();
 });
})();
