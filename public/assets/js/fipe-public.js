(() => {
 const form=document.querySelector('#public-fipe');if(!form)return;
 const names=['tipo','marca','modelo','ano'], selects=names.map(n=>form.querySelector(`[data-step="${n}"]`));
 const status=form.querySelector('[data-status]'),retry=form.querySelector('[data-retry]'),result=form.querySelector('[data-result]');
 let sequence=0,abort=null,retryAction=null,warnings=[];
 function reset(from){for(let i=from;i<4;i++){selects[i].replaceChildren(new Option('Selecione a opção anterior',''));selects[i].disabled=true;}result.hidden=true;form.querySelector('[data-listings]').removeAttribute('href');form.querySelector('[data-announce]').removeAttribute('href');}
 async function load(index){
  const serial=++sequence;abort?.abort();abort=new AbortController();const controller=abort;form.removeAttribute('aria-busy');reset(index+1);warnings=warnings.slice(0,index);retry.hidden=true;
  form.querySelector('[data-bus]').hidden=selects[0].value!=='onibus';
  if(!selects[index].value){status.textContent='Complete a seleção para continuar.';return;}
  const params=new URLSearchParams();names.slice(0,index+1).forEach((n,i)=>params.set(n,selects[i].value));
  const endpoint=['marcas','modelos','anos','detalhes'][index];status.textContent='Consultando FIPE…';form.setAttribute('aria-busy','true');
  const timer=setTimeout(()=>controller.abort(),15000);
  try{
   const response=await fetch(`/api/fipe/${endpoint}?${params}`,{signal:controller.signal,headers:{Accept:'application/json'}});
   const payload=await response.json();if(serial!==sequence)return;
   if(!response.ok)throw Error(payload.error||'Consulta indisponível.');
   if(payload.warning)warnings[index]=payload.warning;else if(payload.stale)warnings[index]='Exibindo dados antigos do cache.';
   if(index<3){
    if(!Array.isArray(payload.data))throw Error('Resposta inválida da FIPE.');
    const next=selects[index+1];next.replaceChildren(new Option('Selecione',''));
    payload.data.forEach(item=>{if(item.valor!=null&&item.nome)next.add(new Option(String(item.nome),String(item.valor)));});next.disabled=next.options.length<=1;
    status.textContent=next.disabled?'Nenhuma opção FIPE disponível para esta seleção.':warnings.filter(Boolean).join(' ')||'Escolha a próxima opção.';
   }else{
    const data=payload.data;if(!data||!/^\d{6}-\d$/.test(data.codigoFipe)||!data.valor||!data.mesReferencia)throw Error('Valor FIPE indisponível para esta seleção.');
    form.querySelector('[data-price]').textContent=data.valor;form.querySelector('[data-month]').textContent=data.mesReferencia;form.querySelector('[data-code]').textContent=data.codigoFipe;form.querySelector('[data-vehicle]').textContent=`${data.marca||''} ${data.modelo||''} · ${data.anoModelo||''} · ${data.combustivel||''}`;
    form.querySelector('[data-listings]').href='/veiculos?'+new URLSearchParams({category:selects[0].value,fipe_code:data.codigoFipe});
    form.querySelector('[data-announce]').href='/anunciar?'+params;result.hidden=false;status.textContent=warnings.filter(Boolean).join(' ')||'Consulta concluída.';
   }
   if(warnings.some(Boolean)){retryAction=()=>load(index);retry.hidden=false;}
  }catch(error){if(serial!==sequence)return;status.textContent=error.name==='AbortError'?'A consulta demorou demais. Tente novamente.':'Não foi possível consultar a FIPE. '+error.message;retryAction=()=>load(index);retry.hidden=false;}
  finally{clearTimeout(timer);if(serial===sequence)form.removeAttribute('aria-busy');}
 }
 selects.forEach((select,index)=>select.addEventListener('change',()=>load(index)));retry.addEventListener('click',()=>retryAction?.());
})();
