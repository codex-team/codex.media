<?php
/**
 * PHPUnit bootstrap for codex.media tests.
 *
 * Boots the Kohana application in CLI mode so that application classes
 * (models, DAO, security helpers) can be exercised by the test suites.
 *
 * The same bootstrap is used by all suites (unit / integration / e2e).
 * Suites that need external services (MySQL, Redis, HTTP) guard themselves
 * with environment variables and skip when those services are unavailable.
 */

define('EXT', '.php');

// www/ directory (tests/ lives inside www/)
define('DOCROOT', dirname(__DIR__) . DIRECTORY_SEPARATOR);

define('APPPATH', DOCROOT . 'application' . DIRECTORY_SEPARATOR);
define('MODPATH', DOCROOT . 'modules' . DIRECTORY_SEPARATOR);
define('SYSPATH', DOCROOT . 'system' . DIRECTORY_SEPARATOR);
define('VENDORPATH', DOCROOT . 'vendor' . DIRECTORY_SEPARATOR);
define('PUBLICPATH', DOCROOT . 'public' . DIRECTORY_SEPARATOR);

if (!is_file(VENDORPATH . 'autoload' . EXT)) {
    fwrite(STDERR, "Composer dependencies are not installed. Run `composer install` in www/ first.\n");
    exit(1);
}

require VENDORPATH . 'autoload' . EXT;

// Load .env when present (local development only)
if (is_file(DOCROOT . '.env')) {
    $dotenv = new Dotenv\Dotenv(DOCROOT);
    $dotenv->load();
}

if (!defined('KOHANA_START_TIME')) {
    define('KOHANA_START_TIME', microtime(true));
}

if (!defined('KOHANA_START_MEMORY')) {
    define('KOHANA_START_MEMORY', memory_get_usage());
}

// Kohana 3.3 is a legacy codebase: its own error handler converts every
// deprecation notice into an ErrorException, which explodes on PHP 8.4+
// (implicit nullable params, E_STRICT, curl_close, ...). Silence deprecations
// during bootstrap so the app can start on modern PHP runtimes.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED & ~E_NOTICE);

// Some application code (e.g. Purifier\Security) requires module files via
// paths relative to the web root, like index.php does.
chdir(DOCROOT);

// Boot the application (defines SYSPATH-guarded classes, registers autoloader,
// loads config, modules and routes).
require APPPATH . 'bootstrap' . EXT;

// Run tests in development mode so production-only guards stay inactive.
Kohana::$environment = Kohana::DEVELOPMENT;

// Hand exception/error handling back to PHPUnit. The application bootstrap
// installs Kohana's own handlers (errors => true); we pop them so that test
// failures and unexpected exceptions are reported by PHPUnit, not by Kohana.
restore_exception_handler();
restore_error_handler();

/**
 * Override the default database connection with test credentials when the
 * TEST_DB_* environment variables are provided. This keeps production config
 * untouched while letting integration tests run against an isolated database.
 */
/**
 * Swap the memcache-backed cache groups for the file driver when the memcache
 * PHP extension is not available (e.g. local CLI test runs). The DAO layer
 * instantiates Cache_Memcacheimp eagerly, so this must happen before tests.
 */
if (!extension_loaded('memcache')) {
    $cache = Kohana::$config->load('cache');
    foreach (['memcache', 'memcacheimp'] as $group) {
        if ($cache->offsetExists($group)) {
            $cache[$group]['driver'] = 'file';
            $cache[$group]['cache_dir'] = APPPATH . 'cache';
        }
    }

    // The DAO layer calls Cache_Memcacheimp::delete_tag() via clearcache().
    // The real Cache_Memcacheimp requires the memcache extension, so register
    // a no-op shim under that name for tests (before Kohana's autoloader can
    // load the real class from modules/cache).
    class Cache_Memcacheimp
    {
        public function delete($key)
        {
            return true;
        }

        public function delete_tag($tag)
        {
            return true;
        }
    }

    // Cache::instance('memcacheimp') builds 'Cache_Memcacheimp' from the
    // group driver config; point the group at the shim so the autoloader
    // never loads the real (memcache-extension-dependent) class.
    $cache = Kohana::$config->load('cache');
    if ($cache->offsetExists('memcacheimp')) {
        $cache['memcacheimp']['driver'] = 'memcacheimp';
    }
    Cache::$instances['memcacheimp'] = new Cache_Memcacheimp();
}

$testDbHost = getenv('TEST_DB_HOST');
if ($testDbHost !== false && $testDbHost !== '') {
    $testDbPort = getenv('TEST_DB_PORT');
    // MySQLi accepts "hostname:port" in the hostname option
    $hostname = $testDbPort ? $testDbHost . ':' . $testDbPort : $testDbHost;

    $database = Kohana::$config->load('database');
    $database['default']['connection']['hostname'] = $hostname;
    $database['default']['connection']['database'] = getenv('TEST_DB_NAME') ?: 'codexmedia_test';
    $database['default']['connection']['username'] = getenv('TEST_DB_USER') ?: 'root';
    $database['default']['connection']['password'] = getenv('TEST_DB_PASSWORD') ?: '';
}