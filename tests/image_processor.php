<?php
declare(strict_types=1);
require_once __DIR__.'/isolation.php';
require dirname(__DIR__).'/src/Services/ImageProcessor.php';

use Rodax\Services\ImageProcessor;

function imageCheck(bool $ok,string $message): void {if(!$ok)throw new RuntimeException($message);echo "OK: $message\n";}
if(!extension_loaded('gd')){fwrite(STDERR,"GD não está ativo; execute php -d extension=php_gd.dll tests/image_processor.php\n");exit(2);}
$id=(string)random_int(100000000,999999999);$relative='/uploads/vehicles/'.$id.'/fixture.jpg';$directory=dirname(__DIR__).'/public/uploads/vehicles/'.$id;
if(!mkdir($directory,0755,true))throw new RuntimeException('Não foi possível criar a pasta temporária do teste.');
$source=$directory.'/fixture.jpg';$image=imagecreatetruecolor(2000,1000);$color=imagecolorallocate($image,50,100,150);imagefill($image,0,0,$color);imagejpeg($image,$source,92);imagedestroy($image);$before=hash_file('sha256',$source);
try{
    $result=ImageProcessor::process($source,$relative);
    imageCheck(is_file($source)&&hash_file('sha256',$source)===$before,'original é mantido sem alteração');
    imageCheck($result['width']===400&&$result['height']===200,'miniatura reduzida para no máximo cerca de 400 px');
    imageCheck($result['large_width']===1600&&$result['large_height']===800,'versão grande respeita o limite de 1600 px');
    imageCheck(is_file(dirname(__DIR__).'/public'.$result['thumbnail_path'])&&is_file(dirname(__DIR__).'/public'.$result['large_path']),'miniatura e versão ampliada foram gravadas');
    $expected= function_exists('imagewebp')?'image/webp':'image/jpeg';
    imageCheck((new finfo(FILEINFO_MIME_TYPE))->file(dirname(__DIR__).'/public'.$result['large_path'])===$expected,'formato WebP ou JPEG conforme suporte do GD');
}finally{foreach(scandir($directory)?:[] as $file)if($file!=='.'&&$file!=='..')@unlink($directory.DIRECTORY_SEPARATOR.$file);@rmdir($directory);}
