<?php if (!defined('MOBILE_UI') || !MOBILE_UI) { http_response_code(404); return; } ?>
<link rel="stylesheet" href="<?= MobileUI::asset('writer.css') ?>">
<header id="writerBar">
    <a href="/admin/posts" aria-label="Voltar aos posts" id="writerBack">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
    </a>
    <div><strong><?= $post ? 'Editar post' : 'Novo post' ?></strong><div role="status" id="writerState"></div></div>
    <button type="button" id="writerNext">Revisar →</button>
</header>
<section id="writer" aria-label="Escrever post">
    <div id="writerBody"></div>
    <footer id="writerFoot"></footer>
</section>
<script src="<?= MobileUI::asset('writer.js') ?>"></script>
