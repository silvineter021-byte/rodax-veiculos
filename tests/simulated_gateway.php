<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/Services/PaymentGatewayInterface.php';
require dirname(__DIR__).'/src/Services/SimulatedGateway.php';
require dirname(__DIR__).'/src/Services/ServiceOrderState.php';
use Rodax\Services\SimulatedGateway;
use Rodax\Services\ServiceOrderState;

$g=new SimulatedGateway();
$credit=$g->createCheckout(['method'=>'card','card_number'=>'4111 1111 1111 1111','card_type'=>'credit','installments'=>3]);
if($credit['status']!=='approved'||$credit['brand']!=='visa'||$credit['last4']!=='1111'||isset($credit['card_number']))throw new RuntimeException('Cartão de crédito aprovado falhou.');
$debit=$g->createCheckout(['method'=>'card','card_number'=>'5555 5555 5555 4444','card_type'=>'debit','installments'=>1]);if($debit['status']!=='approved')throw new RuntimeException('Cartão de débito aprovado falhou.');
$declined=$g->createCheckout(['method'=>'card','card_number'=>'4000 0000 0000 0002','card_type'=>'credit','installments'=>1]);if($declined['status']!=='declined')throw new RuntimeException('Cartão recusado falhou.');
try{$g->createCheckout(['method'=>'card','card_number'=>'4242424242424242','card_type'=>'credit','installments'=>1]);throw new RuntimeException('Cartão fora da lista foi aceito.');}catch(DomainException){}
if(!SimulatedGateway::luhn('4111111111111111')||SimulatedGateway::luhn('4111111111111112'))throw new RuntimeException('Luhn falhou.');
$split=ServiceOrderState::split(10000);if($split['commission_cents']!==1000||$split['company_amount_cents']!==9000)throw new RuntimeException('Comissão falhou.');
echo "simulated_gateway: OK\n";
