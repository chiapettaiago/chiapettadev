<?php
/**
 * Logout - CMS ChiapettaDev
 */

require_once __DIR__ . '/../db/config.php';
require_once __DIR__ . '/modules/Auth.php';

Auth::logout();

header('Location: /admin/entrar?logout=1');
exit;
?>
