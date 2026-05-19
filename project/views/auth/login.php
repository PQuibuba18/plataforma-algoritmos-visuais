<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
</head>
<body class="auth-page">
<div class="auth-container">
    <div class="auth-card">
        <div class="auth-logo">
            <svg viewBox="0 0 40 40" width="48" height="48">
                <circle cx="20" cy="20" r="18" fill="#6366f1" opacity="0.2"/>
                <path d="M10 20 L20 10 L30 20 L20 30 Z" fill="#6366f1"/>
                <circle cx="20" cy="10" r="4" fill="#a78bfa"/>
                <circle cx="30" cy="20" r="4" fill="#a78bfa"/>
                <circle cx="20" cy="30" r="4" fill="#a78bfa"/>
                <circle cx="10" cy="20" r="4" fill="#a78bfa"/>
            </svg>
            <h1><?= APP_NAME ?></h1>
        </div>

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert alert-error"><?= e($_SESSION['error']) ?><?php unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= e($_SESSION['success']) ?><?php unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= APP_URL ?>/index.php?page=login" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="seu@email.com" required autofocus>
            </div>
            <div class="form-group">
                <label>Senha</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Entrar</button>
        </form>

        <p class="auth-link">Não tem conta? <a href="<?= APP_URL ?>/index.php?page=register">Cadastre-se</a></p>
    </div>
</div>
</body>
</html>
