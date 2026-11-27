<?php
declare(strict_types=1);
namespace Rodax\Controllers;

final class LegalController {
    public function terms(): void {view('legal/terms',['version'=>\Rodax\Services\LegalDocuments::VERSION]);}
    public function privacy(): void {view('legal/privacy',['version'=>\Rodax\Services\LegalDocuments::VERSION]);}
    public function help(): void {view('legal/help');}
}
