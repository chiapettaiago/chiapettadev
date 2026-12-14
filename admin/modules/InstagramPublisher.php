<?php

require_once __DIR__ . '/../../db/config.php';

class InstagramPublisher {
    private const PLATFORM = 'instagram';

    public static function publishPost($postId) {
        try {
            $accountId = trim((string) getenv('INSTAGRAM_ACCOUNT_ID'));
            $accessToken = trim((string) getenv('INSTAGRAM_ACCESS_TOKEN'));

            if ($accountId === '' || $accessToken === '') {
                return ['success' => false, 'skipped' => true, 'message' => 'Integração com Instagram ainda não configurada'];
            }

            self::ensureTable();

            $postId = (int) $postId;
            $existing = Database::getInstance()->selectOne(
                'social_publications',
                'post_id = ? AND platform = ? AND status = ?',
                [$postId, self::PLATFORM, 'published']
            );
            if ($existing) {
                return ['success' => true, 'skipped' => true, 'message' => 'Post já divulgado no Instagram', 'media_id' => $existing['external_id']];
            }

            $post = Post::getById($postId);
            if (!$post || ($post['status'] ?? '') !== 'published') {
                return ['success' => false, 'skipped' => true, 'message' => 'O post ainda não está publicado'];
            }

            $imageUrl = self::absoluteUrl($post['featured_image'] ?? '');
            if ($imageUrl === '') {
                self::record($postId, 'failed', null, null, 'O post não possui imagem destacada');
                return ['success' => false, 'message' => 'Imagem destacada obrigatória para divulgação no Instagram'];
            }

            $postUrl = self::absoluteUrl('/blog/' . rawurlencode($post['slug']) . '/');
            $caption = self::buildCaption($post, $postUrl);
            $version = trim((string) getenv('INSTAGRAM_API_VERSION')) ?: 'v23.0';
            $base = 'https://graph.instagram.com/' . rawurlencode($version);
            $mediaEndpoint = $base . '/' . rawurlencode($accountId) . '/media';

            $container = self::request('POST', $mediaEndpoint, [
                'image_url' => $imageUrl,
                'caption' => $caption,
                'alt_text' => self::limitText(strip_tags($post['title'] ?? ''), 900),
                'access_token' => $accessToken
            ]);

            if (empty($container['id'])) {
                throw new RuntimeException(self::apiError($container, 'A API não retornou o contêiner da publicação'));
            }

            $containerId = (string) $container['id'];
            self::waitUntilReady($base, $containerId, $accessToken);

            $published = self::request('POST', $base . '/' . rawurlencode($accountId) . '/media_publish', [
                'creation_id' => $containerId,
                'access_token' => $accessToken
            ]);

            if (empty($published['id'])) {
                throw new RuntimeException(self::apiError($published, 'A API não retornou o identificador da publicação'));
            }

            self::record($postId, 'published', (string) $published['id'], $caption, null);
            return ['success' => true, 'message' => 'Post divulgado no Instagram', 'media_id' => (string) $published['id']];
        } catch (Throwable $e) {
            if (!empty($postId)) {
                self::record((int) $postId, 'failed', null, $caption ?? null, $e->getMessage());
            }

            error_log('InstagramPublisher: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Falha ao divulgar no Instagram: ' . $e->getMessage()];
        }
    }

    public static function buildCaption($post, $postUrl) {
        $title = trim(strip_tags((string) ($post['title'] ?? '')));
        $excerpt = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($post['excerpt'] ?? '')), ENT_QUOTES, 'UTF-8')));
        if ($excerpt === '') {
            $excerpt = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($post['content'] ?? '')), ENT_QUOTES, 'UTF-8')));
        }

        $parts = [$title];
        if ($excerpt !== '') {
            $parts[] = self::limitText($excerpt, 500);
        }
        $parts[] = 'Leia o artigo completo em: ' . $postUrl;

        $hashtags = self::buildHashtags($post);
        if ($hashtags) {
            $parts[] = implode(' ', $hashtags);
        }

        return self::limitText(implode("\n\n", array_filter($parts)), 2200);
    }

    private static function buildHashtags($post) {
        $terms = ['ChiapettaDev', 'DesenvolvimentoWeb', 'Tecnologia'];

        foreach (array_merge($post['categories'] ?? [], $post['tags'] ?? []) as $item) {
            $terms[] = $item['name'] ?? '';
        }

        $titleWords = preg_split('/\s+/u', strip_tags((string) ($post['title'] ?? '')));
        foreach ($titleWords ?: [] as $word) {
            if (function_exists('mb_strlen') ? mb_strlen($word) >= 5 : strlen($word) >= 5) {
                $terms[] = $word;
            }
        }

        $hashtags = [];
        foreach ($terms as $term) {
            $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $term);
            $tag = preg_replace('/[^a-zA-Z0-9]/', '', $ascii ?: '');
            if ($tag !== '') {
                $hashtags[strtolower($tag)] = '#' . $tag;
            }
            if (count($hashtags) >= 12) {
                break;
            }
        }

        return array_values($hashtags);
    }

    private static function waitUntilReady($base, $containerId, $accessToken) {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $status = self::request('GET', $base . '/' . rawurlencode($containerId), [
                'fields' => 'status_code,status',
                'access_token' => $accessToken
            ]);

            if (($status['status_code'] ?? '') === 'FINISHED') {
                return;
            }
            if (($status['status_code'] ?? '') === 'ERROR' || !empty($status['error'])) {
                throw new RuntimeException(self::apiError($status, 'O Instagram não conseguiu processar a imagem'));
            }

            usleep(800000);
        }
    }

    private static function request($method, $url, $params) {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('A extensão cURL do PHP é necessária');
        }

        $method = strtoupper($method);
        if ($method === 'GET') {
            $url .= '?' . http_build_query($params);
        }

        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_USERAGENT => 'ChiapettaDev-InstagramPublisher/1.0',
            CURLOPT_HTTPHEADER => ['Accept: application/json']
        ]);

        if ($method === 'POST') {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($params));
        }

        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($body === false || $error !== '') {
            throw new RuntimeException('Erro de conexão com a API do Instagram: ' . $error);
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Resposta inválida da API do Instagram');
        }
        if ($status >= 400) {
            throw new RuntimeException(self::apiError($decoded, 'Erro HTTP ' . $status . ' da API do Instagram'));
        }

        return $decoded;
    }

    private static function absoluteUrl($path) {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }
        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }

        $setting = Database::getInstance()->selectOne('settings', "`key` = ?", ['site_url']);
        $base = rtrim((string) ($setting['value'] ?? 'https://chiapettadev.me'), '/');
        return $base . '/' . ltrim($path, '/');
    }

    private static function ensureTable() {
        Database::getInstance()->query(
            "CREATE TABLE IF NOT EXISTS social_publications (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                post_id INT UNSIGNED NOT NULL,
                platform VARCHAR(40) NOT NULL,
                status VARCHAR(30) NOT NULL,
                external_id VARCHAR(190) NULL,
                caption TEXT NULL,
                error_message TEXT NULL,
                attempts INT UNSIGNED NOT NULL DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_social_post_platform (post_id, platform),
                KEY idx_social_status (status),
                CONSTRAINT fk_social_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    private static function record($postId, $status, $externalId, $caption, $error) {
        self::ensureTable();
        $db = Database::getInstance();
        $existing = $db->selectOne('social_publications', 'post_id = ? AND platform = ?', [$postId, self::PLATFORM]);

        $data = [
            'status' => $status,
            'external_id' => $externalId,
            'caption' => $caption,
            'error_message' => self::limitText((string) $error, 2000),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($existing) {
            $data['attempts'] = ((int) $existing['attempts']) + 1;
            $db->update('social_publications', $data, 'id = ' . (int) $existing['id']);
        } else {
            $data['post_id'] = $postId;
            $data['platform'] = self::PLATFORM;
            $db->insert('social_publications', $data);
        }
    }

    private static function apiError($response, $fallback) {
        return (string) ($response['error']['message'] ?? $response['status'] ?? $fallback);
    }

    private static function limitText($text, $length) {
        $text = trim((string) $text);
        return function_exists('mb_substr') ? mb_substr($text, 0, $length) : substr($text, 0, $length);
    }
}
