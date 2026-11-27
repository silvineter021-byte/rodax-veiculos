<?php
declare(strict_types=1);
function chip(array $o=[]): string {
    $text=(string)($o['label']??'');$class='chip'.(!empty($o['small'])?' chip--sm':'');
    if(isset($o['href']))return '<a class="'.$class.' chip--remove" href="'.e($o['href']).'" aria-label="'.e('Remover '.$text).'">'.e($text).' <span aria-hidden="true">×</span></a>';
    $type=($o['type']??'checkbox')==='radio'?'radio':'checkbox';
    $html='<label class="'.$class.'"'.(isset($o['search'])?' data-equipment-label="'.e($o['search']).'"':'').'>';
    $html.='<input class="chip__input" type="'.$type.'" name="'.e($o['name']??'').'" value="'.e($o['value']??'1').'"';
    foreach(['checked','disabled','required'] as $flag)if(!empty($o[$flag]))$html.=' '.$flag;
    $html.='><span class="chip__face"><span class="chip__swatch" hidden aria-hidden="true"></span><span class="chip__text">'.e($text);
    if(isset($o['count']))$html.=' ('.(int)$o['count'].')';
    return $html.'</span></span></label>';
}
