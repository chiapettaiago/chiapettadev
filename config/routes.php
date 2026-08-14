<?php

/**
 * Rotas personalizadas do site.
 *
 * Formato:
 * '/caminho' => [
 *     'controller' => __DIR__ . '/../pages/arquivo.php',
 *     'methods' => ['GET']
 * ]
 *
 * Também é possível redirecionar:
 * '/caminho-antigo' => [
 *     'redirect' => '/caminho-novo',
 *     'status' => 301
 * ]
 */
return [
    '/politica-de-privacidade' => [
        'redirect' => '/privacidade/',
        'status' => 301
    ],
    '/links' => ['controller' => __DIR__ . '/../pages/links.php', 'methods' => ['GET']],
    '/auth/appwrite' => ['controller' => __DIR__ . '/../pages/appwrite-auth.php', 'methods' => ['GET', 'POST']],
    '/admin/posts' => ['controller' => __DIR__ . '/../admin/pages/posts.php', 'methods' => ['GET', 'POST']],
    '/admin/categorias' => ['controller' => __DIR__ . '/../admin/pages/categories.php', 'methods' => ['GET', 'POST']],
    '/admin/midia' => ['controller' => __DIR__ . '/../admin/pages/images.php', 'methods' => ['GET', 'POST']],
    '/admin/paginas' => ['controller' => __DIR__ . '/../admin/pages/pages.php', 'methods' => ['GET', 'POST']],
    '/admin/slides' => ['controller' => __DIR__ . '/../admin/pages/slides.php', 'methods' => ['GET', 'POST']],
    '/admin/aparencia' => ['controller' => __DIR__ . '/../admin/pages/site-items.php', 'methods' => ['GET', 'POST']],
    '/admin/usuarios' => ['controller' => __DIR__ . '/../admin/pages/users.php', 'methods' => ['GET', 'POST']],
    '/admin/acessos' => ['controller' => __DIR__ . '/../admin/pages/accesses.php', 'methods' => ['GET']],
    '/admin/backups' => ['controller' => __DIR__ . '/../admin/pages/backups.php', 'methods' => ['GET', 'POST']],
    '/admin/sobre' => ['controller' => __DIR__ . '/../admin/pages/about.php', 'methods' => ['GET', 'POST']],
    '/admin/configuracoes' => ['controller' => __DIR__ . '/../admin/pages/settings.php', 'methods' => ['GET', 'POST']],
];
