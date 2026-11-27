<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/helpers.php';
function chipCheck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
$html=chip(['type'=>'radio','name'=>'category','value'=>'motos','label'=>'Moto','checked'=>true,'required'=>true]);
chipCheck(str_contains($html,'type="radio" name="category" value="motos"')&&str_contains($html,'checked required'),'rádio nativo conserva nome, valor e validação');
$html=chip(['name'=>'equipment[]','value'=>'1','label'=>'Ar-condicionado','count'=>12,'small'=>true,'search'=>'Ar-condicionado']);
chipCheck(str_contains($html,'chip--sm')&&str_contains($html,'Ar-condicionado (12)')&&str_contains($html,'data-equipment-label="Ar-condicionado"'),'contador e pesquisa permanecem no chip compacto');
$html=chip(['name'=>'x','label'=>'<script>','disabled'=>true]);
chipCheck(str_contains($html,' disabled')&&str_contains($html,'&lt;script&gt;')&&!str_contains($html,'<script>'),'texto escapado e desabilitado nativo');
$html=chip(['href'=>'/veiculos?category=carros&sort=recent','label'=>'Carro','small'=>true]);
chipCheck(str_contains($html,'&amp;sort=recent')&&str_contains($html,'aria-label="Remover Carro"'),'remoção acessível preserva URL escapada');
