(()=>{
 const button=document.querySelector('[data-portal-back]');
 if (button) {
   const key = 'academic-back-stack';
   const scope = button.dataset.backScope;
   const here = location.pathname + location.search;
   let pages = [];
   try {
     const saved = JSON.parse(sessionStorage.getItem(key) || 'null');
     if (saved?.scope === scope && Array.isArray(saved.pages)) pages = saved.pages;
   } catch {}
   const save = () => {
     try {
       sessionStorage.setItem(key, JSON.stringify({scope, pages}));
     } catch {}
   };
   if (pages.at(-1) !== here) {
     pages.push(here);
     pages = pages.slice(-30);
     save();
   }
   button.addEventListener('click', () => {
     pages.pop();
     const prior = pages.at(-1);
     save();
     location.assign(prior || button.dataset.fallback);
   });
 }
 const data=document.getElementById('fictional-value-map');if(!data)return;const map=JSON.parse(data.textContent),keys=Object.keys(map);if(!keys.length)return;
 const pattern=new RegExp(keys.map(k=>k.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')).join('|'),'g');
 const process=root=>{const walker=document.createTreeWalker(root,NodeFilter.SHOW_TEXT),nodes=[];while(walker.nextNode())nodes.push(walker.currentNode);
 for(const node of nodes){if(!node.parentElement||node.parentElement.closest('script,style,textarea,input,[data-fictional]'))continue;const text=node.textContent;pattern.lastIndex=0;if(!pattern.test(text))continue;pattern.lastIndex=0;
 if(node.parentElement.closest('option')){node.textContent=text.replace(pattern,k=>map[k]);node.parentElement.style.color='#b42318';continue;}
 const fragment=document.createDocumentFragment();let last=0;for(const match of text.matchAll(pattern)){fragment.append(text.slice(last,match.index));const span=document.createElement('span');span.dataset.fictional='true';span.className='fictional-value';span.title='Fictional test data';span.textContent=map[match[0]];fragment.append(span);last=match.index+match[0].length;}fragment.append(text.slice(last));node.replaceWith(fragment);
 }};
 process(document.body);new MutationObserver(records=>{for(const r of records)for(const node of r.addedNodes)if(node.nodeType===1&&!node.matches('[data-fictional]'))process(node);}).observe(document.body,{childList:true,subtree:true});
})();
