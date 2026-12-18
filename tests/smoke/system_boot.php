<?php
/**
 * System boot smoke (PHP >= 8.2 compatibility).
 *
 * Plain CLI script (also invoked by tests/unit/SystemCompatTest.php as a
 * subprocess, never part of the in-process suite): boots the full framework
 * through the real front controller under error_reporting(-1) and prints every
 * PHP diagnostic whose source file lives inside system/.
 *
 * The boot is EXPECTED to die at the autoloaded `database` library (no MySQL
 * in this harness); that is a runtime error, not a compatibility one. Only
 * E_DEPRECATED/E_USER_DEPRECATED diagnostics coming from system/ fail this
 * script (exit 1), because they indicate the PHP >= 8.2 patches regressed
 * (https://www.php.net/supported-versions.php).
 *
 * https://www.php.net/manual/en/migration81.deprecated.php
 * https://www.php.net/manual/en/migration82.deprecated.php
 * https://www.php.net/manual/en/migration84.deprecated.php
 *
 * Usage: php tests/smoke/system_boot.php
 */

$root = realpath(__DIR__.'/../..');
if ($root === FALSE)
{
	fwrite(STDERR, "cannot locate project root\n");
	exit(2);
}

// Boot as the CLI child process; index.php defaults ENVIRONMENT to "development"
// when $_SERVER['CI_ENV'] is absent, which sets error_reporting(-1)
$cmd = escapeshellarg(PHP_BINARY).' '.escapeshellarg($root.'/index.php').' 2>&1';
$output = (string) shell_exec('cd '.escapeshellarg($root).' && '.$cmd);

// CI3 show_php_error() in CLI prints blocks like:
//   Severity: 8192
//   Message: <text>
//   Filename: <path>
//   Line: <n>
$lines = preg_split('/\R/', $output);
$offenders = [];
for ($i = 0, $c = count($lines); $i < $c; $i++)
{
	if ( ! preg_match('/^\s*Severity:\s*('.E_DEPRECATED.'|'.E_USER_DEPRECATED.')\s*$/', $lines[$i], $m))
	{
		continue;
	}

	$message  = isset($lines[$i+1]) ? trim(preg_replace('/^Message:\s*/', '', $lines[$i+1])) : '';
	$filename = isset($lines[$i+2]) ? trim(preg_replace('/^Filename:\s*/', '', $lines[$i+2])) : '';

	// Only framework-level compatibility matters here
	if (strpos(str_replace('\\', '/', $filename), '/system/') !== FALSE)
	{
		$offenders[] = $message.' @ '.$filename.' '.$message;
	}
}

// Native PHP output (e.g. notices emitted before CI installs its handler)
if (preg_match_all('/Deprecated:.*system[\/\\\\][^\s]*/i', $output, $native))
{
	$offenders = array_merge($offenders, $native[0]);
}

if ($offenders !== [])
{
	echo "SYSTEM_BOOT_DEPRECATIONS\n";
	echo implode("\n", array_unique($offenders))."\n";
	exit(1);
}

echo "SYSTEM_BOOT_OK\n";
exit(0);
