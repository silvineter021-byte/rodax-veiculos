<?php
declare(strict_types=1);
require_once __DIR__.'/helpers.php';
ini_set('display_errors',in_array(config('APP_ENV'),['dev','local','development'],true)?'1':'0');
ini_set('log_errors','1');
$storage=dirname(__DIR__).'/storage';
if(!is_dir($storage))mkdir($storage,0700,true);
ini_set('error_log',$storage.'/php-errors.log');
if(PHP_SAPI!=='cli'){
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy-Report-Only: default-src 'self'; script-src 'self' 'nonce-".csp_nonce()."'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
}
date_default_timezone_set('America/Sao_Paulo');
if (session_status() !== PHP_SESSION_ACTIVE) {
    // The embedded local server must not depend on XAMPP's shared temp permissions.
    // Keep session data outside public; other deployments retain their PHP settings.
    if (PHP_SAPI === 'cli-server' && ini_get('session.save_handler') === 'files') {
        $sessionDirectory = dirname(__DIR__) . '/storage/sessions';
        if (!is_dir($sessionDirectory) && !mkdir($sessionDirectory, 0700, true) && !is_dir($sessionDirectory)) {
            throw new RuntimeException('Não foi possível criar a pasta privada de sessões.');
        }
        session_save_path($sessionDirectory);
    }
    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['httponly'=>true, 'secure'=>$https, 'samesite'=>'Lax']);
    ini_set('session.use_strict_mode','1');
    session_start();
    if(isset($_SESSION['user_id'],$_SESSION['last_activity']) && time()-$_SESSION['last_activity'] >= max(1,(int)config('SESSION_IDLE_SECONDS',1800))){
        $_SESSION=[];session_regenerate_id(true);
        $_SESSION['flash']='Sua sessão expirou por inatividade. Entre novamente.';
    }
    $_SESSION['last_activity']=time();
}
spl_autoload_register(function(string $class): void {
    $prefix = 'Rodax\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) require $file;
    }
});

