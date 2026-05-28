<?php
session_start();
require_once __DIR__ . '/config.php';

function ensure_login()
{
    if (!isset($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

function is_admin()
{
    return isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
}

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function sanitize($value)
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function redirect_with_message($location, $message = '', $type = 'success')
{
    if ($message !== '') {
        $_SESSION['flash'] = ['text' => $message, 'type' => $type];
    }
    header('Location: ' . $location);
    exit;
}

function flash_message()
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
