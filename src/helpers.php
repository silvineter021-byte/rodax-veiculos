<?php
declare(strict_types=1);
function config(string $key, mixed $default = null): mixed { static $v; if ($v === null) { $v=[]; $f=dirname(__DIR__).'/.env'; if (is_file($f)) foreach(file($f, FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line) { if (str_starts_with(trim($line),'#') || !str_contains($line,'=')) continue; [$k,$x]=explode('=',$line,2); $v[trim($k)]=trim($x," \t\n\r\0\x0B\""); } } return $v[$key] ?? getenv($key) ?: $default; }
function vehicle_photo_url(mixed $value): string {
    return is_string($value) && preg_match('~^/uploads/vehicles/[0-9]+/[A-Za-z0-9_-]+(?:\.(?:large|thumb))?\.(?:jpe?g|png|webp)$~iD',$value) ? $value : '/favicon.svg';
}
function company_image_url(mixed $value): string {
    return is_string($value) && preg_match('~^/uploads/companies/\d+/[A-Za-z0-9_-]+(?:\.thumb)?\.(?:jpe?g|webp)$~iD',$value) ? $value : '/favicon.svg';
}
function company_initials(string $name): string { $parts=preg_split('/\s+/u',trim($name))?:[]; $letters='';foreach(array_slice($parts,0,2) as $part)$letters.=mb_strtoupper(mb_substr($part,0,1));return $letters?:'R'; }
function company_color(string $name): string { $colors=['#0B1F3A','#355C7D','#6C5B7B','#2A6F97','#805AD5'];return $colors[abs(crc32($name))%count($colors)]; }
function csp_nonce(): string {static $nonce;return $nonce??=base64_encode(random_bytes(18));}
function view(string $name, array $data=[]): void { extract($data, EXTR_SKIP); $viewFile=dirname(__DIR__).'/views/'.$name.'.php'; ob_start(); require $viewFile; $content=ob_get_clean(); require dirname(__DIR__).'/views/layout.php'; }
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function money(float|string|null $value): string { return 'R$ '.number_format((float)$value, 2, ',', '.'); }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function favorite_ids(): array {
    static $ids=null;
    if(empty($_SESSION['user_id'])) return [];
    if($ids===null) {
        $query=\Rodax\Database::connection()->prepare('SELECT vehicle_id FROM favorites WHERE user_id=?');
        $query->execute([(int)$_SESSION['user_id']]);
        $ids=array_map('intval',$query->fetchAll(\PDO::FETCH_COLUMN));
    }
    return $ids;
}

require_once __DIR__.'/chip.php';
