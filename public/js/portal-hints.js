/* One viewport-bounded information bubble, outside clipping cards and tables. */
(() => {
 let active=null,bubble=null,pinned=false;
 const close=()=>{if(active){active.setAttribute('aria-expanded','false');active.removeAttribute('aria-describedby');}bubble?.remove();active=bubble=null;pinned=false;};
 const show=(control,pin=false)=>{
  close();active=control;pinned=pin;const source=control.querySelector('.card-info-popover');if(!source)return;
  bubble=document.createElement('div');bubble.className='portal-floating-hint';bubble.id='portal-visible-hint';bubble.setAttribute('role','tooltip');bubble.textContent=source.textContent;
  (control.closest('dialog[open]')||document.body).append(bubble);control.setAttribute('aria-expanded','true');control.setAttribute('aria-describedby',bubble.id);
  const rect=control.getBoundingClientRect(),width=Math.min(340,innerWidth-32);bubble.style.width=`${width}px`;bubble.style.maxHeight=`${Math.max(100,Math.min(300,innerHeight-32))}px`;
  const h=bubble.getBoundingClientRect().height,left=Math.max(16,Math.min(rect.right-width,innerWidth-width-16));let top=rect.bottom+10;if(top+h>innerHeight-16)top=Math.max(16,rect.top-h-10);bubble.style.left=`${left}px`;bubble.style.top=`${top}px`;
 };
 const prepare=control=>{if(control.dataset.hintReady)return;control.dataset.hintReady='true';control.tabIndex=0;control.setAttribute('role','button');control.setAttribute('aria-label','More information');control.setAttribute('aria-expanded','false');control.removeAttribute('title');const text=control.querySelector('.card-info-popover');if(text)text.hidden=true;
  control.addEventListener('mouseenter',()=>{if(!pinned)show(control);});control.addEventListener('mouseleave',()=>{if(!pinned&&document.activeElement!==control)close();});control.addEventListener('focus',()=>show(control));control.addEventListener('blur',()=>{if(!pinned)close();});control.addEventListener('click',()=>{if(active===control&&pinned)close();else show(control,true);});control.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();if(active===control&&pinned)close();else show(control,true);}if(e.key==='Escape')close();});
 };
 document.querySelectorAll('.card-info-wrap').forEach(prepare);
 document.addEventListener('click',e=>{if(active&&!active.contains(e.target)&&!bubble?.contains(e.target))close();});document.addEventListener('keydown',e=>{if(e.key==='Escape')close();});window.addEventListener('resize',close);document.addEventListener('scroll',e=>{if(!bubble?.contains(e.target))close();},true);
 const textCanvas=document.createElement('canvas'),textContext=textCanvas.getContext('2d'),noteUpdates=new WeakMap();
 const resizeNotes=typeof ResizeObserver==='function'?new ResizeObserver(entries=>entries.forEach(entry=>noteUpdates.get(entry.target)?.())):null;
 const note=select=>{
  if(select.type==='select-multiple'||select.dataset.valueNoteReady)return;select.dataset.valueNoteReady='true';
  const hint=document.createElement('span');hint.className='select-value-note';select.insertAdjacentElement('afterend',hint);
  const change=()=>{const text=select.selectedOptions[0]?.textContent.trim()||'',style=getComputedStyle(select);hint.textContent=text;
   if(!select.clientWidth){hint.hidden=true;return;}
   if(textContext)textContext.font=style.font||`${style.fontSize} ${style.fontFamily}`;
   const available=select.clientWidth-parseFloat(style.paddingLeft||0)-parseFloat(style.paddingRight||0)-12;
   hint.hidden=!(text.length>38||(textContext&&textContext.measureText(text).width>available));
  };
  noteUpdates.set(select,change);select.addEventListener('change',change);resizeNotes?.observe(select);change();
 };document.querySelectorAll('select').forEach(note);
 const observer=new MutationObserver(records=>{for(const record of records)for(const added of record.addedNodes){if(added.nodeType!==1)continue;if(added.matches('.card-info-wrap'))prepare(added);added.querySelectorAll('.card-info-wrap').forEach(prepare);if(added.matches('select'))note(added);added.querySelectorAll('select').forEach(note);}});observer.observe(document.body,{childList:true,subtree:true});
})();
