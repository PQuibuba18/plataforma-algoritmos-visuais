<?php
// controllers/DashboardController.php

require_once __DIR__ . '/../models/AlgorithmModel.php';
require_once __DIR__ . '/../middlewares/auth.php';

class DashboardController {
    private AlgorithmModel $algModel;

    public function __construct() {
        $this->algModel = new AlgorithmModel();
    }

    public function index(): void {
        requireAuth();
        $userId  = (int)$_SESSION['user_id'];
        $page    = max(1, (int)($_GET['p'] ?? 1));
        $search  = trim($_GET['q'] ?? '');

        $algorithms = $this->algModel->getByUser($userId, $page, $search);
        $total      = $this->algModel->countByUser($userId, $search);
        $totalPages = (int)ceil($total / ITEMS_PER_PAGE);

        require __DIR__ . '/../views/dashboard/index.php';
    }

    public function create(): void {
        requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $csrf = $_POST['csrf_token'] ?? '';
            if (!verifyCSRF($csrf)) jsonResponse(['error' => 'CSRF inválido'], 403);

            $name = trim($_POST['name'] ?? '');
            $desc = trim($_POST['description'] ?? '');
            if (!$name) {
                $_SESSION['error'] = 'Nome obrigatório.';
                redirect('/index.php?page=dashboard');
            }

            $id = $this->algModel->create((int)$_SESSION['user_id'], $name, $desc);
            redirect('/index.php?page=editor&id=' . $id);
        }
        require __DIR__ . '/../views/dashboard/create.php';
    }

    public function delete(): void {
        requireAuth();
        $csrf = $_POST['csrf_token'] ?? '';
        if (!verifyCSRF($csrf)) jsonResponse(['error' => 'CSRF inválido'], 403);

        $id  = (int)($_POST['id'] ?? 0);
        $alg = $this->algModel->findById($id);
        if (!$alg || $alg['user_id'] != $_SESSION['user_id']) {
            jsonResponse(['error' => 'Não autorizado'], 403);
        }
        $this->algModel->delete($id);
        redirect('/index.php?page=dashboard');
    }
}
