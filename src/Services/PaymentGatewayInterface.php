<?php
declare(strict_types=1);
namespace Rodax\Services;

interface PaymentGatewayInterface {
    /** @return array{reference:string,status:string,method:string,brand:?string,last4:?string,installments:?int,expires_at:?string} */
    public function createCheckout(array $payment): array;
    public function getPayment(string $reference): array;
    public function refund(string $reference,int $amountCents): array;
}
