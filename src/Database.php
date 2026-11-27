<?php
declare(strict_types=1);
namespace Rodax;
use PDO;
final class Database {
    private static ?PDO $pdo=null;
    public static function connection(): PDO {
        if (!self::$pdo) { $dsn='mysql:host='.config('DB_HOST','127.0.0.1').';dbname='.(defined('RODAX_TEST_DATABASE') || getenv('RODAX_TEST_MODE')==='1' ? 'rodax_test' : config('DB_DATABASE','rodax')).';charset=utf8mb4'; self::$pdo=new PDO($dsn, config('DB_USERNAME','root'), config('DB_PASSWORD',''), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]); self::$pdo->exec("SET time_zone = '-03:00'"); }
        return self::$pdo;
    }
}
