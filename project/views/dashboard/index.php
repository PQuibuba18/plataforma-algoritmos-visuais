<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
</head>
<body class="app-page">

<aside class="sidebar">
    <div class="sidebar-logo">
        <svg viewBox="0 0 40 40" width="32" height="32">
            <path d="M10 20 L20 10 L30 20 L20 30 Z" fill="#6366f1"/>
            <circle cx="20" cy="10" r="3" fill="#a78bfa"/>
            <circle cx="30" cy="20" r="3" fill="#a78bfa"/>
            <circle cx="20" cy="30" r="3" fill="#a78bfa"/>
            <circle cx="10" cy="20" r="3" fill="#a78bfa"/>
        </svg>
        <span>AlgoVisual</span>
    </div>
    <nav class="sidebar-nav">
        <a href="<?= APP_URL ?>/index.php?page=dashboard" class="nav-item active">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Dashboard
        </a>
        <a href="<?= APP_URL ?>/index.php?page=dashboard&action=create" class="nav-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
            Novo Algoritmo
        </a>
    </nav>
    <div class="sidebar-user">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
        <span><?= e($_SESSION['user_name']) ?></span>
        <a href="<?= APP_URL ?>/index.php?page=logout" class="logout-btn" title="Sair">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        </a>
    </div>
</aside>

<main class="main-content">
    <div class="page-header">
        <h2>Meus Algoritmos</h2>
        <a href="<?= APP_URL ?>/index.php?page=dashboard&action=create" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Novo Algoritmo
        </a>
    </div>

    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= e($_SESSION['error']) ?><?php unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= e($_SESSION['success']) ?><?php unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <!-- Search -->
    <form method="GET" action="<?= APP_URL ?>/index.php" class="search-form">
        <input type="hidden" name="page" value="dashboard">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Buscar algoritmos..." class="search-input">
        <button type="submit" class="btn btn-secondary">Buscar</button>
    </form>

    <!-- Algorithms Grid -->
    <?php if (empty($algorithms)): ?>
        <div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="64" height="64" opacity="0.3">
                <path d="M9 3H5a2 2 0 0 0-2 2v4m6-6h10a2 2 0 0 1 2 2v4M9 3v18m0 0h10a2 2 0 0 0 2-2V9M9 21H5a2 2 0 0 1-2-2V9m0 0h18"/>
            </svg>
            <p>Nenhum algoritmo encontrado.</p>
            <a href="<?= APP_URL ?>/index.php?page=dashboard&action=create" class="btn btn-primary">Criar Primeiro Algoritmo</a>
        </div>
    <?php else: ?>
        <div class="algorithms-grid">
            <?php foreach ($algorithms as $alg): ?>
                <div class="algorithm-card">
                    <div class="card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="28" height="28">
                            <rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>
                        </svg>
                    </div>
                    <div class="card-body">
                        <h3><?= e($alg['name']) ?></h3>
                        <p><?= $alg['description'] ? e($alg['description']) : '<em>Sem descrição</em>' ?></p>
                        <small class="card-date">Atualizado: <?= date('d/m/Y H:i', strtotime($alg['updated_at'])) ?></small>
                    </div>
                    <div class="card-actions">
                        <a href="<?= APP_URL ?>/index.php?page=editor&id=<?= $alg['id'] ?>" class="btn btn-sm btn-primary">Abrir Editor</a>
                        <form method="POST" action="<?= APP_URL ?>/index.php?page=dashboard&action=delete" onsubmit="return confirm('Excluir este algoritmo?')">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                            <input type="hidden" name="id" value="<?= $alg['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Excluir</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=dashboard&p=<?= $i ?>&q=<?= urlencode($search) ?>"
                       class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

</body>
</html>
