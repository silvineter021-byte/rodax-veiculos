document.querySelector('.menu-toggle')?.addEventListener('click',()=>document.querySelector('.topbar')?.classList.toggle('menu-open'));

const insertCleanPaste=(input,clean)=>input.addEventListener('paste',event=>{
  event.preventDefault();
  const raw=event.clipboardData?.getData('text')??'';
  input.setRangeText(clean(raw),input.selectionStart??input.value.length,input.selectionEnd??input.value.length,'end');
  input.dispatchEvent(new Event('input',{bubbles:true}));
});

document.querySelectorAll('[data-digits-only]').forEach(input=>{
  const clean=value=>value.replace(/\D/g,'').slice(0,Number(input.maxLength)||100);
  input.addEventListener('input',()=>{const next=clean(input.value);if(input.value!==next)input.value=next;});
  insertCleanPaste(input,clean);
});

const accountType=document.querySelector('#account-type');
const docInput=document.querySelector('[data-document-input]');
const updateAccountFields=()=>{
  if(!accountType||!docInput)return;
  const company=accountType.value==='cnpj';
  const companyField=document.querySelector('.company-field');
  const companyInput=companyField?.querySelector('input');
  const docLabel=document.querySelector('#document-label');
  if(companyField)companyField.hidden=!company;
  if(companyInput)companyInput.required=company;
  if(docLabel)docLabel.firstChild.textContent=company?'CNPJ':'CPF';
  docInput.maxLength=company?14:11;
  docInput.inputMode=company?'text':'numeric';
  docInput.autocapitalize=company?'characters':'off';
  docInput.setAttribute('aria-label',company?'CNPJ sem pontuação':'CPF com 11 dígitos');
  docInput.title=company?'12 letras ou números seguidos de 2 dígitos verificadores':'Somente os 11 dígitos do CPF';
  const clean=value=>company?value.toUpperCase().replace(/[^A-Z0-9]/g,'').slice(0,14):value.replace(/\D/g,'').slice(0,11);
  const next=clean(docInput.value);if(docInput.value!==next)docInput.value=next;
  docInput.oninput=()=>{const filtered=clean(docInput.value);if(docInput.value!==filtered)docInput.value=filtered;};
  docInput.onpaste=event=>{
    event.preventDefault();const raw=event.clipboardData?.getData('text')??'';
    docInput.setRangeText(clean(raw),docInput.selectionStart??docInput.value.length,docInput.selectionEnd??docInput.value.length,'end');
    docInput.dispatchEvent(new Event('input',{bubbles:true}));
  };
};
accountType?.addEventListener('change',updateAccountFields);updateAccountFields();

document.querySelectorAll('[data-license-plate]').forEach(input=>{
  const clean=value=>value.toUpperCase().replace(/[^A-Z0-9]/g,'').slice(0,7);
  const syncDigit=()=>{const digit=document.querySelector('[data-plate-final]');if(digit&&/^[A-Z]{3}(?:\d{4}|\d[A-Z]\d{2})$/.test(input.value))digit.value=input.value.slice(-1);};
  input.addEventListener('input',()=>{const next=clean(input.value);if(input.value!==next)input.value=next;syncDigit();});insertCleanPaste(input,clean);input.addEventListener('change',syncDigit);syncDigit();
});

document.querySelectorAll('[data-money-input]').forEach(input=>{
  const mask=()=>{
    const digits=input.value.replace(/\D/g,'').slice(0,12);
    if(!digits){input.value='';return;}
    const padded=digits.padStart(3,'0');
    const integer=padded.slice(0,-2).replace(/^0+(?=\d)/,'').replace(/\B(?=(\d{3})+(?!\d))/g,'.');
    input.value=integer+','+padded.slice(-2);
  };
  input.addEventListener('input',mask);insertCleanPaste(input,value=>value.replace(/\D/g,'').slice(0,12));
});

const searchForm = document.querySelector('#vehicle-search');
if (searchForm) {
  const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  searchForm.querySelector('[data-equipment-search]').addEventListener('input', event => {
    const query = normalize(event.target.value.trim());let visible = 0;
    searchForm.querySelectorAll('[data-equipment-group]').forEach(group => {
      let matches = 0;
      group.querySelectorAll('[data-equipment-label]').forEach(label => {label.hidden = !normalize(label.dataset.equipmentLabel).includes(query);if (!label.hidden) matches++;});
      group.hidden = matches === 0;if (query && matches) group.open = true;visible += matches;
    });
    searchForm.querySelector('[data-equipment-empty]').hidden = visible > 0;
  });
  searchForm.querySelectorAll('input[type=checkbox], select').forEach(control => control.addEventListener('change', () => searchForm.requestSubmit()));
}
