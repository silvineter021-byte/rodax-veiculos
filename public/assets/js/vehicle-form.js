(()=>{
  const form=document.querySelector('#vehicle-publish-form');if(!form)return;
  const type=form.querySelector('[data-fipe-type]'),brand=form.querySelector('[data-fipe-brand]'),model=form.querySelector('[data-fipe-model]'),year=form.querySelector('[data-fipe-year]');
  const status=form.querySelector('[data-fipe-status]'),statusText=status.querySelector('[data-fipe-status-text]'),retryButton=status.querySelector('[data-fipe-retry]');
  const reference=form.querySelector('[data-fipe-reference]'),monthLabel=reference.querySelector('[data-fipe-month]'),priceLabel=reference.querySelector('[data-fipe-price]');
  const modelYear=form.querySelector('[data-year-model]'),fuelType=form.querySelector('[data-fuel-type]'),fipeCode=form.querySelector('[data-fipe-code]');
  const fipePriceField=form.querySelector('input[data-fipe-price]'),referenceMonth=form.querySelector('[data-fipe-reference-month]');
  const number=item=>String(item?.valor??item?.codigo??item?.code??item?.value??'');
  const label=item=>String(item?.nome??item?.modelo??item?.name??'');
  const normalize=value=>String(value??'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]/g,'');
  let retryAction=null;

  const setStatus=(message,isError=false,retry=null)=>{
    statusText.textContent=message;status.classList.toggle('is-error',isError);status.classList.toggle('is-warning',isError&&Boolean(retry));
    retryAction=retry;retryButton.hidden=!retry;retryButton.disabled=false;
  };
  retryButton.addEventListener('click',async()=>{if(!retryAction)return;retryButton.disabled=true;await retryAction();});
  const request=async url=>{
    const requestedType=type.value;
    const response=await fetch(url,{headers:{Accept:'application/json'}});let payload;
    try{payload=await response.json();}catch{throw new Error('Resposta FIPE inválida. Tente novamente.');}
    if(!response.ok)throw new Error(payload?.error||'A FIPE está temporariamente indisponível.');
    if(type.value!==requestedType||form.elements.bus_manual?.checked)throw new Error('Seleção alterada.');
    return payload;
  };
  const fetchList=async url=>{const payload=await request(url);if(!Array.isArray(payload?.data))throw new Error('A FIPE retornou uma lista inválida.');return payload;};
  const setOptions=(select,items,placeholder,selected='')=>{
    select.replaceChildren(new Option(placeholder,''));
    for(const item of items){const code=number(item),name=label(item);if(!code||!name)continue;select.add(new Option(name,code));}
    select.disabled=select.options.length<=1;
    if(selected){const wanted=normalize(selected),options=[...select.options].slice(1);const match=options.find(o=>normalize(o.text)===wanted)||options.find(o=>normalize(o.text).includes(wanted)||wanted.includes(normalize(o.text)));if(match)select.value=match.value;}
  };
  const clearReference=()=>{reference.hidden=true;monthLabel.textContent='';priceLabel.textContent='';referenceMonth.value='';fipeCode.value='';fipePriceField.value='';modelYear.value='';fuelType.value='';delete form.dataset.resolvedMake;delete form.dataset.resolvedModel;};
  const formatFuel=value=>{const v=normalize(value);if(v==='alcool'||v==='etanol')return 'etanol';if(v==='gasolina')return 'gasolina';return v;};
  const listUrl=(path,params)=>`/api/fipe/${path}?${new URLSearchParams(params)}`;

  const getBrands=async(selected='')=>{const result=await fetchList(listUrl('marcas',{tipo:(type.value==='onibus'?'caminhoes':type.value)}));setOptions(brand,result.data,'Selecione a marca',selected);return result;};
  const getModels=async(selected='')=>{const result=await fetchList(listUrl('modelos',{tipo:(type.value==='onibus'?'caminhoes':type.value),marca:brand.value}));setOptions(model,result.data,'Selecione o modelo',selected);return result;};
  const getYears=async(selectedYear='',selectedFuel='')=>{
    const result=await fetchList(listUrl('anos',{tipo:(type.value==='onibus'?'caminhoes':type.value),marca:brand.value,modelo:model.value}));setOptions(year,result.data,'Selecione ano e combustível');
    if(selectedYear){const options=[...year.options].slice(1),byYear=options.filter(o=>o.text.match(new RegExp(`(?:^|\\D)${Number(selectedYear)}(?:\\D|$)`)));const match=byYear.find(o=>formatFuel(o.text.split(/\s+/).slice(1).join(' '))===formatFuel(selectedFuel))||byYear[0];if(match)year.value=match.value;}
    return result;
  };
  const showListStatus=(result,message,retry)=>setStatus(result.warning||(result.stale?'Exibindo lista FIPE salva em cache.':message),result.stale,result.stale?retry:null);

  const showDetails=async()=>{
    clearReference();if(!brand.value||!model.value||!year.value)return;
    setStatus('Consultando valor e mês de referência FIPE…');
    const params=new URLSearchParams({tipo:(type.value==='onibus'?'caminhoes':type.value),marca:brand.value,modelo:model.value,ano:year.value});
    try{
      const payload=await request(`/api/fipe/detalhes?${params}`),detail=payload.data;
      if(!detail||typeof detail!=='object'||Array.isArray(detail))throw new Error('Detalhes FIPE inválidos.');
      const yearCode=year.value.split('-')[0];modelYear.value=String(Number(detail.anoModelo??yearCode)===32000?new Date().getFullYear():detail.anoModelo??yearCode);
      fuelType.value=String(detail.combustivel??year.options[year.selectedIndex]?.text.replace(/^\d+\s*/,'')??'');
      fipeCode.value=String(detail.codigoFipe??'');fipePriceField.value=String(detail.valor??'');referenceMonth.value=String(detail.mesReferencia??'').trim();
      monthLabel.textContent=referenceMonth.value||'Referência não informada';priceLabel.textContent=String(detail.valor??'Valor FIPE indisponível');reference.hidden=false;
      const makeRow=brand.options[brand.selectedIndex],modelRow=model.options[model.selectedIndex];form.dataset.resolvedMake=String(detail.marca??makeRow?.text??'');form.dataset.resolvedModel=String(detail.modelo??modelRow?.text??'');
      setStatus(payload.warning||(payload.stale?'Exibindo valor FIPE antigo salvo em cache.':'Valor FIPE atualizado.'),Boolean(payload.stale),payload.stale?showDetails:null);
    }catch(error){setStatus('Não foi possível consultar o valor FIPE. O anúncio poderá ser salvo sem o selo; tente novamente.',true,showDetails);}
  };

  const restore=async()=>{
    if(!type.value){brand.disabled=true;model.disabled=true;year.disabled=true;setStatus('Escolha o tipo de veículo para carregar a FIPE.');return;}
    if(form.elements.bus_manual?.checked)return;
    let saved={};try{saved=JSON.parse(form.dataset.currentFipe||'{}');}catch{}
    setStatus('Carregando marcas da FIPE…');brand.disabled=true;model.disabled=true;year.disabled=true;clearReference();
    try{
      const brands=await getBrands(saved.make);let stale=brands.stale;
      if(!brand.value){setStatus(stale?brands.warning:'Selecione a marca para continuar.',stale,stale?restore:null);return;}
      const models=await getModels(saved.model);stale=stale||models.stale;
      if(!model.value){setStatus(stale?(models.warning||'Uma lista FIPE antiga foi carregada do cache.'): 'Selecione o modelo para continuar.',stale,stale?restore:null);return;}
      const years=await getYears(saved.year_model,saved.fuel_type);stale=stale||years.stale;
      if(year.value){await showDetails();if(stale)setStatus('Uma ou mais listas vieram do cache antigo. Confira a seleção FIPE antes de salvar.',true,restore);}else setStatus(stale?(years.warning||'Uma lista FIPE antiga foi carregada do cache.'):'Selecione ano e combustível.',stale,stale?restore:null);
    }catch(error){setStatus('Não foi possível carregar as listas FIPE. Tente novamente.',true,restore);}
  };
  type.addEventListener('change',async()=>{
    if(!type.value)return;
    brand.replaceChildren(new Option('Carregando marcas…',''));brand.disabled=true;model.replaceChildren(new Option('Selecione uma marca primeiro',''));model.disabled=true;year.replaceChildren(new Option('Selecione um modelo primeiro',''));year.disabled=true;clearReference();setStatus('Carregando marcas da FIPE…');
    try{const result=await getBrands();showListStatus(result,'Selecione a marca para continuar.',()=>type.dispatchEvent(new Event('change')));}
    catch(error){setStatus('Não foi possível carregar as marcas FIPE. Tente novamente.',true,()=>type.dispatchEvent(new Event('change')));}
  });
  brand.addEventListener('change',async()=>{
    model.replaceChildren(new Option('Carregando modelos…',''));model.disabled=true;year.replaceChildren(new Option('Selecione um modelo primeiro',''));year.disabled=true;clearReference();if(!brand.value)return;setStatus('Carregando modelos FIPE…');
    try{const result=await getModels();showListStatus(result,'Selecione o modelo.',()=>brand.dispatchEvent(new Event('change')));}
    catch(error){setStatus('Não foi possível carregar os modelos FIPE. Tente novamente.',true,()=>brand.dispatchEvent(new Event('change')));}
  });
  model.addEventListener('change',async()=>{
    year.replaceChildren(new Option('Carregando anos…',''));year.disabled=true;clearReference();if(!model.value)return;setStatus('Carregando anos e combustíveis FIPE…');
    try{const result=await getYears();showListStatus(result,'Selecione ano e combustível.',()=>model.dispatchEvent(new Event('change')));}
    catch(error){setStatus('Não foi possível carregar os anos FIPE. Tente novamente.',true,()=>model.dispatchEvent(new Event('change')));}
  });
  year.addEventListener('change',showDetails);
  form.querySelector('[name="year_make"]')?.addEventListener('input',event=>event.target.setCustomValidity(''));
  restore();
})();
