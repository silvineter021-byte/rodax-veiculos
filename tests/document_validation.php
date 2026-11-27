<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/Services/DocumentValidator.php';

use Rodax\Services\DocumentValidator;

function documentCheck(bool $condition,string $label): void {
    if(!$condition)throw new RuntimeException($label);
    echo "OK: $label\n";
}

documentCheck(DocumentValidator::isValidCpf('52998224725'),'CPF válido com dígitos verificadores');
documentCheck(!DocumentValidator::isValidCpf('52998224724'),'CPF com dígito verificador incorreto rejeitado');
documentCheck(!DocumentValidator::isValidCpf('11111111111'),'CPF repetido rejeitado');
documentCheck(!DocumentValidator::isValidCpf('52A98224725'),'letras no CPF rejeitadas');
documentCheck(!DocumentValidator::isValidCpf('529.982.247-25'),'CPF com símbolos não aceito no valor armazenado');

documentCheck(DocumentValidator::isValidCnpj('11222333000181'),'CNPJ numérico válido');
documentCheck(!DocumentValidator::isValidCnpj('11222333000182'),'CNPJ numérico com dígito incorreto rejeitado');
documentCheck(!DocumentValidator::isValidCnpj('00000000000000'),'CNPJ numérico repetido rejeitado');
documentCheck(DocumentValidator::isValidCnpj('12ABC34501DE35'),'CNPJ alfanumérico do exemplo técnico SERPRO/Receita validado');
documentCheck(DocumentValidator::isValidCnpj('12abc34501de35'),'CNPJ em minúsculas normalizado e validado');
documentCheck(!DocumentValidator::isValidCnpj('12ABC34501DE36'),'CNPJ alfanumérico com DV incorreto rejeitado');
documentCheck(!DocumentValidator::isValidCnpj('AAAAAAAAAAAA00'),'sequência alfanumérica repetida rejeitada');
documentCheck(DocumentValidator::isValidCnpj('AHS62MGW000114'),'CNPJ alfanumérico gerado pelo Simulador Nacional da Receita validado');
documentCheck(!DocumentValidator::isValidCnpj('AHS62MGW000115'),'CNPJ do simulador com DV alterado rejeitado');
