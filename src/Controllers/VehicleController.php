<?php
declare(strict_types=1);
namespace Rodax\Controllers;
use PDO;
use Rodax\Database;

final class VehicleController {
    public function index(): void {
        $search=new \Rodax\Repositories\VehicleSearch(Database::connection());
        try { $filters=\Rodax\Repositories\VehicleSearch::filters($_GET); }
        catch(\InvalidArgumentException $e) {
            http_response_code(422);
            $data=$search->search(\Rodax\Repositories\VehicleSearch::filters([]));
            $data['vehicles']=[]; $data['total']=0; $data['pages']=1; $data['error']=$e->getMessage();
            view('vehicles/index',$data); return;
        }
        view('vehicles/index',$search->search($filters));
    }
    public function show(int $id): void {
        $q=Database::connection()->prepare("SELECT v.*,u.full_name AS seller_name,u.account_type,cp.display_name AS company_display_name,cp.logo_path AS company_logo_path,EXISTS(SELECT 1 FROM price_history ph WHERE ph.vehicle_id=v.id AND ph.new_price<ph.old_price AND ph.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)) AS price_reduced FROM vehicles v LEFT JOIN users u ON u.id=v.seller_id LEFT JOIN company_profiles cp ON cp.user_id=u.id WHERE v.id=? AND v.status IN ('active','sold')"); $q->execute([$id]); $vehicle=$q->fetch();
        if(!$vehicle){http_response_code(404);view('errors/404');return;}
        (new \Rodax\Services\VehicleViewTracker(Database::connection()))->record($id,(int)($vehicle['seller_id']??0),($_GET['origem']??null)==='qr'?'qr':null);
        $p=Database::connection()->prepare('SELECT path,thumbnail_path,large_path,width,height,large_width,large_height FROM vehicle_photos WHERE vehicle_id=? ORDER BY is_primary DESC,position'); $p->execute([$id]); $equipment=Database::connection()->prepare('SELECT e.name FROM equipment e JOIN vehicle_equipments ve ON ve.equipment_id=e.id WHERE ve.vehicle_id=? ORDER BY e.category,e.name'); $equipment->execute([$id]); view('vehicles/show',['vehicle'=>$vehicle,'photos'=>$p->fetchAll(),'equipment'=>$equipment->fetchAll(PDO::FETCH_COLUMN),'market'=>(new \Rodax\Services\MarketPosition(Database::connection()))->forVehicle($vehicle)]);
    }
    public function dashboard(): void {
        $userId=$this->requireUser(); if($userId===null) return;
        $data=(new \Rodax\Services\SellerDashboard(Database::connection()))->data($userId,(string)($_GET['period']??'month'),(int)($_GET['shift']??0),(string)($_GET['status']??''),(int)($_GET['page']??1));
        view('seller/dashboard',$data);
    }
    public function sellForm(int $id): void {
        $userId=$this->requireUser(); if($userId===null)return;
        $vehicle=$this->ownedVehicle($id,$userId);if(!$vehicle){http_response_code(404);view('errors/404');return;}
        if($vehicle['status']==='sold'){header('Location: /painel',true,303);return;}if(!empty($vehicle['moderation_pending'])){$_SESSION['flash']='Este anúncio ainda aguarda aprovação da moderação.';header('Location: /painel',true,303);return;}
        view('seller/sell',['vehicle'=>$vehicle,'error'=>null,'old'=>[]]);
    }
    public function markSold(int $id): void {
        $userId=$this->requireUser();if($userId===null)return;
        $vehicle=$this->ownedVehicle($id,$userId);if(!$vehicle){http_response_code(404);view('errors/404');return;}
        if($vehicle['status']==='sold'){$_SESSION['flash']='Este anúncio já está marcado como vendido.';header('Location: /painel',true,303);return;}if(!empty($vehicle['moderation_pending'])){$_SESSION['flash']='Este anúncio ainda aguarda aprovação da moderação.';header('Location: /painel',true,303);return;}
        $date=(string)($_POST['data_venda']??'');$raw=(string)($_POST['valor_venda']??'');$value=$this->parseMoney($raw);
        $dateObj=\DateTimeImmutable::createFromFormat('!Y-m-d',$date,new \DateTimeZone('America/Sao_Paulo'));
        $today=new \DateTimeImmutable('today',new \DateTimeZone('America/Sao_Paulo'));
        $error=null;
        if(!$this->validCsrf())$error='Sua sessão expirou. Recarregue a página.';
        elseif(!$dateObj||$dateObj->format('Y-m-d')!==$date)$error='Informe uma data de venda válida.';
        elseif($dateObj>$today)$error='A data da venda não pode ser futura.';
        elseif(!preg_match('/^\s*R?\$?\s*(?:[0-9]{1,3}(?:\.[0-9]{3})+|[0-9]+)(?:,[0-9]{1,2})?\s*$/u',$raw))$error='Informe um valor de venda válido em reais.';
        elseif($value<=0||$value>9999999999.99)$error='O valor da venda deve ser maior que zero.';
        if($error){http_response_code($this->validCsrf()?422:419);view('seller/sell',['vehicle'=>$vehicle,'error'=>$error,'old'=>$_POST]);return;}
        $q=Database::connection()->prepare("UPDATE vehicles SET status='sold',data_venda=?,valor_venda=? WHERE id=? AND seller_id=? AND status IN ('active','paused')");
        $q->execute([$date,$value,$id,$userId]);$_SESSION['flash']='Venda registrada com sucesso.';header('Location: /painel',true,303);
    }
    public function create(): void {
        $old=[];$error=null;
        if(isset($_GET['tipo'])) {
            try {
                $type=$_GET['tipo'];
                if(!is_string($type)||!isset(\Rodax\Services\VehicleTypeCatalog::TYPES[$type]))throw new \InvalidArgumentException('Tipo inválido.');
                $brand=\Rodax\Services\FipeRequestValidator::code($_GET['marca']??null,'Marca');
                $model=\Rodax\Services\FipeRequestValidator::code($_GET['modelo']??null,'Modelo');
                $year=\Rodax\Services\FipeRequestValidator::yearCode($_GET['ano']??null);
                if(!ctype_digit($brand)||!ctype_digit($model))throw new \InvalidArgumentException('Marca ou modelo inválido.');
                $_SESSION['fipe_draft']=['type'=>$type,'brand'=>$brand,'model'=>$model,'year'=>$year,'expires'=>time()+3600];
            } catch(\InvalidArgumentException $e){http_response_code(422);$error='Seleção FIPE inválida. Selecione novamente no formulário.';unset($_SESSION['fipe_draft']);}
        }
        if($this->requireUser()===null)return;
        $draft=$_SESSION['fipe_draft']??null;unset($_SESSION['fipe_draft']);
        if($draft&&($draft['expires']??0)>=time()) {
            try {$old=(new \Rodax\Services\FipeSelection())->resolve($draft['type'],$draft['brand'],$draft['model'],$draft['year']);$old['category']=$draft['type'];}
            catch(\Throwable $e){$error='Não foi possível recuperar a seleção FIPE. Selecione o veículo novamente.';}
        }
        view('seller/create',['error'=>$error,'old'=>$old,'equipment'=>$this->equipmentByCategory()]);
    }
    private function ownedVehicle(int $id,int $userId): array|false {
        $q=Database::connection()->prepare("SELECT * FROM vehicles WHERE id=? AND seller_id=? AND status<>'deleted'");
        $q->execute([$id,$userId]);return $q->fetch();
    }
    public function edit(int $id): void {
        $userId=$this->requireUser();if($userId===null)return;
        $old=$this->ownedVehicle($id,$userId);
        if(!$old){http_response_code(404);view('errors/404');return;}
        $q=Database::connection()->prepare('SELECT equipment_id FROM vehicle_equipments WHERE vehicle_id=?');$q->execute([$id]);
        $old['equipment']=$q->fetchAll(PDO::FETCH_COLUMN);
        $photos=Database::connection()->prepare('SELECT COUNT(*) FROM vehicle_photos WHERE vehicle_id=?');$photos->execute([$id]);
        $quality=\Rodax\Services\VehicleQuality::calculate($old,(int)$photos->fetchColumn(),count($old['equipment']));
        view('seller/create',['old'=>$old,'error'=>null,'editId'=>$id,'equipment'=>$this->equipmentByCategory(),'quality'=>$quality]);
    }
    public function update(int $id): void {
        $userId=$this->requireUser();if($userId===null)return;
        $current=$this->ownedVehicle($id,$userId);
        if(!$current){http_response_code(404);view('errors/404');return;}
        if($this->postString($_POST,'category')!==$current['category']){http_response_code(422);$_SESSION['flash']='O tipo do anúncio não pode ser alterado.';header('Location: /veiculo/'.$id.'/editar',true,303);return;}
        $error=null;
        if(!$this->validCsrf()){http_response_code(419);$error='Sua sessão expirou. Recarregue a página.';}
        $data=$this->vehicleData($_POST);
        try{$data=array_replace($data,$this->resolveFipeSelection($_POST,$current));}
        catch(\Throwable $e){$error??=$e instanceof \InvalidArgumentException?$e->getMessage():'Não foi possível validar a seleção FIPE. Confira os dados e tente novamente.';}
        $error??=$this->validate($data);
        if($error){$count=Database::connection()->prepare('SELECT (SELECT COUNT(*) FROM vehicle_photos WHERE vehicle_id=?) photos,(SELECT COUNT(*) FROM vehicle_equipments WHERE vehicle_id=?) options_count');$count->execute([$id,$id]);$totals=$count->fetch();$quality=\Rodax\Services\VehicleQuality::calculate($current,(int)$totals['photos'],(int)$totals['options_count']);view('seller/create',['old'=>array_replace($current,$_POST),'error'=>$error,'editId'=>$id,'equipment'=>$this->equipmentByCategory(),'quality'=>$quality]);return;}
        $selected=$this->equipmentIds($_POST['equipment']??[]);
        $fipe=$data['fipe_price']===null?null:(float)$data['fipe_price'];$notice=!empty($data['fipe_warning'])?' '.$data['fipe_warning']:($data['fipe_code']&&$fipe===null?' Anúncio salvo sem o selo FIPE porque o preço de referência está indisponível.':'');
        try {(new \Rodax\Services\VehicleEditor(Database::connection()))->save($id,$userId,$data,$selected,$fipe);}
        catch(\RuntimeException $e){if($e->getCode()!==404)throw $e;http_response_code(404);view('errors/404');return;}
        $_SESSION['flash']='Anúncio atualizado com sucesso.'.$notice;
        header('Location: /painel',true,303);
    }
    public function store(): void {
        $userId=$this->requireUser(); if($userId===null) return;
        if(!$this->validCsrf()){http_response_code(419);view('seller/create',['error'=>'Sua sessão expirou. Atualize a página e tente novamente.','old'=>$_POST,'equipment'=>$this->equipmentByCategory()]);return;}
        $data=$this->vehicleData($_POST);$error=null;
        try{$data=array_replace($data,$this->resolveFipeSelection($_POST));}
        catch(\Throwable $e){$error=$e instanceof \InvalidArgumentException?$e->getMessage():'A FIPE não conseguiu validar os dados selecionados. Tente novamente.';}
        $error??=$this->validate($data);$photos=$_FILES['photos']??null;$equipment=$this->equipmentIds($_POST['equipment']??[]);if(!$error)$error=$this->validatePhotos($photos);
        if($error){view('seller/create',['error'=>$error,'old'=>$_POST,'equipment'=>$this->equipmentByCategory()]);return;}
        $fipePrice=$data['fipe_price']===null?null:(float)$data['fipe_price'];$notice=!empty($data['fipe_warning'])?' '.$data['fipe_warning']:($data['fipe_code']&&$fipePrice===null?' O anúncio foi publicado sem o selo FIPE porque o preço de referência está indisponível.':'');
        $db=Database::connection(); $saved=[];
        try {
            $db->beginTransaction();
            $sql="INSERT INTO vehicles(seller_id,category,make,model,version,year_make,year_model,mileage,price,fipe_code,fipe_price,fipe_reference_month,fuel_type,transmission,body_type,color,doors,description,city,state_code,cep,license_plate,plate_final_digit,single_owner,ipva_paid,licensed,revisions_current,owner_manual,spare_key,accepts_trade,accepts_financing,status,moderation_pending) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'paused',1)";
            $db->prepare($sql)->execute([$userId,$data['category'],$data['make'],$data['model'],$data['version']?:null,$data['year_make'],$data['year_model'],$data['mileage'],$data['price'],$data['fipe_code'],$fipePrice,$data['fipe_reference_month'],$data['fuel_type'],$data['transmission'],$data['body_type']?:null,$data['color'],$data['doors']?:null,$data['description']?:null,$data['city'],$data['state_code'],$data['cep']?:null,$data['license_plate']?:null,$data['plate_final_digit'],...array_map(static fn(string $key):int=>$data[$key],array_keys(\Rodax\Services\VehicleOptions::CONDITION_FLAGS))]);
            $id=(int)$db->lastInsertId(); $db->prepare('UPDATE vehicles SET traction_axles=? WHERE id=?')->execute([$data['traction_axles']?:null,$id]); $this->savePhotos($id,$photos,$saved); $this->saveEquipment($id,$equipment); $db->commit(); $_SESSION['flash']='Anúncio recebido e aguardando aprovação da moderação. Ele ficará visível após a aprovação.'.$notice; header('Location: /painel');
        } catch(\Throwable $e) { if($db->inTransaction()) $db->rollBack(); foreach($saved as $file) if(is_file($file)) unlink($file); error_log((string)$e); $message=$e->getMessage()==='Ative a extensão GD do PHP para processar as fotos.'?'Ative a extensão GD do PHP. No servidor embutido do XAMPP, inicie com -d extension=php_gd.dll.':'Não foi possível publicar o anúncio. Revise os dados e tente novamente.'; view('seller/create',['error'=>$message,'old'=>$_POST,'equipment'=>$this->equipmentByCategory()]); }
    }
    public function changeStatus(int $id): void {
        $userId=$this->requireUser(); if($userId===null) return;
        if(!$this->validCsrf()){http_response_code(419);view('errors/500');return;}
        $status=(string)($_POST['status']??''); if(!in_array($status,['active','paused'],true)){http_response_code(422);view('errors/500');return;}
        $q=Database::connection()->prepare("UPDATE vehicles SET status=?,data_venda=NULL,valor_venda=NULL WHERE id=? AND seller_id=? AND status <> 'deleted' AND moderation_pending=0"); $q->execute([$status,$id,$userId]);if($q->rowCount()===0){$pending=Database::connection()->prepare('SELECT moderation_pending FROM vehicles WHERE id=? AND seller_id=? AND status<>\'deleted\'');$pending->execute([$id,$userId]);$_SESSION['flash']=$pending->fetchColumn()?'Este anúncio ainda aguarda aprovação da moderação.':'Não foi possível atualizar o status do anúncio.';header('Location: /painel',true,303);return;}$_SESSION['flash']='Status atualizado; dados de venda removidos.'; header('Location: /painel',true,303);
    }
    public function updatePrice(int $id): void {
        $userId=$this->requireUser();if($userId===null)return;if(!$this->validCsrf()){http_response_code(419);view('errors/500');return;}$newPrice=$this->parseMoney((string)($_POST['price']??''));if($newPrice<=0){$_SESSION['flash']='Informe um preço válido.';header('Location: /painel');return;}$db=Database::connection();$q=$db->prepare("SELECT make,model,price FROM vehicles WHERE id=? AND seller_id=? AND status <> 'deleted' FOR UPDATE");$db->beginTransaction();try{$q->execute([$id,$userId]);$vehicle=$q->fetch();if(!$vehicle){$db->rollBack();http_response_code(404);view('errors/404');return;}$old=(float)$vehicle['price'];if(abs($newPrice-$old)<0.01){$db->commit();$_SESSION['flash']='O preço informado já está salvo.';header('Location: /painel');return;}$db->prepare('UPDATE vehicles SET price=? WHERE id=?')->execute([$newPrice,$id]);$db->prepare('INSERT INTO price_history(vehicle_id,old_price,new_price,changed_by) VALUES(?,?,?,?)')->execute([$id,$old,$newPrice,$userId]);if($newPrice<$old){$followers=$db->prepare('SELECT user_id FROM favorites WHERE vehicle_id=?');$followers->execute([$id]);$insert=$db->prepare('INSERT INTO notifications(user_id,type,data_json) VALUES(?,?,?)');foreach($followers->fetchAll(\PDO::FETCH_COLUMN) as $recipient){$insert->execute([(int)$recipient,'price_drop',json_encode(['vehicle_id'=>$id,'vehicle'=>$vehicle['make'].' '.$vehicle['model'],'old_price'=>$old,'new_price'=>$newPrice],JSON_THROW_ON_ERROR)]);}}$db->commit();$_SESSION['flash']='Preço atualizado.'.($newPrice<$old?' Os interessados foram avisados.':'');header('Location: /painel');}catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    private function requireUser(): ?int { if(!empty($_SESSION['user_id'])) return (int)$_SESSION['user_id']; header('Location: /entrar'); return null; }
    private function validCsrf(): bool { return isset($_POST['_token'],$_SESSION['csrf'])&&hash_equals($_SESSION['csrf'],(string)$_POST['_token']); }
    private function postString(array $source,string $key): string { $value=$source[$key]??'';return is_scalar($value)?trim((string)$value):''; }
    private function resolveFipeSelection(array $source,?array $current=null): array {
        $type=$this->postString($source,'category');$brand=$this->postString($source,'fipe_brand_code');$model=$this->postString($source,'fipe_model_code');$year=$this->postString($source,'fipe_year_code');
        if(($source['bus_manual']??'')==='1') {
            if($type!=='onibus')throw new \InvalidArgumentException('Cadastro manual disponível apenas para ônibus.');
            $make=$this->postString($source,'manual_make');$manualModel=$this->postString($source,'manual_model');
            foreach([$make,$manualModel] as $text)if(mb_strlen($text)<2||mb_strlen($text)>100||!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .()\/+\-]*$/u',$text))throw new \InvalidArgumentException('Informe marca e modelo com 2 a 100 caracteres, sem símbolos especiais.');
            $manualYear=$this->postString($source,'manual_year');if(!preg_match('/^\d{4}$/D',$manualYear))throw new \InvalidArgumentException('Informe o ano-modelo com quatro dígitos.');
            return ['make'=>$make,'model'=>$manualModel,'year_model'=>(int)$manualYear,'fuel_type'=>$this->postString($source,'manual_fuel'),'fipe_code'=>null,'fipe_price'=>null,'fipe_reference_month'=>null,'fipe_warning'=>'Ônibus cadastrado sem valor FIPE.'];
        }
        if($brand===''&&$model===''&&$year===''&&$current&&$type===(string)$current['category'])return [
            'make'=>$current['make'],'model'=>$current['model'],'year_model'=>(int)$current['year_model'],'fuel_type'=>$current['fuel_type']??'',
            'fipe_code'=>$current['fipe_code'],'fipe_price'=>$current['fipe_price']===null?null:(float)$current['fipe_price'],'fipe_reference_month'=>$current['fipe_reference_month']??null,
        ];
        if($brand===''||$model===''||$year==='')throw new \InvalidArgumentException('Selecione marca, modelo e ano/combustível nos campos FIPE.');
        $resolved=(new \Rodax\Services\FipeSelection())->resolve($type,$brand,$model,$year);
        if($current&&$resolved['fipe_code']===null&&(int)$current['year_model']===(int)$resolved['year_model']&&mb_strtolower((string)$current['make'])===mb_strtolower((string)$resolved['make'])&&mb_strtolower((string)$current['model'])===mb_strtolower((string)$resolved['model'])&&mb_strtolower((string)($current['fuel_type']??''))===mb_strtolower((string)$resolved['fuel_type']))$resolved=array_replace($resolved,['fipe_code'=>$current['fipe_code'],'fipe_price'=>$current['fipe_price']===null?null:(float)$current['fipe_price'],'fipe_reference_month'=>$current['fipe_reference_month']??null]);
        return $resolved;
    }
    private function vehicleData(array $s): array {
        $int=function(string $key,?int $length=null)use($s):int{$value=$s[$key]??null;if(!is_scalar($value))return -1;$value=trim((string)$value);$pattern=$length===null?'/^\d{1,10}$/D':'/^\d{'.$length.'}$/D';return preg_match($pattern,$value)?(int)$value:-1;};
        $plate=strtoupper($this->postString($s,'license_plate'));$rawPlateDigit=$s['plate_final_digit']??null;
        $plateDigit=$plate!==''&&preg_match('/^[A-Z]{3}(?:\d{4}|\d[A-Z]\d{2})$/D',$plate)?(int)substr($plate,-1):(($rawPlateDigit===null||$rawPlateDigit==='')?null:(is_scalar($rawPlateDigit)&&preg_match('/^\d$/D',(string)$rawPlateDigit)?(int)$rawPlateDigit:-1));
        $flags=[];foreach(array_keys(\Rodax\Services\VehicleOptions::CONDITION_FLAGS) as $key){$raw=$s[$key]??null;$flags[$key]=$raw===null?0:(is_scalar($raw)&&in_array((string)$raw,['0','1'],true)?(int)$raw:-1);}
        return [
            'category'=>$this->postString($s,'category'),'make'=>'','model'=>'','version'=>$this->postString($s,'version'),
            'year_make'=>$int('year_make',4),'year_model'=>$int('year_model',4),'mileage'=>$int('mileage'),
            'price'=>$this->parseMoney($this->postString($s,'price')),'fipe_code'=>null,'fipe_price'=>null,'fipe_reference_month'=>null,
            'fuel_type'=>'','transmission'=>$this->postString($s,'transmission'),'body_type'=>$this->postString($s,'body_type'),'traction_axles'=>$this->postString($s,'traction_axles'),
            'color'=>$this->postString($s,'color'),'license_plate'=>$plate,'plate_final_digit'=>$plateDigit,
            ...$flags,
            'cep'=>$this->postString($s,'cep'),'doors'=>$this->postString($s,'doors')===''?0:$int('doors'),
            'description'=>$this->postString($s,'description'),'city'=>$this->postString($s,'city'),'state_code'=>strtoupper($this->postString($s,'state_code')),
        ];
    }
    private function validate(array $d): ?string {
        $lastYear=(int)date('Y')+1;
        if(!in_array($d['category'],['carros','motos','caminhoes','onibus'],true))return 'Selecione um tipo válido.';
        $rawEquipment=$_POST['equipment']??[];
        if(!is_array($rawEquipment))return 'Seleção de opcionais inválida.';
        try{(new \Rodax\Services\VehicleTypeCatalog(Database::connection()))->validate($d,$rawEquipment);}catch(\InvalidArgumentException $e){return $e->getMessage();}
        if(mb_strlen($d['make'])<2||mb_strlen($d['model'])<2)return 'Selecione marca e modelo válidos na FIPE.';
        if($d['year_make']<1900||$d['year_make']>$lastYear||$d['year_model']<1900||$d['year_model']>$lastYear||$d['year_model']>$d['year_make']+1)return 'Informe anos de quatro dígitos; o ano-modelo pode ser no máximo um ano após a fabricação.';
        if($d['mileage']<0||$d['mileage']>4294967295)return 'A quilometragem deve ser um inteiro maior ou igual a zero.';
        if($d['price']<=0||$d['price']>9999999999.99)return 'Informe um preço positivo válido em reais, no formato 1.234,56.';
        if(!in_array($d['color'],\Rodax\Services\VehicleOptions::COLORS,true))return 'Selecione uma cor válida da lista.';
        if(!in_array($d['fuel_type'],['Flex','Gasolina','Diesel','Etanol','Híbrido','Elétrico','GNV'],true)||!in_array($d['transmission'],['Manual','Automático','Automatizado','CVT','Não se aplica'],true))return 'Selecione combustível FIPE e câmbio válidos.';
        if($d['doors']!==0&&($d['doors']<2||$d['doors']>5))return 'Informe uma quantidade de portas válida.';
        if($d['plate_final_digit']!==null&&($d['plate_final_digit']<0||$d['plate_final_digit']>9))return 'O final da placa deve ser um dígito entre 0 e 9.';
        foreach(array_keys(\Rodax\Services\VehicleOptions::CONDITION_FLAGS) as $key)if(!in_array($d[$key],[0,1],true))return 'Selecione valores válidos para a ficha de procedência.';
        if(mb_strlen($d['city'])<2||!in_array($d['state_code'],\Rodax\Repositories\VehicleSearch::STATES,true))return 'Informe cidade e estado válidos.';
        if($d['cep']!==''&&!preg_match('/^\d{8}$/D',$d['cep']))return 'O CEP deve conter somente 8 dígitos.';
        if($d['license_plate']!==''&&!preg_match('/^[A-Z]{3}(?:\d{4}|\d[A-Z]\d{2})$/D',$d['license_plate']))return 'Informe uma placa no formato antigo ABC1234 ou Mercosul ABC1D23.';
        if($d['fipe_code']!==null&&!preg_match('/^\d{6}-\d$/D',$d['fipe_code']))return 'O código FIPE retornado é inválido. Tente consultar novamente.';
        return null;
    }
    private function validatePhotos(mixed $p): ?string { if(!$p||!isset($p['name'])||!is_array($p['name'])) return null; $count=count(array_filter($p['name'])); if($count>20) return 'Envie no máximo 20 fotos.'; foreach($p['name'] as $i=>$name){if($name==='')continue;if(!is_string($name)||!in_array(strtolower(pathinfo($name,PATHINFO_EXTENSION)),['jpg','jpeg','png','webp'],true))return 'Extensão de imagem não permitida.';if(($p['error'][$i]??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)return 'Uma foto não pôde ser enviada.';if(($p['size'][$i]??0)>5*1024*1024)return 'Cada foto pode ter no máximo 5 MB.';$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($p['tmp_name'][$i]);if(!in_array($mime,['image/jpeg','image/png','image/webp'],true))return 'Envie fotos JPG, PNG ou WebP.';}return null; }
    private function savePhotos(int $id,mixed $p,array &$saved): void {
        if(!$p||!is_array($p['name']))return;
        $dir=dirname(__DIR__,2).'/public/uploads/vehicles/'.$id;
        if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))throw new \RuntimeException('Diretório de upload indisponível.');
        $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];$db=Database::connection();
        foreach($p['name'] as $i=>$name){
            if($name==='')continue;$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($p['tmp_name'][$i]);
            if(!isset($types[$mime]))throw new \RuntimeException('Envie fotos JPG, PNG ou WebP.');
            $file=$dir.'/'.bin2hex(random_bytes(16)).'.'.$types[$mime];
            if(!move_uploaded_file($p['tmp_name'][$i],$file))throw new \RuntimeException('Falha ao salvar foto.');$saved[]=$file;
            $webPath='/uploads/vehicles/'.$id.'/'.basename($file);$image=\Rodax\Services\ImageProcessor::process($file,$webPath);
            $saved[]=dirname(__DIR__,2).'/public'.str_replace('/',DIRECTORY_SEPARATOR,substr($image['thumbnail_path'],1));$saved[]=dirname(__DIR__,2).'/public'.str_replace('/',DIRECTORY_SEPARATOR,substr($image['large_path'],1));
            $db->prepare('INSERT INTO vehicle_photos(vehicle_id,path,thumbnail_path,large_path,width,height,large_width,large_height,is_primary,position) VALUES(?,?,?,?,?,?,?,?,?,?)')->execute([$id,$webPath,$image['thumbnail_path'],$image['large_path'],$image['width'],$image['height'],$image['large_width'],$image['large_height'],$i===0,$i]);
        }
    }
    private function equipmentIds(mixed $raw): array { if(!is_array($raw))return []; $ids=array_values(array_unique(array_filter(array_map('intval',$raw),fn($id)=>$id>0))); if(!$ids)return []; $marks=implode(',',array_fill(0,count($ids),'?'));$q=Database::connection()->prepare("SELECT id FROM equipment WHERE is_active=TRUE AND id IN ($marks)");$q->execute($ids);return array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN)); }
    private function equipmentByCategory(): array { $q=Database::connection()->prepare('SELECT id,category,name FROM equipment WHERE is_active=TRUE ORDER BY category,name');$q->execute();$items=$q->fetchAll();$grouped=[];foreach($items as $item)$grouped[$item['category']][]=$item;return $grouped; }
    private function saveEquipment(int $vehicleId,array $ids): void { if(!$ids)return;$q=Database::connection()->prepare('INSERT INTO vehicle_equipments(vehicle_id,equipment_id) VALUES(?,?)');foreach($ids as $id)$q->execute([$vehicleId,$id]); }
    private function parseMoney(string $value): float {
        $value=trim(preg_replace('/^R\$\s*/ui','',$value)??$value);
        if(preg_match('/^\d+$/D',$value))return (float)$value;
        if(!preg_match('/^(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,\d{1,2})?$/D',$value))return -1.0;
        return (float)str_replace(',','.',str_replace('.','',$value));
    }
}
