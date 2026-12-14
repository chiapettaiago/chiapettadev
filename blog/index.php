<?php
require_once __DIR__ . '/../admin/modules/Post.php';

$searchQuery = trim((string) ($_GET['q'] ?? ''));
if (function_exists('mb_substr')) {
    $searchQuery = mb_substr($searchQuery, 0, 100);
} else {
    $searchQuery = substr($searchQuery, 0, 100);
}

$topic = is_string($_GET['tema'] ?? null) ? $_GET['tema'] : '';
$db = Database::getInstance();
$topics = $db->query("SELECT DISTINCT c.name,c.slug FROM categories c
    JOIN post_categories pc ON c.id=pc.category_id JOIN posts p ON p.id=pc.post_id
    WHERE p.status='published' ORDER BY c.name")->fetchAll();
require_once __DIR__.'/../mobile/bootstrap.php';
$mobilePage = max(1,min(100000,(int)($_GET['pagina'] ?? 1)));
$blogFilters = ['status'=>'published','search'=>$searchQuery,'category_slug'=>$topic];
if (MOBILE_UI) $blogFilters += ['limit'=>11,'offset'=>10*($mobilePage-1)];
$blogPosts = Post::getList($blogFilters);
$filtered = $topic !== '' || $searchQuery !== '';
$siteBaseUrl = (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && intval($_SERVER['SERVER_PORT']) === 443)) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$pageTitle = 'Blog | ChiapettaDev';
$metaDescription = 'Artigos e reflexões de Iago Filgueiras Chiapetta sobre desenvolvimento web, tecnologia, carreira e inteligência artificial.';
$metaKeywords = 'blog de tecnologia, desenvolvimento web, Python, IA, carreira de desenvolvedor';
$metaImage = $siteBaseUrl . '/images/perplexity-ai.webp';
$metaCanonical = $siteBaseUrl . '/blog/';
$metaUrl = $metaCanonical;
$metaOgTitle = $pageTitle;
if ($filtered) {
    $metaRobots = 'noindex,follow';
}

function magazine_link($topic, $query) {
    $args = array_filter(['tema'=>$topic, 'q'=>$query], fn($value) => $value !== '');
    return '/blog/' . ($args ? '?' . htmlspecialchars(http_build_query($args)) : '');
}
require_once __DIR__.'/../templates/reading.php';
include __DIR__.'/../templates/header.php';
if (MOBILE_UI) {
    include __DIR__.'/../mobile/views/blog.php';
    include __DIR__.'/../templates/footer.php';
    return;
}
?>
<main id="primary" class="magazine container">
    <header class="mag-head">
        <h1>Blog<span>.</span></h1>
        <form method="get" action="/blog/" role="search">
            <?php if ($topic !== ''): ?><input type="hidden" name="tema" value="<?= htmlspecialchars($topic) ?>"><?php endif; ?>
            <input name="q" type="search" maxlength="100" aria-label="Pesquisar artigos" placeholder="Pesquisar artigos" value="<?= htmlspecialchars($searchQuery) ?>">
            <button aria-label="Pesquisar"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="7"/><path d="M15 15l6 6"/></svg></button>
        </form>
    </header>
    <nav class="topics" aria-label="Temas do blog">
        <a href="<?= magazine_link('', $searchQuery) ?>" <?= $topic === '' ? 'aria-current="page"' : '' ?>>Todos</a>
        <?php foreach ($topics as $item): ?>
            <a href="<?= magazine_link($item['slug'], $searchQuery) ?>" <?= $topic === $item['slug'] ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($item['name']) ?></a>
        <?php endforeach; ?>
        <a class="rss" href="/blog/feed.xml">RSS ↗</a>
    </nav>
    <?php if ($filtered): ?>
        <div class="result-line" role="status"><?= count($blogPosts) ?> <?= count($blogPosts) === 1 ? 'artigo encontrado' : 'artigos encontrados' ?> <a href="/blog/">Limpar filtros ×</a></div>
    <?php endif; ?>
    <?php if (!$blogPosts): ?><p>Nenhum artigo disponível. Experimente outro tema ou termo de pesquisa.</p><?php endif; ?>
    <div class="stories">
    <?php foreach ($blogPosts as $index=>$post):
        $lead = !$filtered && $index === 0;
        $url = '/blog/'.rawurlencode($post['slug']).'/'; ?>
        <article class="story <?= $lead ? 'lead-story' : '' ?>">
            <?php if (!empty($post['featured_image'])): ?>
                <a href="<?= $url ?>" class="story-cover" aria-hidden="true" tabindex="-1">
                    <img src="<?= htmlspecialchars($post['featured_image']) ?>" alt="" <?= $index ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
                </a>
            <?php endif; ?>
            <div class="story-copy">
                <?php if ($lead): ?><div class="mag-label">Última publicação</div><?php endif; ?>
                <div class="story-meta"><?= date('d/m/Y',strtotime($post['published_at'] ?: $post['created_at'])) ?> · <?= reading_minutes($post['content']) ?> min de leitura</div>
                <h2><a href="<?= $url ?>"><?= htmlspecialchars($post['title']) ?></a></h2>
                <p><?= htmlspecialchars($post['excerpt'] ?: mb_substr(strip_tags($post['content']),0,180)) ?></p>
                <?php if ($lead): ?><a href="<?= $url ?>" class="read-story">Ler artigo <span>→</span></a><?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
</main>
<?php include __DIR__ . '/../templates/footer.php'; ?>
