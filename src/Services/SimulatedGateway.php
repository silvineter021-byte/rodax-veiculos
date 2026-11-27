<?php
declare(strict_types=1);
namespace Rodax\Services;

use DomainException;

/** Gateway local de demonstração. Nunca persiste nem retorna PAN, CVV ou validade. */
final class SimulatedGateway implements PaymentGatewayInterface {
    public const TEST_CARDS=[
        '4111111111111111'=>['brand'=>'visa','type'=>'credit','status'=>'approved'],
        '5555555555554444'=>['brand'=>'mastercard','type'=>'debit','status'=>'approved'],
        '4000000000000002'=>['brand'=>'visa','type'=>'credit','status'=>'declined'],
    ];
    private static array $payments=[];
    public function createCheckout(array $payment): array {
        $method=$payment['method']??'';if(!in_array($method,['card','pix'],true))throw new DomainException('Método de pagamento inválido.');
        $reference='demo_'.bin2hex(random_bytes(12));$result=['reference'=>$reference,'status'=>'pending','method'=>$method,'brand'=>null,'last4'=>null,'installments'=>null,'expires_at'=>null];
        if($method==='card'){$number=preg_replace('/\D/','',(string)($payment['card_number']??''));$card=self::TEST_CARDS[$number]??null;if(!$card||!self::luhn($number))throw new DomainException('Use um cartão de teste da lista.');$type=$payment['card_type']??'';if($type!==$card['type'])throw new DomainException('O tipo do cartão de teste não corresponde ao selecionado.');$installments=(int)($payment['installments']??1);if(($type==='debit'&&$installments!==1)||($type==='credit'&&($installments<1||$installments>6)))throw new DomainException('Parcelas inválidas para o tipo de cartão.');$result['status']=$card['status'];$result['brand']=$card['brand'];$result['last4']=substr($number,-4);$result['installments']=$installments;}
        else {$result['expires_at']=(new \DateTimeImmutable('+10 minutes',new \DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');}
        self::$payments[$reference]=$result;return $result;
    }
    public function getPayment(string $reference): array {if(!isset(self::$payments[$reference]))throw new DomainException('Pagamento de demonstração não encontrado.');$payment=self::$payments[$reference];if($payment['method']==='pix'&&$payment['status']==='pending'&&strtotime((string)$payment['expires_at'])<time())$payment['status']='expired';return self::$payments[$reference]=$payment;}
    public function simulatePixApproval(string $reference): array {$p=$this->getPayment($reference);if($p['method']!=='pix'||$p['status']!=='pending')throw new DomainException('Pix não está aguardando pagamento.');$p['status']='approved';return self::$payments[$reference]=$p;}
    public function refund(string $reference,int $amountCents): array {if($amountCents<=0)throw new DomainException('Valor de reembolso inválido.');$p=$this->getPayment($reference);if($p['status']!=='approved')throw new DomainException('Somente pagamento aprovado pode ser reembolsado.');$p['status']='refunded';self::$payments[$reference]=$p;return ['reference'=>'refund_demo_'.bin2hex(random_bytes(10)),'status'=>'processed'];}
    public static function luhn(string $number): bool {$sum=0;$alt=false;for($i=strlen($number)-1;$i>=0;$i--){$n=(int)$number[$i];if($alt&&($n*=2)>9)$n-=9;$sum+=$n;$alt=!$alt;}return $number!==''&&$sum%10===0;}
}
