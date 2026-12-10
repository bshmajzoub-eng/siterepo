<?php
/**
 * One-time installer for a fresh clone. Command line only.
 *
 *   php bin/install.php                 interactive: asks for the admin username and password
 *   php bin/install.php --check         only reports what is missing, changes nothing
 *
 * What it does, in order, and each step is safe to repeat:
 *   1. admin_user_pass.php exists (copies the example and stops so you can fill in the database).
 *   2. The private directory (outside the web root) holds the administrator login.
 *   3. admin/config.php is seeded from admin/config.default.php (no client data).
 *   4. The signed settings store and the tables are created (site_store_initialize).
 * Then it tells you where to paste the Mntsher key (admin-setup.php) to connect the site to the panel.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
chdir($root);
$checkOnly = in_array('--check', $argv, true);
$problems = 0;

function say(string $line): void
{
    fwrite(STDOUT, $line.PHP_EOL);
}

function ask(string $label, bool $hidden = false): string
{
    fwrite(STDOUT, $label.': ');
    if ($hidden && DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec')) {
        shell_exec('stty -echo');
        $value = trim((string) fgets(STDIN));
        shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);

        return $value;
    }

    return trim((string) fgets(STDIN));
}

say('== Site installer ==');

// 1. Database credentials
if (! is_file($root.'/admin_user_pass.php')) {
    $problems++;
    if ($checkOnly) {
        say('[missing] admin_user_pass.php (copy admin_user_pass.example.php and fill in the database)');
    } else {
        copy($root.'/admin_user_pass.example.php', $root.'/admin_user_pass.php');
        say('[created] admin_user_pass.php from the example. Fill in this site\'s database, then run this command again.');
        exit(1);
    }
} else {
    say('[ok] admin_user_pass.php');
}

require_once $root.'/site-settings-setup.php';
require_once $root.'/admin-auth.php';

// 2. Administrator login, kept outside the web root
$credentials = admin_auth_credentials();
if ($credentials !== null) {
    say('[ok] administrator login');
} else {
    $problems++;
    if ($checkOnly) {
        say('[missing] administrator login');
    } else {
        $user = getenv('KHA_ADMIN_USER') ?: ask('Admin username');
        $pass = getenv('KHA_ADMIN_PASS') ?: ask('Admin password (min 12 characters)', true);
        if ($user === '' || strlen($pass) < 12) {
            say('[error] username is required and the password needs at least 12 characters.');
            exit(1);
        }
        $path = admin_credentials_path();
        $directory = dirname($path);
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            say('[error] cannot create the private directory '.$directory);
            exit(1);
        }
        $json = json_encode([
            'username_hash' => password_hash($user, PASSWORD_DEFAULT),
            'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
        ], JSON_THROW_ON_ERROR);
        file_put_contents($path, $json, LOCK_EX);
        @chmod($path, 0600);
        say('[created] administrator login in '.$directory);
    }
}

// 3. Initial settings seed
if (! is_file($root.'/admin/config.php')) {
    $problems++;
    if ($checkOnly) {
        say('[missing] admin/config.php (seeded from admin/config.default.php)');
    } else {
        copy($root.'/admin/config.default.php', $root.'/admin/config.php');
        say('[created] admin/config.php from the neutral defaults');
    }
} else {
    say('[ok] admin/config.php');
}

// 4. Signed settings store and tables
if (site_store_initialized()) {
    say('[ok] signed settings store');
} elseif ($checkOnly) {
    $problems++;
    say('[missing] signed settings store');
} else {
    try {
        $result = site_store_initialize();
        say('[created] signed settings store ('.$result.')');
    } catch (Throwable $error) {
        say('[error] '.site_setup_error_message($error));
        exit(1);
    }
}

// 5. Mntsher link (written later by admin-setup.php; only reported here)
try {
    $panelKey = site_store_directory().DIRECTORY_SEPARATOR.'panel.json';
} catch (Throwable $error) {
    $panelKey = '';
}
say($panelKey !== '' && is_file($panelKey)
    ? '[ok] linked to Mntsher'
    : '[next] not linked to Mntsher yet: sign in to admin-setup.php and paste the key generated in the panel.');

say($checkOnly ? ($problems === 0 ? 'Ready.' : $problems.' item(s) need attention.') : 'Done.');
exit($checkOnly && $problems > 0 ? 1 : 0);
