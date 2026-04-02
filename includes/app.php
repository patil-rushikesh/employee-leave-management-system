<?php

if (!defined('ELMS_APP_BOOTSTRAPPED')) {
    define('ELMS_APP_BOOTSTRAPPED', true);
    define('ELMS_APP_ROOT', dirname(__DIR__));

    function elms_app_path(string $path = ''): string
    {
        return ELMS_APP_ROOT . ($path !== '' ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : '');
    }

    function elms_load_env_file(string $filePath): void
    {
        if (!is_readable($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }

            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $name = trim($parts[0]);
            $value = trim($parts[1]);

            if ($name === '' || getenv($name) !== false) {
                continue;
            }

            if (($value[0] ?? '') === '"' && substr($value, -1) === '"') {
                $value = stripcslashes(substr($value, 1, -1));
            } elseif (($value[0] ?? '') === "'" && substr($value, -1) === "'") {
                $value = substr($value, 1, -1);
            }

            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }

    function elms_env(string $key, string $default = ''): string
    {
        $value = getenv($key);
        if ($value === false) {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? $default;
        }

        return (string) $value;
    }

    function elms_log_path(): string
    {
        return elms_app_path('logs/errors.log');
    }

    function elms_log_error(string $message, array $context = [], ?Throwable $exception = null): void
    {
        $payload = [
            'time' => date('c'),
            'message' => $message,
        ];

        if ($context !== []) {
            $payload['context'] = $context;
        }

        if ($exception !== null) {
            $payload['exception'] = [
                'type' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ];
        }

        error_log(json_encode($payload, JSON_UNESCAPED_SLASHES) . PHP_EOL, 3, elms_log_path());
    }

    function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    function elms_redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }

    function elms_is_post(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    function elms_require_db(?PDO $dbh, string &$error, string $message = 'The database is temporarily unavailable. Please try again shortly.'): bool
    {
        if ($dbh instanceof PDO) {
            return true;
        }

        $error = $message;
        return false;
    }

    function elms_post_string(string $key, int $maxLength = 0): string
    {
        $value = trim((string) ($_POST[$key] ?? ''));

        if ($maxLength > 0) {
            $value = mb_substr($value, 0, $maxLength);
        }

        return $value;
    }

    function elms_get_int(string $key): int
    {
        return max(0, (int) ($_GET[$key] ?? 0));
    }

    function elms_password_hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    function elms_password_verify_compat(string $plainPassword, ?string $storedHash): bool
    {
        if ($storedHash === null || $storedHash === '') {
            return false;
        }

        if (password_verify($plainPassword, $storedHash)) {
            return true;
        }

        return hash_equals($storedHash, md5($plainPassword));
    }

    function elms_password_needs_upgrade(?string $storedHash): bool
    {
        if ($storedHash === null || $storedHash === '') {
            return false;
        }

        $info = password_get_info($storedHash);
        return empty($info['algo']);
    }

    function elms_upgrade_password_hash(PDO $dbh, string $table, string $identityColumn, string $identityValue, string $plainPassword): void
    {
        try {
            $sql = sprintf('UPDATE %s SET "Password" = :password WHERE "%s" = :identity', $table, $identityColumn);
            $query = $dbh->prepare($sql);
            $query->execute([
                ':password' => elms_password_hash($plainPassword),
                ':identity' => $identityValue,
            ]);
        } catch (Throwable $exception) {
            elms_log_error('Password hash upgrade failed', [
                'table' => $table,
                'identity_column' => $identityColumn,
                'identity_value' => $identityValue,
            ], $exception);
        }
    }

    function elms_regenerate_session(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    function elms_csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    function elms_csrf_input(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . h(elms_csrf_token()) . '">';
    }

    function elms_verify_csrf(?string $token): bool
    {
        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    function elms_assert_csrf(string &$error): bool
    {
        if (!elms_verify_csrf($_POST['csrf_token'] ?? null)) {
            $error = 'Your session expired. Please refresh the page and try again.';
            return false;
        }

        return true;
    }

    function elms_parse_leave_date(string $value): ?DateTimeImmutable
    {
        $formats = ['d/m/Y', 'Y-m-d', 'd-m-Y'];

        foreach ($formats as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            if ($date instanceof DateTimeImmutable && $date->format($format) === $value) {
                return $date;
            }
        }

        return null;
    }

    function elms_require_employee(): void
    {
        if (empty($_SESSION['emplogin']) || empty($_SESSION['eid'])) {
            elms_redirect('index.php');
        }
    }

    function elms_require_admin(): void
    {
        if (empty($_SESSION['alogin'])) {
            elms_redirect('index.php');
        }
    }

    elms_load_env_file(elms_app_path('.env'));
    if (!is_dir(elms_app_path('logs'))) {
        @mkdir(elms_app_path('logs'), 0775, true);
    }

    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', elms_log_path());
    error_reporting(E_ALL);
    date_default_timezone_set(elms_env('APP_TIMEZONE', 'Asia/Kolkata'));

    set_exception_handler(static function (Throwable $exception): void {
        elms_log_error('Unhandled exception', [], $exception);

        if (!headers_sent()) {
            http_response_code(500);
        }

        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Application Error</title></head><body><h2>Something went wrong.</h2><p>Please try again shortly.</p></body></html>';
        exit;
    });

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    $_SESSION['emplogin'] = $_SESSION['emplogin'] ?? '';
    $_SESSION['alogin'] = $_SESSION['alogin'] ?? '';
    $_SESSION['eid'] = isset($_SESSION['eid']) ? (int) $_SESSION['eid'] : 0;
    $_SESSION['empid'] = isset($_SESSION['empid']) ? (int) $_SESSION['empid'] : 0;

    $msg = $msg ?? '';
    $error = $error ?? '';

    if (!defined('DB_HOST')) {
        define('DB_HOST', elms_env('ELMS_DB_HOST', '127.0.0.1'));
        define('DB_PORT', elms_env('ELMS_DB_PORT', '5432'));
        define('DB_USER', elms_env('ELMS_DB_USER', 'admin'));
        define('DB_PASS', elms_env('ELMS_DB_PASS', 'admin'));
        define('DB_NAME', elms_env('ELMS_DB_NAME', 'admin'));
        define('DB_SSLMODE', elms_env('ELMS_DB_SSLMODE', 'disable'));
    }

    $dbh = null;
    try {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_SSLMODE
        );

        $dbh = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $dbh->exec("SET client_encoding TO 'UTF8'");
    } catch (PDOException $exception) {
        elms_log_error('Database connection failed', [
            'host' => DB_HOST,
            'port' => DB_PORT,
            'database' => DB_NAME,
        ], $exception);
    }
}
