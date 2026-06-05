<?php
// config/db.php — PDO database connection (singleton)
//
// إذا ظهر خطأ اتصال:
// 1) XAMPP → اضغط Start بجانب MySQL (يجب أن يصبح أخضر)
// 2) أنشئ قاعدة dawakum واستورد database/dawakum.sql من phpMyAdmin
// 3) انسخ db.local.example.php إلى db.local.php إن احتجت منفذ أو كلمة مرور

$__DawakumDb = [
    'host' => '127.0.0.1',
    'port' => null, // null = جرّب 3306 ثم 3307 تلقائياً (XAMPP أحياناً يستخدم 3307)
    'name' => 'dawakum',
    'user' => 'root',
    'pass' => '',
];

if (is_readable(__DIR__ . '/db.local.php')) {
    $local = require __DIR__ . '/db.local.php';
    if (is_array($local)) {
        foreach (['host', 'port', 'name', 'user', 'pass'] as $k) {
            if (array_key_exists($k, $local)) {
                $__DawakumDb[$k] = $local[$k];
            }
        }
    }
}

define('DB_HOST', $__DawakumDb['host']);
define('DB_NAME', $__DawakumDb['name']);
define('DB_USER', $__DawakumDb['user']);
define('DB_PASS', $__DawakumDb['pass']);
define('DB_CHARSET', 'utf8mb4');

/**
 * رسالة للمطوّر/المستخدم المحلي — في الإنتاج تبقى عامة.
 */
function dbConnectionMessage(PDOException $e): string {
    $dev = defined('APP_ENV') && APP_ENV === 'development';
    if (!$dev) {
        return 'Database unavailable. Please try later.';
    }

    $driverCode = isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : 0;
    $msg        = $e->getMessage();

    if ($driverCode === 1049 || stripos($msg, 'Unknown database') !== false) {
        return 'قاعدة البيانات «dawakum» غير موجودة. من phpMyAdmin: أنشئ قاعدة باسم dawakum ثم استورد الملف database/dawakum.sql.';
    }

    if ($driverCode === 1045 || stripos($msg, 'Access denied') !== false) {
        return 'رفض MySQL للاتصال (مستخدم أو كلمة مرور). عدّل config/db.local.php — انظر config/db.local.example.php.';
    }

    if ($driverCode === 2002 || stripos($msg, 'refused') !== false
        || stripos($msg, 'No such file or directory') !== false
        || stripos($msg, 'timed out') !== false) {
        return 'لا يوجد اتصال بـ MySQL. (1) افتح XAMPP واضغط Start على MySQL حتى يصبح أخضر. '
            . '(2) إن كان MySQL يعمل على منفذ آخر، أنشئ config/db.local.php وضع فيه مثلاً \'port\' => 3307. '
            . '(3) تأكد أن لا يوجد Skype أو برنامج آخر يشغّل المنفذ 3306.';
    }

    return 'Database error (dev): ' . $msg;
}

/**
 * @param int|null $port null = لا تُضاف فقرة port في DSN (سلوك PDO الافتراضي 3306)
 */
function dbBuildDsn(string $host, $port, string $dbname, string $charset): string {
    if ($port !== null && $port !== '' && (int) $port > 0) {
        return sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $host,
            (int) $port,
            $dbname,
            $charset
        );
    }

    return sprintf('mysql:host=%s;dbname=%s;charset=%s', $host, $dbname, $charset);
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
    ];

    global $__DawakumDb;

    $hosts = [DB_HOST, '127.0.0.1', 'localhost'];
    $hosts = array_values(array_unique(array_filter($hosts)));

    $configuredPort = $__DawakumDb['port'];
    $portsToTry     = ($configuredPort !== null && $configuredPort !== '' && (int) $configuredPort > 0)
        ? [(int) $configuredPort]
        : [3306, 3307];

    $last = null;

    foreach ($portsToTry as $tryPort) {
        foreach ($hosts as $host) {
            $dsn = dbBuildDsn($host, $tryPort, DB_NAME, DB_CHARSET);
            try {
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                return $pdo;
            } catch (PDOException $e) {
                $last = $e;
                $code = isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : 0;
                if ($code === 1049 || stripos($e->getMessage(), 'Unknown database') !== false) {
                    break 2;
                }
            }
        }
    }

    error_log('[DB Error] ' . ($last ? $last->getMessage() : 'unknown'));

    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    http_response_code(503);
    $outMsg = $last ? dbConnectionMessage($last) : 'Database unavailable. Please try later.';
    die(json_encode(['success' => false, 'message' => $outMsg], JSON_UNESCAPED_UNICODE));
}
