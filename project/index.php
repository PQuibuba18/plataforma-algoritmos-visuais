<?php
// index.php - Roteador principal

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

$page   = $_GET['page'] ?? 'login';
$action = $_GET['action'] ?? 'index';

// Roteamento principal
switch ($page) {
    case 'login':
        require_once __DIR__ . '/controllers/AuthController.php';
        $ctrl = new AuthController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') $ctrl->login();
        else $ctrl->showLogin();
        break;

    case 'register':
        require_once __DIR__ . '/controllers/AuthController.php';
        $ctrl = new AuthController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') $ctrl->register();
        else $ctrl->showRegister();
        break;

    case 'logout':
        require_once __DIR__ . '/controllers/AuthController.php';
        (new AuthController())->logout();
        break;

    case 'dashboard':
        require_once __DIR__ . '/controllers/DashboardController.php';
        $ctrl = new DashboardController();
        if ($action === 'create')      $ctrl->create();
        elseif ($action === 'delete')  $ctrl->delete();
        else                           $ctrl->index();
        break;

    case 'editor':
        require_once __DIR__ . '/controllers/AlgorithmController.php';
        (new AlgorithmController())->editor();
        break;

    // API endpoints (AJAX)
    case 'api':
        require_once __DIR__ . '/controllers/AlgorithmController.php';
        $ctrl = new AlgorithmController();
        switch ($action) {
            case 'save':            $ctrl->save();           break;
            case 'execute':         $ctrl->execute();        break;
            case 'export':          $ctrl->export();         break;
            case 'import':          $ctrl->import();         break;
            case 'restore_version': $ctrl->restoreVersion(); break;
            case 'validate':        $ctrl->validate();       break;
            default: jsonResponse(['error' => 'Ação inválida'], 404);
        }
        break;

    default:
        redirect('/index.php?page=login');
}
