<?php
require_once __DIR__ . "/../admin/modules/Auth.php";
Auth::requireFormToken();
require_once __DIR__ . "/../admin/modules/Captcha.php";

$phpQuestError = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "php_quest_login") {
    if (!Captcha::verify("php_quest_login", $_POST["captcha_answer"] ?? "")) {
        $phpQuestError = "Confirme o captcha corretamente.";
    } else {
        $phpQuestResult = Auth::login($_POST["username"] ?? "", $_POST["password"] ?? "");
        if ($phpQuestResult["success"]) {
            header("Location: /php/");
            exit;
        }
        $phpQuestError = $phpQuestResult["message"] ?? "Não foi possível entrar.";
    }
}

$phpQuestUser = Auth::getCurrentUser();
if ($phpQuestUser) {
    if (empty($_SESSION["course_progress_csrf"])) {
        $_SESSION["course_progress_csrf"] = bin2hex(random_bytes(32));
    }
    $courseProgressCsrf = $_SESSION["course_progress_csrf"];
} else {
    $courseProgressCsrf = "";
}
?>
<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-9305720517203277"
        crossorigin="anonymous"></script>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-2MY42MNGZ0"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag("js", new Date());
        gtag("config", "G-2MY42MNGZ0");
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>PHP Quest - Aprenda PHP Brincando</title>

    <?php if (MOBILE_UI): ?>
    <link rel="stylesheet" href="<?= MobileUI::asset('quest.css') ?>">
    <?php else: ?>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        php: {
                            light: '#8892be',
                            DEFAULT: '#4F5B93',
                            dark: '#2d3356',
                            accent: '#6181e8',
                            glow: '#00f2fe'
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        mono: ['Fira Code', 'Consolas', 'monospace']
                    }
                }
            }
        }
    </script>

    <?php endif; ?>
    <!-- Google Fonts & Font Awesome -->
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #0b0f19;
            color: #f1f5f9;
        }

        .code-font {
            font-family: 'Fira Code', monospace;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #111827;
        }
        ::-webkit-scrollbar-thumb {
            background: #374151;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #4F5B93;
        }

        /* Glassmorphism */
        .glass-panel {
            background: rgba(17, 24, 39, 0.75);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .glass-panel-glow {
            background: rgba(17, 24, 39, 0.85);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(79, 91, 147, 0.4);
            box-shadow: 0 0 25px rgba(79, 91, 147, 0.2);
        }

        /* Animations */
        @keyframes pulseGlow {
            0%, 100% { box-shadow: 0 0 15px rgba(79, 91, 147, 0.4); }
            50% { box-shadow: 0 0 30px rgba(97, 129, 232, 0.7); }
        }

        .pulse-glow {
            animation: pulseGlow 3s infinite ease-in-out;
        }

        .code-blank {
            display: inline-block;
            min-width: 90px;
            padding: 2px 10px;
            margin: 0 4px;
            border-bottom: 2px dashed #6181e8;
            background: rgba(97, 129, 232, 0.15);
            color: #38bdf8;
            border-radius: 4px;
            font-weight: bold;
            transition: all 0.2s ease;
        }

        .code-blank.filled {
            border-bottom-style: solid;
            background: rgba(16, 185, 129, 0.2);
            color: #34d399;
            border-color: #10b981;
        }

        .code-blank.error {
            background: rgba(239, 68, 68, 0.2);
            color: #f87171;
            border-color: #ef4444;
            animation: shake 0.4s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-6px); }
            40%, 80% { transform: translateX(6px); }
        }

        /* Confetti Canvas */
        #confetti-canvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            pointer-events: none;
            z-index: 999;
        }
        /* Mobile study experience */
        @media (max-width: 767px) {
            html, body { max-width: 100%; overflow-x: hidden; }
            header .max-w-7xl { gap: .7rem; }
            header .brand-copy, header h1 { min-width: 0; }
            .php-stats-bar { order: 3; width: 100%; overflow-x: auto; justify-content: space-between; gap: .8rem; scrollbar-width: none; }
            .php-stats-bar::-webkit-scrollbar { display: none; }
            .php-header-controls { margin-left: auto; gap: .35rem; }
            .php-header-controls button, .php-header-controls #cloud-status { min-height: 42px; }
            #cloud-status { padding-left: .65rem; padding-right: .65rem; }
            .tab-btn { flex: 0 0 auto; min-height: 44px; white-space: nowrap; }
            main { padding-left: .75rem !important; padding-right: .75rem !important; }
            .glass-panel, .glass-panel-glow { border-radius: 1rem !important; }
            #code-editor-container { padding: .9rem !important; font-size: .75rem !important; min-height: 180px !important; }
            #code-tokens button { min-height: 44px; padding: .65rem .8rem !important; }
            .php-challenge-actions { flex-wrap: wrap; gap: .6rem; }
            .php-challenge-actions > button:nth-child(2) { order: -1; flex: 1 0 100%; max-width: none; min-height: 48px; }
            .php-challenge-actions > button:first-child, .php-challenge-actions > button:last-child { flex: 1; justify-content: center; min-height: 44px; }
            #auth-screen { overflow-y: auto; justify-content: flex-start; padding-top: 2rem; padding-bottom: 2rem; }
            #auth-screen input, #auth-screen button { min-height: 44px; }
            pre, table { max-width: 100%; }
        }
        @media (max-width: 390px) {
            #cloud-status span { display: none; }
            .php-header-controls { width: 100%; justify-content: flex-end; }
        }
    </style>
<?php MobileUI::head('course'); ?>
</head>
<body class="min-h-screen flex flex-col justify-between selection:bg-php-accent selection:text-white<?= MOBILE_UI ? ' m-app m-course' : '' ?>">
<?php if (MOBILE_UI) { $mobileArea='course'; include __DIR__.'/../mobile/views/shell.php'; } ?>

    <!-- AUTH SCREEN OVERLAY -->
    <div id="auth-screen" class="<?= $phpQuestUser ? 'hidden ' : '' ?>fixed inset-0 bg-[#0b0f19] z-[100] flex items-center justify-center p-4 flex-col transition-all duration-300">
        <div class="mb-8 text-center">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-tr from-php-dark via-php to-php-accent flex items-center justify-center text-white font-bold text-3xl shadow-lg shadow-php/30 mb-4">
                <i class="fa-brands fa-php"></i>
            </div>
            <h1 class="text-3xl font-extrabold text-white">PHP Quest</h1>
            <p class="text-slate-400 mt-2">Faça login para salvar seu progresso na nuvem</p>
        </div>

        <div class="glass-panel-glow max-w-sm w-full rounded-2xl p-6 border border-slate-700">
            <form id="auth-form" class="space-y-4" method="POST" action="/php/">
                <input type="hidden" name="_form_token" value="<?= Auth::formToken() ?>">
                <input type="hidden" name="action" value="php_quest_login">
                <div id="auth-error" class="<?= $phpQuestError === '' ? 'hidden ' : '' ?>bg-red-500/20 text-red-400 border border-red-500/50 rounded-xl p-3 text-xs font-medium text-center"><?= htmlspecialchars($phpQuestError) ?></div>

                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Email</label>
                    <input type="email" id="auth-email" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autocomplete="email" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-php-accent" placeholder="dev@php.com">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Senha</label>
                    <input type="password" id="auth-password" name="password" required autocomplete="current-password" minlength="6" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-php-accent" placeholder="••••••••">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Quanto é <?= htmlspecialchars(Captcha::getQuestion("php_quest_login")) ?>?</label>
                    <input type="number" name="captcha_answer" required inputmode="numeric" autocomplete="off" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-php-accent">
                </div>
                <button type="submit" id="auth-submit-btn" class="w-full py-3 mt-2 rounded-xl bg-gradient-to-r from-php to-php-accent hover:from-php-accent hover:to-indigo-500 text-white font-bold text-sm shadow-lg transition-all flex justify-center items-center gap-2">
                    <i class="fa-solid fa-right-to-bracket"></i> Entrar
                </button>
            </form>
            <div class="mt-5 text-center">
                <button type="button" onclick="window.toggleAuthMode()" id="auth-toggle-text" class="text-xs text-slate-400 hover:text-php-accent transition-colors">
                    Não tem uma conta? <span class="font-bold">Criar Conta</span>
                </button>
            </div>
        </div>
    </div>

    <canvas id="confetti-canvas"></canvas>

    <!-- Top Navigation Header -->
    <header class="sticky top-0 z-50 glass-panel border-b border-slate-800 px-4 lg:px-8 py-3">
        <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-4">
            
            <!-- Logo -->
            <div class="flex items-center gap-3 cursor-pointer" onclick="switchTab('map')">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-php-dark via-php to-php-accent flex items-center justify-center text-white font-bold text-xl shadow-lg shadow-php/30">
                    <i class="fa-brands fa-php text-2xl"></i>
                </div>
                <div>
                    <h1 class="font-extrabold text-lg tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white via-indigo-200 to-php-accent">
                        PHP Quest
                    </h1>
                    <p class="text-xs text-slate-400">Jornada Interativa de PHP & PDO</p>
                </div>
            </div>

            <!-- Stats Bar (Gamification) -->
            <div class="php-stats-bar flex items-center gap-3 sm:gap-6 bg-slate-900/80 px-4 py-2 rounded-2xl border border-slate-800 text-xs sm:text-sm">
                
                <!-- Level -->
                <div class="flex items-center gap-2" title="Nível do Jogador">
                    <span class="w-7 h-7 rounded-lg bg-indigo-500/20 text-indigo-400 border border-indigo-500/30 flex items-center justify-center font-bold" id="user-level">
                        1
                    </span>
                    <div class="hidden sm:block">
                        <div class="text-[10px] text-slate-400 uppercase font-semibold">Nível</div>
                        <div class="font-bold text-white" id="user-rank">Novato</div>
                    </div>
                </div>

                <div class="h-6 w-px bg-slate-800"></div>

                <!-- XP Bar -->
                <div class="flex items-center gap-2 min-w-[100px] sm:min-w-[140px]" title="Experiência">
                    <i class="fa-solid fa-bolt text-yellow-400"></i>
                    <div class="w-full">
                        <div class="flex justify-between text-[10px] mb-1 font-mono">
                            <span class="text-slate-400">XP</span>
                            <span class="text-yellow-400 font-bold" id="xp-text">0/100</span>
                        </div>
                        <div class="w-full bg-slate-800 h-2 rounded-full overflow-hidden">
                            <div id="xp-bar" class="bg-gradient-to-r from-yellow-500 to-amber-300 h-full w-0 transition-all duration-500"></div>
                        </div>
                    </div>
                </div>

                <div class="h-6 w-px bg-slate-800"></div>

                <!-- Vidas (Hearts) -->
                <div class="flex items-center gap-1.5" title="Vidas Restantes">
                    <i class="fa-solid fa-heart text-red-500 animate-pulse"></i>
                    <span class="font-bold text-red-400 font-mono" id="lives-count">3</span>
                </div>

                <div class="h-6 w-px bg-slate-800"></div>

                <!-- Streak -->
                <div class="flex items-center gap-1.5" title="Sequência de Acertos">
                    <i class="fa-solid fa-fire text-orange-500"></i>
                    <span class="font-bold text-orange-400 font-mono" id="streak-count">0</span>
                </div>
            </div>

            <!-- Header Controls -->
            <div class="php-header-controls flex items-center gap-2">
                <!-- Indicador de Status da Nuvem -->
                <div id="cloud-status" class="flex items-center gap-2 text-[10px] sm:text-xs font-medium text-slate-400 px-3 py-2 rounded-xl bg-slate-900 border border-slate-700" title="Status de Sincronização em Nuvem">
                    <i class="fa-solid fa-cloud text-slate-500"></i> <span>Offline</span>
                </div>
                
                <button onclick="window.logoutUser()" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 transition-all border border-slate-700" title="Sair (Logout)">
                    <i class="fa-solid fa-right-from-bracket text-sm"></i>
                </button>
                <button id="sound-btn" onclick="toggleSound()" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 transition-all border border-slate-700" title="Alternar Som">
                    <i class="fa-solid fa-volume-high text-sm"></i>
                </button>
                <button onclick="resetProgress()" class="p-2 rounded-xl bg-slate-800 hover:bg-red-900/40 hover:text-red-400 text-slate-400 transition-all border border-slate-700" title="Reiniciar Progresso">
                    <i class="fa-solid fa-rotate-right text-sm"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Navigation Drawer / Tabs Bar -->
    <div class="max-w-7xl mx-auto w-full px-4 pt-4">
        <div class="flex border-b border-slate-800 gap-2 overflow-x-auto pb-px">
            <button onclick="switchTab('map')" id="tab-map" class="tab-btn active px-4 py-2.5 rounded-t-xl font-medium text-sm flex items-center gap-2 border-b-2 border-php-accent text-php-accent bg-slate-900/50">
                <i class="fa-solid fa-map-location-dot"></i>
                <span>Trilha de Missões</span>
            </button>
            <button onclick="switchTab('playground')" id="tab-playground" class="tab-btn px-4 py-2.5 rounded-t-xl font-medium text-sm flex items-center gap-2 text-slate-400 hover:text-white transition-all">
                <i class="fa-solid fa-code"></i>
                <span>IDE & Desafio</span>
            </button>
            <button onclick="switchTab('pdo-sim')" id="tab-pdo-sim" class="tab-btn px-4 py-2.5 rounded-t-xl font-medium text-sm flex items-center gap-2 text-slate-400 hover:text-white transition-all">
                <i class="fa-solid fa-database"></i>
                <span>Simulador PDO & MySQL</span>
            </button>
            <button onclick="switchTab('badges')" id="tab-badges" class="tab-btn px-4 py-2.5 rounded-t-xl font-medium text-sm flex items-center gap-2 text-slate-400 hover:text-white transition-all">
                <i class="fa-solid fa-trophy"></i>
                <span>Conquistas</span>
            </button>
            <button onclick="switchTab('cheatsheet')" id="tab-cheatsheet" class="tab-btn px-4 py-2.5 rounded-t-xl font-medium text-sm flex items-center gap-2 text-slate-400 hover:text-white transition-all">
                <i class="fa-solid fa-book-bookmark"></i>
                <span>Guia Rápido PHP</span>
            </button>
        </div>
    </div>

    <!-- MAIN CONTENT AREA -->
    <main class="max-w-7xl mx-auto w-full p-4 lg:p-6 flex-1">

        <!-- ================= MAP TAB ================= -->
        <section id="view-map" class="tab-view space-y-8">
            <!-- Hero Banner -->
            <div class="glass-panel-glow rounded-3xl p-6 md:p-8 relative overflow-hidden">
                <div class="absolute right-0 top-0 bottom-0 w-1/3 opacity-10 bg-[radial-gradient(#4F5B93_1px,transparent_1px)] [background-size:16px_16px] pointer-events-none"></div>
                <div class="max-w-2xl relative z-10 space-y-4">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                        🚀 Aprenda PHP na Prática
                    </span>
                    <h2 class="text-3xl md:text-4xl font-extrabold text-white leading-tight">
                        Domine PHP, POO e Banco de Dados com <span class="text-php-accent">PDO</span>
                    </h2>
                    <p class="text-slate-300 text-sm md:text-base">
                        Resolva desafios interativos, monte blocos de código real, previna SQL Injection e construa aplicações orientadas a objetos com feedback instantâneo.
                    </p>
                    <div class="flex flex-wrap gap-4 pt-2">
                        <button onclick="continueJourney()" class="px-6 py-3 rounded-xl bg-gradient-to-r from-php to-php-accent hover:from-php-accent hover:to-indigo-500 text-white font-bold text-sm shadow-lg shadow-php/40 transition-all flex items-center gap-2 transform hover:-translate-y-0.5">
                            <i class="fa-solid fa-play"></i>
                            <span id="map-hero-btn-text">Continuar Próxima Missão</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Modules & Levels List -->
            <div class="space-y-10" id="modules-container">
                <!-- Dynamic module rendering handled by JS -->
            </div>
        </section>

        <!-- ================= PLAYGROUND / IDE TAB ================= -->
        <section id="view-playground" class="tab-view hidden space-y-6">
            
            <!-- Challenge Header Bar -->
            <div class="glass-panel rounded-2xl p-5 border border-slate-800 flex flex-wrap justify-between items-center gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span id="challenge-module-tag" class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-indigo-900/60 text-indigo-300 border border-indigo-700/50">Módulo 1</span>
                        <span id="challenge-diff-tag" class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-emerald-900/60 text-emerald-300 border border-emerald-700/50">Fácil</span>
                    </div>
                    <h2 id="challenge-title" class="text-xl md:text-2xl font-bold text-white">Carregando Desafio...</h2>
                </div>

                <div class="flex items-center gap-3">
                    <button onclick="openHint()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-300 font-medium text-xs md:text-sm border border-slate-700 flex items-center gap-2 transition-all">
                        <i class="fa-regular fa-lightbulb text-amber-400"></i>
                        <span>Pedir Dica (-10 XP)</span>
                    </button>
                    <button onclick="resetCurrentChallenge()" class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs md:text-sm border border-slate-700" title="Reiniciar Código">
                        <i class="fa-solid fa-rotate"></i>
                    </button>
                </div>
            </div>

            <!-- IDE Layout (Grid) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                
                <!-- Left Column: Challenge Description & Code Editor -->
                <div class="lg:col-span-7 space-y-6">
                    
                    <!-- Description Box -->
                    <div class="glass-panel rounded-2xl p-6 border border-slate-800 space-y-4">
                        <h3 class="font-bold text-slate-200 text-sm flex items-center gap-2">
                            <i class="fa-solid fa-bullseye text-php-accent"></i>
                            <span>Objetivo da Missão</span>
                        </h3>
                        <p id="challenge-desc" class="text-slate-300 text-sm leading-relaxed">
                            Descrição da tarefa...
                        </p>

                        <!-- Concept Callout -->
                        <div id="challenge-concept" class="bg-indigo-950/40 border-l-4 border-php-accent p-4 rounded-r-xl text-xs text-indigo-200 leading-relaxed space-y-1">
                            <!-- Dynamic concept explanation -->
                        </div>
                    </div>

                    <!-- Code Workspace / Editor -->
                    <div class="glass-panel rounded-2xl overflow-hidden border border-slate-800 shadow-2xl">
                        <!-- Code Window Header -->
                        <div class="bg-slate-900/90 px-4 py-3 border-b border-slate-800 flex justify-between items-center text-xs">
                            <div class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-red-500/80 inline-block"></span>
                                <span class="w-3 h-3 rounded-full bg-yellow-500/80 inline-block"></span>
                                <span class="w-3 h-3 rounded-full bg-green-500/80 inline-block"></span>
                                <span class="ml-2 font-mono text-slate-400 flex items-center gap-1.5">
                                    <i class="fa-brands fa-php text-php-accent"></i>
                                    <span id="challenge-filename">desafio.php</span>
                                </span>
                            </div>
                            <span class="text-slate-500 font-mono text-[10px]">PHP 8.2 (Simulated)</span>
                        </div>

                        <!-- Code Editor Area -->
                        <div class="p-5 bg-slate-950 font-mono text-sm leading-relaxed overflow-x-auto min-h-[220px]" id="code-editor-container">
                            <!-- Dynamic Code Template with blanks or interactive slots -->
                        </div>

                        <!-- Code Tokens / Block Selector (Drag or Click) -->
                        <div class="bg-slate-900/70 p-4 border-t border-slate-800 space-y-2">
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider flex justify-between">
                                <span>Blocos de Código Disponíveis:</span>
                                <span class="text-[10px] text-slate-500">Clique para preencher as lacunas</span>
                            </div>
                            <div id="code-tokens" class="flex flex-wrap gap-2 pt-1">
                                <!-- Dynamic token buttons -->
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="php-challenge-actions flex justify-between items-center gap-4">
                        <button onclick="prevChallenge()" id="btn-prev-challenge" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-medium text-xs md:text-sm border border-slate-700 transition-all flex items-center gap-2">
                            <i class="fa-solid fa-arrow-left"></i>
                            <span>Anterior</span>
                        </button>

                        <button onclick="executeCode()" class="flex-1 max-w-xs py-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-bold text-sm shadow-lg shadow-emerald-900/40 transition-all flex items-center justify-center gap-2 transform active:scale-95">
                            <i class="fa-solid fa-play"></i>
                            <span>Executar e Verificar</span>
                        </button>

                        <button onclick="nextChallenge()" id="btn-next-challenge" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-medium text-xs md:text-sm border border-slate-700 transition-all flex items-center gap-2">
                            <span>Próximo</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>

                </div>

                <!-- Right Column: Terminal Console & Live PHP Visualizer -->
                <div class="lg:col-span-5 space-y-6">
                    
                    <!-- Execution Console / Terminal -->
                    <div class="glass-panel rounded-2xl overflow-hidden border border-slate-800 flex flex-col h-[300px]">
                        <div class="bg-slate-900 px-4 py-2.5 border-b border-slate-800 flex justify-between items-center">
                            <span class="text-xs font-semibold text-slate-300 flex items-center gap-2">
                                <i class="fa-solid fa-terminal text-emerald-400"></i>
                                <span>Console de Saída PHP</span>
                            </span>
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        </div>
                        <div id="terminal-output" class="p-4 bg-slate-950 font-mono text-xs flex-1 overflow-y-auto text-slate-300 space-y-2">
                            <div class="text-slate-500 italic">// O resultado da execução do seu script aparecerá aqui...</div>
                        </div>
                    </div>

                    <!-- Object / Database State Inspector Box -->
                    <div class="glass-panel rounded-2xl p-5 border border-slate-800 space-y-3">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                            <i class="fa-solid fa-microchip text-indigo-400"></i>
                            <span>Inspecção de Memória / Estado</span>
                        </h4>

                        <!-- Dynamic Inspector Panel -->
                        <div id="state-inspector" class="bg-slate-950 rounded-xl p-3 border border-slate-800 font-mono text-xs text-slate-300 min-h-[120px]">
                            <p class="text-slate-500 italic text-center py-6">Nenhum objeto ou banco de dados ativo no desafio atual.</p>
                        </div>
                    </div>

                </div>
            </div>

        </section>

        <!-- ================= PDO & DATABASE SIMULATOR TAB ================= -->
        <section id="view-pdo-sim" class="tab-view hidden space-y-6">
            
            <div class="glass-panel-glow rounded-3xl p-6 md:p-8 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-indigo-600/30 text-indigo-400 border border-indigo-500/30 flex items-center justify-center text-2xl font-bold">
                        <i class="fa-solid fa-database"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-white">Simulador Interativo de PDO & MySQL</h2>
                        <p class="text-slate-300 text-xs md:text-sm">Veja como o PHP se comunica com o banco de dados usando `PDO::prepare()`, `execute()` e `fetchAll()`.</p>
                    </div>
                </div>
            </div>

            <!-- Interactive PDO Playground -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                
                <!-- Query Configurator Left -->
                <div class="lg:col-span-6 glass-panel rounded-2xl p-6 border border-slate-800 space-y-5">
                    <h3 class="font-bold text-slate-200 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-sliders text-php-accent"></i>
                        <span>Configurar Consulta PDO</span>
                    </h3>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-400 mb-1">Escolha a Operação PDO:</label>
                            <select id="pdo-op-select" onchange="updatePdoSim()" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:outline-none focus:border-php-accent">
                                <option value="select">SELECT * FROM usuarios WHERE id = :id (Prepared Statement)</option>
                                <option value="insert">INSERT INTO usuarios (nome, email, xp) VALUES (...) </option>
                                <option value="unsafe">SELECT inseguro com concatenação (Vulnerável a SQLi!)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-400 mb-1">Parâmetro de Entrada (User Input):</label>
                            <input type="text" id="pdo-input-param" value="1" oninput="updatePdoSim()" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-sm font-mono text-emerald-400 focus:outline-none focus:border-php-accent" placeholder="Digite um valor...">
                        </div>

                        <!-- Generated PHP PDO Code Preview -->
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="text-xs font-medium text-slate-400">Código PHP/PDO Gerado:</label>
                                <span class="text-[10px] text-indigo-400 font-mono">PDO::FETCH_ASSOC</span>
                            </div>
                            <pre id="pdo-code-preview" class="p-4 bg-slate-950 rounded-xl border border-slate-800 font-mono text-xs text-sky-300 overflow-x-auto">
// Código PDO aparecerá aqui...
                            </pre>
                        </div>

                        <button onclick="runPdoSimulation()" class="w-full py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-php-accent hover:from-indigo-500 hover:to-sky-500 text-white font-bold text-sm shadow-lg transition-all flex items-center justify-center gap-2">
                            <i class="fa-solid fa-bolt"></i>
                            <span>Executar PDO no Banco de Dados Virtual</span>
                        </button>
                    </div>
                </div>

                <!-- Live Database View Right -->
                <div class="lg:col-span-6 glass-panel rounded-2xl p-6 border border-slate-800 space-y-5 flex flex-col justify-between">
                    <div>
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="font-bold text-slate-200 text-sm flex items-center gap-2">
                                <i class="fa-solid fa-table text-emerald-400"></i>
                                <span>Tabela MySQL Virtual: <code class="text-xs text-slate-400">usuarios</code></span>
                            </h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-950 text-emerald-400 border border-emerald-800">Conectado via PDO</span>
                        </div>

                        <!-- MySQL Table Visualizer -->
                        <div class="overflow-x-auto rounded-xl border border-slate-800 bg-slate-950">
                            <table class="w-full text-left font-mono text-xs">
                                <thead class="bg-slate-900 text-slate-400 border-b border-slate-800">
                                    <tr>
                                        <th class="p-3">id</th>
                                        <th class="p-3">nome</th>
                                        <th class="p-3">email</th>
                                        <th class="p-3">xp</th>
                                    </tr>
                                </thead>
                                <tbody id="virtual-db-table" class="divide-y divide-slate-800 text-slate-300">
                                    <!-- Dynamic rows -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- PDO Execution Diagnostic Result -->
                    <div id="pdo-sim-result" class="p-4 rounded-xl bg-slate-900 border border-slate-800 text-xs font-mono space-y-2">
                        <span class="text-slate-400 block font-semibold">// Status do Comando:</span>
                        <p class="text-emerald-400">Aguardando execução da consulta...</p>
                    </div>

                </div>

            </div>

        </section>

        <!-- ================= ACHIEVEMENTS / BADGES TAB ================= -->
        <section id="view-badges" class="tab-view hidden space-y-6">
            <div class="glass-panel rounded-2xl p-6 border border-slate-800 flex justify-between items-center">
                <div>
                    <h2 class="text-2xl font-bold text-white">Galeria de Conquistas</h2>
                    <p class="text-slate-400 text-xs md:text-sm">Desbloqueie selos completando módulos e mantendo sua sequência de aprendizado.</p>
                </div>
                <div class="text-right">
                    <span class="text-xs text-slate-400 block">Conquistas Desbloqueadas</span>
                    <span class="text-2xl font-extrabold text-amber-400" id="unlocked-badges-count">0 / 6</span>
                </div>
            </div>

            <!-- Badges Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" id="badges-grid">
                <!-- Dynamic rendering via JS -->
            </div>
        </section>

        <!-- ================= CHEATSHEET TAB ================= -->
        <section id="view-cheatsheet" class="tab-view hidden space-y-6">
            <div class="glass-panel rounded-2xl p-6 border border-slate-800">
                <h2 class="text-2xl font-bold text-white mb-2">Guia Rápido PHP & PDO</h2>
                <p class="text-slate-400 text-xs md:text-sm">Consulta expressa dos principais conceitos de sintaxe, POO e Banco de Dados.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                
                <!-- Cheatsheet Card 1 -->
                <div class="glass-panel rounded-2xl p-5 border border-slate-800 space-y-3">
                    <h3 class="font-bold text-php-accent text-sm flex items-center gap-2">
                        <i class="fa-solid fa-code"></i>
                        <span>Sintaxe Básica</span>
                    </h3>
                    <pre class="p-3 bg-slate-950 rounded-xl text-xs font-mono text-indigo-300 overflow-x-auto">
&lt;?php
  // Imprimir na tela
  echo "Olá Mundo!";

  // Variáveis ($)
  $nome = "Dev";
  $xp = 100;

  // Concatenação (.)
  echo $nome . " tem " . $xp;
?&gt;</pre>
                </div>

                <!-- Cheatsheet Card 2 -->
                <div class="glass-panel rounded-2xl p-5 border border-slate-800 space-y-3">
                    <h3 class="font-bold text-emerald-400 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-cubes"></i>
                        <span>POO (Classes e Objetos)</span>
                    </h3>
                    <pre class="p-3 bg-slate-950 rounded-xl text-xs font-mono text-emerald-300 overflow-x-auto">
&lt;?php
  class Mago {
    public $nome;
    private $mana = 100;

    public function __construct($nome) {
      $this->nome = $nome;
    }
  }

  $heroi = new Mago("Gandalf");
?&gt;</pre>
                </div>

                <!-- Cheatsheet Card 3 -->
                <div class="glass-panel rounded-2xl p-5 border border-slate-800 space-y-3">
                    <h3 class="font-bold text-amber-400 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-database"></i>
                        <span>PDO & Prepared Statements</span>
                    </h3>
                    <pre class="p-3 bg-slate-950 rounded-xl text-xs font-mono text-amber-200 overflow-x-auto">
&lt;?php
  // Conexão
  $pdo = new PDO("mysql:host=localhost;dbname=game", "user", "pass");

  // Prepared Query (Segura contra SQLi)
  $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
  $stmt->execute([':id' => $id]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);
?&gt;</pre>
                </div>

            </div>
        </section>

    </main>

    <!-- Footer -->
    <footer class="glass-panel border-t border-slate-800 py-6 px-4 text-center text-xs text-slate-500 mt-12">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row justify-between items-center gap-4">
            <p>PHP Quest &copy; 2026 — Aprenda Programação Web e PDO de forma gamificada.</p>
            <div class="flex gap-4">
                <span class="hover:text-slate-300 cursor-pointer" onclick="switchTab('cheatsheet')">Documentação</span>
                <span class="hover:text-slate-300 cursor-pointer" onclick="switchTab('pdo-sim')">Simulador PDO</span>
            </div>
        </div>
    </footer>

    <!-- HINT MODAL DIALOG -->
    <div id="hint-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="glass-panel-glow max-w-md w-full rounded-2xl p-6 border border-amber-500/30 space-y-4">
            <div class="flex items-center gap-3 text-amber-400 font-bold text-lg">
                <i class="fa-solid fa-lightbulb text-2xl"></i>
                <h3>Dica do Mestre PHP</h3>
            </div>
            <p id="hint-modal-text" class="text-slate-200 text-sm leading-relaxed">
                Aqui estará a dica da missão...
            </p>
            <div class="pt-2 flex justify-end">
                <button onclick="closeHint()" class="px-5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-medium text-xs border border-slate-700">
                    Entendi!
                </button>
            </div>
        </div>
    </div>

    <!-- ALERT / CONFIRM MODAL -->
    <div id="alert-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[110] hidden flex items-center justify-center p-4">
        <div class="glass-panel-glow max-w-sm w-full rounded-2xl p-6 border border-slate-700 space-y-4 text-center">
            <h3 id="alert-title" class="text-white font-bold text-lg">Aviso</h3>
            <p id="alert-text" class="text-slate-300 text-sm leading-relaxed"></p>
            <div id="alert-buttons" class="pt-2 flex justify-center gap-3">
                <button onclick="closeAlert()" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-medium text-xs border border-slate-700">OK</button>
            </div>
        </div>
    </div>

    <!-- SITE AUTH AND DATABASE CLOUD -->
    <script>
        window.toggleAuthMode = () => { window.location.href = "/entrar?action=register&redirect=%2Fphp%2F"; };
        window.logoutUser = () => { window.location.href = "/sair?redirect=%2Fphp%2F"; };
        const siteCloudEnabled = <?= $phpQuestUser ? "true" : "false" ?>;
        const siteCloudCsrf = <?= json_encode($courseProgressCsrf) ?>;
        let siteCloudTimer = null;
        function setSiteCloudStatus(icon, text, color) {
            const el = document.getElementById("cloud-status");
            if (el) el.innerHTML = `<i class="fa-solid ${icon} ${color}"></i> <span>${text}</span>`;
        }
        window.saveCloudState = function(state) {
            if (!siteCloudEnabled) return;
            setSiteCloudStatus("fa-cloud-arrow-up fa-spin", "Salvando...", "text-amber-400");
            clearTimeout(siteCloudTimer);
            siteCloudTimer = setTimeout(async () => {
                try {
                    const response = await fetch("/api/course-progress?course=php", {method: "POST", credentials: "same-origin", headers: {"Content-Type": "application/json", "X-CSRF-Token": siteCloudCsrf}, body: JSON.stringify({progress: state})});
                    if (!response.ok) throw new Error();
                    setSiteCloudStatus("fa-cloud-check", "Salvo na nuvem", "text-emerald-400");
                } catch (error) { setSiteCloudStatus("fa-cloud-xmark", "Erro na nuvem", "text-red-400"); }
            }, 350);
        };
        window.loadSiteCloudState = async function() {
            if (!siteCloudEnabled) return;
            setSiteCloudStatus("fa-cloud-arrow-down fa-spin", "Carregando...", "text-sky-400");
            try {
                const response = await fetch("/api/course-progress?course=php", {credentials: "same-origin"});
                if (!response.ok) throw new Error();
                const data = await response.json();
                if (data.progress) window.mergeCloudData(data.progress); else window.saveCloudState(gameState);
                setSiteCloudStatus("fa-cloud-check", "Salvo na nuvem", "text-emerald-400");
            } catch (error) { setSiteCloudStatus("fa-cloud-xmark", "Modo local", "text-red-400"); }
        };
    </script>

    <!-- FIREBASE CLOUD AUTH & STORAGE MODULE -->
    <script type="module">
        import { initializeApp } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-app.js";
        import { getAuth, signInAnonymously, signInWithCustomToken, onAuthStateChanged, signInWithEmailAndPassword, createUserWithEmailAndPassword, signOut } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-auth.js";
        import { getFirestore, doc, getDoc, setDoc } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-firestore.js";

        const appId = typeof __app_id !== 'undefined' ? __app_id : 'php-quest-default';
        const firebaseConfigStr = typeof __firebase_config !== 'undefined' ? __firebase_config : null;

        window.isCloudAuthActive = false;

        if (firebaseConfigStr) {
            try {
                const firebaseConfig = JSON.parse(firebaseConfigStr);
                const app = initializeApp(firebaseConfig);
                const auth = getAuth(app);
                const db = getFirestore(app);

                window.db = db;
                window.auth = auth;
                
                const authScreen = document.getElementById('auth-screen');
                const authForm = document.getElementById('auth-form');
                const authEmail = document.getElementById('auth-email');
                const authPassword = document.getElementById('auth-password');
                const authSubmitBtn = document.getElementById('auth-submit-btn');
                const authToggleText = document.getElementById('auth-toggle-text');
                const authError = document.getElementById('auth-error');
                
                window.isLoginMode = true;

                window.toggleAuthMode = () => {
                    window.isLoginMode = !window.isLoginMode;
                    authSubmitBtn.innerHTML = window.isLoginMode ? '<i class="fa-solid fa-right-to-bracket"></i> Entrar' : '<i class="fa-solid fa-user-plus"></i> Registrar';
                    authToggleText.innerHTML = window.isLoginMode ? 
                        'Não tem uma conta? <span class="font-bold">Criar Conta</span>' : 
                        'Já tem uma conta? <span class="font-bold">Fazer Login</span>';
                    authError.classList.add('hidden');
                };

                authForm.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const email = authEmail.value;
                    const password = authPassword.value;
                    authError.classList.add('hidden');
                    authSubmitBtn.disabled = true;
                    authSubmitBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Aguarde...';

                    try {
                        if (window.isLoginMode) {
                            await signInWithEmailAndPassword(auth, email, password);
                        } else {
                            await createUserWithEmailAndPassword(auth, email, password);
                        }
                    } catch (error) {
                        let msg = "Erro na autenticação.";
                        if (error.code === 'auth/invalid-credential' || error.code === 'auth/wrong-password' || error.code === 'auth/user-not-found') msg = "Email ou senha incorretos.";
                        else if (error.code === 'auth/email-already-in-use') msg = "Este email já está em uso.";
                        else if (error.code === 'auth/weak-password') msg = "A senha deve ter pelo menos 6 caracteres.";
                        
                        authError.textContent = msg;
                        authError.classList.remove('hidden');
                        authSubmitBtn.disabled = false;
                        authSubmitBtn.innerHTML = window.isLoginMode ? '<i class="fa-solid fa-right-to-bracket"></i> Entrar' : '<i class="fa-solid fa-user-plus"></i> Registrar';
                    }
                });

                window.logoutUser = async () => {
                    try {
                        await signOut(auth);
                        localStorage.removeItem('php_quest_save_v1');
                        window.location.reload();
                    } catch (e) {
                        console.error("Logout falhou", e);
                    }
                };

                // Inicialização da Autenticação
                const initAuth = async () => {
                    try {
                        if (typeof __initial_auth_token !== 'undefined' && __initial_auth_token) {
                            await signInWithCustomToken(auth, __initial_auth_token);
                        }
                    } catch (error) {
                        console.error("Token de auth falhou:", error);
                    }
                };

                // Escuta mudanças de estado do usuário
                onAuthStateChanged(auth, async (user) => {
                    if (user && !user.isAnonymous) {
                        window.currentUser = user;
                        window.isCloudAuthActive = true;
                        
                        // Oculta Tela de Autenticação
                        authScreen.classList.add('hidden');
                        authScreen.classList.remove('flex');
                        
                        const emailDisplay = user.email ? user.email.split('@')[0] : 'Logado';
                        document.getElementById('cloud-status').innerHTML = `<i class="fa-solid fa-cloud-arrow-down text-sky-400 animate-pulse"></i> <span title="${user.email}">${emailDisplay}</span>`;
                        
                        await window.loadCloudState();
                    } else {
                        window.currentUser = null;
                        window.isCloudAuthActive = false;
                        
                        // Mostra Tela de Autenticação
                        authScreen.classList.remove('hidden');
                        authScreen.classList.add('flex');
                        
                        if (authSubmitBtn) {
                            authSubmitBtn.disabled = false;
                            authSubmitBtn.innerHTML = window.isLoginMode ? '<i class="fa-solid fa-right-to-bracket"></i> Entrar' : '<i class="fa-solid fa-user-plus"></i> Registrar';
                        }
                    }
                });

                // Carrega progresso da nuvem (Firestore)
                window.loadCloudState = async () => {
                    if (!window.currentUser) return;
                    try {
                        const docRef = doc(db, 'artifacts', appId, 'users', window.currentUser.uid, 'gamedata', 'progress');
                        const docSnap = await getDoc(docRef);
                        if (docSnap.exists()) {
                            const cloudData = docSnap.data();
                            if(window.mergeCloudData) {
                                window.mergeCloudData(cloudData); // Função global que atualiza o frontend
                            }
                        }
                        document.getElementById('cloud-status').innerHTML = `<i class="fa-solid fa-cloud text-emerald-400"></i> <span>Nuvem Ativa</span>`;
                    } catch(e) {
                        console.error("Erro ao carregar dados da nuvem", e);
                        document.getElementById('cloud-status').innerHTML = `<i class="fa-solid fa-cloud-xmark text-red-400"></i> <span>Erro de Sinc</span>`;
                    }
                };

                // Salva progresso na nuvem (Firestore)
                window.saveCloudState = async (state) => {
                    if (!window.currentUser || !window.isCloudAuthActive) return;
                    try {
                        document.getElementById('cloud-status').innerHTML = `<i class="fa-solid fa-cloud-arrow-up text-amber-400"></i> <span>Salvando...</span>`;
                        const docRef = doc(db, 'artifacts', appId, 'users', window.currentUser.uid, 'gamedata', 'progress');
                        await setDoc(docRef, state);
                        
                        // Retorna o status visual após salvar
                        setTimeout(() => {
                            document.getElementById('cloud-status').innerHTML = `<i class="fa-solid fa-cloud text-emerald-400"></i> <span>Nuvem Ativa</span>`;
                        }, 800);
                    } catch (error) {
                        console.error("Erro ao salvar na nuvem:", error);
                        document.getElementById('cloud-status').innerHTML = `<i class="fa-solid fa-cloud-xmark text-red-400"></i> <span>Erro ao Salvar</span>`;
                    }
                };

                initAuth(); // Dispara o fluxo de login

            } catch(e) {
                console.error("Firebase init error", e);
            }
        }
    </script>

    <!-- JAVASCRIPT GAME ENGINE -->
    <script>
        // Game Curriculum Data (12 Comprehensive Challenges)
        const MODULES = [
            {
                id: 1,
                title: "Módulo 1: Fundamentos & Sintaxe",
                description: "Domine a sintaxe básica, variáveis e concatenação em PHP.",
                challenges: [
                    {
                        id: 1,
                        title: "1. Imprimindo Mensagens com Echo",
                        difficulty: "Fácil",
                        xpReward: 30,
                        concept: "No PHP, o comando <code>echo</code> é usado para exibir dados ou textos na tela. Todo comando termina com ponto e vírgula (<code>;</code>).",
                        desc: "Preencha o código abaixo para imprimir a mensagem 'Olá, Mestre PHP!' na tela.",
                        filename: "sintaxe.php",
                        codeTemplate: `&lt;?php\n  <span class="code-blank" data-blank="0">?</span> "Olá, Mestre PHP!"<span class="code-blank" data-blank="1">?</span>\n?&gt;`,
                        tokens: ["echo", ";", "print", "var_dump", ":"],
                        correctAnswers: ["echo", ";"],
                        expectedOutput: "Olá, Mestre PHP!",
                        hint: "Lembre-se que usamos 'echo' para imprimir e ';' no final do comando PHP."
                    },
                    {
                        id: 2,
                        title: "2. Variáveis e Concatenação",
                        difficulty: "Fácil",
                        xpReward: 35,
                        concept: "Variáveis em PHP sempre começam com o símbolo <code>$</code>. O operador de concatenação de texto em PHP é o ponto (<code>.</code>).",
                        desc: "Crie a variável <code>$heroi</code> e concatene-a com a saudação usando o operador correto.",
                        filename: "variaveis.php",
                        codeTemplate: `&lt;?php\n  <span class="code-blank" data-blank="0">?</span>heroi = "Arthur";\n  echo "Bem-vindo, " <span class="code-blank" data-blank="1">?</span> $heroi;\n?&gt;`,
                        tokens: ["$", ".", "+", "var", "->"],
                        correctAnswers: ["$", "."],
                        expectedOutput: "Bem-vindo, Arthur",
                        hint: "Variáveis começam com '$' e no PHP você junta frases usando o ponto '.'."
                    },
                    {
                        id: 3,
                        title: "3. Arrays Associativos",
                        difficulty: "Médio",
                        xpReward: 40,
                        concept: "Arrays associativos usam chaves personalizadas (como <code>'classe' => 'Mago'</code>) mapeadas com a flecha dupla <code>=></code>.",
                        desc: "Complete o array associativo com as propriedades do personagem.",
                        filename: "arrays.php",
                        codeTemplate: `&lt;?php\n  $player = [\n    "nome" =&gt; "Merlin",\n    "classe" <span class="code-blank" data-blank="0">?</span> "Mago"\n  ];\n  echo $player[<span class="code-blank" data-blank="1">?</span>];\n?&gt;`,
                        tokens: ["=>", "\"classe\"", "=", "->", "'nome'"],
                        correctAnswers: ["=>", "\"classe\""],
                        expectedOutput: "Mago",
                        hint: "Use '=>' para associar a chave ao valor e acesse a classe passando a chave entre aspas."
                    }
                ]
            },
            {
                id: 2,
                title: "Módulo 2: Programação Orientada a Objetos (POO)",
                description: "Aprenda a criar Classes, Instanciar Objetos e Encapsulamento.",
                challenges: [
                    {
                        id: 4,
                        title: "4. Criando sua Primeira Classe e Objeto",
                        difficulty: "Médio",
                        xpReward: 50,
                        concept: "Classes definem a estrutura dos objetos. A palavra <code>class</code> declara uma classe e a palavra <code>new</code> cria uma instância.",
                        desc: "Declare a classe <code>Guerreiro</code> e instancie um novo objeto com a palavra-chave correta.",
                        filename: "Guerreiro.php",
                        codeTemplate: `&lt;?php\n  <span class="code-blank" data-blank="0">?</span> Guerreiro {\n    public $vida = 100;\n  }\n  $heroi = <span class="code-blank" data-blank="1">?</span> Guerreiro();\n  echo $heroi-&gt;vida;\n?&gt;`,
                        tokens: ["class", "new", "function", "create", "public"],
                        correctAnswers: ["class", "new"],
                        expectedOutput: "100",
                        inspector: { type: "object", className: "Guerreiro", props: { vida: 100 } },
                        hint: "A palavra 'class' cria a estrutura e 'new' instancia um novo objeto."
                    },
                    {
                        id: 5,
                        title: "5. Métodos e a Variável $this",
                        difficulty: "Médio",
                        xpReward: 55,
                        concept: "Dentro de um método de classe, usamos a pseudo-variável <code>$this-></code> para acessar propriedades e métodos do próprio objeto.",
                        desc: "Complete a função interna para que o mago recupere sua mana usando <code>$this</code>.",
                        filename: "Mago.php",
                        codeTemplate: `&lt;?php\n  class Mago {\n    public $mana = 50;\n    public function meditar() {\n      <span class="code-blank" data-blank="0">?</span>-&gt;mana += 20;\n    }\n  }\n  $mago = new Mago();\n  $mago-&gt;<span class="code-blank" data-blank="1">?</span>();\n  echo $mago-&gt;mana;\n?&gt;`,
                        tokens: ["$this", "meditar", "self", "this", "mana"],
                        correctAnswers: ["$this", "meditar"],
                        expectedOutput: "70",
                        inspector: { type: "object", className: "Mago", props: { mana: 70 } },
                        hint: "Dentro do método da classe usamos '$this' para referenciar a si mesmo."
                    },
                    {
                        id: 6,
                        title: "6. Construtor e Encapsulamento (__construct)",
                        difficulty: "Avançado",
                        xpReward: 60,
                        concept: "O método mágico <code>__construct()</code> é executado automaticamente quando o objeto é instanciado.",
                        desc: "Defina o método construtor mágica do PHP para inicializar a propriedade privada do personagem.",
                        filename: "Personagem.php",
                        codeTemplate: `&lt;?php\n  class Personagem {\n    private $nome;\n    public function <span class="code-blank" data-blank="0">?</span>($nome) {\n      $this-&gt;nome = $nome;\n    }\n    public function getNome() {\n      return $this-&gt;<span class="code-blank" data-blank="1">?</span>;\n    }\n  }\n  $p = new Personagem("Lancelot");\n  echo $p-&gt;getNome();\n?&gt;`,
                        tokens: ["__construct", "nome", "construct", "$nome", "private"],
                        correctAnswers: ["__construct", "nome"],
                        expectedOutput: "Lancelot",
                        inspector: { type: "object", className: "Personagem", props: { nome: "[private] Lancelot" } },
                        hint: "O construtor mágico no PHP começa com dois underlines: '__construct'."
                    },
                    {
                        id: 7,
                        title: "7. Herança de Classes (extends)",
                        difficulty: "Avançado",
                        xpReward: 65,
                        concept: "Herança permite que uma classe filha herde propriedades e métodos de uma classe pai usando a palavra <code>extends</code>.",
                        desc: "Faça a classe <code>Paladino</code> herdar da classe pai <code>Guerreiro</code>.",
                        filename: "Paladino.php",
                        codeTemplate: `&lt;?php\n  class Guerreiro {\n    public $forca = 80;\n  }\n  class Paladino <span class="code-blank" data-blank="0">?</span> Guerreiro {\n    public $escudo = true;\n  }\n  $p = <span class="code-blank" data-blank="1">?</span> Paladino();\n  echo $p-&gt;forca;\n?&gt;`,
                        tokens: ["extends", "new", "implements", "inherits", "parent"],
                        correctAnswers: ["extends", "new"],
                        expectedOutput: "80",
                        inspector: { type: "object", className: "Paladino (extends Guerreiro)", props: { forca: 80, escudo: true } },
                        hint: "Usamos a palavra 'extends' para indicar a herança em PHP."
                    }
                ]
            },
            {
                id: 3,
                title: "Módulo 3: Banco de Dados com PDO",
                description: "Conexões seguras, Prepared Statements e Prevenção de SQL Injection.",
                challenges: [
                    {
                        id: 8,
                        title: "8. Conexão Segura com PDO",
                        difficulty: "Médio",
                        xpReward: 60,
                        concept: "O <code>PDO</code> (PHP Data Objects) permite conectar com diversos bancos de dados de forma padronizada. Ex: <code>new PDO($dsn, $user, $pass)</code>.",
                        desc: "Instancie a classe nativa PDO para estabelecer a conexão com o MySQL.",
                        filename: "conexao.php",
                        codeTemplate: `&lt;?php\n  $dsn = "mysql:host=localhost;dbname=game_db";\n  $pdo = <span class="code-blank" data-blank="0">?</span> <span class="code-blank" data-blank="1">?</span>($dsn, "root", "senha123");\n  echo "Conectado com Sucesso!";\n?&gt;`,
                        tokens: ["new", "PDO", "mysqli", "connect", "Database"],
                        correctAnswers: ["new", "PDO"],
                        expectedOutput: "Conectado com Sucesso!",
                        inspector: { type: "pdo", status: "CONNECTED", dsn: "mysql:host=localhost;dbname=game_db" },
                        hint: "Criamos objetos em PHP usando 'new' e a classe padrão para banco é 'PDO'."
                    },
                    {
                        id: 9,
                        title: "9. Prepared Statements (Segurança contra SQL Injection)",
                        difficulty: "Avançado",
                        xpReward: 75,
                        concept: "Para evitar SQL Injection, NUNCA concatene variáveis na consulta. Use <code>prepare()</code> com placeholders (ex: <code>:id</code>) e depois <code>execute()</code>.",
                        desc: "Prepare o comando SQL e execute o statement de forma ultra segura.",
                        filename: "consulta_segura.php",
                        codeTemplate: `&lt;?php\n  $sql = "SELECT * FROM usuarios WHERE id = :id";\n  $stmt = $pdo-&gt;<span class="code-blank" data-blank="0">?</span>($sql);\n  $stmt-&gt;<span class="code-blank" data-blank="1">?</span>([':id' => 1]);\n  echo "Consulta Executada com Segurança!";\n?&gt;`,
                        tokens: ["prepare", "execute", "query", "run", "bind"],
                        correctAnswers: ["prepare", "execute"],
                        expectedOutput: "Consulta Executada com Segurança!",
                        inspector: { type: "pdo_query", sql: "SELECT * FROM usuarios WHERE id = ?", params: { ":id": 1 } },
                        hint: "Primeiro usamos '$pdo->prepare($sql)' e depois '$stmt->execute(...) '."
                    },
                    {
                        id: 10,
                        title: "10. Buscando Dados (fetchAll)",
                        difficulty: "Avançado",
                        xpReward: 80,
                        concept: "O método <code>fetchAll(PDO::FETCH_ASSOC)</code> retorna todas as linhas da consulta organizadas como um array associativo.",
                        desc: "Busque os registros da tabela usando a constante correta para array associativo.",
                        filename: "fetch.php",
                        codeTemplate: `&lt;?php\n  $stmt = $pdo-&gt;prepare("SELECT nome FROM usuarios");\n  $stmt-&gt;execute();\n  $usuarios = $stmt-&gt;<span class="code-blank" data-blank="0">?</span>(PDO::<span class="code-blank" data-blank="1">?</span>);\n  echo $usuarios[0]['nome'];\n?&gt;`,
                        tokens: ["fetchAll", "FETCH_ASSOC", "fetch", "FETCH_OBJ", "get"],
                        correctAnswers: ["fetchAll", "FETCH_ASSOC"],
                        expectedOutput: "Arthur",
                        inspector: { type: "pdo_results", rows: [{ nome: "Arthur" }, { nome: "Merlin" }] },
                        hint: "Use 'fetchAll' para pegar múltiplos registros e 'FETCH_ASSOC' para chaves associativas."
                    }
                ]
            },
            {
                id: 4,
                title: "Módulo 4: Nível Profissional (Segurança & Arquitetura)",
                description: "Eleve seu código ao nível de mercado: Senhas Seguras, Tratamento de Exceções e Namespaces (PSR-4).",
                challenges: [
                    {
                        id: 11,
                        title: "11. Segurança de Senhas (Hashing)",
                        difficulty: "Profissional",
                        xpReward: 100,
                        concept: "Sistemas profissionais NUNCA salvam senhas em texto puro. Use a função nativa <code>password_hash()</code> para gerar um hash irreversível e seguro.",
                        desc: "Gere o hash seguro da senha e depois valide-a usando as funções modernas do PHP.",
                        filename: "auth.php",
                        codeTemplate: `&lt;?php\n  $senha = "secreta123";\n  $hash = <span class="code-blank" data-blank="0">?</span>($senha, PASSWORD_DEFAULT);\n  \n  if (<span class="code-blank" data-blank="1">?</span>("secreta123", $hash)) {\n    echo "Autenticado!";\n  }\n?&gt;`,
                        tokens: ["password_hash", "password_verify", "md5", "hash", "crypt"],
                        correctAnswers: ["password_hash", "password_verify"],
                        expectedOutput: "Autenticado!",
                        inspector: { type: "object", className: "Security", props: { hash_gerado: "$2y$10$..." } },
                        hint: "O PHP moderno possui 'password_hash' para criar e 'password_verify' para checar a senha."
                    },
                    {
                        id: 12,
                        title: "12. Tratamento de Exceções (Try/Catch)",
                        difficulty: "Profissional",
                        xpReward: 110,
                        concept: "Para que o sistema não 'quebre' (Fatal Error) na tela do usuário, encapsulamos operações arriscadas em um bloco <code>try</code> e capturamos o erro no <code>catch</code>.",
                        desc: "Complete a estrutura para tentar executar o código e capturar a exceção lançada em caso de erro.",
                        filename: "excecoes.php",
                        codeTemplate: `&lt;?php\n  <span class="code-blank" data-blank="0">?</span> {\n    throw new Exception("Falha na API");\n  } <span class="code-blank" data-blank="1">?</span> (Exception $e) {\n    echo "Erro: " . $e-&gt;getMessage();\n  }\n?&gt;`,
                        tokens: ["try", "catch", "if", "error", "throw"],
                        correctAnswers: ["try", "catch"],
                        expectedOutput: "Erro: Falha na API",
                        inspector: { type: "object", className: "Error_Log", props: { last_error: "Falha na API" } },
                        hint: "Você 'tenta' (try) rodar o código e 'captura' (catch) a Exceção."
                    },
                    {
                        id: 13,
                        title: "13. Namespaces e Arquitetura",
                        difficulty: "Profissional",
                        xpReward: 120,
                        concept: "<code>namespace</code> organiza o código (como pastas lógicas) e é a base da PSR-4 e do Composer para o Autoloading de classes em Frameworks como Laravel.",
                        desc: "Defina o Namespace da classe e instancie-a apontando para o nome correto.",
                        filename: "App/Controllers/UserController.php",
                        codeTemplate: `&lt;?php\n  <span class="code-blank" data-blank="0">?</span> App\\Controllers;\n  class UserController { \n    public function index() { echo "Lista de Usuários"; }\n  }\n  \n  $ctrl = new \\App\\Controllers\\<span class="code-blank" data-blank="1">?</span>();\n  $ctrl-&gt;index();\n?&gt;`,
                        tokens: ["namespace", "UserController", "use", "class", "App"],
                        correctAnswers: ["namespace", "UserController"],
                        expectedOutput: "Lista de Usuários",
                        inspector: { type: "object", className: "App\\Controllers\\UserController", props: { status: "Instanciado via Namespace" } },
                        hint: "Declare o diretório lógico com 'namespace'. Ao instanciar, chame a classe 'UserController'."
                    }
                ]
            }
        ];

        // Badges list
        // Badges list
        const BADGES = [
            { id: "syntax", title: "Sintaxe Afiada", desc: "Completou o Módulo 1 de Fundamentos", icon: "fa-code", color: "from-blue-500 to-indigo-600" },
            { id: "poo_master", title: "Mestre dos Objetos", desc: "Completou o Módulo 2 de POO em PHP", icon: "fa-cubes", color: "from-emerald-500 to-teal-600" },
            { id: "pdo_guardian", title: "Guardião de Dados PDO", desc: "Dominou consultas preparadas com PDO", icon: "fa-shield-halved", color: "from-amber-500 to-orange-600" },
            { id: "pro_dev", title: "Arquiteto PHP", desc: "Completou o Módulo Profissional (Segurança & Arquitetura)", icon: "fa-server", color: "from-violet-500 to-fuchsia-600" },
            { id: "streak_3", title: "Sequência Incêndio", desc: "Alcançou 3 acertos seguidos sem errar", icon: "fa-fire", color: "from-red-500 to-rose-600" },
            { id: "xp_100", title: "Centurião do Código", desc: "Acumulou mais de 100 XP no total", icon: "fa-bolt", color: "from-yellow-400 to-amber-500" },
            { id: "game_master", title: "Lenda do PHP", desc: "Completou 100% de todos os desafios", icon: "fa-crown", color: "from-purple-500 to-pink-600" }
        ];

        // Simulated Virtual Database for PDO Visualizer
        const VIRTUAL_DB = [
            { id: 1, nome: "Arthur Pendragon", email: "arthur@camelot.dev", xp: 450 },
            { id: 2, nome: "Merlin Ambrosius", email: "merlin@magic.php", xp: 990 },
            { id: 3, nome: "Morgana le Fay", email: "morgana@darkcode.io", xp: 820 },
            { id: 4, nome: "Lancelot du Lac", email: "lancelot@knight.org", xp: 310 }
        ];

        // User State
        let gameState = {
            xp: 0,
            level: 1,
            lives: 3,
            streak: 0,
            completedChallenges: [],
            unlockedBadges: [],
            currentModuleIdx: 0,
            currentChallengeIdx: 0,
            soundEnabled: true
        };

        // User input selections for current active challenge blanks
        let currentBlanks = [];

        // Simple Web Audio API Synthesizer for Retro Game Sound FX
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();

        function playSound(type) {
            if (!gameState.soundEnabled) return;
            try {
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.connect(gain);
                gain.connect(audioCtx.destination);

                const now = audioCtx.currentTime;

                if (type === 'success') {
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(523.25, now); // C5
                    osc.frequency.exponentialRampToValueAtTime(880, now + 0.2); // A5
                    gain.gain.setValueAtTime(0.15, now);
                    gain.gain.exponentialRampToValueAtTime(0.01, now + 0.3);
                    osc.start(now);
                    osc.stop(now + 0.3);
                } else if (type === 'error') {
                    osc.type = 'sawtooth';
                    osc.frequency.setValueAtTime(220, now); // A3
                    osc.frequency.linearRampToValueAtTime(110, now + 0.25); // A2
                    gain.gain.setValueAtTime(0.2, now);
                    gain.gain.exponentialRampToValueAtTime(0.01, now + 0.25);
                    osc.start(now);
                    osc.stop(now + 0.25);
                } else if (type === 'levelUp') {
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(440, now);
                    osc.frequency.setValueAtTime(554.37, now + 0.1);
                    osc.frequency.setValueAtTime(659.25, now + 0.2);
                    osc.frequency.setValueAtTime(880, now + 0.3);
                    gain.gain.setValueAtTime(0.2, now);
                    gain.gain.exponentialRampToValueAtTime(0.01, now + 0.5);
                    osc.start(now);
                    osc.stop(now + 0.5);
                } else if (type === 'click') {
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(600, now);
                    gain.gain.setValueAtTime(0.05, now);
                    gain.gain.exponentialRampToValueAtTime(0.01, now + 0.05);
                    osc.start(now);
                    osc.stop(now + 0.05);
                }
            } catch(e) {
                // Audio fallback
            }
        }

        function toggleSound() {
            gameState.soundEnabled = !gameState.soundEnabled;
            const btn = document.getElementById('sound-btn');
            btn.innerHTML = gameState.soundEnabled ? 
                '<i class="fa-solid fa-volume-high text-sm"></i>' : 
                '<i class="fa-solid fa-volume-xmark text-sm text-red-400"></i>';
            saveState();
        }

        function loadState() {
            const saved = localStorage.getItem('php_quest_save_v1');
            if (saved) {
                try {
                    gameState = { ...gameState, ...JSON.parse(saved) };
                } catch(e) {}
            }
            updateHeaderStats();
        }

        // Nova função para mesclar e atualizar a UI com dados vindos da Nuvem
        window.mergeCloudData = function(cloudData) {
            gameState = { ...gameState, ...cloudData };
            updateHeaderStats();
            renderMap();
            loadChallenge(gameState.currentModuleIdx, gameState.currentChallengeIdx);
            
            // Atualiza as conquistas se a aba estiver aberta
            if (!document.getElementById('view-badges').classList.contains('hidden')) {
                renderBadges();
            }
        };

        function saveState() {
            localStorage.setItem('php_quest_save_v1', JSON.stringify(gameState));
            updateHeaderStats();
            
            // Dispara sincronização com a nuvem silenciosamente
            if (window.saveCloudState) {
                window.saveCloudState(gameState);
            }
        }

        let confirmAction = null;
        function customAlert(title, message, isConfirm = false, onConfirm = null) {
            document.getElementById('alert-title').textContent = title;
            document.getElementById('alert-text').textContent = message;
            const btns = document.getElementById('alert-buttons');
            
            if (isConfirm) {
                confirmAction = onConfirm;
                btns.innerHTML = `
                    <button onclick="closeAlert()" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-medium text-xs border border-slate-700">Cancelar</button>
                    <button onclick="executeConfirm()" class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white font-medium text-xs border border-red-700 shadow-lg">Confirmar</button>
                `;
            } else {
                btns.innerHTML = `<button onclick="closeAlert()" class="px-5 py-2.5 rounded-xl bg-php hover:bg-php-accent text-white font-medium text-xs border border-php-accent shadow-lg">Entendi</button>`;
            }
            
            document.getElementById('alert-modal').classList.remove('hidden');
        }

        function closeAlert() {
            document.getElementById('alert-modal').classList.add('hidden');
            confirmAction = null;
        }

        function executeConfirm() {
            if (confirmAction) confirmAction();
            closeAlert();
        }

        function resetProgress() {
            customAlert("Reiniciar Progresso", "Deseja realmente reiniciar todo o seu progresso no PHP Quest? Você perderá todos os níveis.", true, () => {
                localStorage.removeItem('php_quest_save_v1');
                gameState = {
                    xp: 0,
                    level: 1,
                    lives: 3,
                    streak: 0,
                    completedChallenges: [],
                    unlockedBadges: [],
                    currentModuleIdx: 0,
                    currentChallengeIdx: 0,
                    soundEnabled: true
                };
                saveState();
                renderMap();
                loadChallenge(0, 0);
                renderBadges();
                switchTab('map');
            });
        }

        function updateHeaderStats() {
            document.getElementById('lives-count').textContent = gameState.lives;
            document.getElementById('streak-count').textContent = gameState.streak;
            
            // Calculate Level and XP
            const xpForNextLevel = gameState.level * 100;
            document.getElementById('user-level').textContent = gameState.level;
            document.getElementById('xp-text').textContent = `${gameState.xp}/${xpForNextLevel}`;
            
            const xpPct = Math.min(100, Math.max(0, (gameState.xp / xpForNextLevel) * 100));
            document.getElementById('xp-bar').style.width = `${xpPct}%`;

            // Ranks
            const ranks = ["Novato", "Aprendiz PHP", "Desenvolvedor POO", "Engenheiro PDO", "Mestre PHP"];
            const rankIdx = Math.min(ranks.length - 1, Math.floor(gameState.level - 1));
            document.getElementById('user-rank').textContent = ranks[rankIdx];

            // Check badges auto unlock
            checkBadgeUnlocks();
        }

        function addXP(amount) {
            gameState.xp += amount;
            const xpForNextLevel = gameState.level * 100;
            if (gameState.xp >= xpForNextLevel) {
                gameState.xp -= xpForNextLevel;
                gameState.level++;
                playSound('levelUp');
                triggerConfetti();
            }
            saveState();
        }

        function switchTab(tabId) {
            playSound('click');
            document.querySelectorAll('.tab-view').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active', 'border-b-2', 'border-php-accent', 'text-php-accent', 'bg-slate-900/50');
                btn.classList.add('text-slate-400');
            });

            document.getElementById(`view-${tabId}`).classList.remove('hidden');
            const targetBtn = document.getElementById(`tab-${tabId}`);
            if (targetBtn) {
                targetBtn.classList.add('active', 'border-b-2', 'border-php-accent', 'text-php-accent', 'bg-slate-900/50');
                targetBtn.classList.remove('text-slate-400');
            }

            if (tabId === 'pdo-sim') {
                updatePdoSim();
                renderVirtualDbTable();
            } else if (tabId === 'badges') {
                renderBadges();
            }
        }

        function renderMap() {
            const container = document.getElementById('modules-container');
            container.innerHTML = '';

            let totalCompleted = 0;
            let totalChallenges = 0;

            MODULES.forEach((mod, modIdx) => {
                const modCard = document.createElement('div');
                modCard.className = "glass-panel rounded-3xl p-6 border border-slate-800 space-y-5";

                let completedInMod = 0;
                mod.challenges.forEach(ch => {
                    totalChallenges++;
                    if (gameState.completedChallenges.includes(ch.id)) {
                        completedInMod++;
                        totalCompleted++;
                    }
                });

                const isModUnlocked = modIdx === 0 || modHasUnlocked(modIdx);

                modCard.innerHTML = `
                    <div class="flex flex-wrap justify-between items-center gap-4 pb-4 border-b border-slate-800">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider text-php-accent">Módulo ${mod.id}</span>
                            <h3 class="text-xl font-bold text-white">${mod.title}</h3>
                            <p class="text-xs text-slate-400 mt-0.5">${mod.description}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs text-slate-400 font-mono">${completedInMod}/${mod.challenges.length} Concluídos</span>
                            <div class="w-16 bg-slate-800 h-2 rounded-full overflow-hidden">
                                <div class="bg-emerald-500 h-full" style="width: ${(completedInMod/mod.challenges.length)*100}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        ${mod.challenges.map((ch, chIdx) => {
                            const isDone = gameState.completedChallenges.includes(ch.id);
                            const isCurrent = modIdx === gameState.currentModuleIdx && chIdx === gameState.currentChallengeIdx;
                            
                            return `
                                <div onclick="selectChallenge(${modIdx}, ${chIdx})" 
                                     class="p-4 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between gap-3 ${
                                         isDone ? 'bg-emerald-950/20 border-emerald-800/50 hover:border-emerald-500' :
                                         isCurrent ? 'bg-indigo-950/40 border-php-accent shadow-lg shadow-php/20 ring-1 ring-php-accent' :
                                         'bg-slate-900/60 border-slate-800 hover:border-slate-700'
                                     }">
                                    <div class="flex justify-between items-start">
                                        <span class="text-xs font-mono font-bold ${isDone ? 'text-emerald-400' : 'text-slate-400'}">
                                            #0${ch.id}
                                        </span>
                                        ${isDone ? 
                                            '<span class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs"><i class="fa-solid fa-check"></i></span>' :
                                            `<span class="text-xs px-2 py-0.5 rounded bg-yellow-500/10 text-yellow-400 font-bold border border-yellow-500/20">+${ch.xpReward} XP</span>`
                                        }
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-sm text-white line-clamp-1">${ch.title}</h4>
                                        <p class="text-xs text-slate-400 mt-1 line-clamp-2">${ch.desc}</p>
                                    </div>
                                    <div class="pt-2 flex justify-between items-center text-[11px] text-slate-400 border-t border-slate-800/50">
                                        <span>${ch.difficulty}</span>
                                        <span class="text-php-accent font-semibold group-hover:translate-x-1 transition-transform">
                                            ${isDone ? 'Refazer' : 'Iniciar'} <i class="fa-solid fa-chevron-right text-[9px]"></i>
                                        </span>
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                `;

                container.appendChild(modCard);
            });

            // Update Hero button text
            document.getElementById('map-hero-btn-text').textContent = 
                totalCompleted === totalChallenges ? 'Revisar Desafios' : 'Continuar Próxima Missão';
        }

        function modHasUnlocked(modIdx) {
            if (modIdx === 0) return true;
            // Unlocked if previous module has at least 1 completed challenge
            const prevMod = MODULES[modIdx - 1];
            return prevMod.challenges.some(c => gameState.completedChallenges.includes(c.id));
        }

        function selectChallenge(modIdx, chIdx) {
            gameState.currentModuleIdx = modIdx;
            gameState.currentChallengeIdx = chIdx;
            saveState();
            loadChallenge(modIdx, chIdx);
            switchTab('playground');
        }

        function continueJourney() {
            // Find first uncompleted challenge
            for (let m = 0; m < MODULES.length; m++) {
                for (let c = 0; c < MODULES[m].challenges.length; c++) {
                    if (!gameState.completedChallenges.includes(MODULES[m].challenges[c].id)) {
                        selectChallenge(m, c);
                        return;
                    }
                }
            }
            selectChallenge(0, 0);
        }

        function loadChallenge(modIdx, chIdx) {
            const mod = MODULES[modIdx];
            if (!mod) return;
            const ch = mod.challenges[chIdx];
            if (!ch) return;

            document.getElementById('challenge-module-tag').textContent = mod.title.split(':')[0];
            document.getElementById('challenge-diff-tag').textContent = ch.difficulty;
            document.getElementById('challenge-title').textContent = ch.title;
            document.getElementById('challenge-desc').textContent = ch.desc;
            document.getElementById('challenge-concept').innerHTML = ch.concept;
            document.getElementById('challenge-filename').textContent = ch.filename;

            // Reset current blanks array
            currentBlanks = new Array(ch.correctAnswers.length).fill('');

            // Render Editor Code with fillable blanks
            document.getElementById('code-editor-container').innerHTML = ch.codeTemplate;

            // Render Token Buttons
            const tokensContainer = document.getElementById('code-tokens');
            tokensContainer.innerHTML = '';

            // Shuffle tokens for gamification
            const shuffledTokens = [...ch.tokens].sort(() => Math.random() - 0.5);

            shuffledTokens.forEach(token => {
                const btn = document.createElement('button');
                btn.className = "px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-php-dark text-sky-300 border border-slate-700 text-xs font-mono font-semibold transition-all hover:scale-105 active:scale-95";
                btn.textContent = token;
                btn.onclick = () => fillNextBlank(token);
                tokensContainer.appendChild(btn);
            });

            // Clear terminal
            document.getElementById('terminal-output').innerHTML = `
                <div class="text-slate-500 italic">// Terminal PHP pronto. Preencha as lacunas e clique em "Executar".</div>
            `;

            // Update Memory / Object Inspector
            updateInspector(ch.inspector);

            // Update Navigation Buttons State
            document.getElementById('btn-prev-challenge').disabled = (modIdx === 0 && chIdx === 0);
        }

        function fillNextBlank(token) {
            playSound('click');
            // Find first empty slot
            const emptyIdx = currentBlanks.findIndex(val => val === '');
            if (emptyIdx !== -1) {
                currentBlanks[emptyIdx] = token;
                updateBlankUI();
            }
        }

        function clearBlank(idx) {
            playSound('click');
            currentBlanks[idx] = '';
            updateBlankUI();
        }

        function updateBlankUI() {
            const blanks = document.querySelectorAll('.code-blank');
            blanks.forEach((el, idx) => {
                const val = currentBlanks[idx];
                if (val && val !== '') {
                    el.textContent = val;
                    el.className = "code-blank filled cursor-pointer";
                    el.onclick = () => clearBlank(idx);
                } else {
                    el.textContent = '?';
                    el.className = "code-blank cursor-pointer";
                    el.onclick = null;
                }
            });
        }

        function resetCurrentChallenge() {
            loadChallenge(gameState.currentModuleIdx, gameState.currentChallengeIdx);
        }

        function executeCode() {
            const ch = MODULES[gameState.currentModuleIdx].challenges[gameState.currentChallengeIdx];
            const terminal = document.getElementById('terminal-output');

            // Check if all blanks are filled
            if (currentBlanks.some(val => val === '')) {
                playSound('error');
                terminal.innerHTML = `
                    <div class="text-amber-400 font-bold">[AVISO] Por favor, preencha todas as lacunas do código antes de executar!</div>
                `;
                return;
            }

            // Validate answers
            let isCorrect = true;
            ch.correctAnswers.forEach((answer, idx) => {
                if (currentBlanks[idx] !== answer) {
                    isCorrect = false;
                }
            });

            if (isCorrect) {
                playSound('success');
                
                // Terminal Output Success Simulation
                terminal.innerHTML = `
                    <div class="text-emerald-400 font-bold">[SUCESSO] PHP Script executado com 0 erros!</div>
                    <div class="text-slate-200 bg-slate-900 p-2.5 rounded border border-slate-800 mt-2 font-bold">
                        Output: ${ch.expectedOutput}
                    </div>
                `;

                // Award XP & Mark Completed if not already
                if (!gameState.completedChallenges.includes(ch.id)) {
                    gameState.completedChallenges.push(ch.id);
                    addXP(ch.xpReward);
                    gameState.streak++;
                    
                    if (gameState.streak >= 3) {
                        checkBadgeUnlocks();
                    }
                }

                // Animate blanks to green
                document.querySelectorAll('.code-blank').forEach(b => b.classList.add('filled'));
                
                triggerConfetti();
                saveState();
                renderMap();

            } else {
                playSound('error');
                gameState.lives = Math.max(0, gameState.lives - 1);
                gameState.streak = 0;

                // Animate shake on blanks
                document.querySelectorAll('.code-blank').forEach(b => b.classList.add('error'));

                terminal.innerHTML = `
                    <div class="text-red-400 font-bold">[ERRO DE SINTAXE] Parse Error: syntax error, unexpected token.</div>
                    <div class="text-slate-400 mt-1">Sua resposta não produziu o resultado esperado. Reanalise a sintaxe PHP e tente novamente.</div>
                `;

                if (gameState.lives === 0) {
                    setTimeout(() => {
                        customAlert("Vidas Esgotadas", "Suas vidas acabaram! Suas energias foram restauradas para que você possa tentar de novo.");
                        gameState.lives = 3;
                        saveState();
                    }, 500);
                }

                saveState();
            }
        }

        function updateInspector(data) {
            const container = document.getElementById('state-inspector');
            if (!data) {
                container.innerHTML = `<p class="text-slate-500 italic text-center py-4">Sem estado de memória para inspecionar.</p>`;
                return;
            }

            if (data.type === 'object') {
                container.innerHTML = `
                    <div class="space-y-1">
                        <div class="text-xs font-bold text-emerald-400">Objeto em Memória: <span class="text-white">${data.className}</span></div>
                        <div class="pl-3 border-l border-slate-800 text-slate-300">
                            ${Object.entries(data.props).map(([k, v]) => `<div><span class="text-sky-400">$${k}</span>: <span class="text-amber-300">${v}</span></div>`).join('')}
                        </div>
                    </div>
                `;
            } else if (data.type.startsWith('pdo')) {
                container.innerHTML = `
                    <div class="space-y-1">
                        <div class="text-xs font-bold text-amber-400">Instância PDO Ativa</div>
                        <div class="text-[11px] text-slate-400">DSN: <code class="text-emerald-300">${data.dsn || 'mysql:host=localhost'}</code></div>
                        <div class="text-[11px] text-slate-400">Modo de Erro: <code class="text-indigo-300">PDO::ERRMODE_EXCEPTION</code></div>
                    </div>
                `;
            }
        }

        function prevChallenge() {
            if (gameState.currentChallengeIdx > 0) {
                gameState.currentChallengeIdx--;
            } else if (gameState.currentModuleIdx > 0) {
                gameState.currentModuleIdx--;
                gameState.currentChallengeIdx = MODULES[gameState.currentModuleIdx].challenges.length - 1;
            }
            loadChallenge(gameState.currentModuleIdx, gameState.currentChallengeIdx);
        }

        function nextChallenge() {
            const currentMod = MODULES[gameState.currentModuleIdx];
            if (gameState.currentChallengeIdx < currentMod.challenges.length - 1) {
                gameState.currentChallengeIdx++;
            } else if (gameState.currentModuleIdx < MODULES.length - 1) {
                gameState.currentModuleIdx++;
                gameState.currentChallengeIdx = 0;
            }
            loadChallenge(gameState.currentModuleIdx, gameState.currentChallengeIdx);
        }

        function openHint() {
            playSound('click');
            const ch = MODULES[gameState.currentModuleIdx].challenges[gameState.currentChallengeIdx];
            document.getElementById('hint-modal-text').textContent = ch.hint;
            document.getElementById('hint-modal').classList.remove('hidden');
            
            if (gameState.xp >= 10) {
                gameState.xp -= 10;
                saveState();
            }
        }

        function closeHint() {
            document.getElementById('hint-modal').classList.add('hidden');
        }

        function updatePdoSim() {
            const op = document.getElementById('pdo-op-select').value;
            const param = document.getElementById('pdo-input-param').value;
            const preview = document.getElementById('pdo-code-preview');

            if (op === 'select') {
                preview.textContent = 
`// PDO Prepared Statement (Seguro)
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id");
$stmt->execute([':id' => ${JSON.stringify(param)}]);
$resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);`;
            } else if (op === 'insert') {
                preview.textContent = 
`// PDO Insert com Named Bindings
$stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, xp) VALUES (:nome, :email, :xp)");
$stmt->execute([':nome' => ${JSON.stringify(param)}, ':email' => 'novo@dev.com', ':xp' => 100]);`;
            } else if (op === 'unsafe') {
                preview.textContent = 
`// VULNERÁVEL A SQL INJECTION! (Não recomendado)
$sql = "SELECT * FROM usuarios WHERE id = " . '${param}';
$resultados = $pdo->query($sql);`;
            }
        }

        function renderVirtualDbTable() {
            const tbody = document.getElementById('virtual-db-table');
            tbody.innerHTML = VIRTUAL_DB.map(user => `
                <tr class="hover:bg-slate-900/50">
                    <td class="p-3 font-bold text-sky-400">${user.id}</td>
                    <td class="p-3 text-white">${user.nome}</td>
                    <td class="p-3 text-slate-400">${user.email}</td>
                    <td class="p-3 text-amber-400 font-bold">${user.xp} XP</td>
                </tr>
            `).join('');
        }

        function runPdoSimulation() {
            playSound('click');
            const op = document.getElementById('pdo-op-select').value;
            const param = document.getElementById('pdo-input-param').value;
            const resultBox = document.getElementById('pdo-sim-result');

            if (op === 'select') {
                const found = VIRTUAL_DB.find(u => u.id == param || u.nome.toLowerCase().includes(param.toLowerCase()));
                if (found) {
                    resultBox.innerHTML = `
                        <span class="text-emerald-400 font-bold">[PDO SUCESSO] 1 registro retornado com PDO::FETCH_ASSOC:</span>
                        <pre class="text-slate-200 mt-1">${JSON.stringify(found, null, 2)}</pre>
                    `;
                } else {
                    resultBox.innerHTML = `
                        <span class="text-amber-400 font-bold">[PDO VAZIO] Consulta executada, mas nenhum usuário encontrado com o parâmetro '${param}'.</span>
                    `;
                }
            } else if (op === 'insert') {
                const newId = VIRTUAL_DB.length + 1;
                const newUser = { id: newId, nome: param || "Novo Herói", email: `${param.toLowerCase().replace(/\s+/g, '')}@dev.com`, xp: 100 };
                VIRTUAL_DB.push(newUser);
                renderVirtualDbTable();
                resultBox.innerHTML = `
                    <span class="text-emerald-400 font-bold">[PDO SUCESSO] Registro inserido com $pdo->lastInsertId() = ${newId}!</span>
                `;
            } else if (op === 'unsafe') {
                if (param.includes("' OR '1'='1")) {
                    resultBox.innerHTML = `
                        <span class="text-red-400 font-bold">⚠️ [ALERTA DE SQL INJECTION DETECTADO!]</span>
                        <p class="text-slate-300 mt-1">Devido à concatenação de strings sem PDO::prepare(), a consulta retornou TODOS os dados sigilosos da tabela sem autorização!</p>
                    `;
                } else {
                    resultBox.innerHTML = `
                        <span class="text-yellow-400 font-bold">[ALERTA] Consulta insegura executada. Use sempre PDO Prepared Statements!</span>
                    `;
                }
            }
        }

        function checkBadgeUnlocks() {
            // Syntax badge
            const mod1Done = MODULES[0].challenges.every(c => gameState.completedChallenges.includes(c.id));
            if (mod1Done && !gameState.unlockedBadges.includes('syntax')) gameState.unlockedBadges.push('syntax');

            // POO badge
            const mod2Done = MODULES[1].challenges.every(c => gameState.completedChallenges.includes(c.id));
            if (mod2Done && !gameState.unlockedBadges.includes('poo_master')) gameState.unlockedBadges.push('poo_master');

            // PDO badge
            const mod3Done = MODULES[2].challenges.every(c => gameState.completedChallenges.includes(c.id));
            if (mod3Done && !gameState.unlockedBadges.includes('pdo_guardian')) gameState.unlockedBadges.push('pdo_guardian');

            // Pro badge
            const mod4Done = MODULES[3] && MODULES[3].challenges.every(c => gameState.completedChallenges.includes(c.id));
            if (mod4Done && !gameState.unlockedBadges.includes('pro_dev')) gameState.unlockedBadges.push('pro_dev');

            // Streak 3 badge
            if (gameState.streak >= 3 && !gameState.unlockedBadges.includes('streak_3')) gameState.unlockedBadges.push('streak_3');

            // 100 XP badge
            if (gameState.xp >= 100 && !gameState.unlockedBadges.includes('xp_100')) gameState.unlockedBadges.push('xp_100');

            // Game Master
            const allDone = MODULES.every(m => m.challenges.every(c => gameState.completedChallenges.includes(c.id)));
            if (allDone && !gameState.unlockedBadges.includes('game_master')) gameState.unlockedBadges.push('game_master');
        }

        function renderBadges() {
            checkBadgeUnlocks();
            const grid = document.getElementById('badges-grid');
            document.getElementById('unlocked-badges-count').textContent = `${gameState.unlockedBadges.length} / ${BADGES.length}`;

            grid.innerHTML = BADGES.map(badge => {
                const unlocked = gameState.unlockedBadges.includes(badge.id);
                return `
                    <div class="glass-panel p-5 rounded-2xl border transition-all ${
                        unlocked ? 'border-amber-500/40 bg-slate-900/80 shadow-lg shadow-amber-500/10' : 'border-slate-800/60 opacity-50 grayscale'
                    }">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr ${badge.color} flex items-center justify-center text-white text-xl shadow-lg">
                                <i class="fa-solid ${badge.icon}"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="font-bold text-white text-sm">${badge.title}</h4>
                                    ${unlocked ? '<span class="text-[10px] bg-emerald-500/20 text-emerald-400 font-bold px-1.5 py-0.5 rounded">Desbloqueado</span>' : ''}
                                </div>
                                <p class="text-xs text-slate-400 mt-0.5">${badge.desc}</p>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Particle Confetti Generator
        function triggerConfetti() {
            const canvas = document.getElementById('confetti-canvas');
            const ctx = canvas.getContext('2d');
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;

            const particles = [];
            const colors = ['#4F5B93', '#6181e8', '#10b981', '#f59e0b', '#ec4899'];

            for (let i = 0; i < 70; i++) {
                particles.push({
                    x: canvas.width / 2,
                    y: canvas.height / 2,
                    vx: (Math.random() - 0.5) * 14,
                    vy: (Math.random() - 0.7) * 14,
                    color: colors[Math.floor(Math.random() * colors.length)],
                    radius: Math.random() * 6 + 2,
                    alpha: 1
                });
            }

            function animateConfetti() {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                let alive = false;

                particles.forEach(p => {
                    p.x += p.vx;
                    p.y += p.vy;
                    p.vy += 0.25; // gravity
                    p.alpha -= 0.015;

                    if (p.alpha > 0) {
                        alive = true;
                        ctx.beginPath();
                        ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
                        ctx.fillStyle = p.color;
                        ctx.globalAlpha = Math.max(0, p.alpha);
                        ctx.fill();
                    }
                });

                if (alive) {
                    requestAnimationFrame(animateConfetti);
                } else {
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                }
            }

            animateConfetti();
        }

        window.onload = async function() {
            loadState();
            await window.loadSiteCloudState();
            renderMap();
            loadChallenge(gameState.currentModuleIdx, gameState.currentChallengeIdx);
            renderVirtualDbTable();
            updatePdoSim();
        };
    </script>
</body>
</html>