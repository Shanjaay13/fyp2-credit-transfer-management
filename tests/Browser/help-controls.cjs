// No browser dependencies: exercise handbook filtering and print-state preservation.
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const element = props => Object.assign({hidden:false,open:false,events:{},addEventListener(name,fn){this.events[name]=fn;}},props);
const articles = [element({textContent:'Upload document. Use a PDF under 10 MB.',open:true}), element({textContent:'Print study plan proposal.'}), element({textContent:'Reset password by email.'})];
const sections = [element({id:'topic-1',querySelectorAll:()=>articles.slice(0,2),querySelector:()=>articles.find(a=>!a.hidden)}),element({id:'topic-2',querySelectorAll:()=>articles.slice(2),querySelector:()=>articles.slice(2).find(a=>!a.hidden)})];
const links = sections.map(s=>element({dataset:{guideToc:s.id}}));
const ids = Object.fromEntries(['guide-search','guide-search-status','guide-no-results','guide-expand','guide-collapse','guide-print'].map(id=>[id,element({value:'',textContent:id==='guide-search-status'?'3 instructions.':''})]));
ids['user-guide'] = {querySelectorAll:selector=>selector==='[data-guide-article]'?articles:selector==='[data-guide-section]'?sections:links,querySelector:selector=>links.find(link=>selector.includes(link.dataset.guideToc))};
sections.forEach(s=>ids[s.id]=s);
const windowEvents = {};
let duringPrint;
const window = {addEventListener:(event,fn)=>windowEvents[event]=fn,print:()=>{
 windowEvents.beforeprint();
 duringPrint = {allVisible:articles.every(a=>!a.hidden&&a.open)&&sections.every(s=>!s.hidden)};
 windowEvents.afterprint();
}};
vm.runInNewContext(readFileSync(resolve(__dirname,'../../public/js/help.js'),'utf8'),{document:{getElementById:id=>ids[id]},window});
const search = value=>{ids['guide-search'].value=value;ids['guide-search'].events.input();};
search('PDF'); // Search must include detailed steps, not only article titles.
assert.deepEqual(articles.map(a=>a.hidden),[false,true,true]);
assert.equal(articles[0].open,true);
assert.equal(sections[1].hidden,true);
assert.equal(links[1].hidden,true);
search('does-not-exist');
assert.equal(ids['guide-no-results'].hidden,false);
ids['guide-print'].events.click();
assert.equal(duringPrint.allVisible,true); // Printing always includes the complete handbook.
assert.equal(articles.every(a=>a.hidden),true); // Cancelling/finishing restores the search.
search('');
assert.deepEqual(articles.map(a=>a.open),[true,false,false]);
assert.equal(articles.every(a=>!a.hidden),true);
assert.equal(ids['guide-search-status'].textContent,'3 instructions.');
ids['guide-expand'].events.click();assert.equal(articles.every(a=>a.open),true);
ids['guide-collapse'].events.click();assert.equal(articles.some(a=>a.open),false);
links[1].events.click();assert.equal(articles[2].open,true);
console.log('Help controls passed: search, empty state, expand/collapse, topic links and complete-print state restoration.');
