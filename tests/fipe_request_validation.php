<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/Services/FipeRequestValidator.php';
use Rodax\Services\FipeRequestValidator;
function requestCheck(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "OK: $label\n";}
requestCheck(FipeRequestValidator::type('carros')==='carros'&&FipeRequestValidator::type('caminhoes')==='caminhoes','tipo permitido validado');
foreach(['boat','../carros',[],null] as $bad){try{FipeRequestValidator::type($bad);throw new RuntimeException('Tipo inválido aceito');}catch(InvalidArgumentException){requestCheck(true,'tipo inválido rejeitado');}}
requestCheck(FipeRequestValidator::code('ABC-12','Código')==='ABC-12','código alfanumérico com hífen aceito');
foreach(['../1','1/2','a?b','',[],str_repeat('a',31)] as $bad){try{FipeRequestValidator::code($bad);throw new RuntimeException('Código inválido aceito');}catch(InvalidArgumentException){requestCheck(true,'código com caractere inválido rejeitado');}}
foreach(['2023-1','32000-1'] as $valid){requestCheck(FipeRequestValidator::yearCode($valid)===$valid,'ano/combustível FIPE aceito');}
foreach(['../../1','2023','2023-','2023-1/2'] as $bad){try{FipeRequestValidator::yearCode($bad);throw new RuntimeException('Ano inválido aceito');}catch(InvalidArgumentException){requestCheck(true,'ano/combustível adulterado rejeitado');}}
requestCheck(FipeRequestValidator::fipeCode('038003-2')==='038003-2','código FIPE válido aceito');
try{FipeRequestValidator::fipeCode('038003-a');throw new RuntimeException('Código FIPE inválido aceito');}catch(InvalidArgumentException){requestCheck(true,'código FIPE inválido rejeitado');}
