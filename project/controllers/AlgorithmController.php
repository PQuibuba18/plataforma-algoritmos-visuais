<?php
// controllers/AlgorithmController.php - Controlador para operações AJAX

require_once __DIR__ . '/../models/AlgorithmModel.php';
require_once __DIR__ . '/../middlewares/auth.php';
require_once __DIR__ . '/../services/Interpreter.php';

class AlgorithmController {
    private AlgorithmModel $algModel;

    public function __construct() {
        $this->algModel = new AlgorithmModel();
    }

    public function editor(): void {
        requireAuth();
        $id  = (int)($_GET['id'] ?? 0);
        $alg = $this->algModel->findById($id);
        if (!$alg || $alg['user_id'] != $_SESSION['user_id']) {
            redirect('/index.php?page=dashboard');
        }
        $nodes       = $this->algModel->getNodes($id);
        $connections = $this->algModel->getConnections($id);
        $versions    = $this->algModel->getVersions($id);
        require __DIR__ . '/../views/editor/index.php';
    }

    public function save(): void {
        requireAuth();
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || !verifyCSRF($data['csrf_token'] ?? '')) {
            jsonResponse(['error' => 'CSRF inválido'], 403);
        }

        $id  = (int)($data['id'] ?? 0);
        $alg = $this->algModel->findById($id);
        if (!$alg || $alg['user_id'] != $_SESSION['user_id']) {
            jsonResponse(['error' => 'Não autorizado'], 403);
        }

        $name  = trim($data['name'] ?? $alg['name']);
        $desc  = trim($data['description'] ?? $alg['description']);
        $nodes = $data['nodes'] ?? [];
        $conns = $data['connections'] ?? [];

        $this->algModel->update($id, $name, $desc);
        $this->algModel->saveNodes($id, $nodes);
        $this->algModel->saveConnections($id, $conns);

        // Salvar versão
        $snapshot = json_encode(['nodes' => $nodes, 'connections' => $conns, 'name' => $name, 'description' => $desc]);
        $this->algModel->saveVersion($id, $snapshot);

        jsonResponse(['success' => true, 'message' => 'Algoritmo salvo!']);
    }

    public function execute(): void {
        requireAuth();
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || !verifyCSRF($data['csrf_token'] ?? '')) {
            jsonResponse(['error' => 'CSRF inválido'], 403);
        }

        $id  = (int)($data['id'] ?? 0);
        $alg = $this->algModel->findById($id);
        if (!$alg || $alg['user_id'] != $_SESSION['user_id']) {
            jsonResponse(['error' => 'Não autorizado'], 403);
        }

        $nodes       = $this->algModel->getNodes($id);
        $connections = $this->algModel->getConnections($id);
        $inputValues = $data['inputs'] ?? [];

        $interpreter = new Interpreter($nodes, $connections);

        $errors = $interpreter->validate();
        if (!empty($errors)) {
            jsonResponse(['success' => false, 'errors' => $errors]);
        }

        $result = $interpreter->execute($inputValues);
        jsonResponse($result);
    }

    public function export(): void {
        requireAuth();
        $id     = (int)($_GET['id'] ?? 0);
        $format = $_GET['format'] ?? 'json';
        $alg    = $this->algModel->findById($id);

        if (!$alg || $alg['user_id'] != $_SESSION['user_id']) {
            jsonResponse(['error' => 'Não autorizado'], 403);
        }

        $nodes       = $this->algModel->getNodes($id);
        $connections = $this->algModel->getConnections($id);
        $interpreter = new Interpreter($nodes, $connections);

        switch ($format) {
            case 'json':
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="' . e($alg['name']) . '.json"');
                echo json_encode(['name' => $alg['name'], 'description' => $alg['description'], 'nodes' => $nodes, 'connections' => $connections], JSON_PRETTY_PRINT);
                break;
            case 'pseudo':
                header('Content-Type: text/plain');
                header('Content-Disposition: attachment; filename="' . e($alg['name']) . '.txt"');
                echo $interpreter->toPseudoCode();
                break;
            case 'php':
                header('Content-Type: text/plain');
                header('Content-Disposition: attachment; filename="' . e($alg['name']) . '.php"');
                echo $interpreter->toPHP();
                break;
            case 'js':
                header('Content-Type: text/plain');
                header('Content-Disposition: attachment; filename="' . e($alg['name']) . '.js"');
                echo $interpreter->toJS();
                break;
            default:
                jsonResponse(['error' => 'Formato inválido'], 400);
        }
        exit;
    }

    public function import(): void {
        requireAuth();
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || !verifyCSRF($data['csrf_token'] ?? '')) {
            jsonResponse(['error' => 'CSRF inválido'], 403);
        }

        $json = $data['json'] ?? null;
        if (!$json || !isset($json['nodes']) || !isset($json['connections'])) {
            jsonResponse(['error' => 'JSON inválido'], 400);
        }

        $name = trim($json['name'] ?? 'Algoritmo Importado');
        $desc = trim($json['description'] ?? '');
        $id   = $this->algModel->create((int)$_SESSION['user_id'], $name, $desc);
        $this->algModel->saveNodes($id, $json['nodes']);
        $this->algModel->saveConnections($id, $json['connections']);

        jsonResponse(['success' => true, 'id' => $id]);
    }

    public function restoreVersion(): void {
        requireAuth();
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || !verifyCSRF($data['csrf_token'] ?? '')) {
            jsonResponse(['error' => 'CSRF inválido'], 403);
        }

        $algId  = (int)($data['algorithm_id'] ?? 0);
        $verId  = (int)($data['version_id'] ?? 0);
        $alg    = $this->algModel->findById($algId);

        if (!$alg || $alg['user_id'] != $_SESSION['user_id']) {
            jsonResponse(['error' => 'Não autorizado'], 403);
        }

        $version = $this->algModel->getVersion($verId);
        if (!$version || $version['algorithm_id'] != $algId) {
            jsonResponse(['error' => 'Versão inválida'], 404);
        }

        $snapshot = json_decode($version['snapshot_json'], true);
        $this->algModel->saveNodes($algId, $snapshot['nodes'] ?? []);
        $this->algModel->saveConnections($algId, $snapshot['connections'] ?? []);

        jsonResponse(['success' => true, 'snapshot' => $snapshot]);
    }

    public function validate(): void {
        requireAuth();
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) jsonResponse(['error' => 'Dados inválidos'], 400);

        $nodes = $data['nodes'] ?? [];
        $conns = $data['connections'] ?? [];

        // Build temp arrays
        $tempNodes = array_map(function($n) {
            return array_merge($n, ['config_json' => json_encode($n['config'] ?? [])]);
        }, $nodes);

        $tempConns = array_map(function($c) {
            return ['from_node_id' => $c['from'], 'to_node_id' => $c['to'], 'condition_label' => $c['label'] ?? null];
        }, $conns);

        $interpreter = new Interpreter($tempNodes, $tempConns);
        $errors = $interpreter->validate();

        jsonResponse(['valid' => empty($errors), 'errors' => $errors]);
    }
}
