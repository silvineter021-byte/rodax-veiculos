<?php
declare(strict_types=1);
namespace Rodax\Services;

use PDO;
use RuntimeException;
use Throwable;

final class FipeService {
    private const BASE='https://fipe.parallelum.com.br/api/v2';
    private ?PDO $db;
    private ?\Closure $transport;
    public function __construct(?callable $transport=null,?PDO $db=null) {
        $this->transport=$transport?\Closure::fromCallable($transport):null;
        $this->db=$db;
    }

    public function getWithMeta(string $path,array $query=[]): array {
        [$url,$kind]=$this->resolve($path,$query);
        $key=hash('sha256',$url);
        $cached=$this->cache($key);
        if($cached && strtotime((string)$cached['expires_at'])>time()) return ['data'=>$this->normalizeCached($cached['response_json'],$kind),'stale'=>false,'warning'=>null];
        try {
            $response=$this->request($url);
            if($response['status']<200||$response['status']>=300) throw new RuntimeException('HTTP '.$response['status']);
            $decoded=json_decode($response['body'],true,512,JSON_THROW_ON_ERROR);
            if(!is_array($decoded)) throw new RuntimeException('Resposta FIPE inválida.');
            $normalized=$this->normalize($decoded,$kind);
            $this->store($key,$url,$normalized,$this->ttl($kind));
            if($kind==='detail'&&!empty($normalized['codigoFipe'])&&!empty($normalized['mesReferencia'])) {
                $semanticUrl='fipe-price:'.rawurlencode((string)$normalized['codigoFipe']).':'.rawurlencode((string)$normalized['mesReferencia']);
                $this->store(hash('sha256',$semanticUrl),$semanticUrl,$normalized,$this->ttl('detail'));
            }
            return ['data'=>$normalized,'stale'=>false,'warning'=>!empty($response['auth_fallback'])?'A chave FIPE configurada foi recusada; consulta realizada sem autenticação. Confira FIPE_API_TOKEN.':null];
        } catch(Throwable $e) {
            error_log('Falha na consulta FIPE: '.$e->getMessage());
            if($kind==='detail') {
                $code=null;
                if(preg_match('#/preco/v1/[^/]+/(\d{6}-\d)/#',$path,$m)) $code=$m[1];
                elseif($cached) { $decoded=json_decode((string)$cached['response_json'],true);if(is_array($decoded))$code=$decoded['codigoFipe']??null; }
                if(is_string($code)&&preg_match('/^\d{6}-\d$/D',$code)) {
                    $snapshot=$this->priceSnapshot($code);
                    if($snapshot)return ['data'=>$this->normalizeCached($snapshot['response_json'],'detail'),'stale'=>true,'warning'=>'A FIPE API está indisponível; exibindo o último preço salvo para este código FIPE.'];
                }
            }
            if($cached) return ['data'=>$this->normalizeCached($cached['response_json'],$kind),'stale'=>true,'warning'=>'A FIPE API está indisponível; exibindo dados anteriores do cache.'];
            throw new FipeUnavailable('Não foi possível consultar a FIPE agora.',0,$e);
        }
    }

    public function tables(): array {return $this->getWithMeta('/tabelas/v1');}
    public function priceByCode(string $type,string $code,string $year,?int $reference=null): array {
        $path='/preco/v1/'.$type.'/'.$code.'/'.$year;
        return $this->getWithMeta($path,$reference!==null?['reference'=>$reference]:[]);
    }
    public function vehicleDetails(string $type,string $brand,string $model,string $year,?int $reference=null): array {
        return $this->getWithMeta('/detalhes/v1/'.$type.'/'.$brand.'/'.$model.'/'.$year,$reference!==null?['reference'=>$reference]:[]);
    }

    private function resolve(string $path,array $query): array {
        $types=['carros'=>'cars','motos'=>'motorcycles','caminhoes'=>'trucks'];
        $type='';$kind='catalog';$suffix='';
        if($path==='/tabelas/v1') {$suffix='/references';$kind='references';}
        elseif(preg_match('#^/marcas/v1/(carros|motos|caminhoes)$#',$path,$m)) {$type=$types[$m[1]];$suffix='/'.$type.'/brands';}
        elseif(preg_match('#^/veiculos/v1/(carros|motos|caminhoes)/(\d+)$#',$path,$m)) {$type=$types[$m[1]];$suffix='/'.$type.'/brands/'.$m[2].'/models';}
        elseif(preg_match('#^/anos/v1/(carros|motos|caminhoes)/(\d+)/(\d+)$#',$path,$m)) {$type=$types[$m[1]];$suffix='/'.$type.'/brands/'.$m[2].'/models/'.$m[3].'/years';}
        elseif(preg_match('#^/detalhes/v1/(carros|motos|caminhoes)/(\d+)/(\d+)/([A-Za-z0-9-]+)$#',$path,$m)) {$type=$types[$m[1]];$suffix='/'.$type.'/brands/'.$m[2].'/models/'.$m[3].'/years/'.$m[4];$kind='detail';}
        elseif(preg_match('#^/preco/v1/(carros|motos|caminhoes)/(\d{6}-\d)/([A-Za-z0-9-]+)$#',$path,$m)) {$type=$types[$m[1]];$suffix='/'.$type.'/'.$m[2].'/years/'.$m[3];$kind='detail';}
        else throw new RuntimeException('Rota FIPE interna inválida.');
        $reference=$query['reference']??null;
        if($reference!==null) {if(!is_int($reference)||$reference<1||$reference>999999)throw new RuntimeException('Referência FIPE inválida.');$query=['reference'=>$reference];}
        else $query=[];
        $url=self::BASE.$suffix.($query?'?'.http_build_query($query):'');
        return [$url,$kind];
    }
    private function request(string $url): array {
        $token=trim((string)\config('FIPE_API_TOKEN',''));
        $request=$this->transport
            ? fn(?string $auth):array=>($this->transport)($url,6)
            : fn(?string $auth):array=>$this->curlRequest($url,$auth);
        $response=$request($token!==''?$token:null);
        if((int)($response['status']??0)===401&&$token!=='') {
            $response=$request(null);
            $response['auth_fallback']=true;
        }
        return $response;
    }
    private function curlRequest(string $url,?string $token): array {
        $headers=['Accept: application/json'];if($token!==null&&$token!=='')$headers[]='X-Subscription-Token: '.$token;
        if(function_exists('curl_init')) {
            $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>6,CURLOPT_HTTPHEADER=>$headers]);
            $body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);
            if($body===false) throw new RuntimeException('Falha de conexão com FIPE API: '.$error);
            return ['status'=>$status,'body'=>$body];
        }
        if(!filter_var((string)ini_get('allow_url_fopen'),FILTER_VALIDATE_BOOLEAN))throw new RuntimeException('Ative cURL ou allow_url_fopen no PHP para consultar a FIPE.');
        $context=stream_context_create([
            'http'=>['method'=>'GET','timeout'=>6,'ignore_errors'=>true,'header'=>implode("\r\n",$headers)],
            'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true],
        ]);
        $body=@file_get_contents($url,false,$context);
        if($body===false){$last=error_get_last();throw new RuntimeException('Falha de conexão com FIPE API: '.(string)($last['message']??'erro HTTP stream'));}
        $status=0;foreach($http_response_header??[] as $header)if(preg_match('/^HTTP\/\S+\s+(\d{3})/i',$header,$match))$status=(int)$match[1];
        return ['status'=>$status,'body'=>$body];
    }
    private function normalize(array $data,string $kind): array {
        if($kind==='references') return array_map(static fn($r)=>['nome'=>$r['month']??'','valor'=>(string)($r['code']??'')],$data);
        if($kind==='detail') {
            $map=['codeFipe'=>'codigoFipe','referenceMonth'=>'mesReferencia','brand'=>'marca','model'=>'modelo','modelYear'=>'anoModelo','fuel'=>'combustivel','fuelAcronym'=>'siglaCombustivel','price'=>'valor'];
            foreach($map as $from=>$to) if(array_key_exists($from,$data))$data[$to]=$data[$from];
            return $data;
        }
        if(array_is_list($data)) return array_map(static function($row) {if(!is_array($row))return $row;if(isset($row['code']))$row['valor']=(string)$row['code'];if(isset($row['name'])){$row['nome']=$row['name'];$row['modelo']=$row['name'];}return $row;},$data);
        return $data;
    }
    private function normalizeCached(string $json,string $kind): array {
        $data=json_decode($json,true,512,JSON_THROW_ON_ERROR);
        if(!is_array($data)) throw new RuntimeException('Cache FIPE inválido.');
        return $this->normalize($data,$kind);
    }
    private function db(): PDO {return $this->db??=\Rodax\Database::connection();}
    private function cache(string $key): ?array {try{$s=$this->db()->prepare('SELECT response_json,expires_at FROM fipe_cache WHERE cache_key=? LIMIT 1');$s->execute([$key]);$row=$s->fetch();return $row?:null;}catch(Throwable){return null;}}
    private function priceSnapshot(string $code): ?array {try{$s=$this->db()->prepare("SELECT response_json,expires_at FROM fipe_cache WHERE source_url LIKE ? ORDER BY expires_at DESC LIMIT 1");$s->execute(['fipe-price:'. $code .':%']);$row=$s->fetch();return $row?:null;}catch(Throwable){return null;}}
    private function store(string $key,string $url,array $data,int $days): void {
        $json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        try{$s=$this->db()->prepare('INSERT INTO fipe_cache(cache_key,source_url,response_json,expires_at) VALUES(?,?,?,DATE_ADD(NOW(), INTERVAL ? DAY)) ON DUPLICATE KEY UPDATE source_url=VALUES(source_url),response_json=VALUES(response_json),expires_at=VALUES(expires_at)');$s->execute([$key,$url,$json,$days]);}catch(Throwable){}
    }
    private function ttl(string $kind): int {$key=$kind==='detail'?'FIPE_PRICE_CACHE_TTL_DAYS':'FIPE_CATALOG_CACHE_TTL_DAYS';return max(1,(int)\config($key,\config('FIPE_CACHE_TTL_DAYS',30)));}
}
