<?php
declare(strict_types=1);
namespace Rodax\Services;

use InvalidArgumentException;

final class FipeRequestValidator {
    public const TYPES=['carros','motos','caminhoes'];
    public static function type(mixed $value): string {
        if(!is_string($value)||!in_array($value,self::TYPES,true))throw new InvalidArgumentException('Tipo de veículo inválido.');
        return $value;
    }
    public static function code(mixed $value,string $label='Código'): string {
        if(!is_string($value)||!preg_match('/^[A-Za-z0-9-]{1,30}$/D',$value))throw new InvalidArgumentException($label.' inválido.');
        return $value;
    }
    public static function fipeCode(mixed $value): string {
        $code=self::code($value,'Código FIPE');
        if(!preg_match('/^\d{6}-\d$/D',$code))throw new InvalidArgumentException('Código FIPE inválido.');
        return $code;
    }
    public static function yearCode(mixed $value): string {
        $code=self::code($value,'Ano/combustível');
        if(!preg_match('/^(?:\d{4}|32000)-[A-Za-z0-9]{1,10}$/D',$code))throw new InvalidArgumentException('Código de ano/combustível inválido.');
        return $code;
    }
    public static function reference(mixed $value): ?int {
        if($value===null||$value==='')return null;
        if(!is_string($value)||!ctype_digit($value)||(int)$value<1||(int)$value>999999)throw new InvalidArgumentException('Tabela de referência inválida.');
        return (int)$value;
    }
}
