<?php
declare(strict_types=1);
namespace Rodax\Services;

final class VehicleQuality {
    public const PHOTO_TARGET=10, PHOTO_POINTS=30, DESCRIPTION_POINTS=20, TECH_POINTS=20, OPTIONS_TARGET=8, OPTIONS_POINTS=15, FIPE_POINTS=15;
    public const TECH_FIELDS=['year_make','year_model','mileage','fuel_type','transmission','body_type','color','doors'];

    public static function calculate(array $vehicle,int $photos,int $options): array {
        $photos=max(0,$photos);$options=max(0,$options);
        $description=trim((string)($vehicle['description']??''));$length=mb_strlen($description,'UTF-8');
        $photoScore=(int)round(self::PHOTO_POINTS*min(self::PHOTO_TARGET,$photos)/self::PHOTO_TARGET);
        $descriptionScore=$length>=100?20:($length>=30?10:0);
        $filled=0;foreach(self::TECH_FIELDS as $field)if(isset($vehicle[$field])&&$vehicle[$field]!==''&&$vehicle[$field]!==null)$filled++;
        $techScore=(int)round(self::TECH_POINTS*$filled/count(self::TECH_FIELDS));
        $optionScore=(int)round(self::OPTIONS_POINTS*min(self::OPTIONS_TARGET,$options)/self::OPTIONS_TARGET);
        $fipeScore=!empty($vehicle['fipe_code'])?self::FIPE_POINTS:0;
        $score=min(100,$photoScore+$descriptionScore+$techScore+$optionScore+$fipeScore);
        $tips=[];
        if($photos<self::PHOTO_TARGET)$tips[]=['impact'=>self::PHOTO_POINTS-$photoScore,'text'=>'Adicione mais '.(self::PHOTO_TARGET-$photos).' fotos (o ideal é ter 10 ou mais)'];
        if($length<100)$tips[]=['impact'=>self::DESCRIPTION_POINTS-$descriptionScore,'text'=>'Escreva uma descrição com pelo menos 100 caracteres'];
        if($filled<count(self::TECH_FIELDS))$tips[]=['impact'=>self::TECH_POINTS-$techScore,'text'=>'Complete a ficha técnica do veículo'];
        if($options<self::OPTIONS_TARGET)$tips[]=['impact'=>self::OPTIONS_POINTS-$optionScore,'text'=>'Marque mais '.(self::OPTIONS_TARGET-$options).' opcionais do veículo'];
        if(!$fipeScore)$tips[]=['impact'=>self::FIPE_POINTS,'text'=>'Vincule o veículo à tabela FIPE'];
        usort($tips,static fn($a,$b)=>$b['impact']<=>$a['impact']);
        return ['score'=>$score,'label'=>$score<40?'Fraco':($score<70?'Bom':($score<90?'Muito bom':'Excelente')),'tips'=>array_column($tips,'text')];
    }
}
