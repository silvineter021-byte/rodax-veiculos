const confirmation = document.querySelector('#confirm-action');
let pending = null;
document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.dataset.confirm || !confirmation) return;
    if (pending?.approved && pending.form === form) { pending = null; return; }
    event.preventDefault();
    pending = {form, button:event.submitter};
    confirmation.querySelector('p').textContent = form.dataset.confirm;
    confirmation.showModal();
});
confirmation?.querySelector('button').addEventListener('click', () => confirmation.close());
confirmation?.querySelector('button:last-child').addEventListener('click', () => {
    pending.approved = true;
    confirmation.close();
    pending.form.requestSubmit(pending.button || undefined);
});
for(const notice of document.querySelectorAll('.site-flash,.flash-success,.form-error,.flash-error')){
    notice.classList.add('ui-alert');
    const error = !notice.matches('.site-flash,.flash-success');
    notice.setAttribute('role',error?'alert':'status');
    notice.setAttribute('aria-live',error?'assertive':'polite');
    const dismiss=document.createElement('button');
    dismiss.type='button';dismiss.className='ui-button ui-button--ghost';dismiss.textContent='Fechar';
    dismiss.addEventListener('click',()=>notice.hidden=true);notice.append(dismiss);
    if(!error)setTimeout(()=>{if(!notice.contains(document.activeElement))notice.hidden=true;},10000);
}
document.querySelectorAll('[data-print-page]').forEach(button=>button.addEventListener('click',()=>window.print()));
document.querySelectorAll('[data-submit-on-change]').forEach(field=>field.addEventListener('change',()=>field.form.requestSubmit()));
document.querySelectorAll('[data-query-only]').forEach(form=>form.addEventListener('submit',e=>e.preventDefault()));
const galleryItems=document.querySelectorAll('[data-gallery-item]');
let dragged=null;
for(const item of galleryItems){
    item.addEventListener('dragstart',event=>{dragged=item;event.dataTransfer.setData('text/plain',item.dataset.galleryItem);});
    item.addEventListener('dragend',()=>dragged=null);
    item.addEventListener('dragover',event=>{if(dragged)event.preventDefault();});
    item.addEventListener('drop',event=>{
        event.preventDefault();
        if(!dragged||dragged===item)return;
        const form=dragged.querySelector('form');
        form.elements.destino.value=item.dataset.galleryItem;
        form.requestSubmit(form.querySelector('[value=mover]'));
    });
}
