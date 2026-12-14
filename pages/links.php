<?php
require_once __DIR__.'/../admin/modules/Auth.php';
require_once __DIR__ . '/../admin/modules/Post.php';
require_once __DIR__ . '/../admin/modules/SiteItem.php';

$latestPost = null;
try {
    $latestPosts = Post::getList([
        'status' => 'published',
        'limit' => 1
    ]);
    $latestPost = $latestPosts[0] ?? null;
} catch (Throwable $exception) {
    error_log('Links: não foi possível carregar o post mais recente: ' . $exception->getMessage());
}

$siteBaseUrl = (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'chiapettadev.me');
$pageUrl = $siteBaseUrl . '/links';
$profileImage = $siteBaseUrl . '/images/profile.jpg';
$links = [
    ['label' => 'Conheça meus serviços', 'description' => 'Sites, sistemas, integrações e automações', 'url' => '/servicos/', 'badge' => 'Serviços'],
    ['label' => 'Solicite um orçamento', 'description' => 'Conte sua ideia e vamos conversar pelo WhatsApp', 'url' => 'https://wa.me/5521972940130?text=' . rawurlencode('Olá, Iago! Conheci seu trabalho pela página de links e gostaria de solicitar um orçamento.'), 'badge' => 'WhatsApp'],
    ['label' => 'Instagram', 'description' => 'Conteúdo, projetos e bastidores', 'url' => 'https://www.instagram.com/chiapettaiago', 'badge' => 'Instagram'],
    ['label' => 'LinkedIn', 'description' => 'Experiência profissional e conexões', 'url' => 'https://www.linkedin.com/in/chiapettaiago', 'badge' => 'LinkedIn'],
    ['label' => 'GitHub', 'description' => 'Código, estudos e projetos publicados', 'url' => 'https://github.com/chiapettaiago', 'badge' => 'GitHub'],
    ['label' => 'Leia o blog', 'description' => 'Artigos sobre desenvolvimento, Python e Linux', 'url' => '/blog/', 'badge' => 'Blog'],
    ['label' => 'Envie um e-mail', 'description' => 'iago.chiapetta@chiapettadev.me', 'url' => 'mailto:iago.chiapetta@chiapettadev.me', 'badge' => 'E-mail'],
];
$managedLinks = SiteItem::getPublishedBySection('link');
if ($managedLinks) {
    $links = array_map(static function ($item) {
        return [
            'label' => $item['title'],
            'description' => $item['description'] ?? '',
            'url' => $item['primary_url'] ?? '#',
            'badge' => $item['primary_label'] ?: $item['title']
        ];
    }, $managedLinks);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-9305720517203277"
        crossorigin="anonymous"></script>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-2MY42MNGZ0"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag("js", new Date());
        gtag("config", "G-2MY42MNGZ0");
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Links de Iago Chiapetta | Desenvolvedor Full Stack</title>
    <meta name="description" content="Redes sociais, contato, serviços, projetos e artigos de Iago Filgueiras Chiapetta, desenvolvedor Full Stack.">
    <meta name="robots" content="index,follow,max-image-preview:large,max-snippet:-1">
    <link rel="canonical" href="<?= htmlspecialchars($pageUrl) ?>">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:type" content="profile">
    <meta property="og:title" content="Iago Chiapetta | Links e redes sociais">
    <meta property="og:description" content="Desenvolvimento web, sistemas, integrações e automações. Encontre meus canais e fale comigo.">
    <meta property="og:url" content="<?= htmlspecialchars($pageUrl) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($profileImage) ?>">
    <meta name="twitter:card" content="summary">
    <meta name="theme-color" content="#111513">
    <link rel="icon" href="/images/favicon-apple.jpg" type="image/jpeg">
    <link rel="preload" href="/images/profile.jpg" as="image">
    <script type="application/ld+json"><?= json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => 'Iago Filgueiras Chiapetta',
        'url' => $siteBaseUrl . '/',
        'image' => $profileImage,
        'jobTitle' => 'Desenvolvedor Full Stack',
        'sameAs' => [
            'https://www.instagram.com/chiapettaiago',
            'https://www.linkedin.com/in/chiapettaiago',
            'https://github.com/chiapettaiago'
        ]
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
    <style>
        :root{color-scheme:dark;--bg:#0d100f;--panel:#171c1a;--panel-strong:#1e2522;--accent:#00d9a3;--text:#f4f8f6;--muted:#aab5b0;--border:rgba(0,217,163,.2);--shadow:0 22px 70px rgba(0,0,0,.38)}
        *{box-sizing:border-box}
        html{min-height:100%;background:var(--bg)}
        body{min-height:100vh;margin:0;color:var(--text);font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:radial-gradient(circle at 50% -15%,rgba(0,217,163,.2),transparent 37%),linear-gradient(160deg,#111614 0%,#090b0a 100%)}
        body:before{content:"";position:fixed;inset:0;pointer-events:none;opacity:.32;background-image:linear-gradient(rgba(255,255,255,.018) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.018) 1px,transparent 1px);background-size:32px 32px}
        .page{position:relative;width:min(100% - 2rem,680px);margin:0 auto;padding:clamp(2.5rem,7vw,5rem) 0 2rem}
        .profile{text-align:center;margin-bottom:2rem}
        .avatar-wrap{position:relative;display:inline-block;margin-bottom:1.15rem}
        .avatar{display:block;width:112px;height:112px;border-radius:28px;object-fit:cover;object-position:center;border:2px solid rgba(0,217,163,.55);box-shadow:0 0 0 8px rgba(0,217,163,.07),var(--shadow)}
        .status{position:absolute;right:-4px;bottom:7px;width:25px;height:25px;border:5px solid var(--bg);border-radius:50%;background:var(--accent)}
        .eyebrow{display:inline-flex;align-items:center;gap:.45rem;margin:0 0 .65rem;color:var(--accent);font-size:.76rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
        h1{margin:0;font-size:clamp(2rem,7vw,3rem);letter-spacing:-.045em;line-height:1.05}
        .bio{max-width:550px;margin:.9rem auto 0;color:var(--muted);font-size:1rem;line-height:1.65}
        .latest-label{display:flex;align-items:center;gap:.65rem;margin:0 0 .7rem;color:#d8fff5;font-size:.72rem;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.latest-label:before{content:"";width:8px;height:8px;border-radius:50%;background:var(--accent);box-shadow:0 0 0 5px rgba(0,217,163,.11)}
        .latest-post{position:relative;display:grid;grid-template-columns:150px minmax(0,1fr);min-height:150px;margin-bottom:1rem;overflow:hidden;color:var(--text);text-decoration:none;border:1px solid rgba(0,217,163,.55);border-radius:22px;background:linear-gradient(135deg,#21302b,#111715);box-shadow:0 18px 55px rgba(0,0,0,.3);transition:transform .2s ease,border-color .2s ease}
        .latest-post:hover,.latest-post:focus-visible{transform:translateY(-4px);border-color:var(--accent);outline:none}.latest-post-image{width:100%;height:100%;min-height:150px;object-fit:cover}.latest-post-placeholder{display:grid;place-items:center;min-height:150px;background:radial-gradient(circle at 30% 20%,rgba(0,217,163,.36),transparent 40%),#17201d;color:var(--accent);font-size:2rem;font-weight:900}
        .latest-post-copy{display:flex;flex-direction:column;justify-content:center;padding:1.25rem}.latest-post-copy small{margin-bottom:.55rem;color:var(--accent);font-size:.7rem;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.latest-post-copy strong{font-size:clamp(1.05rem,3.5vw,1.35rem);line-height:1.25}.latest-post-copy span{display:-webkit-box;margin-top:.55rem;overflow:hidden;color:var(--muted);font-size:.84rem;line-height:1.45;-webkit-box-orient:vertical;-webkit-line-clamp:2}.latest-post-arrow{position:absolute;right:1rem;top:1rem;color:var(--accent);font-size:1.2rem}
        .links{display:grid;gap:.8rem}
        .link-card{display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:1rem;min-height:82px;padding:1rem 1.1rem;color:var(--text);text-decoration:none;background:linear-gradient(135deg,rgba(30,37,34,.96),rgba(20,25,23,.96));border:1px solid var(--border);border-radius:18px;box-shadow:0 8px 28px rgba(0,0,0,.16);transition:transform .2s ease,border-color .2s ease,background .2s ease}
        .link-card:hover,.link-card:focus-visible{transform:translateY(-3px);border-color:rgba(0,217,163,.65);background:linear-gradient(135deg,#222b27,#171d1a);outline:none}
        .mark{display:grid;place-items:center;width:46px;height:46px;border-radius:14px;color:#06100d;background:var(--accent);font-size:.7rem;font-weight:900;letter-spacing:-.02em}
        .copy strong{display:block;margin-bottom:.25rem;font-size:1rem}.copy span{display:block;color:var(--muted);font-size:.84rem;line-height:1.35}
        .arrow{color:var(--accent);font-size:1.35rem;transition:transform .2s ease}.link-card:hover .arrow{transform:translateX(3px)}
        .home-link{display:flex;justify-content:center;margin:1.6rem auto 0;color:var(--muted);font-size:.9rem;text-decoration:none}.home-link:hover,.home-link:focus-visible{color:var(--accent)}
        footer{padding:1.65rem 0 0;text-align:center;color:#75807b;font-size:.76rem}
        @media(max-width:600px){.latest-post{grid-template-columns:105px minmax(0,1fr);min-height:132px}.latest-post-image,.latest-post-placeholder{min-height:132px}.latest-post-copy{padding:1rem}.latest-post-copy span{-webkit-line-clamp:2}}
        (max-width:480px){.page{width:min(100% - 1.15rem,680px);padding-top:2rem}.link-card{gap:.75rem;padding:.85rem}.mark{width:42px;height:42px;border-radius:12px}.copy span{font-size:.78rem}}
        @media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important;transition:none!important}}
    </style>
<?php MobileUI::head('links'); ?>
</head>
<body class="<?= MOBILE_UI ? ' m-app m-links' : '' ?>">
<?php if (MOBILE_UI) { $mobileArea='links'; include __DIR__.'/../mobile/views/shell.php'; } ?>
<main class="page">
    <header class="profile">
        <div class="avatar-wrap">
            <img class="avatar" src="/images/profile.jpg" width="112" height="112" alt="Iago Filgueiras Chiapetta">
            <span class="status" aria-label="Disponível para novos projetos" title="Disponível para novos projetos"></span>
        </div>
        <p class="eyebrow">ChiapettaDev</p>
        <h1>Iago Chiapetta</h1>
        <p class="bio">Desenvolvedor Full Stack. Crio sites, sistemas, integrações e automações para transformar necessidades reais em soluções digitais eficientes.</p>
    </header>

    <?php if ($latestPost): ?>
        <?php
        $latestExcerpt = trim((string) ($latestPost['excerpt'] ?? ''));
        if ($latestExcerpt === '') {
            $latestExcerpt = trim(strip_tags((string) ($latestPost['content'] ?? '')));
        }
        if (function_exists('mb_substr') && mb_strlen($latestExcerpt) > 145) {
            $latestExcerpt = rtrim(mb_substr($latestExcerpt, 0, 145)) . '…';
        } elseif (strlen($latestExcerpt) > 145) {
            $latestExcerpt = rtrim(substr($latestExcerpt, 0, 145)) . '…';
        }
        ?>
        <p class="latest-label">Artigo mais recente</p>
        <a class="latest-post" href="/blog/<?= rawurlencode($latestPost['slug']) ?>/" aria-label="Ler artigo: <?= htmlspecialchars($latestPost['title']) ?>">
            <?php if (!empty($latestPost['featured_image'])): ?>
                <img class="latest-post-image" src="<?= htmlspecialchars($latestPost['featured_image']) ?>" alt="" width="300" height="300">
            <?php else: ?>
                <span class="latest-post-placeholder" aria-hidden="true">CD</span>
            <?php endif; ?>
            <span class="latest-post-copy">
                <small>Novo no blog</small>
                <strong><?= htmlspecialchars($latestPost['title']) ?></strong>
                <?php if ($latestExcerpt !== ''): ?><span><?= htmlspecialchars($latestExcerpt) ?></span><?php endif; ?>
            </span>
            <span class="latest-post-arrow" aria-hidden="true">↗</span>
        </a>
    <?php endif; ?>

    <section class="links" aria-label="Links e redes sociais">
        <?php foreach ($links as $link): ?>
            <?php $external = preg_match('#^https?://#i', $link['url']); ?>
            <a class="link-card" href="<?= htmlspecialchars($link['url']) ?>"<?= $external ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                <span class="mark" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($link['badge'], 0, 2))) ?></span>
                <span class="copy">
                    <strong><?= htmlspecialchars($link['label']) ?></strong>
                    <span><?= htmlspecialchars($link['description']) ?></span>
                </span>
                <span class="arrow" aria-hidden="true">→</span>
            </a>
        <?php endforeach; ?>
    </section>

    <a class="home-link" href="/">Visitar chiapettadev.me</a>
    <footer>© <?= date('Y') ?> Iago Filgueiras Chiapetta</footer>
</main>
</body>
</html>
