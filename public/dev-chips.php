<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
if(!in_array(config('APP_ENV'),['local','development','dev'],true)||!in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true)){http_response_code(404);exit;}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>RODAX · Chips</title><link rel="stylesheet" href="/assets/css/chips.css"></head><body style="font-family:var(--font-sans);padding:24px;max-width:900px;margin:auto">
<h1>Componente chip</h1><p class="chip-help">Use Tab para focar, Espaço para selecionar e as setas nos grupos de rádio.</p>
<form><fieldset class="chip-field"><legend>Checkbox: normal, selecionado e desabilitado</legend><div class="chip-group"><?= chip(['name'=>'normal','label'=>'Ar-condicionado']) ?><?= chip(['name'=>'selected','label'=>'Revisões em dia','checked'=>true]) ?><?= chip(['name'=>'disabled','label'=>'Indisponível','disabled'=>true]) ?><?= chip(['name'=>'disabled_selected','label'=>'Selecionado desabilitado','checked'=>true,'disabled'=>true]) ?></div></fieldset>
<fieldset class="chip-field"><legend>Escolha única</legend><div class="chip-group"><?php foreach(['Carro','Moto','Caminhão','Ônibus'] as $i=>$label)echo chip(['type'=>'radio','name'=>'type','value'=>$label,'label'=>$label,'checked'=>$i===0]); ?></div></fieldset>
<fieldset class="chip-field"><legend>Compactos e contadores</legend><div class="chip-group"><?= chip(['name'=>'abs','label'=>'Freio ABS','count'=>12,'small'=>true]) ?><?= chip(['name'=>'camera','label'=>'Câmera de ré','count'=>3,'small'=>true,'checked'=>true]) ?></div></fieldset>
<label>Cor<select name="color"><option value="Branca">Branca</option><option value="Preta">Preta</option><option value="Vermelha">Vermelha</option><option value="Fantasia">Fantasia</option><option value="Outra">Outra</option></select></label>
</form><p class="chip-help">Filtros ativos</p><div class="chip-group"><?= chip(['href'=>'/dev-chips.php','label'=>'SUV','small'=>true]) ?><?= chip(['href'=>'/dev-chips.php','label'=>'Cor: Branca','small'=>true]) ?></div><p>Hover: mova o ponteiro. Foco: navegue usando Tab.</p>
<template id="chip-template"><?= chip() ?></template><script src="/assets/js/chips.js" defer></script></body></html>
