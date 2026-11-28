const {readFileSync}=require('node:fs');
const {resolve}=require('node:path');
const vm=require('node:vm');
const assert=require('node:assert/strict');
const code=readFileSync(resolve(__dirname,'../../public/js/usability.js'),'utf8');
function run(old={},errors={}) {
 const events={},windowEvents={},jobs=[],hints=[];
 const details={tagName:'DETAILS',open:false,parentElement:null,matches:()=>false};
 const field=(name,type='text',value='')=>({name,type,value,tagName:'INPUT',checked:false,attrs:{},parentElement:null,setAttribute(k,v){this.attrs[k]=v},getAttribute(k){return this.attrs[k]||null},insertAdjacentElement(_,hint){hints.push(hint)},focus(){document.activeElement=this},scrollIntoView(){this.scrolled=true}});
 const one=field('name'),other=field('name'),password=field('password','password'),file=field('document','file'),checkbox=field('confirmed','checkbox','1');
 const node={textContent:'Save changes',cloneNode(){return {...this}}};
 const button={tagName:'BUTTON',textContent:'Save changes',childNodes:[node],dataset:{},disabled:false,attrs:{},setAttribute(k,v){this.attrs[k]=v},removeAttribute(k){delete this.attrs[k]},replaceChildren(...nodes){this.childNodes=nodes;this.textContent=nodes.map(n=>n.textContent).join('')}};
 function form(id,action,fields){const f={id,action,method:'post',tagName:'FORM',parentElement:details,elements:fields,events:{},matches:()=>false,addEventListener(k,fn){this.events[k]=fn},append(input){this.elements.push(input)},querySelector(selector){return this.elements.find(el=>selector===`input[name="${el.name}"]`)},querySelectorAll(){return [button]}};fields.forEach(el=>el.parentElement=f);return f;}
 const a=form('application-form','http://portal.test/applications',[one,password,file,checkbox]),b=form('message-form','http://portal.test/messages',[other]);
 const alert={events:{},addEventListener(k,fn){this.events[k]=fn}};
 const document={forms:[a,b],activeElement:null,events,getElementById(id){if(id==='portal-form-feedback')return {textContent:JSON.stringify({old,errors})};if(id==='deep-action')return one;return null},createElement(tag){return {tagName:tag.toUpperCase(),className:'',id:'',textContent:''}},querySelectorAll(selector){if(selector==='[data-open-alerts]')return [alert];if(selector==='[data-before-submit]')return button.dataset.beforeSubmit?[button]:[];return []},addEventListener(k,fn){events[k]=fn}};
 let opened=0,switched='';const window={addEventListener(k,fn){windowEvents[k]=fn},openNotificationsDrawer(){opened++},switchNotifTab(tab){switched=tab}};
 const location={href:'http://portal.test/applications',hash:''};
 vm.runInNewContext(code,{document,window,location,URL,WeakMap,queueMicrotask:fn=>jobs.push(fn),getComputedStyle:()=>({display:'none'}),MutationObserver:class {observe(){}}});
 return {a,b,one,other,password,file,checkbox,button,details,hints,events,windowEvents,document,location,alert,window,get opened(){return opened},get switched(){return switched},flush(){jobs.splice(0).forEach(fn=>fn())}};
}
let state=run({_ui_form_action:'/applications',_ui_form_index:'0',name:'Retained name',password:'never-restore',confirmed:'1'},{name:['Enter the full legal name.']});
assert.equal(state.one.value,'Retained name');assert.equal(state.other.value,'');assert.equal(state.password.value,'');assert.equal(state.file.value,'');assert.equal(state.checkbox.checked,true);assert.equal(state.details.open,true);assert.equal(state.document.activeElement,state.one);assert.equal(state.one.attrs['aria-invalid'],'true');assert.ok(state.hints.some(h=>h.textContent.includes('select your file again')));
state.details.open=false;state.events.invalid({target:state.one});assert.equal(state.details.open,true);
state.events.submit({target:state.a,defaultPrevented:false});state.flush();assert.equal(state.button.disabled,true);assert.equal(state.button.textContent,'Submitting…');state.windowEvents.pageshow();assert.equal(state.button.disabled,false);assert.equal(state.button.textContent,'Save changes');assert.equal(state.button.childNodes.length,1);
state.events.submit({target:state.a,defaultPrevented:true});state.flush();assert.equal(state.button.disabled,false);
state.location.hash='#deep-action';state.details.open=false;state.windowEvents.hashchange();assert.equal(state.details.open,true);assert.equal(state.one.scrolled,true);
let prevented=false;state.alert.events.click({preventDefault(){prevented=true}});assert.equal(prevented,true);assert.equal(state.opened,1);assert.equal(state.switched,'alerts');
state=run({_ui_form_id:'application-form',_ui_form_action:'/applications/19/update',name:'Correct record'},{});assert.equal(state.a.action,'/applications/19/update');assert.equal(state.one.value,'Correct record');
state=run({_ui_form_id:'application-form',_ui_form_action:'https://attacker.test/collect',name:'Safe'},{});assert.equal(state.a.action,'http://portal.test/applications');
console.log('Usability controls passed: scoped form restoration, secret/file exclusion, inline errors, focus, hidden sections, submission state, AJAX preservation, deep links, alert opening and safe dynamic actions.');
