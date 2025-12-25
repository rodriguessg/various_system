<?php
// index.php - Router central do sistema Various

session_start();

// Define a pasta das views
$viewPath = 'front/';

// Mapeamento de rotas
$rota = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$rota = ltrim($rota, '/');
$rota = explode('/', $rota);
$pagina = $rota[0] ?? '';

switch ($pagina) {
    case '':
    case 'login':
        require $viewPath . 'front/login.html';
        break;

    case 'dashboard':
        // Proteção simples: verifica se está logado
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: /various_system/front/login');
            exit;
        }
        require $viewPath . 'front/dashboard.php';
        break;

    case 'logout':
        session_destroy();
        header('Location: /various_system/front/login');
        exit;
        break;

    default:
        // Qualquer outra rota vai para login
        require $viewPath . 'login.html';
        break;
}
?>