window.addEventListener('DOMContentLoaded',()=>{
  const holder=document.getElementById('qr-code');if(!holder)return;
  try {const qr=qrcode(0,'M');qr.addData(holder.dataset.url,'Byte');qr.make();const svg=qr.createSvgTag(8,4);holder.innerHTML=svg;
    document.getElementById('download-qr')?.addEventListener('click',()=>{const blob=new Blob([svg],{type:'image/svg+xml'}),link=document.createElement('a');link.href=URL.createObjectURL(blob);link.download='rodax-qr.svg';link.click();setTimeout(()=>URL.revokeObjectURL(link.href),1000);});
  }catch{holder.textContent='Não foi possível gerar o QR Code. Use a URL abaixo.';}
});
