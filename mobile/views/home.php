<?php if (!defined('MOBILE_UI') || !MOBILE_UI) { http_response_code(404); return; } ?>
<section class="m-welcome" id="home">
    <div><small>Desenvolvedor Full Stack</small><h1>Iago Filgueiras<br>Chiapetta<span>.</span></h1></div>
    <img src="/images/profile.jpg" width="86" height="86" alt="Iago Chiapetta">
    <p>Escrevo sobre Python, Linux e a vida de quem programa. Também desenvolvo aplicações web.</p>
    <div class="m-actions"><a href="/blog/">Ler o blog →</a><a href="#orcamento">Pedir orçamento</a></div>
</section>
<section id="blog" class="m-highlights">
    <div class="m-row"><h2>Últimos artigos</h2><a href="/blog/">Ver todos →</a></div>
    <?php $mobileStories=$blogHighlights; $mobileLead=true; include __DIR__.'/feed.php'; ?>
</section>
