<?php
if (!defined('MOBILE_UI') || !MOBILE_UI) { http_response_code(404); return; }
?>
<div class="m-feed">
    <?php foreach ($mobileStories as $position=>$story):
        $lead = !$position && $mobileLead;
        $permalink='/blog/'.rawurlencode($story['slug']).'/';
    ?>
        <a class="m-story <?= $lead?'m-feature':'' ?>" href="<?= $permalink ?>">
            <?php if ($story['featured_image']): ?>
                <img alt="" src="<?= htmlspecialchars($story['featured_image']) ?>" <?= $lead?'fetchpriority="high"':'loading="lazy"' ?> decoding="async">
            <?php endif; ?>
            <div>
                <small><?= date('d/m/Y',strtotime($story['published_at'] ?: $story['created_at'])) ?> · <?= reading_minutes($story['content'] ?? '') ?> min de leitura</small>
                <h2><?= htmlspecialchars($story['title']) ?></h2>
                <?php if ($lead && $story['excerpt']): ?><p><?= htmlspecialchars($story['excerpt']) ?></p><?php endif; ?>
            </div>
        </a>
    <?php endforeach; ?>
    <?php if (!$mobileStories): ?><p class="m-empty">Nenhum artigo encontrado. <a href="/blog/">Ver o blog completo</a></p><?php endif; ?>
</div>
