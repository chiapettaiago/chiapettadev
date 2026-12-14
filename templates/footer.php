<?php
require_once __DIR__ . '/../admin/modules/SiteItem.php';

if (MOBILE_UI) { ?>
    <footer class="m-footer">
        <a href="/sobre/">Sobre</a><a href="/servicos/">Serviços</a><a href="/privacidade/">Privacidade</a>
        <a href="/termos/">Termos</a><a href="/links">Contato</a>
        <a href="https://wa.me/5521972940130">WhatsApp</a>
        <small>© <?= date('Y') ?> Iago Filgueiras Chiapetta</small>
    </footer>
</body></html>
<?php return; }
$footerProjects = SiteItem::getPublishedBySection('project', 3);
$footerSiteTitle = $siteTitle ?? 'ChiapettaDev';
$footerBrandType = $headerBrandType ?? 'text';
$footerLogoSrc = $siteLogoSrc ?? ($siteLogo ?? '');
$footerLogoAlt = $siteLogoAlt ?? $footerSiteTitle;

if (!function_exists('footer_link_target')) {
    function footer_link_target($url) {
        return preg_match('/^https?:\/\//i', $url ?? '') ? ' target="_blank" rel="noopener"' : '';
    }
}
?>
    <footer>
        <div class="container">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 3rem; margin-bottom: 3rem;">
                <!-- Seção Sobre -->
                <div>
                    <a class="footer-brand" href="/#home" aria-label="<?= htmlspecialchars($footerSiteTitle) ?>">
                        <?php if ($footerBrandType === 'logo' && $footerLogoSrc !== ''): ?>
                            <img class="footer-brand-logo" src="<?= htmlspecialchars($footerLogoSrc) ?>" alt="<?= htmlspecialchars($footerLogoAlt) ?>">
                        <?php else: ?>
                            <span><?= htmlspecialchars($footerSiteTitle) ?></span>
                        <?php endif; ?>
                    </a>
                    <p style="color: var(--text-muted); line-height: 1.6; margin-bottom: 1.5rem;">
                        Desenvolvedor Full Stack apaixonado por tecnologia, inovação e por transformar ideias em soluções eficientes e intuitivas.
                    </p>
                </div>

                <!-- Seção Links Rápidos -->
                <div>
                    <h5 style="color: var(--accent); margin-bottom: 1rem; font-weight: 700;">Links Rápidos</h5>
                    <ul style="list-style: none; padding: 0;">
                        <li style="margin-bottom: 0.5rem;"><a href="/sobre/" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Sobre</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="/servicos/" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Serviços</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="/#projetos" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Projetos</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="/blog/" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Blog</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="/links" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Redes e links</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="/privacidade/" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Privacidade</a></li>
                        <li style="margin-bottom: 0.5rem;"><a href="/termos/" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Termos</a></li>
                    </ul>
                </div>

                <!-- Seção Projetos -->
                <div>
                    <h5 style="color: var(--accent); margin-bottom: 1rem; font-weight: 700;">Projetos</h5>
                    <ul style="list-style: none; padding: 0;">
                        <?php foreach ($footerProjects as $project): ?>
                            <?php if (!empty($project['primary_url'])): ?>
                                <li style="margin-bottom: 0.5rem;">
                                    <a href="<?= htmlspecialchars($project['primary_url']) ?>"<?= footer_link_target($project['primary_url']) ?> style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">
                                        <?= htmlspecialchars($project['title']) ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Seção Contato -->
                <div>
                    <h5 style="color: var(--accent); margin-bottom: 1rem; font-weight: 700;">Contato</h5>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <p style="color: var(--text-muted); margin: 0;">
                            <strong>Email:</strong><br>
                            <a href="mailto:iago.chiapetta@chiapettadev.me" style="color: var(--accent); text-decoration: none;">iago.chiapetta@chiapettadev.me</a>
                        </p>
                        <p style="color: var(--text-muted); margin: 0;">
                            <strong>WhatsApp:</strong><br>
                            <a href="https://wa.me/5521972940130?text=Olá" target="_blank" style="color: var(--accent); text-decoration: none;">+55 (21) 97294-0130</a>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Divider -->
            <div style="border-top: 1px solid rgba(0, 217, 163, 0.1); padding-top: 2rem; margin-top: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <p style="color: var(--text-muted); margin: 0;">
                        © <?php echo date('Y'); ?> Iago Filgueiras Chiapetta. Todos os direitos reservados.
                    </p>
                    <div style="display: flex; gap: 1.5rem;">
                        <a href="https://github.com/chiapettaiago" target="_blank" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" title="GitHub">GitHub</a>
                        <a href="https://www.linkedin.com/in/chiapettaiago" target="_blank" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" title="LinkedIn">LinkedIn</a>
                        <a href="https://wa.me/5521972940130?text=Olá" target="_blank" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" title="WhatsApp">WhatsApp</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <style>
        .footer-brand {
            display: inline-flex;
            align-items: center;
            min-height: 54px;
            margin-bottom: 1rem;
            color: var(--accent);
            font-size: 1.25rem;
            font-weight: 700;
            text-decoration: none;
        }

        .footer-brand-logo {
            display: block;
            width: auto;
            max-width: min(230px, 70vw);
            height: 64px;
            object-fit: contain;
            object-position: left center;
        }

        footer a:hover {
            color: var(--accent) !important;
        }
    </style>
</body>
</html>
