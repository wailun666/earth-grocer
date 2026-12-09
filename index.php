<?php
include __DIR__ . '/routes.php';

// frontend portal index.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_PATH', __DIR__);

spl_autoload_register(function ($class) {
    $paths = [
        BASE_PATH . '/app/controllers/' . $class . '.php',
        BASE_PATH . '/app/models/' . $class . '.php',
    ];

    foreach ($paths as $file) {
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

$portal = 'frontend';
$controllerName = $_GET['controller'] ?? 'home';
$action         = $_GET['action'] ?? 'home';

$controllerClass = ucfirst($controllerName) . 'Controller';

try {
    if (!class_exists($controllerClass)) {
        showError404();
        exit;
    }

    $controller = new $controllerClass();

    if (isset($routes[$controllerName][$portal])) {

        $rule = $routes[$controllerName][$portal];

        if (in_array($action, $rule['actions'])) {

            if ($rule['role'] === 'member') {
                requireMemberLogin();
            }

            if ($rule['role'] === 'admin') {
                showError404();
            }

            $controller->handleRequest();
        } else {
            showError404();
        }
    } else {
        showError404();
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo "<h1>500 Internal Server Error</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
    exit;
}

function requireMemberLogin()
{
    if (!isset($_SESSION['member_id'])) {
        header('Location: index.php?controller=auth&action=login');
        exit();
    }
}

function showError404()
{
    include __DIR__ . '/app/views/404.php';
}
?>
