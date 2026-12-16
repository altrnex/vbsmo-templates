<?php
declare(strict_types=1);

ini_set('display_errors', '0');

function respond(int $status, array $errors = []): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($errors ? ['ok' => false, 'errors' => (object) $errors] : ['ok' => $status === 200], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** The database settings: the published site's `app/forms.php`, otherwise the environment. */
function settings(): array
{
    $file = dirname(__DIR__) . '/app/forms.php';
    if (is_file($file)) {
        $settings = require $file;
        if (!is_array($settings) || !is_string($settings['dsn'] ?? null)) {
            throw new UnexpectedValueException('Expected the forms database settings');
        }
        return ['dsn' => $settings['dsn'], 'user' => $settings['user'] ?? null, 'password' => $settings['password'] ?? null];
    }
    return [
        'dsn' => (string) getenv('FORMS_DSN'),
        'user' => getenv('FORMS_DB_USER') ?: null,
        'password' => getenv('FORMS_DB_PASSWORD') ?: null,
    ];
}

function database(): PDO
{
    $settings = settings();
    if ($settings['dsn'] === '') throw new RuntimeException('FORMS_DSN is required');
    return new PDO($settings['dsn'], $settings['user'], $settings['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
}

function migrate(): void
{
    database()->exec('CREATE TABLE IF NOT EXISTS submissions (id CHAR(32) PRIMARY KEY, form VARCHAR(255) NOT NULL, data TEXT NOT NULL, created_at VARCHAR(32) NOT NULL)');
}

function forms(): array
{
    $config = require __DIR__ . '/api.config.php';
    if (!is_array($config) || !is_array($config['forms'] ?? null)) {
        throw new UnexpectedValueException('Expected a forms map');
    }
    foreach ($config['forms'] as $name => $form) {
        if (!is_string($name) || $name === '' || !is_array($form['fields'] ?? null)) {
            throw new UnexpectedValueException('Expected a named form with fields');
        }
        foreach ($form['fields'] as $key => $field) {
            if (!is_string($key) || $key === '' || $key === 'website'
                || !in_array($field['type'] ?? null, ['text', 'textarea', 'email', 'tel', 'checkbox', 'select'], true)
                || !is_bool($field['required'] ?? null) || !is_int($field['max'] ?? null) || $field['max'] < 1) {
                throw new UnexpectedValueException("Invalid field in form $name");
            }
            if ($field['type'] === 'select' || array_key_exists('options', $field)) {
                $options = $field['options'] ?? null;
                if (!is_array($options) || !array_is_list($options) || !$options || array_filter($options, 'is_string') !== $options) {
                    throw new UnexpectedValueException("Invalid options for $name.$key");
                }
            }
        }
    }
    return $config['forms'];
}

function checkPages(string $directory, array $forms): void
{
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory)) as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'html') continue;
        $html = file_get_contents($file->getPathname());
        // Ignore literal markup in comments, scripts and styles. Attribute values can contain '>'.
        $html = preg_replace('~<!--.*?-->|<(script|style)\b[^>]*>.*?</\1\s*>~is', '', $html);
        preg_match_all('~<form\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>~i', $html, $tags);
        foreach ($tags[1] as $tag) {
            preg_match_all('~([^\s=/>]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?~', $tag, $attrs, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
            foreach ($attrs as $attr) {
                if (strtolower($attr[1]) !== 'action') continue;
                $action = html_entity_decode(trim($attr[2] ?? $attr[3] ?? $attr[4] ?? ''), ENT_QUOTES | ENT_HTML5);
                if (basename((string) parse_url($action, PHP_URL_PATH)) !== 'api.php') break;
                parse_str((string) parse_url($action, PHP_URL_QUERY), $query);
                if (!is_string($query['form'] ?? null) || !isset($forms[$query['form']])) {
                    throw new UnexpectedValueException("Undeclared form in " . $file->getPathname());
                }
                break;
            }
        }
    }
}

function validEmail(string $email): bool
{
    $at = strrpos($email, '@');
    if ($at === false || strlen($email) > 254) return false;
    $domain = substr($email, $at + 1);
    if ($domain === '') return false;
    if (function_exists('idn_to_ascii')) {
        $domain = idn_to_ascii($domain);
        if ($domain === false) return false;
    } elseif (preg_match('/[^\x00-\x7f]/', $domain)) {
        // Without intl, validate Unicode DNS labels and let PHP check the mailbox syntax.
        if (!preg_match('/^(?:[\pL\pN](?:[\pL\pM\pN-]{0,61}[\pL\pM\pN])?\.)+[\pL][\pL\pM\pN-]*[\pL\pM\pN]$/uD', $domain)) return false;
        $domain = 'example.org';
    }
    return (bool) filter_var(substr($email, 0, $at + 1) . $domain, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE);
}

// The publish migrates by including this file: an error reaches the includer.
if (defined('VBSMO_FORMS_MIGRATE')) {
    migrate();
    return;
}

try {
    if (PHP_SAPI === 'cli') {
        if (($argv[1] ?? '') === 'migrate') {
            migrate();
        } elseif (($argv[1] ?? '') === 'check' && isset($argv[2]) && is_dir($argv[2])) {
            checkPages($argv[2], forms());
        } else {
            throw new InvalidArgumentException('Usage: php api.php migrate | check <built site folder>');
        }
        exit(0);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        respond(405);
    }
    $form = $_GET['form'] ?? null;
    $forms = forms();
    if (!is_string($form) || !isset($forms[$form])) respond(404);
    if (settings()['dsn'] === '') respond(503);
    if (isset($_SERVER['HTTP_ORIGIN'])) {
        $origin = parse_url($_SERVER['HTTP_ORIGIN']);
        $authority = ($origin['host'] ?? '') . (isset($origin['port']) ? ':' . $origin['port'] : '');
        if (!in_array($origin['scheme'] ?? '', ['http', 'https'], true)
            || strcasecmp($authority, $_SERVER['HTTP_HOST'] ?? '') !== 0) respond(403);
    }
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if (!in_array($type, ['application/x-www-form-urlencoded', 'multipart/form-data'], true)) respond(415);
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 65536) respond(413);
    if ($type === 'multipart/form-data' && !isset($_SERVER['CONTENT_LENGTH'])) respond(411);
    if ($_FILES) respond(422, array_fill_keys(array_keys($_FILES), 'file'));
    $input = $_POST;
    if ($type === 'application/x-www-form-urlencoded') {
        $body = file_get_contents('php://input', false, null, 0, 65537);
        if (strlen($body) > 65536) respond(413);
        $input = [];
        foreach (explode('&', $body) as $pair) {
            if ($pair === '') continue;
            [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $input[urldecode($key)] = urldecode($value);
        }
    }
    if (($input['website'] ?? '') !== '') respond(200);
    unset($input['website']);
    $fields = $forms[$form]['fields'];
    $errors = array_fill_keys(array_keys(array_diff_key($input, $fields)), 'unknown');
    $data = [];
    foreach ($fields as $name => $field) {
        $value = $input[$name] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) $errors[$name] = 'invalid';
        elseif ($field['required'] && trim($value) === '') $errors[$name] = 'required';
        elseif (mb_strlen($value, 'UTF-8') > $field['max']) $errors[$name] = 'max';
        elseif ($value !== '' && $field['type'] === 'email' && !validEmail($value)) $errors[$name] = 'email';
        elseif ($value !== '' && isset($field['options']) && !in_array($value, $field['options'], true)) $errors[$name] = 'option';
        elseif (isset($input[$name])) $data[$name] = $value;
    }
    if ($errors) respond(422, $errors);
    database()->prepare('INSERT INTO submissions (id, form, data, created_at) VALUES (?, ?, ?, ?)')
        ->execute([bin2hex(random_bytes(16)), $form, json_encode((object) $data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), gmdate('Y-m-d\TH:i:s\Z')]);
    respond(200);
} catch (Throwable $error) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $error instanceof PDOException ? "Database operation failed\n" : $error->getMessage() . "\n");
        exit(1);
    }
    error_log($error::class);
    respond(503);
}
