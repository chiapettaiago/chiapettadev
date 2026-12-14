<?php
require_once __DIR__ . '/../admin/modules/Auth.php';
require_once __DIR__ . '/../admin/modules/AppwriteAuth.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$config = AppwriteAuth::config();
$cms = ($_GET['cms'] ?? '') === '1';
$loginPath = $cms ? '/admin/entrar' : '/entrar';
$bridgeKey = $cms ? 'cms_google_bridge' : 'appwrite_bridge_token';
$redirect = $_SESSION['appwrite_redirect'] ?? '/';
if (!is_string($redirect) || !str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
    $redirect = '/';
}
if ($cms) $redirect = '/admin/painel';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');
    $payload = json_decode((string) file_get_contents('php://input'), true);
    $bridgeToken = is_array($payload) ? ($payload['bridge_token'] ?? '') : '';
    $expectedBridgeToken = $_SESSION[$bridgeKey] ?? '';
    if (($cms && time() > ($_SESSION['cms_google_expires'] ?? 0)) || !is_string($bridgeToken) || !is_string($expectedBridgeToken) || $expectedBridgeToken === '' || !hash_equals($expectedBridgeToken, $bridgeToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Tentativa de login expirada ou inválida']);
        exit;
    }
    unset($_SESSION[$bridgeKey]);
    $account = AppwriteAuth::verifyJwt($payload['jwt'] ?? '');
    if (!$account) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Não foi possível validar sua sessão no Appwrite']);
        exit;
    }

    $result = Auth::loginAppwriteReader($account, $cms);
    if (empty($result['success'])) {
        http_response_code(403);
    } elseif (!$cms) {
        unset($_SESSION['appwrite_redirect']);
    }
    echo json_encode([
        'success' => !empty($result['success']),
        'message' => $result['message'] ?? '',
        'restricted' => !empty($result['restricted']),
        'redirect' => $redirect
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!$config['configured']) {
    header('Location: ' . $loginPath . '?oauth_error=config');
    exit;
}

$receivedState = (string) ($_GET['state'] ?? '');
if ($cms) {
    $attempt = $_SESSION['cms_google'] ?? [];
    $expectedState = ($attempt['expires'] ?? 0) >= time() ? ($attempt['state'] ?? '') : '';
} else {
    $expectedState = (string) ($_SESSION['appwrite_oauth_state'] ?? '');
}
if ($receivedState === '' || $expectedState === '' || !hash_equals($expectedState, $receivedState)) {
    header('Location: ' . $loginPath . '?oauth_error=state');
    exit;
}
if ($cms) {
    unset($_SESSION['cms_google']);
    $_SESSION['cms_google_expires'] = time() + 180;
} else {
    unset($_SESSION['appwrite_oauth_state']);
}
$_SESSION[$bridgeKey] = bin2hex(random_bytes(24));
$bridgeToken = $_SESSION[$bridgeKey];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Concluindo login | ChiapettaDev</title>
    <style>
        :root{color-scheme:dark;--accent:#00d9a3}*{box-sizing:border-box}body{min-height:100vh;margin:0;display:grid;place-items:center;padding:1.5rem;background:#151515;color:#fff;font-family:system-ui,sans-serif}.card{width:min(100%,440px);padding:2rem;text-align:center;border:1px solid rgba(0,217,163,.22);border-radius:14px;background:#242424}.spinner{width:42px;height:42px;margin:0 auto 1.25rem;border:4px solid rgba(0,217,163,.18);border-top-color:var(--accent);border-radius:50%;animation:spin .8s linear infinite}.error{color:#ff9ca5}@keyframes spin{to{transform:rotate(360deg)}}@media(prefers-reduced-motion:reduce){.spinner{animation:none}}
    </style>
</head>
<body>
<main class="card">
    <div class="spinner" aria-hidden="true"></div>
    <h1>Concluindo seu login</h1>
    <p id="status" aria-live="polite">Validando sua conta Google com segurança…</p>
</main>
<script>
const endpoint = <?= json_encode($config['endpoint'], JSON_UNESCAPED_SLASHES) ?>;
const projectId = <?= json_encode($config['project_id']) ?>;
const bridgeToken = <?= json_encode($bridgeToken) ?>;
const statusElement = document.getElementById('status');

(async () => {
    try {
        const jwtResponse = await fetch(endpoint + '/account/jwts', {
            method: 'POST',
            credentials: 'include',
            headers: {'X-Appwrite-Project': projectId, 'Content-Type': 'application/json'},
            body: '{}'
        });
        const jwtPayload = await jwtResponse.json();
        if (!jwtResponse.ok || !jwtPayload.jwt) throw new Error('Sessão do Appwrite indisponível');

        const localResponse = await fetch(<?= json_encode($cms ? '/auth/appwrite?cms=1' : '/auth/appwrite') ?>, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({jwt: jwtPayload.jwt, bridge_token: bridgeToken})
        });
        const localPayload = await localResponse.json();
        if (localPayload.restricted) {
            window.location.replace('/admin/entrar?oauth_error=restricted');
            return;
        }
        if (!localResponse.ok || !localPayload.success) throw new Error(localPayload.message || 'Falha ao entrar');
        window.location.replace(localPayload.redirect || '/');
    } catch (error) {
        statusElement.className = 'error';
        statusElement.textContent = error.message || 'Não foi possível concluir o login.';
        window.setTimeout(() => window.location.replace(<?= json_encode($loginPath . '?oauth_error=failed') ?>), 2500);
    }
})();
</script>
</body>
</html>
