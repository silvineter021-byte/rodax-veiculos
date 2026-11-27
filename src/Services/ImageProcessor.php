<?php
declare(strict_types=1);
namespace Rodax\Services;

use RuntimeException;

final class ImageProcessor {
    public static function process(string $sourceFile,string $originalWebPath): array {
        if(!extension_loaded('gd'))throw new RuntimeException('Ative a extensão GD do PHP para processar as fotos.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($sourceFile);
        if(!in_array($mime,['image/jpeg','image/png','image/webp'],true))throw new RuntimeException('A foto precisa ser JPG, PNG ou WebP válido.');
        $info=@getimagesize($sourceFile);$sourceWidth=(int)($info[0]??0);$sourceHeight=(int)($info[1]??0);
        if($sourceWidth<1||$sourceHeight<1||$sourceWidth>12000||$sourceHeight>12000||$sourceWidth*$sourceHeight>30000000)throw new RuntimeException('A foto tem dimensões inválidas ou grandes demais para processar.');
        $raw=@file_get_contents($sourceFile);$image=$raw===false?false:@imagecreatefromstring($raw);
        if(!$image instanceof \GdImage)throw new RuntimeException('Não foi possível decodificar a imagem enviada.');
        if($mime==='image/jpeg'&&function_exists('exif_read_data')){
            $exif=@exif_read_data($sourceFile);$orientation=(int)($exif['Orientation']??1);
            $angle=match($orientation){3=>180,6=>-90,8=>90,default=>0};
            if($angle!==0){$rotated=imagerotate($image,$angle,0);if($rotated instanceof \GdImage){imagedestroy($image);$image=$rotated;}}
        }
        $width=imagesx($image);$height=imagesy($image);
        if($width<1||$height<1){imagedestroy($image);throw new RuntimeException('A foto enviada tem dimensões inválidas.');}
        $extension=function_exists('imagewebp')?'webp':'jpg';
        $directory=dirname($originalWebPath);$base=pathinfo($originalWebPath,PATHINFO_FILENAME);
        $thumbPath=$directory.'/'.$base.'.thumb.'.$extension;$largePath=$directory.'/'.$base.'.large.'.$extension;
        $publicRoot=dirname(__DIR__,2).'/public';$root=realpath($publicRoot);
        if(!$root||!preg_match('#^/uploads/vehicles/\d+/[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp)$#iD',$originalWebPath)){imagedestroy($image);throw new RuntimeException('Caminho de imagem inválido.');}
        $thumbFile=$root.str_replace('/',DIRECTORY_SEPARATOR,$thumbPath);$largeFile=$root.str_replace('/',DIRECTORY_SEPARATOR,$largePath);
        foreach([$thumbFile,$largeFile] as $file)if(!is_dir(dirname($file))&&!mkdir(dirname($file),0755,true)&&!is_dir(dirname($file))){imagedestroy($image);throw new RuntimeException('Não foi possível criar a pasta das imagens processadas.');}
        $thumb=self::resize($image,$width,$height,400,400,$extension==='webp');
        $large=self::resize($image,$width,$height,1600,1600,$extension==='webp');
        try{self::write($thumb,$thumbFile,$extension);self::write($large,$largeFile,$extension);}
        catch(\Throwable $e){@unlink($thumbFile);@unlink($largeFile);throw $e;}
        $result=['thumbnail_path'=>$thumbPath,'large_path'=>$largePath,'width'=>imagesx($thumb),'height'=>imagesy($thumb),'large_width'=>imagesx($large),'large_height'=>imagesy($large)];
        imagedestroy($thumb);imagedestroy($large);imagedestroy($image);
        return $result;
    }

    private static function resize(\GdImage $source,int $width,int $height,int $maxWidth,int $maxHeight,bool $alpha): \GdImage {
        $scale=min(1,$maxWidth/$width,$maxHeight/$height);$newWidth=max(1,(int)round($width*$scale));$newHeight=max(1,(int)round($height*$scale));
        $target=imagecreatetruecolor($newWidth,$newHeight);
        if($alpha){imagealphablending($target,false);imagesavealpha($target,true);$transparent=imagecolorallocatealpha($target,0,0,0,127);imagefill($target,0,0,$transparent);}
        else{$white=imagecolorallocate($target,255,255,255);imagefill($target,0,0,$white);}
        imagecopyresampled($target,$source,0,0,0,0,$newWidth,$newHeight,$width,$height);return $target;
    }

    private static function write(\GdImage $image,string $path,string $extension): void {
        $ok=$extension==='webp'?imagewebp($image,$path,82):imagejpeg($image,$path,86);
        if(!$ok)throw new RuntimeException('Não foi possível gravar uma versão otimizada da foto.');
    }
}
