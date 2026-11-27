<?php
declare(strict_types=1);
namespace Rodax\Services;

final class DocumentValidator {
    public static function isValidCpf(string $cpf): bool {
        if (!preg_match('/^\d{11}$/D', $cpf) || preg_match('/^(\d)\1{10}$/D', $cpf)) return false;
        $digits=array_map('intval',str_split($cpf));
        for($position=9;$position<11;$position++) {
            $sum=0;
            for($i=0;$i<$position;$i++) $sum += $digits[$i] * (($position + 1) - $i);
            $remainder=$sum%11;
            $expected=$remainder<2?0:11-$remainder;
            if($digits[$position]!==$expected)return false;
        }
        return true;
    }

    public static function normalizeCnpj(string $cnpj): string {
        return strtoupper(trim($cnpj));
    }

    public static function isValidCnpj(string $cnpj): bool {
        $cnpj=self::normalizeCnpj($cnpj);
        if(!preg_match('/^[A-Z0-9]{12}\d{2}$/D',$cnpj)||preg_match('/^([A-Z0-9])\1{11}\d{2}$/D',$cnpj))return false;
        $base=substr($cnpj,0,12);
        $first=self::cnpjDigit($base);
        $second=self::cnpjDigit($base.$first);
        return substr($cnpj,12,2)===((string)$first.(string)$second);
    }

    private static function cnpjDigit(string $base): int {
        $sum=0;$weight=2;
        for($i=strlen($base)-1;$i>=0;$i--) {
            $sum+=(ord($base[$i])-48)*$weight;
            $weight=$weight===9?2:$weight+1;
        }
        $remainder=$sum%11;
        return $remainder<2?0:11-$remainder;
    }
}
