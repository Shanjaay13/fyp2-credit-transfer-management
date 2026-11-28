/* Shared feedback for native forms. Sensitive fields and files are never restored. */
(() => {
    const reveal = element => {
        for (let node = element?.parentElement; node; node = node.parentElement) {
            if (node.tagName === 'DETAILS') node.open = true;
            if (node.matches?.('[id^="modal-"]')) { node.style.display='flex';node.dataset.validationReopened='true'; }
        }
    };
    const revealHash = () => {
        if (!location.hash) return;
        let target; try { target = document.getElementById(decodeURIComponent(location.hash.slice(1))); } catch (_) { return; }
        if (target) { reveal(target); target.scrollIntoView({block:'start'}); }
    };
    window.addEventListener('hashchange', revealHash);
    revealHash();
    document.querySelectorAll('[data-open-alerts]').forEach(link => link.addEventListener('click', event => {
        event.preventDefault();
        const drawer = document.getElementById('notifications-drawer-backdrop');
        if (typeof window.switchNotifTab === 'function') window.switchNotifTab('alerts');
        if (typeof window.openNotificationsDrawer === 'function') window.openNotificationsDrawer();
    }));
    let dialogLauncher=null;
    document.addEventListener('click',event=>{const launcher=event.target.closest?.('button,a,[role=button]');if(launcher&&!launcher.closest('[role=dialog]'))dialogLauncher=launcher;},true);
    const submitStates = new WeakMap();
    const forms = [...document.forms];
    const action = form => new URL(form.action || location.href, location.href).pathname;
    forms.forEach(form => {
        if ((form.method || 'get').toLowerCase() !== 'post') return;
        const put = (name,value) => { let input = form.querySelector(`input[name="${name}"]`); if (!input) { input = document.createElement('input'); input.type='hidden'; input.name=name; form.append(input); } input.value=value; };
        put('_ui_form_action', action(form));
        put('_ui_form_index', String(forms.filter(other => action(other) === action(form)).indexOf(form)));
        put('_ui_form_id',form.id || '');
        form.addEventListener('submit', () => { put('_ui_form_action',action(form));put('_ui_form_index',String(forms.filter(other => action(other) === action(form)).indexOf(form))); },true);
    });
    let feedback = {}; try { feedback = JSON.parse(document.getElementById('portal-form-feedback')?.textContent || '{}'); } catch (_) {}
    const old = feedback.old || {}, errors = feedback.errors || {};
    const matched = (old._ui_form_id && forms.find(form=>form.id===old._ui_form_id)) || forms.filter(form => action(form) === old._ui_form_action)[Number(old._ui_form_index || 0)];
    if (matched && old._ui_form_id && /^\/(admin|officer|pd|dean|admissions|student|applications|application-documents|follow-ups|plan-publication|security|messages)(\/|$)/.test(old._ui_form_action||'')) matched.action=old._ui_form_action;
    const unsafe = name => /password|token|secret|credential|mfa|recovery|^code$/i.test(name);
    const lookup = name => {
        const parts = name.replace(/\]/g,'').split(/\[/); let value = old;
        for (const part of parts) { if (part === '') return value; value=value?.[part]; }
        return value;
    };
    let firstInvalid;
    const targets = matched ? [matched] : forms;
    targets.forEach(form => {
        [...form.elements].forEach((field,index) => {
            if (!field.name || field.type==='hidden' || unsafe(field.name)) return;
            const value = lookup(field.name);
            if (form===matched && field.type==='checkbox' && value===undefined && !field.disabled) field.checked=false;
            if (form===matched && value !== undefined && field.type!=='file') {
                if (['checkbox','radio'].includes(field.type)) field.checked=Array.isArray(value)?value.map(String).includes(field.value):String(value)===field.value;
                else if (field.tagName==='SELECT' && field.multiple) [...field.options].forEach(option => option.selected=(Array.isArray(value)?value:[value]).map(String).includes(option.value));
                else field.value=value == null?'':String(value);
            }
            const key=field.name.replace(/\[([^\]]+)\]/g,'.$1').replace(/\[\]$/,'');
            const messages=errors[key];
            if (messages?.length && (matched || forms.filter(other => [...other.elements].some(item => item.name===field.name)).length===1)) {
                const descriptions = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
                if (!descriptions.some(id => document.getElementById(id)?.classList.contains('field-error'))) {
                    const id = `field-feedback-${forms.indexOf(form)}-${index}`;
                    const hint = document.createElement('span');
                    hint.className = 'field-error';
                    hint.id = id;
                    hint.textContent = messages.join(' ');
                    field.setAttribute('aria-describedby', [...descriptions, id].join(' '));
                    field.insertAdjacentElement('afterend', hint);
                }
                field.setAttribute('aria-invalid', 'true');
                reveal(field);
                firstInvalid ||= field;
            }
            if (form===matched && field.type==='file' && Object.keys(errors).length) {
                const hint=document.createElement('span');hint.className='field-error';hint.textContent='Please select your file again before submitting.';field.insertAdjacentElement('afterend',hint);
            }
        });
    });
    if (matched && Object.keys(errors).length) reveal(matched);
    if (firstInvalid) { reveal(firstInvalid); firstInvalid.focus(); }
    document.addEventListener('invalid', event => { reveal(event.target); }, true);
    document.addEventListener('submit', event => {
        const form=event.target;
        queueMicrotask(() => {
            if (event.defaultPrevented) return;
            form.querySelectorAll('button[type="submit"],button:not([type]),input[type="submit"]').forEach(button => {
                // Keep named actions enabled until the browser has collected the form data.
                if (button === event.submitter && button.name) return;
                submitStates.set(button,button.tagName==='INPUT'?button.value:[...button.childNodes].map(node=>node.cloneNode(true)));
                button.dataset.beforeSubmit=button.tagName==='INPUT'?button.value:button.textContent;
                button.disabled=true;button.setAttribute('aria-busy','true');
                if(button.tagName==='INPUT')button.value='Submitting…';else button.textContent='Submitting…';
            });
        });
    });
    window.addEventListener('pageshow', () => document.querySelectorAll('[data-before-submit]').forEach(button => {
        button.disabled=false;button.removeAttribute('aria-busy');if(button.tagName==='INPUT')button.value=button.dataset.beforeSubmit;else if(submitStates.has(button))button.replaceChildren(...submitStates.get(button));else button.textContent=button.dataset.beforeSubmit;submitStates.delete(button);delete button.dataset.beforeSubmit;
    }));
    document.querySelectorAll('.sidebar-nav .material-symbols-outlined').forEach(icon=>icon.setAttribute('aria-hidden','true'));
    const dialogs=[...document.querySelectorAll('div[id^="modal-"]')].filter(node=>node.style.position==='fixed');
    dialogs.forEach(dialog=>{
        dialog.setAttribute('role','dialog');dialog.setAttribute('aria-modal','true');
        const heading=dialog.querySelector('h1,h2,h3');
        if(heading){heading.id ||= `${dialog.id}-title`;dialog.setAttribute('aria-labelledby',heading.id);}else dialog.setAttribute('aria-label','Edit details');
        let wasOpen=false, previous;
        const visible=()=>getComputedStyle(dialog).display!=='none';
        const focusable=()=>[...dialog.querySelectorAll('button,a[href],input:not([type=hidden]),select,textarea,[tabindex="0"]')].filter(el=>!el.disabled&&el.offsetParent!==null);
        const changed=()=>{const open=visible();if(open&&!wasOpen){previous=dialogLauncher||document.activeElement;if(dialog.contains(previous)){previous=document.querySelector('.main-canvas h1');if(previous)previous.tabIndex=-1;}const first=dialog.querySelector('[aria-invalid=true]')||focusable().find(el=>['INPUT','SELECT','TEXTAREA'].includes(el.tagName))||focusable()[0];first?.focus();}else if(!open&&wasOpen&&previous?.isConnected)previous.focus();wasOpen=open;};
        new MutationObserver(changed).observe(dialog,{attributes:true,attributeFilter:['style','class']});changed();
        dialog.addEventListener('keydown',event=>{
            if(event.key==='Escape'){event.preventDefault();dialog.style.display='none';if(!dialogs.some(other=>other!==dialog&&getComputedStyle(other).display!=='none'))document.body.style.overflow='';return;}
            if(event.key!=='Tab')return;const nodes=focusable();if(!nodes.length)return;const first=nodes[0],last=nodes[nodes.length-1];
            if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
        });
    });
})();
