// Optimaleng landing, submission validation and admin receipts.
if (!function_exists('optimaleng_page')) require_once __DIR__.'/optimaleng/landing.php';
if (!function_exists('Optimaleng\Guard\allowed')) require_once __DIR__.'/optimaleng/anti-spam.php';
if (!function_exists('Optimaleng\Evidence\admin')) require_once __DIR__.'/optimaleng/evidence.php';
require_once __DIR__.'/optimaleng/limits.php';
