<?php
declare(strict_types=1);

// Garante que a sessão está ativa
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict'
    ]);
}

// Se não há usuário na sessão, redireciona para a página de login
if (empty($_SESSION['usuario'])) {
    header('Location: /barberpro/login.php');
    exit;
}
