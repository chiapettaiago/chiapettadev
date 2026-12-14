<?php
if (!defined('MOBILE_UI') || !MOBILE_UI) { http_response_code(404); return; }
require_once __DIR__.'/../../admin/modules/Auth.php';
$mobileUser = Auth::getCurrentUser();
$inStudio = $mobileArea === 'studio';
$mobilePath = rtrim(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),'/') ?: '/';
$mobileTabs = $inStudio ? [
    ['/admin/painel','Painel','grid'], ['/admin/posts','Posts','book'], ['/admin/posts?new=1','Criar','plus'], ['/admin/midia','Mídia','image']
] : [
    ['/','Início','home'], ['/blog/','Blog','book'], ['/#projetos','Projetos','code'], ['/links','Contato','chat']
];
$symbols = [
    'home'=>'M3 10 12 3l9 7v11h-6v-7H9v7H3Z',
    'book'=>'M12 6C9 4 5 4 2 5v14c3-1 7-1 10 1 3-2 7-2 10-1V5c-3-1-7-1-10 1v14',
    'grid'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    'plus'=>'M12 4v16M4 12h16','code'=>'m7 7-5 5 5 5m10-10 5 5-5 5M14 4l-4 16',
    'chat'=>'M21 11a9 9 0 0 1-13 8l-6 2 2-6a9 9 0 1 1 17-4M8 10h8M8 14h5',
    'image'=>'M3 3h18v18H3zM3 17l6-6 5 5 3-3 4 4M15 8h1',
    'more'=>'M4 6h16M4 12h16M4 18h16','search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0m-2 5 6 6',
    'user'=>'M16 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 7 0 0 1 16 0'
];
$draw = static fn($key) => '<svg aria-hidden="true" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"><path d="'.$symbols[$key].'"/></svg>';
?>
<header class="m-top">
    <a class="m-brand" href="<?= $inStudio?'/admin/painel':'/' ?>"><?= $draw('code') ?><?= $inStudio?'Estúdio':htmlspecialchars($siteTitle ?? 'ChiapettaDev') ?></a>
    <a class="m-icon" href="<?= $inStudio?'/':'/blog/#buscar' ?>" aria-label="<?= $inStudio?'Ver site':'Buscar artigos' ?>"><?= $draw($inStudio?'home':'search') ?></a>
    <button type="button" class="m-icon" data-sheet="m-account" aria-label="Conta e preferências" aria-haspopup="dialog"><?= $draw('user') ?></button>
</header>
<nav class="m-dock" aria-label="Navegação principal">
<?php foreach($mobileTabs as [$url,$label,$symbol]):
    $selected = match($url) {
        '/blog/' => str_starts_with($mobilePath,'/blog'),
        '/admin/posts' => $mobilePath==='/admin/posts' && !isset($_GET['new']),
        '/admin/posts?new=1' => $mobilePath==='/admin/posts' && ($_GET['new']??'')==='1',
        default => $mobilePath===$url
    }; ?>
    <a href="<?= $url ?>" <?= $selected?'aria-current="page"':'' ?>><?= $draw($symbol) ?><span><?= $label ?></span></a>
<?php endforeach; ?>
    <button type="button" data-sheet="m-menu" aria-haspopup="dialog"><?= $draw('more') ?><span>Mais</span></button>
</nav>
<dialog class="m-sheet" id="m-menu" aria-labelledby="m-menu-title">
    <div class="m-sheet-bar"><strong id="m-menu-title"><?= $inStudio?'Ferramentas':'Explorar' ?></strong><button aria-label="Fechar" data-close>×</button></div>
    <?php if ($inStudio): ?>
        <?php foreach ($adminMenu as $entry):
            if (!Auth::hasPermission('admin') && in_array($entry['href'],['/admin/usuarios','/admin/configuracoes','/admin/acessos','/admin/backups'],true)) continue; ?>
            <?php if (!empty($entry['children'])): ?>
                <details name="studio-links" <?= cms_menu_group_active($currentPath,$currentQuery,$entry)?'open':'' ?>>
                    <summary><?= htmlspecialchars($entry['label']) ?></summary>
                    <?php foreach ($entry['children'] as $option): ?>
                        <a href="<?= htmlspecialchars($option['href']) ?>"><?= htmlspecialchars($option['label']) ?></a>
                    <?php endforeach; ?>
                </details>
            <?php else: ?><a href="<?= htmlspecialchars($entry['href']) ?>"><?= htmlspecialchars($entry['label']) ?></a><?php endif; ?>
        <?php endforeach; ?>
        <?php if (!Auth::hasPermission('admin')): ?><a href="/admin/sobre">Sobre o sistema</a><?php endif; ?>
    <?php else: ?>
        <?php foreach($navbarItems ?? [] as $link):
            $dest = header_nav_href($link['primary_url'] ?? '');
            if (!preg_match('~^(?:/(?!/)|#|https?://)~i',$dest) || in_array($dest,['/blog/','/servicos/','/#projetos','#projetos'],true)) continue; ?>
            <a href="<?= htmlspecialchars($dest) ?>"><?= htmlspecialchars($link['title']) ?></a>
        <?php endforeach; ?>
        <a href="/sobre/">Sobre o autor</a><a href="/servicos/">Serviços</a><a href="/#orcamento">Pedir orçamento</a>
        <a href="/slides/">Apresentações</a><a href="/php/">PHP Quest</a><a href="/csharp/">C# Odyssey</a>
        <a href="/blog/feed.xml">Feed RSS</a><a href="/privacidade/">Privacidade</a><a href="/termos/">Termos</a>
    <?php endif; ?>
    <button data-sheet="m-account">Conta e preferências</button>
</dialog>
<dialog id="m-account" class="m-sheet" aria-labelledby="m-account-title">
    <div class="m-sheet-bar"><strong id="m-account-title"><?= htmlspecialchars($mobileUser['full_name'] ?? 'Minha conta') ?></strong><button aria-label="Fechar" data-close>×</button></div>
    <?php if ($mobileUser): ?>
        <?php if(Auth::hasPermission('author')): ?><a href="/admin/painel">Painel editorial</a><?php endif; ?>
        <?php if(Auth::hasPermission('admin')): ?><a href="/admin/configuracoes">Configurações e senha</a><?php endif; ?>
        <a href="<?= $inStudio?'/admin/sair':'/sair' ?>">Sair da conta</a>
    <?php else: ?>
        <a href="/entrar?redirect=<?= rawurlencode($mobilePath) ?>">Entrar</a><a href="/entrar?action=register">Criar conta de leitor</a><a href="/admin/entrar">Acesso da equipe</a>
    <?php endif; ?>
    <button id="m-install">Instalar aplicativo</button>
    <p id="m-install-help" hidden>Use o menu do navegador e escolha “Instalar aplicativo” ou “Adicionar à tela de início”. No iPhone ou iPad, abra o menu Compartilhar no Safari.</p>
    <button data-view-choice="desktop">Usar versão desktop</button>
    <button data-view-choice="auto">Detectar dispositivo automaticamente</button>
</dialog>
<div class="m-live" role="status" aria-live="polite"></div>
<div class="m-loading" hidden></div>
