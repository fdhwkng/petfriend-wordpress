<?php
function pf_env($name, $default = '') { return $_ENV[$name] ?? getenv($name) ?: $default; }
define('DB_NAME', pf_env('DATABASE'));
define('DB_USER', pf_env('USERNAME'));
define('DB_PASSWORD', pf_env('PASSWORD'));
define('DB_HOST', pf_env('HOST'));
define('DB_CHARSET', 'utf8mb4');
// unicode_ci is automatically upgraded by wpdb to unicode_520_ci, which TiDB
// does not implement. general_ci preserves utf8mb4 without that upgrade.
define('DB_COLLATE', 'utf8mb4_general_ci');
define('MYSQL_CLIENT_FLAGS', MYSQLI_CLIENT_SSL);
// Trust only the dedicated database's CA when the provider uses a private CA.
// The build adds ssl_set immediately after wpdb's mysqli_init; verification stays on.
$db_ca = pf_env('DB_SSL_CA');
if ($db_ca) {
    $ca_path = sys_get_temp_dir().'/petfriend-db-ca-'.hash('sha256', $db_ca).'.pem';
    if (!is_file($ca_path) && file_put_contents($ca_path, $db_ca) === false) {
        http_response_code(503); exit('Database certificate unavailable');
    }
    define('PF_DB_SSL_CA', $ca_path);
}
unset($db_ca, $ca_path);
$table_prefix = pf_env('TABLE_PREFIX', 'pfwp_test_');
if (!preg_match('/^[a-zA-Z0-9_]+$/', $table_prefix)) { http_response_code(503); exit('Invalid table prefix'); }
$seed = pf_env('WP_AUTH_SEED');
if (strlen($seed) < 32) { http_response_code(503); exit('Authentication configuration required'); }
foreach (['AUTH_KEY','SECURE_AUTH_KEY','LOGGED_IN_KEY','NONCE_KEY','AUTH_SALT','SECURE_AUTH_SALT','LOGGED_IN_SALT','NONCE_SALT'] as $key) {
    define($key, hash_hmac('sha256', $key, $seed));
}
unset($seed);
define('WP_HOME', rtrim(pf_env('WP_HOME'), '/'));
define('WP_SITEURL', WP_HOME);
// PHP receives requests through an internal loopback server. WordPress's
// canonical redirects and checkout URLs must see the configured public host.
$public_host = parse_url(WP_HOME, PHP_URL_HOST);
if (!$public_host || parse_url(WP_HOME, PHP_URL_SCHEME) !== 'https') { http_response_code(503); exit('Invalid public URL'); }
$_SERVER['HTTP_HOST'] = $public_host;
$_SERVER['SERVER_NAME'] = $public_host;
$_SERVER['SERVER_PORT'] = '443';
define('WP_ENVIRONMENT_TYPE', pf_env('WP_ENVIRONMENT_TYPE', 'staging'));
define('WP_DEFAULT_THEME', 'petfriend');
define('WP_DEBUG', false);
define('WP_DEBUG_DISPLAY', false);
define('DISALLOW_FILE_EDIT', true);
define('DISALLOW_FILE_MODS', true);
define('CONCATENATE_SCRIPTS', false);
define('WP_MEMORY_LIMIT', '256M');
define('WP_MAX_MEMORY_LIMIT', '512M');
define('FORCE_SSL_ADMIN', true);
define('WP_POST_REVISIONS', 3);
$_SERVER['HTTPS'] = 'on';
if (!defined('ABSPATH')) define('ABSPATH', __DIR__.'/');
require_once ABSPATH.'wp-settings.php';
