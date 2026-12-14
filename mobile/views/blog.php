<?php if (!defined('MOBILE_UI') || !MOBILE_UI) { http_response_code(404); return; } ?>
<main id="primary" class="m-library">
    <h1>Blog<span>.</span></h1>
    <form class="m-find" action="/blog/" role="search">
        <?php if ($topic!==''): ?><input type="hidden" name="tema" value="<?= htmlspecialchars($topic) ?>"><?php endif; ?>
        <input id="buscar" type="search" name="q" aria-label="Pesquisar artigos" placeholder="Pesquisar artigos" value="<?= htmlspecialchars($searchQuery) ?>" maxlength="100">
        <button>Buscar</button>
    </form>
    <nav class="m-filters" aria-label="Temas">
    <?php foreach (array_merge([['name'=>'Todos','slug'=>'']],$topics) as $filter): ?>
        <a href="<?= magazine_link($filter['slug'],$searchQuery) ?>" <?= $topic===$filter['slug']?'aria-current="page"':'' ?>><?= htmlspecialchars($filter['name']) ?></a>
    <?php endforeach; ?>
    </nav>
    <?php if($filtered): ?><a class="m-reset" href="/blog/">Limpar filtros ×</a><?php endif; ?>
    <?php $mobileStories=array_slice($blogPosts,0,10); $mobileLead=!$filtered && $mobilePage===1; include __DIR__.'/feed.php'; ?>
    <nav class="m-row" aria-label="Páginas do blog">
    <?php foreach ([-1=>'← Anterior',1=>'Próxima →'] as $step=>$label):
        if (($step<0 && $mobilePage===1)||($step>0 && count($blogPosts)<=10)) continue; ?>
        <a href="/blog/?<?= htmlspecialchars(http_build_query(['q'=>$searchQuery,'tema'=>$topic,'pagina'=>$mobilePage+$step])) ?>"><?= $label ?></a>
    <?php endforeach; ?>
    </nav>
</main>
