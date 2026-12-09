<?php
include __DIR__ . '/../routes.php';

// CMS admin portal index.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_PATH', dirname(__DIR__));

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

$portal = 'backend';
$controllerName = $_GET['controller'] ?? 'dashboard';
$action         = $_GET['action'] ?? 'index';

$controllerClass = ucfirst($controllerName) . 'Controller';

try {
    if (!class_exists($controllerClass)) {
        showError404();
    }

    $controller = new $controllerClass();

    if (isset($routes[$controllerName][$portal])) {

        $rule = $routes[$controllerName][$portal];

        if (in_array($action, $rule['actions'])) {

            if ($rule['role'] === 'admin') {
                requireAdminLogin();
            }
            if ($rule['role'] === 'member') {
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

function requireAdminLogin()
{
    if (!isset($_SESSION['admin'])) {
        header('Location: index.php?controller=auth&action=cms_login');
        exit();
    }
}

function showError404()
{
    http_response_code(404);
    echo "<h1>404 Not Found</h1>";
    echo "<p>The requested page was not found.</p>";
    exit;
}
