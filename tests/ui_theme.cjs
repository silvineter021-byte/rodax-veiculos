const fs = require('node:fs');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const css = fs.readFileSync('public/assets/css/ui-tokens.css','utf8');
const blocks = [...css.matchAll(/\{([^{}]+)\}/g)].map(m => Object.fromEntries([...m[1].matchAll(/--([\w-]+):\s*(#[\da-fA-F]{6})\s*;/g)].map(x => [x[1],x[2]])));
const luminance = hex => hex.slice(1).match(/../g).map(x => parseInt(x,16)/255).map(x => x<=.04045?x/12.92:((x+.055)/1.055)**2.4).reduce((s,x,i)=>s+x*[.2126,.7152,.0722][i],0);
const ratio=(a,b)=>{const x=luminance(a),y=luminance(b);return (Math.max(x,y)+.05)/(Math.min(x,y)+.05)};
for (const [index,theme] of [blocks[0],{...blocks[0],...blocks[1]}].entries()) {
 for(const [fg,bg,min] of [['text','bg',4.5],['text','surface',4.5],['muted','surface-2',4.5],['on-primary','primary',4.5],['on-primary','primary-hover',4.5],['selected','selected-bg',4.5],['success','success-bg',4.5],['warning','warning-bg',4.5],['danger','danger-bg',4.5],['control-border','surface',3],['control-border','surface-2',3],['focus','surface',3]]) {
 const r=ratio(theme['ui-'+fg],theme['ui-'+bg]);assert.ok(r>=min,`${index} ${fg}/${bg}: ${r}`);console.log(`OK contraste ${index?'escuro':'claro'} ${fg}/${bg}: ${r.toFixed(2)}:1`);
 }
 assert.ok(ratio('#FFFFFF',theme['ui-shell'])>=4.5);
 assert.ok(ratio('#FF7A2E',theme['ui-shell'])>=3);
}
const head=fs.readFileSync('views/ui/theme-head.php','utf8').replace(/<\/?script>/g,'');
for(const saved of [null,'light','dark','invalid'])for(const dark of [false,true]){
 const root={dataset:{}};vm.runInNewContext(head,{document:{documentElement:root},localStorage:{getItem:()=>saved},matchMedia:()=>({matches:dark})});assert.equal(root.dataset.theme,['light','dark'].includes(saved)?saved:dark?'dark':'light');
}
const root={dataset:{}};vm.runInNewContext(head,{document:{documentElement:root},localStorage:{getItem:()=>{throw Error('blocked')}},matchMedia:()=>({matches:true})});assert.equal(root.dataset.theme,'dark');
console.log('OK tema inicial: sistema, preferência salva, valor inválido e armazenamento bloqueado');
for(const blocked of [false,true]) {
 let saved=null, mediaHandler, click;
 const root={dataset:{theme:'light'}};
 const button={setAttribute(){},addEventListener(event,handler){click=handler;}};
 const document={documentElement:root,querySelectorAll:selector=>selector==='[data-theme-toggle]'?[button]:[],querySelector:()=>null};
 const context={document,matchMedia:()=>({matches:false,addEventListener(event,handler){mediaHandler=handler;}}),localStorage:{getItem(){if(blocked)throw Error('blocked');return saved;},setItem(key,value){if(blocked)throw Error('blocked');saved=value;}}};
 vm.runInNewContext(fs.readFileSync('public/assets/js/ui.js','utf8'),context);
 mediaHandler({matches:true});assert.equal(root.dataset.theme,'dark');
 click();assert.equal(root.dataset.theme,'light');if(!blocked)assert.equal(saved,'light');
 mediaHandler({matches:true});assert.equal(root.dataset.theme,'light');
}
console.log('OK alternador: segue sistema, salva escolha, respeita escolha e tolera storage bloqueado');
