<?php if (!defined('MOBILE_UI') || !MOBILE_UI) { http_response_code(404); return; } ?>
<div class="m-dashboard">
    <div class="m-row"><h1>Visão geral</h1><a href="/admin/posts?new=1">＋ Novo post</a></div>
    <section class="m-graph">
        <form class="m-row" method="get"><label for="period">Acessos ao site</label>
            <select id="period" name="access_period" onchange="this.form.submit()">
            <?php foreach($accessPeriodOptions as $val=>$caption): ?><option value="<?= htmlspecialchars($val) ?>" <?= $accessPeriod===$val?'selected':'' ?>><?= htmlspecialchars($caption) ?></option><?php endforeach; ?>
            </select>
        </form>
        <strong><?= number_format($accessTotal,0,',','.') ?></strong>
        <div class="chart-wrap"><canvas id="accessChart" role="img" aria-label="Evolução dos acessos"></canvas></div>
        <details><summary>Consultar valores</summary><?php foreach($accessSeries['values'] as $i=>$value): ?><div class="m-row"><?= htmlspecialchars($accessSeries['labels'][$i]) ?><b><?= (int)$value ?></b></div><?php endforeach; ?></details>
    </section>
    <nav class="m-stats" aria-label="Conteúdo"><?php foreach($metrics as [$label,$key,$icon,$route]): ?>
        <a href="/admin/<?= $route ?>"><b><?= (int)$counts[$key] ?></b><?= $label ?><?= $key==='posts'?' · '.(int)$counts['published'].' publicados':'' ?></a>
    <?php endforeach; ?></nav>
    <h2>Posts recentes</h2>
    <?php foreach($recentPosts as $recent): ?>
        <a class="m-entry" href="/admin/posts?edit=<?= (int)$recent['id'] ?>"><b><?= htmlspecialchars($recent['title']) ?></b>
            <small><?= htmlspecialchars($recent['full_name']??'') ?> · <?= date('d/m/Y',strtotime($recent['created_at'])) ?> · <?= htmlspecialchars(['published'=>'Publicado','scheduled'=>'Agendado','draft'=>'Rascunho'][$recent['status']]??$recent['status']) ?> · <?= (int)$recent['views'] ?> visualizações</small>
        </a>
    <?php endforeach; ?>
    <?php if (!$recentPosts): ?><p>Você ainda não tem posts. Use “Novo post” para começar.</p><?php endif; ?>
    <h2>Mais lidos</h2>
    <?php foreach($mostRead as $row): ?><a class="m-entry m-row" href="/blog/<?= rawurlencode($row['slug']) ?>/"><?= htmlspecialchars($row['title']) ?><b><?= (int)$row['views'] ?></b></a><?php endforeach; ?>
    <div class="m-row"><h2>Imagens recentes</h2><a href="/admin/midia">Enviar imagem</a></div>
    <div class="m-images"><?php foreach($recentImages as $photo): ?><img loading="lazy" src="<?= htmlspecialchars($photo['filepath']) ?>" alt="<?= htmlspecialchars($photo['alt_text']??$photo['title']) ?>"><?php endforeach; ?></div>
</div>
