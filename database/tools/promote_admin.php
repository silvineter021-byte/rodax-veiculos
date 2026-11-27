<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__, 2).'/src/helpers.php';
require dirname(__DIR__, 2).'/src/Database.php';

$email = strtolower(trim((string)($argv[1] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    fwrite(STDERR, "Uso: php database/tools/promote_admin.php email-da-conta\n");
    exit(2);
}

$db = Rodax\Database::connection();
$query = $db->prepare('SELECT id,is_active,is_admin FROM users WHERE email=? LIMIT 1');
$query->execute([$email]);
$user = $query->fetch();
if (!$user) {
    fwrite(STDERR, "Conta não encontrada. Crie a conta pelo site e execute este comando novamente.\n");
    exit(1);
}
if (!(int)$user['is_active']) {
    fwrite(STDERR, "A conta está bloqueada; desbloqueie-a antes de promover um administrador.\n");
    exit(1);
}

$db->prepare('UPDATE users SET is_admin=1 WHERE id=?')->execute([(int)$user['id']]);
fwrite(STDOUT, "Conta promovida a administradora (ID ".(int)$user['id'].'). Faça logout e login para atualizar a sessão.\n');
