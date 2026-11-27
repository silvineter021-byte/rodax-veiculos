<?php
declare(strict_types=1);
namespace Rodax\Services;

final class FipeReference {
    public static function price(array $rows, string $code, int $year, string $fuel): ?float {
        $normalize=static function(string $value): string {
            $value=mb_strtolower(trim($value),'UTF-8');
            return match($value) { 'álcool','alcool','etanol'=>'etanol', default=>$value };
        };
        $matches=[];
        foreach($rows as $row) {
            if(!is_array($row) || ($row['codigoFipe']??null)!==$code || (int)($row['anoModelo']??0)!==$year) continue;
            if(!is_string($row['combustivel']??null) || $normalize($row['combustivel'])!==$normalize($fuel)) continue;
            $value=$row['valor']??null;
            if(!is_string($value) || !preg_match('/^(?:R\$\s*)?([0-9]+(?:\.[0-9]{3})*),([0-9]{2})$/u',trim($value),$m)) continue;
            $price=(float)(str_replace('.','',$m[1]).'.'.$m[2]);
            if($price>0) $matches[]=$price;
        }
        // An ambiguous or incompatible reference must not become an advertised value.
        return count($matches)===1 ? $matches[0] : null;
    }
}
