<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Algoritmo - <?= APP_NAME ?></title>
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
        <a href="<?= APP_URL ?>/index.php?page=dashboard" class="nav-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Dashboard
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
        <h2>Novo Algoritmo</h2>
    </div>

    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= e($_SESSION['error']) ?><?php unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST" action="<?= APP_URL ?>/index.php?page=dashboard&action=create">
            <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
            <div class="form-group">
                <label>Nome do Algoritmo *</label>
                <input type="text" name="name" placeholder="Ex: Fatorial, Fibonacci, Ordenação..." required autofocus>
            </div>
            <div class="form-group">
                <label>Descrição (opcional)</label>
                <textarea name="description" rows="3" placeholder="Descreva o que este algoritmo faz..."></textarea>
            </div>
            <div class="form-actions">
                <a href="<?= APP_URL ?>/index.php?page=dashboard" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Criar e Abrir Editor</button>
            </div>
        </form>
    </div>
</main>

</body>
</html>
