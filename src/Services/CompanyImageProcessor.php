<?php
declare(strict_types=1);
namespace Rodax\Services;

use RuntimeException;

/** Reprocessa imagens de empresa e nunca conserva o arquivo originalmente enviado. */
final class CompanyImageProcessor {
    public static function process(string $source,string $kind,string $name): array {
        if (!extension_loaded('gd')) throw new RuntimeException('A extensão GD do PHP precisa estar habilitada para processar imagens.');
        if (!in_array($kind,['logo','cover','gallery'],true)) throw new RuntimeException('Tipo de imagem inválido.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($source);
        if (!in_array($mime,['image/jpeg','image/png','image/webp'],true)) throw new RuntimeException('Envie uma imagem JPG, PNG ou WebP válida.');
        $size=@getimagesize($source); $w=(int)($size[0]??0); $h=(int)($size[1]??0);
        if($w<1||$h<1||$w>12000||$h>12000||$w*$h>30000000) throw new RuntimeException('A imagem possui dimensões inválidas.');
        $raw=@file_get_contents($source); $image=$raw===false?false:@imagecreatefromstring($raw);
        if(!$image instanceof \GdImage) throw new RuntimeException('Não foi possível ler a imagem enviada.');
        $extension=function_exists('imagewebp')?'webp':'jpg';
        $base='/uploads/companies/'.(int)($_SESSION['user_id']??0).'/'.$name;
        $root=realpath(dirname(__DIR__,2).'/public');
        if(!$root||!preg_match('~^/uploads/companies/\d+/[A-Za-z0-9_-]+$~D',$base)){imagedestroy($image);throw new RuntimeException('Destino de imagem inválido.');}
        $variants=$kind==='logo' ? ['main'=>[400,400,true]] : ($kind==='cover' ? ['main'=>[1600,500,true]] : ['main'=>[1600,1600,false],'thumb'=>[400,400,false]]);
        $out=[];
        try { foreach($variants as $key=>[$maxW,$maxH,$crop]) { $target=self::resize($image,$maxW,$maxH,$crop); $suffix=$key==='main'?'':'.thumb'; $path=$base.$suffix.'.'.$extension; $file=$root.str_replace('/',DIRECTORY_SEPARATOR,$path); if(!is_dir(dirname($file))&&!mkdir(dirname($file),0755,true)&&!is_dir(dirname($file))) throw new RuntimeException('Não foi possível criar a pasta de imagens.'); self::write($target,$file,$extension); imagedestroy($target); $out[$key]=$path; } }
        catch(\Throwable $e){foreach($out as $p)@unlink($root.str_replace('/',DIRECTORY_SEPARATOR,$p));throw $e;}
        finally {imagedestroy($image);}
        return ['path'=>$out['main'],'thumbnail_path'=>$out['thumb']??null,'large_path'=>$out['main']];
    }
    private static function resize(\GdImage $source,int $maxW,int $maxH,bool $crop): \GdImage {
        $sw=imagesx($source);$sh=imagesy($source);$scale=$crop?max($maxW/$sw,$maxH/$sh):min(1,$maxW/$sw,$maxH/$sh);$rw=max(1,(int)round($sw*$scale));$rh=max(1,(int)round($sh*$scale));
        $resized=imagecreatetruecolor($rw,$rh);$white=imagecolorallocate($resized,255,255,255);imagefill($resized,0,0,$white);imagecopyresampled($resized,$source,0,0,0,0,$rw,$rh,$sw,$sh);
        if(!$crop)return $resized;$target=imagecreatetruecolor($maxW,$maxH);$white=imagecolorallocate($target,255,255,255);imagefill($target,0,0,$white);imagecopy($target,$resized,0,0,max(0,(int)(($rw-$maxW)/2)),max(0,(int)(($rh-$maxH)/2)),$maxW,$maxH);imagedestroy($resized);return $target;
    }
    private static function write(\GdImage $image,string $file,string $ext): void {if(!($ext==='webp'?imagewebp($image,$file,82):imagejpeg($image,$file,86)))throw new RuntimeException('Não foi possível salvar a imagem.');}
}
