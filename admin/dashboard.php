<?php
/**
 * Dashboard Admin - CMS ChiapettaDev
 */

require_once __DIR__ . '/../db/config.php';
require_once __DIR__ . '/modules/Auth.php';
require_once __DIR__ . '/modules/Post.php';
require_once __DIR__ . '/modules/Page.php';
require_once __DIR__ . '/modules/Image.php';
require_once __DIR__ . '/modules/SiteItem.php';
require_once __DIR__ . '/modules/SiteAccess.php';
require_once __DIR__ . '/modules/ExistingContentImporter.php';

// Verificar autenticação
if (!Auth::hasPermission('author')) {
    header('Location: /admin/entrar');
    exit;
}

$user = Auth::getCurrentUser();

ExistingContentImporter::ensureImported();

// Obter estatísticas
SiteItem::ensureSchema();
$db = Database::getInstance();
$counts = $db->query("SELECT COUNT(*) AS posts,
    COUNT(CASE WHEN status = 'published' THEN 1 END) AS published,
    (SELECT COUNT(*) FROM pages) AS pages,
    (SELECT COUNT(*) FROM images) AS images,
    (SELECT COUNT(*) FROM users) AS users,
    (SELECT COUNT(*) FROM site_items) AS items FROM posts")->fetch();
$metrics = [
    ['Posts', 'posts', 'pen-nib', 'posts'],
    ['Páginas', 'pages', 'file-lines', 'paginas'],
    ['Imagens', 'images', 'images', 'midia'],
    ['Itens do site', 'items', 'layer-group', 'aparencia'],
];
if (Auth::hasPermission('admin')) {
    $metrics[] = ['Usuários', 'users', 'users', 'usuarios'];
}
$accessPeriod = SiteAccess::normalizePeriod($_GET['access_period'] ?? '30d');
$accessPeriodOptions = SiteAccess::getPeriodOptions();
$accessTotal = SiteAccess::getTotal($accessPeriod);
$accessSeries = SiteAccess::getSeries($accessPeriod);

$mostRead = $db->query("SELECT slug,title,views FROM posts
    WHERE status='published' AND views>0 ORDER BY views DESC, id DESC LIMIT 5")->fetchAll();

// Obter posts recentes
$recentPosts = $db->query("SELECT p.id, p.title, p.views, p.status, p.created_at, u.full_name
    FROM posts p LEFT JOIN users u ON u.id = p.author_id
    ORDER BY p.created_at DESC, p.id DESC LIMIT 5")->fetchAll();

// Obter imagens recentes
$recentImages = Image::getList(['limit' => 8]);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Dashboard | CMS ChiapettaDev</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="/images/favicon-apple.jpg" type="image/jpeg">
    <link rel="stylesheet" href="/admin/assets/admin.css?v=<?= substr(hash_file('sha256', __DIR__ . '/assets/admin.css'), 0, 16) ?>">
<?php MobileUI::head('studio'); ?>
</head>
<body class="<?= MOBILE_UI ? ' m-app m-studio' : '' ?>">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <?php if (MOBILE_UI): ?>
        <?php include __DIR__.'/../mobile/views/dashboard.php'; ?>
    <?php else: ?>
    <div class="overview">
        <header class="overview-head">
            <div><span class="studio-date"><?= date('d/m/Y') ?> · ChiapettaDev</span><h1>Visão geral</h1></div>
            <a href="/admin/posts?new=1"><i class="fas fa-plus"></i> Novo post</a>
        </header>
        <div class="metrics">
            <?php foreach ($metrics as [$label, $key, $icon, $route]): ?>
                <a href="/admin/<?= $route ?>">
                    <i class="fas fa-<?= $icon ?>" aria-hidden="true"></i>
                    <?= $label ?>
                    <strong><?= number_format($counts[$key], 0, ',', '.') ?></strong>
                    <?php if ($key === 'posts'): ?><small><?= $counts['published'] ?> publicados</small><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="dashboard-insights">
        <div class="section">
            <div class="section-title">
                <div>Acessos ao site<strong><?= number_format($accessTotal, 0, ',', '.') ?></strong></div>
                <div class="section-actions">
                    <form method="GET" class="period-filter">
                        <label for="access_period">Período</label>
                        <select id="access_period" name="access_period" onchange="this.form.submit()">
                            <?php foreach ($accessPeriodOptions as $value => $label): ?>
                                <option value="<?= htmlspecialchars($value) ?>" <?= $accessPeriod === $value ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>

            <div class="chart-wrap">
                <canvas id="accessChart" role="img" aria-label="Evolução dos acessos no período selecionado"></canvas>
            </div>
        </div>

        <aside class="section popular-stories">
            <h2>Mais lidos</h2>
            <p>Visualizações acumuladas</p>
            <?php foreach ($mostRead as $item): ?>
                <a href="/blog/<?= rawurlencode($item['slug']) ?>/" target="_blank" rel="noopener">
                    <span><?= htmlspecialchars($item['title']) ?></span>
                    <b><?= number_format($item['views'],0,',','.') ?></b>
                    <progress max="<?= (int)$mostRead[0]['views'] ?>" value="<?= (int)$item['views'] ?>" aria-label="<?= htmlspecialchars($item['title']) ?>"></progress>
                </a>
            <?php endforeach; ?>
            <?php if (!$mostRead): ?><p>Os artigos aparecerão após as primeiras leituras.</p><?php endif; ?>
        </aside>
        </div>
        <!-- Posts recentes -->
        <div class="section">
            <div class="section-title">
                <span>Posts recentes</span>
                <a href="/admin/posts" class="overview-link">
                    Ver todos →
                </a>
            </div>

            <?php if (!empty($recentPosts)): ?>
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Status</th>
                            <th>Autor</th>
                            <th>Visualizações</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentPosts as $post): ?>
                            <tr>
                                <td><a class="story-title" href="/admin/posts?edit=<?= (int)$post['id'] ?>"><?= htmlspecialchars($post['title']) ?></a><br><small><?= date('d/m/Y',strtotime($post['created_at'])) ?></small></td>
                                <td>
                                    <span class="badge badge-<?= $post['status'] ?>">
                                        <?= htmlspecialchars(['published'=>'Publicado','draft'=>'Rascunho','scheduled'=>'Agendado','archived'=>'Arquivado'][$post['status']] ?? $post['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= htmlspecialchars($post['full_name'] ?? 'Desconhecido') ?>
                                </td>
                                <td><?= number_format($post['views'] ?? 0, 0, ',', '.') ?></td>
                                <td>
                                    <a href="/admin/posts?edit=<?= $post['id'] ?>" class="overview-link" style="font-size: 0.85rem;">
                                        <i class="fas fa-edit"></i>Editar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: var(--text-muted); text-align: center; padding: 2rem;">
                    Nenhum post criado ainda. <a href="/admin/posts" style="color: var(--accent);">Criar primeiro post</a>
                </p>
            <?php endif; ?>
        </div>

        <!-- Imagens Recentes -->
        <div class="section">
            <div class="section-title">
                <span>Imagens Recentes</span>
                <a href="/admin/midia" class="overview-link">
                    <i class="fas fa-plus"></i>Upload
                </a>
            </div>

            <?php if (!empty($recentImages)): ?>
                <div class="gallery">
                    <?php foreach ($recentImages as $image): ?>
                        <div class="gallery-item" title="<?= htmlspecialchars($image['title']) ?>">
                            <img src="<?= htmlspecialchars($image['filepath']) ?>" alt="<?= htmlspecialchars($image['alt_text']) ?>">
                            <div class="gallery-item-title"><?= htmlspecialchars($image['title']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="color: var(--text-muted); text-align: center; padding: 2rem;">
                    Nenhuma imagem enviada ainda. <a href="/admin/midia" style="color: var(--accent);">Fazer upload</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; include __DIR__ . '/partials/sidebar-close.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= MOBILE_UI ? MobileUI::asset('chart-4.4.7.js') : 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js' ?>" ></script>
    <script>
        const accessChartElement = document.getElementById('accessChart');

        if (accessChartElement && typeof Chart !== 'undefined') {
            new Chart(accessChartElement, {
                type: 'line',
                data: {
                    labels: <?= json_encode($accessSeries['labels'], JSON_UNESCAPED_UNICODE) ?>,
                    datasets: [{
                        label: 'Acessos',
                        data: <?= json_encode($accessSeries['values'], JSON_UNESCAPED_UNICODE) ?>,
                        borderColor: '#087f70',
                        backgroundColor: 'rgba(13, 162, 139, 0.10)',
                        pointBackgroundColor: '#087f70',
                        pointBorderColor: '#fff', pointRadius: context => context.chart.width < 600 || context.dataset.data.length > 45 ? 0 : 2, pointHitRadius: 10,
                        pointHoverRadius: 6,
                        borderWidth: 3,
                        fill: true,

                        tension: 0.35
                    }]
                },
                options: {
                    responsive: true,
                    animation: false,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#10141b',
                            borderColor: 'rgba(0, 217, 163, 0.35)',
                            borderWidth: 1,
                            titleColor: '#f4f7fb',
                            bodyColor: '#f4f7fb'
                        }
                    },
                    scales: {
                        x: {
                            ticks: { color: '#58697d', maxTicksLimit: 8, maxRotation: 0 },
                            grid: { color: 'rgba(93, 116, 141, 0.12)' }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: '#58697d',
                                precision: 0
                            },
                            grid: { color: 'rgba(93, 116, 141, 0.12)' }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>
