<?php

if (empty($_SESSION['logged_admin'])) {
    $loginPath = (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/handle/') !== false)
        ? '../view/login.php'
        : 'login.php';
    header('location:' . $loginPath);
    exit();
}