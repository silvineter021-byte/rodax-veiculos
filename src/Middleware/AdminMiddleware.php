<?php
declare(strict_types=1);
namespace Rodax\Middleware;

use Rodax\Database;

final class AdminMiddleware {
    public function handle(): bool {
        if (empty($_SESSION['user_id'])) {
            header('Location: /entrar', true, 302);
            return false;
        }

        $query=Database::connection()->prepare('SELECT is_active,is_admin FROM users WHERE id=?');
        $query->execute([(int)$_SESSION['user_id']]);
        $user=$query->fetch();
        if(!$user||(int)$user['is_active']!==1) {
            $_SESSION=[];
            session_regenerate_id(true);
            header('Location: /entrar', true, 302);
            return false;
        }
        if((int)$user['is_admin']!==1) {
            http_response_code(403);
            view('errors/403');
            return false;
        }
        return true;
    }
}
