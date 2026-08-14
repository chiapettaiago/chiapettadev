<?php
/**
 * Métricas simples de acesso às páginas públicas.
 */

require_once __DIR__ . '/../../db/config.php';

class SiteAccess {
    public static function ensureSchema() {
        $db = Database::getInstance()->getPDO();

        $db->exec("CREATE TABLE IF NOT EXISTS site_accesses (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            path VARCHAR(500) NOT NULL,
            title VARCHAR(255),
            referrer VARCHAR(500),
            user_agent VARCHAR(500),
            ip_address VARCHAR(45),
            ip_hash CHAR(64),
            browser VARCHAR(100),
            operating_system VARCHAR(100),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        self::addColumnIfMissing('ip_address', "VARCHAR(45) NULL AFTER user_agent");
        self::addColumnIfMissing('browser', "VARCHAR(100) NULL AFTER ip_hash");
        self::addColumnIfMissing('operating_system', "VARCHAR(100) NULL AFTER browser");

        $database = Database::getInstance();
        $database->createIndexIfMissing('site_accesses', 'idx_site_accesses_created_at', '`created_at`');
        $database->createIndexIfMissing('site_accesses', 'idx_site_accesses_path', '`path`');
        $database->createIndexIfMissing('site_accesses', 'idx_site_accesses_ip_address', '`ip_address`');
        $database->createIndexIfMissing('site_accesses', 'idx_site_accesses_browser', '`browser`');
        $database->createIndexIfMissing('site_accesses', 'idx_site_accesses_os', '`operating_system`');
    }

    public static function trackPublicPage($title = null) {
        if (php_sapi_name() === 'cli' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }

        $path = self::currentPath();

        if (!self::isPublicPage($path)) {
            return;
        }

        try {
            self::ensureSchema();

            $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
            $ip = self::clientIp();
            Database::getInstance()->insert('site_accesses', [
                'path' => $path,
                'title' => $title,
                'referrer' => substr($_SERVER['HTTP_REFERER'] ?? '', 0, 500),
                'user_agent' => $userAgent,
                'ip_address' => $ip,
                'ip_hash' => self::hashIp($ip),
                'browser' => self::detectBrowser($userAgent),
                'operating_system' => self::detectOperatingSystem($userAgent),
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (Exception $e) {
            // Analytics não deve impedir a página pública de carregar.
        }
    }

    public static function getPeriodOptions() {
        return [
            'today' => 'Hoje',
            '7d' => '7 dias',
            '30d' => '30 dias',
            '90d' => '90 dias',
            'all' => 'Todo período'
        ];
    }

    public static function normalizePeriod($period) {
        return array_key_exists($period, self::getPeriodOptions()) ? $period : '30d';
    }

    public static function getTotal($period = '30d') {
        self::ensureSchema();
        $range = self::periodRange($period);
        $where = $range['where'];
        $params = $range['params'];

        return intval(Database::getInstance()
            ->query("SELECT COUNT(*) FROM site_accesses WHERE $where", $params)
            ->fetchColumn());
    }

    public static function getUniqueVisitors($period = '30d') {
        self::ensureSchema();
        $range = self::periodRange($period);
        return intval(Database::getInstance()->query(
            "SELECT COUNT(DISTINCT COALESCE(NULLIF(ip_address, ''), ip_hash)) FROM site_accesses WHERE {$range['where']}",
            $range['params']
        )->fetchColumn());
    }

    public static function backfillExistingMetadata($limit = 1000) {
        self::ensureSchema();
        $limit = max(1, min(5000, intval($limit)));
        $rows = Database::getInstance()->query(
            "SELECT id, user_agent FROM site_accesses
             WHERE browser IS NULL OR browser = '' OR operating_system IS NULL OR operating_system = ''
             ORDER BY id DESC LIMIT $limit"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $userAgent = $row['user_agent'] ?? '';
            Database::getInstance()->query(
                "UPDATE site_accesses SET browser = ?, operating_system = ? WHERE id = ?",
                [self::detectBrowser($userAgent), self::detectOperatingSystem($userAgent), $row['id']]
            );
        }
        return count($rows);
    }

    public static function getDistribution($column, $period = '30d', $limit = 8) {
        if (!in_array($column, ['browser', 'operating_system', 'path'], true)) {
            throw new InvalidArgumentException('Dimensão inválida.');
        }
        self::ensureSchema();
        $range = self::periodRange($period);
        $limit = max(1, min(20, intval($limit)));
        $rows = Database::getInstance()->query(
            "SELECT COALESCE(NULLIF($column, ''), 'Desconhecido') AS label, COUNT(*) AS total
             FROM site_accesses WHERE {$range['where']}
             GROUP BY COALESCE(NULLIF($column, ''), 'Desconhecido') ORDER BY total DESC LIMIT $limit",
            $range['params']
        )->fetchAll(PDO::FETCH_ASSOC);
        return ['labels' => array_column($rows, 'label'), 'values' => array_map('intval', array_column($rows, 'total'))];
    }

    public static function getLog($period = '30d', $page = 1, $perPage = 25) {
        self::ensureSchema();
        $range = self::periodRange($period);
        $page = max(1, intval($page));
        $perPage = max(10, min(100, intval($perPage)));
        $offset = ($page - 1) * $perPage;
        $total = intval(Database::getInstance()->query(
            "SELECT COUNT(*) FROM site_accesses WHERE {$range['where']}", $range['params']
        )->fetchColumn());
        $rows = Database::getInstance()->query(
            "SELECT id, path, referrer, ip_address, browser, operating_system, user_agent, created_at
             FROM site_accesses WHERE {$range['where']}
             ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset",
            $range['params']
        )->fetchAll(PDO::FETCH_ASSOC);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => max(1, intval(ceil($total / $perPage)))];
    }

    public static function displayIpv4($ip) {
        return self::normalizeIpv4($ip);
    }

    public static function getSeries($period = '30d') {
        self::ensureSchema();
        $range = self::periodRange($period);

        $rows = Database::getInstance()
            ->query(
                "SELECT DATE(created_at) AS day, COUNT(*) AS total
                 FROM site_accesses
                 WHERE {$range['where']}
                 GROUP BY DATE(created_at)
                 ORDER BY day ASC",
                $range['params']
            )
            ->fetchAll(PDO::FETCH_ASSOC);

        if ($period === 'all') {
            return [
                'labels' => array_map(fn($row) => date('d/m/Y', strtotime($row['day'])), $rows),
                'values' => array_map(fn($row) => intval($row['total']), $rows)
            ];
        }

        $days = self::daysForPeriod($period);
        $indexed = [];

        foreach ($rows as $row) {
            $indexed[$row['day']] = intval($row['total']);
        }

        $labels = [];
        $values = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-$i days"));
            $labels[] = date('d/m', strtotime($day));
            $values[] = $indexed[$day] ?? 0;
        }

        return ['labels' => $labels, 'values' => $values];
    }

    private static function currentPath() {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        return '/' . ltrim($path, '/');
    }

    private static function isPublicPage($path) {
        if (str_starts_with($path, '/admin')) {
            return false;
        }

        return !preg_match('/\.(?:css|js|json|xml|txt|png|jpe?g|gif|webp|svg|ico|pdf|zip|woff2?|ttf|eot)$/i', $path);
    }

    private static function addColumnIfMissing($column, $definition) {
        $exists = intval(Database::getInstance()->query(
            "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'site_accesses' AND column_name = ?",
            [$column]
        )->fetchColumn());
        if ($exists === 0) {
            Database::getInstance()->getPDO()->exec("ALTER TABLE site_accesses ADD COLUMN `$column` $definition");
        }
    }

    private static function clientIp() {
        foreach ([$_SERVER['HTTP_CF_CONNECTING_IP'] ?? '', $_SERVER['REMOTE_ADDR'] ?? ''] as $candidate) {
            $ipv4 = self::normalizeIpv4($candidate);
            if ($ipv4 !== null) return $ipv4;
        }
        return null;
    }

    private static function normalizeIpv4($ip) {
        $ip = trim((string) $ip);
        if (str_starts_with(strtolower($ip), '::ffff:')) {
            $ip = substr($ip, 7);
        }
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? $ip : null;
    }

    private static function detectBrowser($ua) {
        $browsers = [
            'Edge' => '/Edg(?:A|iOS)?\//i', 'Opera' => '/(?:OPR|Opera)\//i',
            'Chrome' => '/(?:Chrome|CriOS)\//i', 'Firefox' => '/(?:Firefox|FxiOS)\//i',
            'Safari' => '/Safari\//i', 'Internet Explorer' => '/(?:MSIE |Trident\/)/i'
        ];
        foreach ($browsers as $name => $pattern) if (preg_match($pattern, $ua)) return $name;
        return preg_match('/bot|crawler|spider|slurp/i', $ua) ? 'Robô/Crawler' : 'Desconhecido';
    }

    private static function detectOperatingSystem($ua) {
        $systems = [
            'Windows 11/10' => '/Windows NT 10\.0/i', 'Windows 8.1' => '/Windows NT 6\.3/i',
            'Windows 7' => '/Windows NT 6\.1/i', 'Android' => '/Android/i',
            'iOS' => '/(?:iPhone|iPad|iPod)/i', 'macOS' => '/Mac OS X/i',
            'Chrome OS' => '/CrOS/i', 'Linux' => '/Linux/i'
        ];
        foreach ($systems as $name => $pattern) if (preg_match($pattern, $ua)) return $name;
        return 'Desconhecido';
    }

    private static function hashIp($ip) {
        if ($ip === '') {
            return null;
        }

        return hash('sha256', $ip . '|' . DB_HOST . '|' . DB_NAME);
    }

    private static function periodRange($period) {
        $period = self::normalizePeriod($period);

        if ($period === 'all') {
            return ['where' => '1=1', 'params' => []];
        }

        if ($period === 'today') {
            return ['where' => 'created_at >= ?', 'params' => [date('Y-m-d 00:00:00')]];
        }

        $days = self::daysForPeriod($period);
        return ['where' => 'created_at >= ?', 'params' => [date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'))]];
    }

    private static function daysForPeriod($period) {
        return match (self::normalizePeriod($period)) {
            'today' => 1,
            '7d' => 7,
            '90d' => 90,
            default => 30
        };
    }
}
?>
