<?php
// A preferência de visualização não representa uma identidade ou uma permissão.
final class MobileUI {
    public static function detect(array $server, array $cookies): bool {
        foreach (['cd_view','cd_device'] as $key) {
            if (in_array($cookies[$key] ?? '', ['mobile','desktop'], true)) {
                return $cookies[$key] === 'mobile';
            }
        }
        $ua = $server['HTTP_USER_AGENT'] ?? '';
        if (($server['HTTP_SEC_CH_UA_MOBILE'] ?? '') === '?1') return true;
        if (preg_match('/iPhone|iPod|Windows Phone|Android.*Mobile|Fold|Mobi(?!le Safari.*Macintosh)/i', $ua)) return true;
        if (preg_match('/Android|iPad|Tablet|Silk|Macintosh.*Mobile/i', $ua)) {
            $width = (int)($server['HTTP_SEC_CH_VIEWPORT_WIDTH'] ?? 0);
            return !$width || $width <= 1100;
        }
        return false;
    }

    public static function asset(string $name): string {
        return '/mobile/assets/'.$name.'?v='.substr(hash_file('sha256',__DIR__.'/assets/'.$name),0,12);
    }

    public static function head(string $area): void {
        $mode = MOBILE_UI ? 'mobile' : 'desktop';
        $check = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' ? '1' : '0';
        echo '<script defer src="'.self::asset('device.js').'" data-view="'.$mode.'" data-check="'.$check.'"></script>';
        if (!MOBILE_UI) return;
        echo '<meta name="theme-color" content="#102822"><meta name="apple-mobile-web-app-capable" content="yes">
        <link rel="manifest" href="/mobile/manifest.webmanifest"><link rel="apple-touch-icon" href="/mobile/assets/apple.png">
        <link rel="stylesheet" href="'.self::asset('app.css').'">
        <script defer data-area="'.$area.'" src="'.self::asset('app.js').'"></script>';
    }
}
define('MOBILE_UI', MobileUI::detect($_SERVER,$_COOKIE));
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Vary: Cookie, User-Agent, Sec-CH-UA-Mobile, Sec-CH-Viewport-Width', false);
    header('Cache-Control: private, no-store, max-age=0');
    header('Accept-CH: Sec-CH-UA-Mobile, Sec-CH-Viewport-Width');
}
