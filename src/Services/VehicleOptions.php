<?php
declare(strict_types=1);
namespace Rodax\Services;

final class VehicleOptions {
    public const COLORS=['Amarela','Azul','Bege','Branca','Cinza','Dourada','Grená','Laranja','Marrom','Prata','Preta','Rosa','Roxa','Verde','Vermelha','Fantasia','Outra'];
    public const BODY_TYPES=['Hatch','Sedã','SUV','Picape','Utilitário','Minivan','Esportivo','Outro'];
    public const CONDITION_FLAGS=[
        'single_owner'=>'Único dono','ipva_paid'=>'IPVA pago','licensed'=>'Licenciado',
        'revisions_current'=>'Revisões em dia','owner_manual'=>'Manual do proprietário',
        'spare_key'=>'Chave reserva','accepts_trade'=>'Aceita troca','accepts_financing'=>'Aceita financiamento',
    ];
    public const FIPE_MARGIN=0.05;

    public static function fipeLabel(float $price,?float $reference): ?string {
        if($reference===null||$reference<=0)return null;
        if($price<$reference*(1-self::FIPE_MARGIN))return 'Abaixo da FIPE';
        if($price>$reference*(1+self::FIPE_MARGIN))return 'Acima da FIPE';
        return 'Na média da FIPE';
    }
}
