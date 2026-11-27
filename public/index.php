<?php
declare(strict_types=1);
if (PHP_SAPI === 'cli-server') {
    $requested = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $staticFile = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $requested);
    $decoded=rawurldecode($requested);
    if(str_starts_with(strtolower($decoded),'/uploads/') && !preg_match('~^/uploads/(?:vehicles|companies)/[0-9]+/[a-zA-Z0-9_-]+(?:\.(?:thumb|large))?\.(?:jpg|jpeg|png|webp)$~iD',$decoded)){
        http_response_code(404);exit;
    }
    if (is_file($staticFile) && preg_match('~^/(?:assets/|uploads/|favicon\.svg$|dev-(?:ui|chips)\.php$)~',$requested) && !str_contains($decoded,'..') && !str_contains($decoded,chr(92))) {
        return false;
    }
}
require dirname(__DIR__) . '/src/bootstrap.php';

use Rodax\Controllers\HomeController;
use Rodax\Controllers\VehicleController;
use Rodax\Controllers\SellerToolsController;
use Rodax\Controllers\FipeController;
use Rodax\Controllers\AuthController;
use Rodax\Controllers\ConversationController;
use Rodax\Controllers\FavoriteController;
use Rodax\Controllers\CompareController;
use Rodax\Controllers\LegalController;
use Rodax\Controllers\AdminController;
use Rodax\Controllers\CompanyProfileController;
use Rodax\Controllers\ServicesController;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
try {
    if($method==='POST' && (!is_string($_POST['_token']??null) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'],$_POST['_token']))){
        http_response_code(419);view('errors/403');return;
    }
    if (!empty($_SESSION['user_id'])) {
        $sessionQuery = \Rodax\Database::connection()->prepare('SELECT full_name,account_type,is_active,is_admin FROM users WHERE id=?');
        $sessionQuery->execute([(int)$_SESSION['user_id']]);
        $sessionUser = $sessionQuery->fetch();
        if (!$sessionUser || !(int)$sessionUser['is_active']) {
            $_SESSION = [];
            session_regenerate_id(true);
            header('Location: /entrar', true, 302);
            exit;
        }
        $_SESSION['user_name'] = $sessionUser['full_name'];
        $_SESSION['account_type'] = $sessionUser['account_type'];
        $_SESSION['is_admin'] = (int)$sessionUser['is_admin'] === 1;
    }

    if ($path === '/' && $method === 'GET') (new HomeController())->index();
    elseif ($path === '/tabela-fipe' && $method === 'GET') (new \Rodax\Controllers\DiscoveryController())->fipe();
    elseif ($path === '/ofertas' && $method === 'GET') (new \Rodax\Controllers\DiscoveryController())->offers();
    elseif ($method==='POST' && preg_match('#^/veiculo/(\d+)/(excluir|restaurar|fotos)$#',$path,$m)) (new \Rodax\Controllers\ListingManagementController())->handle((int)$m[1],$m[2]);
    elseif ($path === '/admin' && $method === 'GET') (new AdminController())->index();
    elseif ($path === '/admin/usuarios' && $method === 'GET') (new AdminController())->users();
    elseif ($path === '/admin/anuncios' && $method === 'GET') (new AdminController())->vehicles();
    elseif ($path === '/admin/auditoria' && $method === 'GET') (new AdminController())->audit();
    elseif (preg_match('#^/admin/anuncios/(\d+)$#', $path, $m) && $method === 'POST') (new AdminController())->moderateVehicle((int)$m[1]);
    elseif (preg_match('#^/admin/denuncias/(\d+)$#', $path, $m) && $method === 'POST') (new AdminController())->updateReport((int)$m[1]);
    elseif (preg_match('#^/admin/usuarios/(\d+)/status$#', $path, $m) && $method === 'POST') (new AdminController())->updateUserStatus((int)$m[1]);
    elseif ($path === '/veiculos' && $method === 'GET') (new VehicleController())->index();
    elseif (preg_match('#^/veiculo/(\d+)$#', $path, $m) && $method === 'GET') (new VehicleController())->show((int)$m[1]);
    elseif ($path === '/painel' && $method === 'GET') (new VehicleController())->dashboard();
    elseif ($path === '/perfil-empresa' && $method === 'GET') (new CompanyProfileController())->edit();
    elseif ($path === '/perfil-empresa' && $method === 'POST') (new CompanyProfileController())->save();
    elseif (preg_match('#^/perfil-empresa/imagem/(\d+)/remover$#', $path, $m) && $method === 'POST') (new CompanyProfileController())->removeImage((int)$m[1]);
    elseif (preg_match('#^/loja/(\d+)$#', $path, $m) && $method === 'GET') (new CompanyProfileController())->show((int)$m[1]);
    elseif ($path === '/services' && $method === 'GET') (new ServicesController())->index();
    elseif ($path === '/services/minha-oficina' && $method === 'GET') (new ServicesController())->manageForm();
    elseif ($path === '/services/minha-oficina' && $method === 'POST') (new ServicesController())->saveCategories();
    elseif ($path === '/services/novo' && $method === 'GET') (new ServicesController())->createForm();
    elseif ($path === '/services/novo' && $method === 'POST') (new ServicesController())->create();
    elseif ($path === '/services/propostas' && $method === 'GET') (new ServicesController())->proposals();
    elseif (preg_match('#^/services/propostas/(\d+)/aceitar$#',$path,$m) && $method==='POST') (new ServicesController())->accept((int)$m[1]);
    elseif ($path === '/services/pedidos' && $method === 'GET') (new ServicesController())->orders();
    elseif (preg_match('#^/services/pedidos/(\d+)$#',$path,$m) && $method==='GET') (new ServicesController())->order((int)$m[1]);
    elseif (preg_match('#^/services/pedidos/(\d+)/mensagens$#',$path,$m) && $method==='POST') (new ServicesController())->sendServiceMessage((int)$m[1]);
    elseif (preg_match('#^/services/pedido/(\d+)/pagar$#',$path,$m) && $method==='GET') (new ServicesController())->checkout((int)$m[1]);
    elseif (preg_match('#^/services/pedido/(\d+)/pagar$#',$path,$m) && $method==='POST') (new ServicesController())->pay((int)$m[1]);
    elseif (preg_match('#^/services/pedido/(\d+)/pix$#',$path,$m) && $method==='GET') (new ServicesController())->pix((int)$m[1]);
    elseif (preg_match('#^/services/pedido/(\d+)/pix/simular$#',$path,$m) && $method==='POST') (new ServicesController())->simulatePix((int)$m[1]);
    elseif (preg_match('#^/services/pedido/(\d+)/pix/novo$#',$path,$m) && $method==='POST') (new ServicesController())->newPix((int)$m[1]);
    elseif (preg_match('#^/services/pedido/(\d+)/pix/status$#',$path,$m) && $method==='GET') (new ServicesController())->pixStatus((int)$m[1]);
    elseif (preg_match('#^/services/pedido/(\d+)/concluido$#',$path,$m) && $method==='GET') (new ServicesController())->success((int)$m[1]);
    elseif (preg_match('#^/services/pedido/(\d+)/comprovante$#',$path,$m) && $method==='GET') (new ServicesController())->receipt((int)$m[1]);
    elseif (preg_match('#^/services/(\d+)$#',$path,$m) && $method==='GET') (new ServicesController())->show((int)$m[1]);
    elseif (preg_match('#^/services/(\d+)/propostas$#',$path,$m) && $method==='POST') (new ServicesController())->propose((int)$m[1]);
    elseif ($path === '/painel/relatorio.csv' && $method === 'GET') (new SellerToolsController())->report(true);
    elseif ($path === '/painel/relatorio' && $method === 'GET') (new SellerToolsController())->report(false);
    elseif (preg_match('#^/veiculo/(\d+)/folha$#', $path, $m) && $method === 'GET') (new SellerToolsController())->sheet((int)$m[1]);
    elseif ($path === '/anunciar' && $method === 'GET') (new VehicleController())->create();
    elseif ($path === '/anunciar' && $method === 'POST') (new VehicleController())->store();
    elseif (preg_match('#^/veiculo/(\d+)/editar$#', $path, $m) && $method === 'GET') (new VehicleController())->edit((int)$m[1]);
    elseif (preg_match('#^/veiculo/(\d+)/editar$#', $path, $m) && $method === 'POST') (new VehicleController())->update((int)$m[1]);
    elseif (preg_match('#^/veiculo/(\d+)/status$#', $path, $m) && $method === 'POST') (new VehicleController())->changeStatus((int)$m[1]);
    elseif (preg_match('#^/veiculo/(\d+)/vender$#', $path, $m) && $method === 'GET') (new VehicleController())->sellForm((int)$m[1]);
    elseif (preg_match('#^/veiculo/(\d+)/vender$#', $path, $m) && $method === 'POST') (new VehicleController())->markSold((int)$m[1]);
    elseif ($path === '/conversas' && $method === 'GET') (new ConversationController())->index();
    elseif (preg_match('#^/conversa/(\d+)$#', $path, $m) && $method === 'GET') (new ConversationController())->show((int)$m[1]);
    elseif (preg_match('#^/conversa/(\d+)/mensagens$#', $path, $m) && $method === 'POST') (new ConversationController())->send((int)$m[1]);
    elseif (preg_match('#^/veiculo/(\d+)/interesse$#', $path, $m) && $method === 'POST') (new ConversationController())->start((int)$m[1]);
    elseif ($path === '/favoritos' && $method === 'GET') (new FavoriteController())->index();
    elseif (preg_match('#^/veiculo/(\d+)/favorito$#', $path, $m) && $method === 'POST') (new FavoriteController())->toggle((int)$m[1]);
    elseif (preg_match('#^/veiculo/(\d+)/preco$#', $path, $m) && $method === 'POST') (new VehicleController())->updatePrice((int)$m[1]);
    elseif (preg_match('#^/veiculo/(\d+)/denunciar$#', $path, $m) && $method === 'POST') (new AdminController())->submitReport((int)$m[1]);
    elseif ($path === '/comparar' && $method === 'GET') (new CompareController())->index();
    elseif ($path === '/termos' && $method === 'GET') (new LegalController())->terms();
    elseif ($path === '/privacidade' && $method === 'GET') (new LegalController())->privacy();
    elseif ($path === '/ajuda' && $method === 'GET') (new LegalController())->help();
    elseif (preg_match('#^/comparar/adicionar/(\d+)$#', $path, $m) && $method === 'POST') (new CompareController())->add((int)$m[1]);
    elseif (preg_match('#^/comparar/remover/(\d+)$#', $path, $m) && $method === 'POST') (new CompareController())->remove((int)$m[1]);
    elseif ($path === '/api/fipe/tabelas' && $method === 'GET') (new FipeController())->tables();
    elseif ($path === '/api/fipe/marcas' && $method === 'GET') (new FipeController())->brands();
    elseif ($path === '/api/fipe/modelos' && $method === 'GET') (new FipeController())->models();
    elseif ($path === '/api/fipe/anos' && $method === 'GET') (new FipeController())->years();
    elseif ($path === '/api/fipe/preco' && $method === 'GET') (new FipeController())->price();
    elseif ($path === '/api/fipe/detalhes' && $method === 'GET') (new FipeController())->details();
    elseif ($path === '/cadastro' && $method === 'GET') (new AuthController())->registerForm();
    elseif ($path === '/cadastro' && $method === 'POST') (new AuthController())->register();
    elseif ($path === '/entrar' && $method === 'GET') (new AuthController())->loginForm();
    elseif ($path === '/entrar' && $method === 'POST') (new AuthController())->login();
    elseif ($path === '/sair' && $method === 'POST') (new AuthController())->logout();
    else { http_response_code(404); view('errors/404'); }
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    view('errors/500');
}
