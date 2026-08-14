<?php
require_once __DIR__ . '/../admin/modules/Page.php';

$managedPage = Page::getBySlug($managedPageSlug ?? '');
if (!$managedPage || ($managedPage['status'] ?? '') !== 'published') {
    http_response_code(404);
    readfile(__DIR__ . '/../404.html');
    exit;
}

$siteBaseUrl = (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'chiapettadev.tech');
$pageTitle = $managedPage['title'] . ' | ChiapettaDev';
$plainContent = trim((string) preg_replace('/\s+/', ' ', strip_tags($managedPage['content'])));
$metaDescription = function_exists('mb_substr') ? mb_substr($plainContent, 0, 160) : substr($plainContent, 0, 160);
$metaCanonical = $siteBaseUrl . Page::publicUrl($managedPage['slug']);
$metaUrl = $metaCanonical;
$metaOgTitle = $pageTitle;
if (!empty($managedPage['featured_image'])) {
    $metaImage = str_starts_with($managedPage['featured_image'], 'http')
        ? $managedPage['featured_image']
        : $siteBaseUrl . $managedPage['featured_image'];
}

include __DIR__ . '/header.php';
echo $managedPage['content'];
include __DIR__ . '/footer.php';
