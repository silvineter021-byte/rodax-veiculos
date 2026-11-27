const assert=require('node:assert/strict');
const {normalize,search,range}=require('../public/assets/js/searchable-select.js');
assert.equal(normalize('Citroën ÁÇÚCAR'),'citroen acucar');
const items=['Super Citroën','Citroën C3','CITROEN C4','Fiat'].map(label=>({label}));
assert.deepEqual(search(items,'citroen').items.map(x=>x.label),['Citroën C3','CITROEN C4','Super Citroën']);
assert.equal(search(items,'ZZZ').total,0);assert.equal(search(items,'  CITROEN ').total,3);
const large=Array.from({length:220},(_,i)=>({label:'Modelo '+i}));assert.equal(search(large,'Modelo').items.length,100);assert.equal(search(large,'Modelo').total,220);
assert.deepEqual(range('Citroën','citroen'),[0,7]);assert.deepEqual(range('João Pessoa','pessoa'),[5,11]);assert.equal(range('Fiat','BMW'),null);assert.equal(range('Fiat',''),null);
console.log('OK: acentos, maiúsculas, espaços, prefixos primeiro, ordem estável, 100 resultados, total e destaque.');
