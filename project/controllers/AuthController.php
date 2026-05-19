<?php
// controllers/AuthController.php

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../middlewares/auth.php';

class AuthController {
    private UserModel $userModel;

    public function __construct() {
        $this->userModel = new UserModel();
    }

    public function showLogin(): void {
        requireGuest();
        require __DIR__ . '/../views/auth/login.php';
    }

    public function showRegister(): void {
        requireGuest();
        require __DIR__ . '/../views/auth/register.php';
    }

    public function login(): void {
        requireGuest();
        $csrf  = $_POST['csrf_token'] ?? '';
        if (!verifyCSRF($csrf)) {
            $_SESSION['error'] = 'Token de segurança inválido.';
            redirect('/index.php?page=login');
        }

        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $_SESSION['error'] = 'Preencha todos os campos.';
            redirect('/index.php?page=login');
        }

        $user = $this->userModel->findByEmail($email);
        if (!$user || !password_verify($password, $user['password'])) {
            $_SESSION['error'] = 'Email ou senha inválidos.';
            redirect('/index.php?page=login');
        }

        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        redirect('/index.php?page=dashboard');
    }

    public function register(): void {
        requireGuest();
        $csrf = $_POST['csrf_token'] ?? '';
        if (!verifyCSRF($csrf)) {
            $_SESSION['error'] = 'Token de segurança inválido.';
            redirect('/index.php?page=register');
        }

        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        $errors = [];
        if (strlen($name) < 2)        $errors[] = 'Nome deve ter ao menos 2 caracteres.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido.';
        if (strlen($password) < 6)    $errors[] = 'Senha deve ter ao menos 6 caracteres.';
        if ($password !== $confirm)   $errors[] = 'Senhas não conferem.';

        if (!empty($errors)) {
            $_SESSION['error'] = implode(' ', $errors);
            redirect('/index.php?page=register');
        }

        if ($this->userModel->emailExists($email)) {
            $_SESSION['error'] = 'Email já cadastrado.';
            redirect('/index.php?page=register');
        }

        $this->userModel->create($name, $email, $password);
        $_SESSION['success'] = 'Conta criada! Faça login.';
        redirect('/index.php?page=login');
    }

    public function logout(): void {
        session_destroy();
        redirect('/index.php?page=login');
    }
}
