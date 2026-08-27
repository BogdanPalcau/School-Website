<?php
declare(strict_types=1);

/**
 * Demo seed / check scripts must not run over HTTP.
 * Visiting them used to mutate the live database and install an owner session.
 *
 * Run: php tests/security_cli_scripts_check.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "This check must be run from the command line.\n";
    exit(1);
}

$failures = 0;

function expect_true(bool $cond, string $label): void
{
    global $failures;
    if ($cond) {
        echo "PASS  {$label}\n";
        return;
    }
    $failures++;
    echo "FAIL  {$label}\n";
}

$root = dirname(__DIR__);
$htaccess = file_get_contents($root . '/.htaccess') ?: '';
$scriptsDeny = file_get_contents($root . '/scripts/.htaccess') ?: '';
$testsDeny = file_get_contents($root . '/tests/.htaccess') ?: '';
$requireCli = file_get_contents($root . '/scripts/require_cli.php') ?: '';

expect_true(
    (bool) preg_match('/RewriteRule\s+\^scripts/i', $htaccess),
    'root .htaccess forbids HTTP access to scripts/'
);
expect_true(
    (bool) preg_match('/RewriteRule\s+\^tests/i', $htaccess),
    'root .htaccess forbids HTTP access to tests/'
);
expect_true(
    str_contains($scriptsDeny, 'Require all denied'),
    'scripts/.htaccess denies HTTP'
);
expect_true(
    str_contains($testsDeny, 'Require all denied'),
    'tests/.htaccess denies HTTP'
);
expect_true(
    str_contains($requireCli, 'PHP_SAPI !== \'cli\'')
        && str_contains($requireCli, 'http_response_code(403)'),
    'scripts/require_cli.php fail-closes non-CLI runs with HTTP 403'
);

$executableScripts = [
    'seed_penguin_demo.php',
    'seed_accounting_demo.php',
    'seed_assignment1_held_grade.php',
    'role_access_check.php',
    'grade_weight_check.php',
    'send_notification_emails.php',
];

foreach ($executableScripts as $name) {
    $src = file_get_contents($root . '/scripts/' . $name) ?: '';
    $cliPos = strpos($src, "require_once __DIR__ . '/require_cli.php'");
    $bootPos = strpos($src, 'bootstrap.php');
    expect_true(
        $cliPos !== false && $bootPos !== false && $cliPos < $bootPos,
        $name . ' requires CLI before bootstrap (no HTTP session hijack)'
    );
}

$seedPenguin = file_get_contents($root . '/scripts/seed_penguin_demo.php') ?: '';
expect_true(
    str_contains($seedPenguin, 'penguin_login_as($owner)'),
    'penguin seed still impersonates the owner after the CLI gate'
);

if ($failures > 0) {
    echo "\n{$failures} check(s) failed.\n";
    exit(1);
}

echo "\nAll CLI script HTTP-exposure checks passed.\n";
exit(0);
