<?php
// Local development: load variables from the .env file in the project root.
// Real environment variables (set by CI/CD) are never overwritten.
function load_env_file($path)
{
    if (!is_readable($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        // Skip comments and lines without "="
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        // Split "NAME=value" and remove optional quotes around the value
        list($name, $value) = explode('=', $line, 2);
        $name  = trim($name);
        $value = trim($value, " \t\"'");

        if (getenv($name) === false) {
            putenv($name . '=' . $value);
        }
    }
}

load_env_file(__DIR__ . '/../.env');

// Read an environment variable. If it is not set, use the default value.
// (An empty value like DB_PASS="" is allowed and is NOT replaced by the default.)
function env_or($name, $default)
{
    $value = getenv($name);
    return $value === false ? $default : $value;
}

// Database settings. CI/CD sets DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
// The defaults below are for local Laravel Herd.
define('DB_HOST', env_or('DB_HOST', '127.0.0.1'));
define('DB_PORT', env_or('DB_PORT', '3306'));
define('DB_NAME', env_or('DB_NAME', 'blood_donations'));
define('DB_USER', env_or('DB_USER', 'root'));
define('DB_PASS', env_or('DB_PASS', 'admin'));

define('SITE_NAME', 'Blood Care');

// Donor must wait this many days between donations
define('DONATION_GAP_DAYS', 90);

// Status numbers (same numbers as the database comments)
define('REQ_PENDING', 1);
define('REQ_ONGOING', 2);
define('REQ_ACCEPTED', 3);
define('REQ_COMPLETED', 4);
define('REQ_CANCELLED', 5);

define('TX_ACCEPTED', 1);
define('TX_CANCELLED', 2);
define('TX_COMPLETED', 3);

define('USER_ACTIVE', 1);
define('USER_UNAVAILABLE', 2);
define('USER_INACTIVE', 3);
