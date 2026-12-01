<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/AuthController.php';

$auth = new AuthController();
$auth->logout();

header('Location: ' . BASE_URL . 'views/auth/login.php');
exit();
