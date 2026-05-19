<?php
/**
 * Authentication Middleware
 */

function requireAuth(): void {
    if (empty($_SESSION['user_id'])) {
        if (isAjax()) {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        redirect('/index.php?page=login');
    }
}

function requireGuest(): void {
    if (!empty($_SESSION['user_id'])) {
        redirect('/index.php?page=dashboard');
    }
}

function getCurrentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
    ];
}
