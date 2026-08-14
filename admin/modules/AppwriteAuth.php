<?php

require_once __DIR__ . '/../../db/config.php';

class AppwriteAuth {
    public static function config() {
        $endpoint = rtrim(trim((string) getenv('APPWRITE_ENDPOINT')), '/');
        $projectId = trim((string) getenv('APPWRITE_PROJECT_ID'));

        if ($endpoint === '' || $projectId === '') {
            try {
                $rows = Database::getInstance()->select('settings', "`key` IN ('appwrite_endpoint', 'appwrite_project_id')");
                $settings = [];
                foreach ($rows as $row) {
                    $settings[$row['key']] = trim((string) $row['value']);
                }
                $endpoint = $endpoint !== '' ? $endpoint : rtrim($settings['appwrite_endpoint'] ?? '', '/');
                $projectId = $projectId !== '' ? $projectId : ($settings['appwrite_project_id'] ?? '');
            } catch (Throwable $error) {
                error_log('Appwrite config: ' . $error->getMessage());
            }
        }

        $validEndpoint = self::validEndpoint($endpoint);
        $validProjectId = (bool) preg_match('/^[a-zA-Z0-9._-]{1,64}$/', $projectId);

        return [
            'endpoint' => $endpoint,
            'project_id' => $projectId,
            'configured' => $validEndpoint && $validProjectId
        ];
    }

    public static function validateSettings($endpoint, $projectId) {
        $endpoint = rtrim(trim((string) $endpoint), '/');
        $projectId = trim((string) $projectId);
        if (!self::validEndpoint($endpoint)) {
            return ['success' => false, 'message' => 'Informe um endpoint Appwrite HTTPS válido, incluindo /v1.'];
        }
        if (!preg_match('/^[a-zA-Z0-9._-]{1,64}$/', $projectId)) {
            return ['success' => false, 'message' => 'O ID do projeto Appwrite é inválido.'];
        }
        return ['success' => true, 'endpoint' => $endpoint, 'project_id' => $projectId];
    }

    public static function oauthUrl($successUrl, $failureUrl) {
        $config = self::config();
        if (!$config['configured']) {
            return null;
        }

        return $config['endpoint'] . '/account/sessions/oauth2/google?' . http_build_query([
            'project' => $config['project_id'],
            'success' => $successUrl,
            'failure' => $failureUrl
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public static function verifyJwt($jwt) {
        $config = self::config();
        $jwt = trim((string) $jwt);
        if (!$config['configured'] || $jwt === '') {
            return null;
        }

        $curl = curl_init($config['endpoint'] . '/account');
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'X-Appwrite-Project: ' . $config['project_id'],
                'X-Appwrite-JWT: ' . $jwt
            ]
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($body === false || $status !== 200) {
            error_log('Appwrite account validation failed: HTTP ' . $status . ($error ? ' - ' . $error : ''));
            return null;
        }

        $account = json_decode($body, true);
        return is_array($account) ? $account : null;
    }

    private static function validEndpoint($endpoint) {
        if (!filter_var($endpoint, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($endpoint);
        $host = strtolower($parts['host'] ?? '');
        $scheme = strtolower($parts['scheme'] ?? '');
        $isLocal = in_array($host, ['localhost', '127.0.0.1'], true);
        return ($scheme === 'https' || ($scheme === 'http' && $isLocal))
            && str_ends_with(rtrim($parts['path'] ?? '', '/'), '/v1');
    }
}
