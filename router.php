<?php

$routes = require __DIR__ . '/config/routes.php';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);
$path = '/' . ltrim(preg_replace('#/+#', '/', $path), '/');
if ($path !== '/') {
    $path = rtrim($path, '/');
}

$entryPoints = [
    '/entrar' => 'login.php',
    '/sair' => 'logout.php',
    '/sitemap.xml' => 'sitemap.php',
    '/blog/feed.xml' => 'blog/feed.php',
    '/api/course-progress' => 'functions/course-progress.php',
    '/api/clima' => 'functions/api-clima.php',
    '/admin/entrar' => 'admin/login.php',
    '/admin/sair' => 'admin/logout.php',
    '/admin/painel' => 'admin/dashboard.php',
];
if (isset($entryPoints[$path])) {
    require __DIR__ . '/' . $entryPoints[$path];
    return;
}

$route = $routes[$path] ?? null;
if (!$route) {
    if (preg_match("#^\/blog\/([a-z0-9-]+)$#", $path, $matches)) {
        $blogPostSlug = $matches[1];
        require __DIR__ . '/templates/blog-post.php';
        exit;
    }

    $dynamicSlug = trim($path, '/');
    if ($dynamicSlug !== '' && !str_contains($dynamicSlug, '/')) {
        require_once __DIR__ . '/admin/modules/Page.php';
        $dynamicPage = Page::getBySlug($dynamicSlug);
        if ($dynamicPage && ($dynamicPage['status'] ?? '') === 'published') {
            $managedPageSlug = $dynamicSlug;
            require __DIR__ . '/templates/managed-page.php';
            exit;
        }
    }

    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    readfile(__DIR__ . '/404.html');
    exit;
}

if (!empty($route['redirect'])) {
    $status = in_array((int) ($route['status'] ?? 302), [301, 302, 307, 308], true)
        ? (int) $route['status']
        : 302;
    header('Location: ' . $route['redirect'], true, $status);
    exit;
}

$allowedMethods = array_map('strtoupper', $route['methods'] ?? ['GET']);
$requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (!in_array($requestMethod, $allowedMethods, true)) {
    http_response_code(405);
    header('Allow: ' . implode(', ', $allowedMethods));
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Método não permitido';
    exit;
}

$controller = $route['controller'] ?? '';
$allowedControllerRoots = array_filter([
    realpath(__DIR__ . '/pages'),
    realpath(__DIR__ . '/admin/pages'),
]);
$controllerPath = $controller !== '' ? realpath($controller) : false;
$controllerAllowed = false;

if ($controllerPath && is_file($controllerPath)) {
    foreach ($allowedControllerRoots as $allowedRoot) {
        if (str_starts_with($controllerPath, $allowedRoot . DIRECTORY_SEPARATOR)) {
            $controllerAllowed = true;
            break;
        }
    }
}

if (!$controllerAllowed) {
    error_log('Rota inválida ou controlador ausente: ' . $path);
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'A rota está temporariamente indisponível';
    exit;
}

require $controllerPath;
