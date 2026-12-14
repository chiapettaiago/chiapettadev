<?php
require_once __DIR__ . '/../../db/config.php';
require_once __DIR__ . '/../modules/Auth.php';
require_once __DIR__ . '/../modules/SiteAccess.php';

if (!Auth::hasPermission('admin')) {
    header('Location: /admin/entrar');
    exit;
}

$user = Auth::getCurrentUser();
$period = SiteAccess::normalizePeriod($_GET['period'] ?? '30d');
$page = max(1, intval($_GET['page'] ?? 1));
$periodOptions = SiteAccess::getPeriodOptions();
SiteAccess::backfillExistingMetadata(1000);
$total = SiteAccess::getTotal($period);
$uniqueVisitors = SiteAccess::getUniqueVisitors($period);
$todayTotal = SiteAccess::getTotal('today');
$series = SiteAccess::getSeries($period);
$browsers = SiteAccess::getDistribution('browser', $period);
$systems = SiteAccess::getDistribution('operating_system', $period);
$pages = SiteAccess::getDistribution('path', $period, 10);
$log = SiteAccess::getLog($period, $page, 25);

function access_page_url($page, $period) {
    return '/admin/acessos?' . http_build_query(['period' => $period, 'page' => $page]);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Acessos | CMS ChiapettaDev</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="/images/favicon-apple.jpg" type="image/jpeg">
    <style>
        :root { --primary:#1a1a1a; --secondary:#2d2d2d; --accent:#00d9a3; --text:#fff; --muted:#b0b0b0; }
        * { box-sizing:border-box; }
        body { margin:0; background:var(--primary); color:var(--text); font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
        .container { max-width:1400px; padding:2rem; }
        .page-header { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:2rem; }
        .page-header h1 { margin:0 0 .35rem; font-size:2rem; }
        .page-header p { margin:0; color:var(--muted); }
        .filter { display:flex; align-items:center; gap:.65rem; }
        .filter select { color:var(--text); background:#111; border:1px solid rgba(0,217,163,.3); border-radius:8px; padding:.65rem 2.2rem .65rem .8rem; }
        .stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:1rem; margin-bottom:1rem; }
        .stat,.panel { background:var(--secondary); border:1px solid rgba(0,217,163,.12); border-radius:14px; }
        .stat { padding:1.3rem; }
        .stat i { color:var(--accent); font-size:1.25rem; }
        .stat strong { display:block; font-size:2rem; margin-top:.6rem; }
        .stat span { color:var(--muted); font-size:.9rem; }
        .panel { padding:1.25rem; min-width:0; }
        .panel h2 { font-size:1.1rem; margin:0 0 1rem; }
        .chart-main,.chart-small { display:flex; flex-direction:column; overflow:hidden; }
        .chart-main { height:clamp(300px,38vw,410px); margin-bottom:1rem; }
        .charts { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:1rem; margin-bottom:1rem; }
        .chart-small { height:clamp(330px,34vw,390px); }
        .chart-canvas { position:relative; flex:1 1 auto; width:100%; min-width:0; min-height:0; }
        .chart-canvas canvas { display:block; width:100% !important; height:100% !important; max-width:100%; }
        .table-panel { overflow:hidden; padding:0; }
        .table-heading { padding:1.25rem; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid rgba(255,255,255,.07); }
        .table-heading h2 { margin:0; }
        .table-heading span { color:var(--muted); font-size:.9rem; }
        .table-responsive { margin:0; }
        .table { color:var(--text); margin:0; --bs-table-bg:transparent; --bs-table-color:var(--text); }
        .table th { color:var(--accent); font-size:.78rem; text-transform:uppercase; letter-spacing:.04em; border-color:rgba(255,255,255,.08); padding:1rem; white-space:nowrap; }
        .table td { border-color:rgba(255,255,255,.07); padding:.9rem 1rem; vertical-align:middle; }
        .path { max-width:260px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .muted { color:var(--muted); font-size:.82rem; }
        .ip { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; color:#a7f3d0; }
        .badge-soft { display:inline-block; background:rgba(0,217,163,.09); border:1px solid rgba(0,217,163,.18); padding:.28rem .55rem; border-radius:999px; white-space:nowrap; }
        .pagination-wrap { display:flex; justify-content:space-between; align-items:center; gap:1rem; padding:1rem 1.25rem; border-top:1px solid rgba(255,255,255,.07); }
        .pagination-wrap a { color:var(--text); text-decoration:none; border:1px solid rgba(255,255,255,.14); padding:.5rem .8rem; border-radius:7px; }
        .pagination-wrap a:hover { border-color:var(--accent); color:var(--accent); }
        @media(max-width:1000px){ .charts{grid-template-columns:1fr 1fr}.charts .panel:last-child{grid-column:1/-1}.chart-small{height:380px} }
        @media(max-width:768px){ .container{padding:1rem}.page-header{align-items:stretch;flex-direction:column}.filter{justify-content:space-between}.stats,.charts{grid-template-columns:1fr}.charts .panel:last-child{grid-column:auto}.chart-main{height:320px}.chart-small{height:360px} }
        @media(max-width:420px){ .panel{padding:1rem}.chart-main{height:300px}.chart-small{height:340px}.panel h2{font-size:1rem} }
    </style>
    <link rel="stylesheet" href="/admin/assets/admin.css?v=<?= substr(hash_file('sha256', dirname(__DIR__) . '/assets/admin.css'), 0, 16) ?>">
<?php MobileUI::head('studio'); ?>
</head>
<body class="<?= MOBILE_UI ? ' m-app m-studio' : '' ?>">
<?php include __DIR__ . '/../partials/sidebar.php'; ?>
<div class="container">
    <header class="page-header">
        <div>
            <h1><i class="fas fa-chart-line"></i> Acessos ao sistema</h1>
            <p>Visão geral dos visitantes e registro detalhado de cada acesso público.</p>
        </div>
        <form method="get" class="filter">
            <label for="period">Período</label>
            <select id="period" name="period" onchange="this.form.submit()">
                <?php foreach ($periodOptions as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value) ?>" <?= $value === $period ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </header>

    <section class="stats">
        <article class="stat"><i class="fas fa-eye"></i><strong><?= number_format($total, 0, ',', '.') ?></strong><span>Acessos no período</span></article>
        <article class="stat"><i class="fas fa-user-group"></i><strong><?= number_format($uniqueVisitors, 0, ',', '.') ?></strong><span>IPs únicos no período</span></article>
        <article class="stat"><i class="fas fa-calendar-day"></i><strong><?= number_format($todayTotal, 0, ',', '.') ?></strong><span>Acessos hoje</span></article>
    </section>

    <section class="panel chart-main">
        <h2>Evolução de acessos</h2>
        <div class="chart-canvas"><canvas id="accessSeries"></canvas></div>
    </section>

    <section class="charts">
        <article class="panel chart-small"><h2>Navegadores</h2><div class="chart-canvas"><canvas id="browserChart"></canvas></div></article>
        <article class="panel chart-small"><h2>Sistemas operacionais</h2><div class="chart-canvas"><canvas id="osChart"></canvas></div></article>
        <article class="panel chart-small"><h2>Páginas mais acessadas</h2><div class="chart-canvas"><canvas id="pageChart"></canvas></div></article>
    </section>

    <section class="panel table-panel">
        <div class="table-heading">
            <h2>Log de acesso</h2>
            <span><?= number_format($log['total'], 0, ',', '.') ?> registros</span>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Data e hora</th><th>IP</th><th>Página</th><th>Navegador</th><th>Sistema</th><th>Origem</th></tr></thead>
                <tbody>
                <?php if (!$log['rows']): ?>
                    <tr><td colspan="6" class="text-center muted py-5">Nenhum acesso registrado neste período.</td></tr>
                <?php else: foreach ($log['rows'] as $entry): ?>
                    <tr>
                        <td><span class="text-nowrap"><?= date('d/m/Y H:i:s', strtotime($entry['created_at'])) ?></span></td>
                        <?php $entryIpv4 = SiteAccess::displayIpv4($entry['ip_address']); ?>
                        <td><span class="ip"><?= htmlspecialchars($entryIpv4 ?: 'Não identificado') ?></span></td>
                        <td><div class="path" title="<?= htmlspecialchars($entry['path']) ?>"><?= htmlspecialchars($entry['path']) ?></div></td>
                        <td><span class="badge-soft"><?= htmlspecialchars($entry['browser'] ?: 'Desconhecido') ?></span></td>
                        <td><?= htmlspecialchars($entry['operating_system'] ?: 'Desconhecido') ?></td>
                        <td><div class="path muted" title="<?= htmlspecialchars($entry['referrer'] ?: 'Acesso direto') ?>"><?= htmlspecialchars($entry['referrer'] ?: 'Acesso direto') ?></div></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($log['pages'] > 1): ?>
        <nav class="pagination-wrap" aria-label="Paginação do log">
            <span class="muted">Página <?= $log['page'] ?> de <?= $log['pages'] ?></span>
            <div>
                <?php if ($log['page'] > 1): ?><a href="<?= htmlspecialchars(access_page_url($log['page'] - 1, $period)) ?>">Anterior</a><?php endif; ?>
                <?php if ($log['page'] < $log['pages']): ?><a href="<?= htmlspecialchars(access_page_url($log['page'] + 1, $period)) ?>">Próxima</a><?php endif; ?>
            </div>
        </nav>
        <?php endif; ?>
    </section>
</div>
<?php include __DIR__ . '/../partials/sidebar-close.php'; ?>
<script src="<?= MOBILE_UI ? MobileUI::asset('chart-4.4.7.js') : 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js' ?>" ></script>
<script>
const palette = ['#00d9a3','#38bdf8','#a78bfa','#fbbf24','#fb7185','#34d399','#60a5fa','#f472b6'];
const chartText = '#334155';
const chartMuted = '#64748b';
const chartGrid = 'rgba(15, 23, 42, .10)';
const common = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            labels: {
                color: chartText,
                font: { size: 12, weight: '500' },
                padding: 12
            }
        },
        tooltip: {
            backgroundColor: '#0f172a',
            titleColor: '#ffffff',
            bodyColor: '#ffffff',
            borderColor: '#00d9a3',
            borderWidth: 1
        }
    }
};
new Chart(document.getElementById('accessSeries'), {type:'line',data:{labels:<?= json_encode($series['labels'], JSON_UNESCAPED_UNICODE) ?>,datasets:[{label:'Acessos',data:<?= json_encode($series['values']) ?>,borderColor:'#00a982',backgroundColor:'rgba(0,169,130,.13)',fill:true,tension:.35,borderWidth:3,pointRadius:2}]},options:{...common,scales:{x:{ticks:{color:chartMuted},grid:{color:chartGrid}},y:{beginAtZero:true,ticks:{color:chartMuted,precision:0},grid:{color:chartGrid}}}}});
function doughnut(id, labels, values){new Chart(document.getElementById(id),{type:'doughnut',data:{labels,datasets:[{data:values,backgroundColor:palette,borderColor:'#ffffff',borderWidth:3}]},options:common});}
doughnut('browserChart', <?= json_encode($browsers['labels'], JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($browsers['values']) ?>);
doughnut('osChart', <?= json_encode($systems['labels'], JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($systems['values']) ?>);
new Chart(document.getElementById('pageChart'),{type:'bar',data:{labels:<?= json_encode($pages['labels'], JSON_UNESCAPED_UNICODE) ?>,datasets:[{label:'Acessos',data:<?= json_encode($pages['values']) ?>,backgroundColor:'#00a982',borderRadius:5}]},options:{...common,indexAxis:'y',plugins:{...common.plugins,legend:{display:false}},scales:{x:{beginAtZero:true,ticks:{color:chartMuted,precision:0},grid:{color:chartGrid}},y:{ticks:{color:chartText,font:{weight:'500'}},grid:{display:false}}}}});
</script>
</body>
</html>
