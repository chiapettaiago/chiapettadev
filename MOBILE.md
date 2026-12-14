# ChiapettaDev móvel

## Arquitetura e manutenção

Toda funcionalidade nova deve considerar desktop e mobile. Preserve os links diretos, teste os dois modos e mantenha autorização, validação e consultas no backend comum. O plano adotado foi mapear os pontos de entrada PHP, selecionar a apresentação na própria requisição, separar as telas principais e reutilizar os controles de edição que já implementam os fluxos do CMS.

A aplicação usa PHP, PDO e MySQL. As páginas públicas, scripts de curso, login e CMS continuam nos mesmos endereços. A configuração existente do banco e os usuários, papéis, autores, posts, categorias, comentários, mídias e páginas permanecem compartilhados. Não há migração ou segundo login. Google via Appwrite, captcha, publicação agendada, TinyMCE e serviços de backup continuam nos fluxos originais.

| Arquivos novos | Responsabilidade |
|---|---|
| mobile/bootstrap.php | MobileUI, constante MOBILE_UI, seleção dos assets e cabeçalhos |
| mobile/views/shell.php | Cabeçalho, barra inferior, menu e diálogos de conta |
| mobile/views/home.php, blog.php, feed.php | Início, descoberta e cartões de leitura |
| mobile/views/dashboard.php | Visão geral do Estúdio |
| mobile/src/device.js | Detecção complementar e troca manual em ambas as versões |
| mobile/src/app.js e app.css | Navegação, busca local, listas, leitura, feedback, temas e instalação |
| mobile/src/quest.css e quest.config.cjs | Estilos das atividades |
| mobile/assets/ | Saídas minificadas, ícones, Chart.js 4.4.7 e licenças |
| mobile/manifest.webmanifest, mobile/offline.html e mobile-sw.js na raiz | Instalação, fallback e atualizações |

O bootstrap é incluído por admin/modules/Auth.php e pela entrada do blog. A camada móvel tem navegação e telas próprias. O artigo, os cursos, os formulários e diversas telas secundárias do CMS compartilham marcação e controles com o desktop, com composição e estilos móveis. Listas extensas usam cartões e filtros onde aplicável. A pesquisa local filtra somente os registros carregados. Não foram criados módulos de calendário, perfil ou agendamento independentes. O agendamento de posts permanece no editor.

## Arquivos existentes alterados

- index.php, blog/index.php, pages/links.php, csharp/index.php, php/index.php, login.php
- templates/header.php, footer.php, blog-post.php e comments.php
- admin/dashboard.php, admin/login.php e admin/partials/sidebar.php
- admin/pages/about.php, accesses.php, backups.php, categories.php, images.php, pages.php, posts.php, settings.php, site-items.php, slides.php e users.php
- admin/modules/Auth.php, Image.php e Post.php, db/config.php, .htaccess e README.md
- Fora do projeto, o virtual host Nginx de chiapettadev.me em /etc/nginx/sites-enabled/

## Seleção e navegação

1. O servidor prioriza cd_view, escolha manual por 180 dias, depois cd_device, estimativa por 30 minutos. Só aceita mobile e desktop.
2. Sem preferência, avalia Sec-CH-UA-Mobile, User-Agent e largura disponível para tablets. Na ausência de sinais usa desktop.
3. device.js considera toque, ponteiro, tela, viewport, iPad em modo Mac e smartphones dobráveis. Tablets com lado curto até 1024 px normalmente recebem mobile. A correção automática ocorre em GET fora de /auth/, após confirmar o cookie, com intervalo mínimo de dez segundos via sessionStorage. Não há rota paralela nem redirecionamento para outro domínio.
4. Em Conta e preferências escolha Usar versão desktop ou Detectar dispositivo automaticamente. No desktop use Versão móvel. Salve edições antes de trocar. Com cookies bloqueados a preferência não persiste.

## Instalação e operação

Use o ambiente PHP e MySQL existente com HTTPS e raiz do site preservada. Testado em PHP 8.5. Publique a pasta mobile e mobile-sw.js junto das alterações PHP. Os arquivos compilados estão incluídos. Para recompilar a partir da raiz em ambiente de desenvolvimento use Node com as ferramentas abaixo.

```sh
npx --yes esbuild@0.28.2 mobile/src/device.js mobile/src/app.js mobile/src/app.css mobile/src/writer.js mobile/src/writer.css --minify --outdir=mobile/assets
npx --yes tailwindcss@3.4.19 -c mobile/src/quest.config.cjs --content ./php/index.php -i mobile/src/quest.css -o mobile/assets/quest.css --minify
```

Recompile Quest ao alterar suas classes. Preserve licenças ao atualizar bibliotecas. Os assets do bootstrap recebem versão pelo hash. Imagens secundárias usam carregamento tardio. A verificação das tabelas agrupa a consulta ao catálogo do MySQL.

Em Nginx, preserve as regras abaixo se o CloudPanel regenerar o virtual host. Posicione o bloqueio antes das expressões regulares de arquivos estáticos e PHP. Valide com nginx -t antes de recarregar. Apache usa .htaccess. Não habilite cache compartilhado de HTML no proxy ou CDN.

```nginx
location = /mobile-sw.js {
    add_header Cache-Control "no-store" always;
    add_header Service-Worker-Allowed "/" always;
    try_files $uri =404;
}
location ~* ^/(mobile/(src|views|bootstrap\.php)|MOBILE\.md|admin/uploads/.*\.php) { return 404; }
```

## PWA e segurança

Abra Conta e preferências e escolha Instalar aplicativo. No iOS use Compartilhar e Adicionar à Tela de Início quando disponível. O manifesto usa standalone e escopo raiz. O worker instalado também pode controlar abas desktop na mesma origem. Só intercepta navegações GET locais, tenta a rede e usa a página estática em falha de conexão. Não permite edição offline. Ao alterar o fallback incremente a versão no worker. O usuário pode aplicar a atualização após salvar. Não há serviço de inscrições push configurado e nenhuma permissão é solicitada. Veja o [guia de instalação da MDN](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Making_PWAs_installable).

O HTML usa private e no-store com Vary por cookie, agente e hints. A escolha de tela jamais concede acesso. A sessão PHP usa HttpOnly, SameSite Lax e Secure sob HTTPS quando iniciada pelo módulo Auth. Os formulários alterados validam token de sessão em POST. Categorias mantém seu próprio token. Requisições assíncronas preservam seus contratos e a verificação de origem em Auth complementa os tokens. Continue validando papel e propriedade no servidor, parametrizando SQL, escapando dados na saída e verificando o arquivo recebido. Veja as [orientações da OWASP sobre CSRF](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html).

## Validação desta entrega

- PHP lint, nginx -t e testes de seleção com oito identificadores incluindo Samsung e Edge.
- Playwright em Chromium, Firefox e WebKit. Em cada motor, 28 rotas em 320, 360, 375, 390, 414, 430, 768, 1024 e paisagem 844 × 390. Sem estouro horizontal detectado na matriz. Menu, índice, filtro e inicialização de três editores verificados. Foram usadas páginas renderizadas localmente com sessão de teste no CMS e em curso autenticado. A matriz bloqueou POST e não equivale a testes completos de escrita pelo navegador.
- Regressão de 18 rotas desktop no Chromium. Troca de modo preservou a consulta e o identificador de sessão. Testados registro do worker, queda e retorno da conexão. Cache Storage continha apenas /mobile/offline.html.
- Em tabelas temporárias MySQL na mesma conexão foram testados cadastro, login válido e inválido, restrição de leitor, criação, edição e exclusão de rascunho, bloqueio de edição e exclusão por outro autor. Validação de imagem e rejeição de extensão incompatível. POST em /entrar retornou 403 com token inválido e 200 com token válido e campos incompletos nos dois modos.
- Para repetir, percorra início, blog, artigo, dois logins, links, serviços, sobre, termos, privacidade, slides e os dois cursos. No CMS cubra painel, posts, páginas e slides com seus três editores, categorias, mídia, usuários, acessos, configurações, aparência, backups e sobre. Reserve testes de gravação para dados isolados.

| Lighthouse móvel em laboratório | Desempenho | Acessibilidade | Boas práticas | LCP | CLS | TBT |
|---|---:|---:|---:|---:|---:|---:|
| Início antes da otimização | 83 | 98 | 77 | 4,5 s | 0 | 120 ms |
| Início otimizado | 99 | 100 | 77 | 1,4 s | 0 | 130 ms |
| Artigo sobre Python | 95 | 100 | 77 | 1,4 s | 0,073 | 220 ms |

Medições pontuais no servidor local. Restam avisos de terceiros e de restauração de navegação. Não há INP de campo nem certificação [WCAG 2.2 AA](https://www.w3.org/TR/WCAG22/). Verificar leitores de tela, aparelhos físicos, instalação e atualizações, Safari, Chrome, Samsung Internet e Edge comerciais. Não foram concluídos OAuth com conta real, envio externo, restauração de backups, auditoria exaustiva de segurança ou CRUD de todos os módulos.

## Editor de posts no celular

Em admin/pages/posts.php, mobile/views/writer.php carrega writer.js e writer.css antes da inicialização do TinyMCE. O modo Escrever mantém título, texto e contagem de palavras na área útil da tela. Revisar mostra os controles originais de publicação, imagem, categorias, tags, endereço e resumo. Use os mesmos campos para as duas etapas. Não recrie o iframe durante a troca. A versão de edição impede que uma resposta atrasada confirme alterações ainda pendentes. Teste a troca Visual/HTML, o retorno da revisão, imagens, a validação e o envio com e sem teclado virtual.
