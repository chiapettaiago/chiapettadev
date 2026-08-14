<?php
require_once __DIR__ . '/../admin/modules/Auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$user = Auth::getCurrentUser();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Autenticação necessária']);
    exit;
}

$course = strtolower(trim((string) ($_GET['course'] ?? '')));
if (!in_array($course, ['php', 'csharp'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Curso inválido']);
    exit;
}

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $row = $db->selectOne('course_progress', 'user_id = ? AND course_key = ?', [(int) $user['id'], $course]);
    $progress = $row ? json_decode($row['progress_json'], true) : null;

    echo json_encode([
        'success' => true,
        'progress' => is_array($progress) ? $progress : null,
        'updated_at' => $row['updated_at'] ?? null,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$expectedCsrf = $_SESSION['course_progress_csrf'] ?? '';
if ($expectedCsrf === '' || !hash_equals($expectedCsrf, $csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token de segurança inválido']);
    exit;
}

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 65535) {
    http_response_code(413);
    echo json_encode(['success' => false, 'message' => 'Progresso muito grande']);
    exit;
}

$payload = json_decode($raw, true);
$progress = $payload['progress'] ?? null;
if (!is_array($progress)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Progresso inválido']);
    exit;
}

$encoded = json_encode($progress, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$db->query(
    'INSERT INTO course_progress (user_id, course_key, progress_json)
     VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE progress_json = VALUES(progress_json), updated_at = CURRENT_TIMESTAMP',
    [(int) $user['id'], $course, $encoded]
);

echo json_encode(['success' => true, 'saved_at' => date(DATE_ATOM)], JSON_UNESCAPED_UNICODE);
