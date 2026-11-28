/* Keep wide data inside its own readable, keyboard-scrollable viewport. */
(()=>{
 const prepare=table=>{
  if(table.matches('.exemption-sheet')||table.dataset.cleanTableReady)return;
  table.dataset.cleanTableReady='true';table.classList.add('portal-data-table');
  const parent=table.parentElement;
  if(!parent||table.closest('.database-grid-scroll,.clean-table-scroll,.curriculum-scroll,.wf-scroll,.table-responsive,.table-container,.table-wrapper,.table-scroll,.ds-table-wrap')||['auto','scroll'].includes(getComputedStyle(parent).overflowX))return;
  const region=document.createElement('div');region.className='clean-table-scroll';region.tabIndex=0;region.setAttribute('role','region');region.setAttribute('aria-label',(table.caption?.textContent?.trim()||'Data table')+' — scroll to view all columns');table.before(region);region.append(table);
 };
 const scan=root=>{if(root.nodeType!==1)return;if(root.matches('table'))prepare(root);root.querySelectorAll('table').forEach(prepare);};
 document.querySelectorAll('.main-canvas table').forEach(prepare);
 const root=document.querySelector('.main-canvas');if(root)new MutationObserver(records=>records.forEach(r=>r.addedNodes.forEach(scan))).observe(root,{childList:true,subtree:true});
})();
