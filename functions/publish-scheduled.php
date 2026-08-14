<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../admin/modules/Post.php';

$lock = fopen(sys_get_temp_dir() . '/chiapettadev-publish-scheduled.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit;
}

try {
    $published = Post::publishScheduled();
    foreach ($published as $post) {
        echo sprintf(
            "[%s] Post %d publicado: %s%s",
            date('Y-m-d H:i:s'),
            $post['id'],
            $post['slug'],
            PHP_EOL
        );
    }
} catch (Throwable $error) {
    error_log('Agendador de posts: ' . $error->getMessage());
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
