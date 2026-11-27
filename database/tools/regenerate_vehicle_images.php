<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
require dirname(__DIR__,2).'/src/bootstrap.php';

use Rodax\Database;
use Rodax\Services\ImageProcessor;

if(!extension_loaded('gd')){fwrite(STDERR,"GD está desativado. Rode PHP com -d extension=php_gd.dll. Nenhum original foi alterado.\n");exit(2);}
$db=Database::connection();$rows=$db->query('SELECT id,path FROM vehicle_photos ORDER BY id')->fetchAll();
$update=$db->prepare('UPDATE vehicle_photos SET thumbnail_path=?,large_path=?,width=?,height=?,large_width=?,large_height=? WHERE id=?');
$done=0;$failed=0;
foreach($rows as $row){
    $path=(string)$row['path'];
    if(!preg_match('#^/uploads/vehicles/\d+/[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp)$#iD',$path)){fwrite(STDERR,"Foto {$row['id']}: caminho ignorado por formato inesperado.\n");$failed++;continue;}
    $source=dirname(__DIR__,2).'/public'.str_replace('/',DIRECTORY_SEPARATOR,$path);
    if(!is_file($source)){fwrite(STDERR,"Foto {$row['id']}: original não encontrado.\n");$failed++;continue;}
    try{$image=ImageProcessor::process($source,$path);$update->execute([$image['thumbnail_path'],$image['large_path'],$image['width'],$image['height'],$image['large_width'],$image['large_height'],(int)$row['id']]);$done++;}
    catch(Throwable $e){fwrite(STDERR,"Foto {$row['id']}: {$e->getMessage()}\n");$failed++;}
}
printf("Concluído. Processadas: %d; com erro: %d. Os originais foram preservados.\n",$done,$failed);
exit($failed?1:0);
