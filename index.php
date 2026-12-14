<?php
// CloudPanel encaminha URLs sem arquivo físico para index.php.
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!in_array($requestPath, ['/', '/index.php'], true)) {
    require __DIR__ . '/router.php';
    return;
}

require_once __DIR__ . '/admin/modules/SiteItem.php';
require_once __DIR__ . '/admin/modules/Post.php';

$skills = SiteItem::getPublishedBySection('skill');
$projects = SiteItem::getPublishedBySection('project');
$blogHighlights = Post::getList([
    'status' => 'published',
    'limit' => 3
]);
$siteBaseUrl = (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && intval($_SERVER['SERVER_PORT']) === 443)) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$pageTitle = 'ChiapettaDev - Desenvolvedor Full Stack';
$metaDescription = 'Portfólio e blog de Iago Filgueiras Chiapetta, com projetos, artigos sobre desenvolvimento web, Python e Linux.';
$metaKeywords = 'desenvolvedor full stack, Python, Linux, desenvolvimento web, portfólio, blog de tecnologia';
$metaImage = $siteBaseUrl . '/images/profile.jpg';
$metaCanonical = $siteBaseUrl . '/';
$metaUrl = $metaCanonical;
$metaOgTitle = $pageTitle;

function render_tags($tags) {
    $tagList = array_filter(array_map('trim', explode(',', $tags ?? '')));

    foreach ($tagList as $tag) {
        echo '<span class="project-tag">' . htmlspecialchars($tag) . '</span>';
    }
}

function link_target($url) {
    return preg_match('/^https?:\/\//i', $url ?? '') ? ' target="_blank" rel="noopener"' : '';
}
?>
<?php require_once __DIR__.'/templates/reading.php'; include 'templates/header.php'; ?>
<?php require 'functions/conn.php'?>

<main id="primary">
    <?php if (MOBILE_UI): ?>
        <?php include __DIR__.'/mobile/views/home.php'; ?>
    <?php else: ?>
    <section class="hero" id="home">
        <div class="container intro">
            <div class="intro-copy">
                <p class="intro-role">Desenvolvedor Full Stack</p>
                <h1>Iago Filgueiras<br>Chiapetta<span>.</span></h1>
                <p class="intro-bio">Desenvolvo aplicações web e escrevo sobre Python, Linux e o dia a dia de quem programa.</p>
                <div class="hero-buttons">
                    <a class="btn btn-primary" href="/blog/">Ler o blog <span aria-hidden="true">→</span></a>
                    <a class="btn btn-secondary" href="#orcamento">Solicitar orçamento</a>
                </div>
            </div>
            <img class="portrait" width="750" height="750" src="/images/profile.jpg" alt="Iago Filgueiras Chiapetta" fetchpriority="high">
        </div>
    </section>

    <!-- Blog Section -->
    <section id="blog">
        <div class="container">
            <div class="recent-head"><h2>Artigos recentes</h2><a href="/blog/">Ver todos →</a></div>
            <div class="blog-grid">
                <?php foreach ($blogHighlights as $post): ?>
                    <div class="blog-card">
                        <?php if (!empty($post['featured_image'])): ?>
                            <a class="blog-card-image" href="/blog/<?= rawurlencode($post['slug']) ?>/">
                                <img src="<?= htmlspecialchars($post['featured_image']) ?>" alt="<?= htmlspecialchars($post['title']) ?>" loading="lazy">
                            </a>
                        <?php endif; ?>
                        <div class="home-meta"><?= date('d/m/Y',strtotime($post['published_at'] ?: $post['created_at'])) ?> · <?= reading_minutes($post['content']) ?> min de leitura</div>
                        <h3><a href="/blog/<?= rawurlencode($post['slug']) ?>/"><?= htmlspecialchars($post['title']) ?></a></h3>
                        <p><?= htmlspecialchars($post['excerpt'] ?: mb_substr(trim(strip_tags($post['content'])), 0, 170) . '…') ?></p>
                        <a href="/blog/<?= rawurlencode($post['slug']) ?>/">Ler artigo →</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    <!-- About Section -->
    <section id="sobre">
        <div class="container">
            <h2>Sobre mim</h2>
            <div class="about-container">
                <div class="about-content">
                    <h3>Desenvolvedor Full Stack</h3>
                    <p>Programador full stack apaixonado por tecnologia e inovação, com foco em transformar ideias em soluções eficientes e intuitivas.</p>
                    
                    <div>
                        <h4>Experiência</h4>
                        <p>Programador Web na UNIFESO e desenvolvedor Python freelancer, criando soluções personalizadas e explorando novas tecnologias.</p>
                    </div>
                    
                    <div>
                        <h4>Especialidades</h4>
                        <p>Especializado em Flask, SQLAlchemy, Bootstrap e bancos de dados MySQL/Oracle. Experiência em APIs, automação e desenvolvimento web responsivo.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Skills Section -->
    <section id="habilidades">
        <div class="container">
            <h2>Habilidades Técnicas</h2>
            <div class="skills-grid">
                <?php foreach ($skills as $skill): ?>
                    <div class="skill-card">
                        <?php if (MOBILE_UI): ?><h3><?= htmlspecialchars($skill['title']) ?></h3><?php else: ?><h4><?= htmlspecialchars($skill['title']) ?></h4><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Projects Section -->
    <section id="projetos">
        <div class="container">
            <h2>Meus projetos</h2>
            <div class="projects-grid">
                <?php foreach ($projects as $project): ?>
                    <div class="project-card">
                        <div class="project-image">
                            <?php if (!empty($project['image'])): ?>
                                <img loading="lazy" decoding="async" src="<?= htmlspecialchars($project['image']) ?>" alt="<?= htmlspecialchars($project['title']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <?= htmlspecialchars($project['icon'] ?: '💻') ?>
                            <?php endif; ?>
                        </div>
                        <div class="project-content">
                            <h3><?= htmlspecialchars($project['title']) ?></h3>
                            <p><?= htmlspecialchars($project['description']) ?></p>
                            <?php if (!empty($project['tags'])): ?>
                                <div class="project-tags">
                                    <?php render_tags($project['tags']); ?>
                                </div>
                            <?php endif; ?>
                            <div class="project-links">
                                <?php if (!empty($project['primary_url'])): ?>
                                    <a href="<?= htmlspecialchars($project['primary_url']) ?>"<?= link_target($project['primary_url']) ?>>→ <?= htmlspecialchars($project['primary_label'] ?: 'Ver projeto') ?></a>
                                <?php endif; ?>
                                <?php if (!empty($project['secondary_url'])): ?>
                                    <a href="<?= htmlspecialchars($project['secondary_url']) ?>"<?= link_target($project['secondary_url']) ?>>→ <?= htmlspecialchars($project['secondary_label'] ?: 'Link') ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="project-cta">
                <div>
                    <span class="project-cta-label">Tem uma ideia em mente?</span>
                    <h3>Vamos transformar seu projeto em uma solução real.</h3>
                    <p>Conte o que você precisa e receba um orçamento personalizado, sem compromisso.</p>
                </div>
                <a class="btn btn-primary" href="#orcamento">Quero conversar sobre meu projeto</a>
            </div>
        </div>
    </section>

    <!-- Quote Section -->
    <section id="orcamento" class="quote-section">
        <div class="container">
            <div class="quote-layout">
                <div class="quote-copy">
                    <span class="quote-eyebrow">Solicite um orçamento</span>
                    <h2>Conte-me sobre o seu projeto</h2>
                    <p>Preencha os campos ao lado com os detalhes iniciais. Ao enviar, sua mensagem será preparada no WhatsApp para continuarmos a conversa.</p>
                    <ul class="quote-benefits">
                        <li>Atendimento direto e sem compromisso</li>
                        <li>Proposta adequada ao escopo e ao momento do projeto</li>
                        <li>Desenvolvimento web, APIs, automações e sistemas sob medida</li>
                    </ul>
                </div>
                <form class="quote-form" id="quote-form">
                    <div class="quote-field">
                        <label for="quote-name">Nome <span aria-hidden="true">*</span></label>
                        <input type="text" id="quote-name" name="name" autocomplete="name" required placeholder="Como posso chamar você?">
                    </div>
                    <div class="quote-field">
                        <label for="quote-contact">E-mail ou telefone <span aria-hidden="true">*</span></label>
                        <input type="text" id="quote-contact" name="contact" required placeholder="Seu melhor contato">
                    </div>
                    <div class="quote-field">
                        <label for="quote-service">Como posso ajudar? <span aria-hidden="true">*</span></label>
                        <select id="quote-service" name="service" required>
                            <option value="">Selecione um serviço</option>
                            <option>Site ou landing page</option>
                            <option>Sistema web</option>
                            <option>API ou integração</option>
                            <option>Automação com Python</option>
                            <option>Manutenção ou evolução de projeto</option>
                            <option>Outro</option>
                        </select>
                    </div>
                    <div class="quote-field">
                        <label for="quote-budget">Faixa de investimento</label>
                        <select id="quote-budget" name="budget">
                            <option value="">Prefiro conversar primeiro</option>
                            <option>Até R$ 2.000</option>
                            <option>De R$ 2.000 a R$ 5.000</option>
                            <option>De R$ 5.000 a R$ 10.000</option>
                            <option>Acima de R$ 10.000</option>
                        </select>
                    </div>
                    <div class="quote-field quote-field-full">
                        <label for="quote-details">Detalhes do projeto <span aria-hidden="true">*</span></label>
                        <textarea id="quote-details" name="details" rows="5" required placeholder="Descreva o objetivo, funcionalidades desejadas e prazo, se houver."></textarea>
                    </div>
                    <label class="quote-consent quote-field-full">
                        <input type="checkbox" required>
                        <span>Concordo em fornecer estes dados para receber contato sobre esta solicitação.</span>
                    </label>
                    <div class="quote-submit quote-field-full">
                        <button class="btn btn-primary" type="submit">Enviar solicitação pelo WhatsApp</button>
                        <small>Você poderá revisar a mensagem antes de enviá-la.</small>
                    </div>
                </form>
            </div>
        </div>
    </section>

</main>

<style>
    .project-cta { display: flex; align-items: center; justify-content: space-between; gap: 2rem; margin-top: 3rem; padding: 2rem; border: 1px solid rgba(0, 217, 163, 0.22); border-radius: 1rem; background: linear-gradient(135deg, rgba(0, 217, 163, 0.1), rgba(45, 45, 45, 0.75)); }
    .project-cta h3 { margin: 0.35rem 0 0.5rem; font-size: clamp(1.35rem, 3vw, 2rem); }
    .project-cta p { margin: 0; color: var(--text-muted); }
    .project-cta-label, .quote-eyebrow { color: var(--accent); font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; font-size: 0.78rem; }
    .project-cta .btn { flex: 0 0 auto; }
    .quote-section { background: #202020; }
    .quote-layout { display: grid; grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr); gap: clamp(2rem, 6vw, 5rem); align-items: start; }
    .quote-copy h2 { margin-top: 0.65rem; margin-bottom: 1.5rem; }
    .quote-copy p { color: var(--text-muted); line-height: 1.8; font-size: 1.05rem; }
    .quote-benefits { list-style: none; padding: 0; margin: 2rem 0 0; display: grid; gap: 1rem; }
    .quote-benefits li { position: relative; padding-left: 1.8rem; color: #dedede; }
    .quote-benefits li::before { content: "✓"; position: absolute; left: 0; color: var(--accent); font-weight: 800; }
    .quote-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; padding: clamp(1.5rem, 4vw, 2.5rem); background: var(--secondary); border: 1px solid rgba(255,255,255,0.08); border-radius: 1rem; box-shadow: var(--shadow); }
    .quote-field { display: flex; flex-direction: column; gap: 0.5rem; }
    .quote-field-full { grid-column: 1 / -1; }
    .quote-field label { font-weight: 600; color: #f3f3f3; }
    .quote-field label span { color: var(--accent); }
    .quote-field input, .quote-field select, .quote-field textarea { width: 100%; border: 1px solid #505050; border-radius: 0.55rem; background: #1c1c1c; color: var(--text); padding: 0.85rem 1rem; outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
    .quote-field textarea { resize: vertical; min-height: 135px; }
    .quote-field input::placeholder, .quote-field textarea::placeholder { color: #888; }
    .quote-field input:focus, .quote-field select:focus, .quote-field textarea:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(0, 217, 163, 0.12); }
    .quote-consent { display: flex; align-items: flex-start; gap: 0.7rem; color: var(--text-muted); font-size: 0.9rem; line-height: 1.5; cursor: pointer; }
    .quote-consent input { width: 1rem; height: 1rem; margin-top: 0.2rem; accent-color: var(--accent); flex: 0 0 auto; }
    .quote-submit { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
    .quote-submit small { color: var(--text-muted); }
    @media (max-width: 900px) { .quote-layout { grid-template-columns: 1fr; } .project-cta { align-items: flex-start; flex-direction: column; } }
    @media (max-width: 600px) { .quote-form { grid-template-columns: 1fr; } .quote-field { grid-column: 1 / -1; } .quote-submit .btn, .project-cta .btn { width: 100%; } }
</style>

<script>
    document.getElementById('quote-form').addEventListener('submit', function (event) {
        event.preventDefault();
        if (!this.reportValidity()) return;
        const data = new FormData(this);
        const message = [
            'Olá, Iago! Gostaria de solicitar um orçamento.', '',
            '*Nome:* ' + data.get('name'),
            '*Contato:* ' + data.get('contact'),
            '*Serviço:* ' + data.get('service'),
            '*Faixa de investimento:* ' + (data.get('budget') || 'A definir'), '',
            '*Detalhes do projeto:*', data.get('details')
        ].join('\n');
        window.open('https://wa.me/5521972940130?text=' + encodeURIComponent(message), '_blank', 'noopener');
    });
</script>

<?php if (!MOBILE_UI): ?><script src="/js/script.js?v=<?= substr(hash_file('sha256',__DIR__.'/js/script.js'),0,16) ?>"></script>
<?php endif; include 'templates/footer.php'; ?>
    
