<?php

/**
 * System PHP >= 8.2 compatibility verification for the patched CI 3.1.13 core.
 * The underlying fixes remove 8.1-era deprecations too, so code paths stay
 * 8.1-safe, but the supported floor is 8.2
 * (https://www.php.net/supported-versions.php).
 *
 * Three layers:
 *  - a real framework boot in a child process (tests/smoke/system_boot.php),
 *    asserting zero E_DEPRECATED diagnostics from system/;
 *  - offline behavioral checks of the patched units themselves (dynamic property
 *    writes, Exceptions level map, Pagination NULL fallback, Session INI guard);
 *  - source-marker guards that survive a future stock system/ refresh (the fixes
 *    are not auto-discoverable otherwise).
 *
 * Example compatibility tests built on the same offline approach as the rest of
 * the suite; the full runtime matrix still needs the docker smoke checklist.
 */

// Offline stubs: Common.php is deliberately never loaded in the test process,
// so these globals stay ours (function_exists-guarded for safety).
if ( ! function_exists('get_instance'))
{
	function &get_instance()
	{
		global $test_super_object;
		return $test_super_object;
	}
}

if ( ! function_exists('log_message'))
{
	function log_message($level, $message) {}
}

if ( ! function_exists('config_item'))
{
	function config_item($item)
	{
		return '';
	}
}

if ( ! function_exists('is_php'))
{
	function is_php($version)
	{
		return version_compare(PHP_VERSION, $version, '>=');
	}
}

// Loader initializes a VIEWPATH-keyed property at class-load time
defined('VIEWPATH') OR define('VIEWPATH', APPPATH.'views/');

class SystemCompatTest extends PHPUnit\Framework\TestCase
{
	// --------------------------------------------------------------------

	private function captureDeprecations(callable $fn)
	{
		$collected = [];
		$previous = set_error_handler(
			function ($no, $str, $file = '', $line = 0) use (&$collected) {
				if (in_array($no, [E_DEPRECATED, E_USER_DEPRECATED], TRUE))
				{
					$collected[] = $str.' @ '.$file.':'.$line;
				}
				return TRUE;
			}
		);

		try { $result = $fn(); }
		finally { restore_error_handler(); }

		return [$result, $collected];
	}

	private function requireCore(string $rel, string $class): void
	{
		if ( ! class_exists($class, FALSE))
		{
			require_once FCPATH.'system/'.$rel;
		}

		$this->assertTrue(class_exists($class, FALSE));
	}

	// --------------------------------------------------------------------
	// Layer 1: real boot

	public function testFrameworkBootsWithZeroSystemDeprecations(): void
	{
		$cmd = escapeshellarg(PHP_BINARY).' '.escapeshellarg(FCPATH.'tests/smoke/system_boot.php').' 2>&1';
		$exit = 0;
		$out = [];
		exec($cmd, $out, $exit);

		$this->assertSame(0, $exit, "boot smoke reported system/ deprecations:\n".implode("\n", $out));
		$this->assertStringContainsString('SYSTEM_BOOT_OK', implode("\n", $out));
	}

	// --------------------------------------------------------------------
	// Layer 2: behavior of each patched unit

	public function testCoreClassesAllowDynamicPropertyWrites(): void
	{
		$targets = [
			'core/URI.php' => 'CI_URI',
			'core/Router.php' => 'CI_Router',
			'core/Loader.php' => 'CI_Loader',
			'core/Controller.php' => 'CI_Controller',
			'libraries/Driver.php' => 'CI_Driver_Library',
		];

		foreach ($targets as $file => $class)
		{
			$this->requireCore($file, $class);

			$object = (new ReflectionClass($class))->newInstanceWithoutConstructor();
			[ , $diagnostics] = $this->captureDeprecations(static function () use ($object) {
				$object->smoke_test_property = 'value';
			});

			$this->assertSame([], $diagnostics, $class.' still raises dynamic property deprecations');
			$this->assertTrue(property_exists($object, 'smoke_test_property'));
		}
	}

	public function testAbstractDbDriverCarriesDynamicPropertyAttribute(): void
	{
		// string check instead of ReflectionClass::getAttributes() (PHP >= 8.0 only)
		// so this runs on the same PHP range as the rest of the offline suite
		$src = (string) file_get_contents(FCPATH.'system/database/DB_driver.php');
		$this->assertMatchesRegularExpression('/#\[\\\\AllowDynamicProperties\]\s*abstract class CI_DB_driver/', $src);
	}

	public function testExceptionsMapsRuntimeNoticeWithoutEStrictConstant(): void
	{
		[, $diagnostics] = $this->captureDeprecations(function () {
			$this->requireCore('core/Exceptions.php', 'CI_Exceptions');

			// property default resolution is where the deprecated E_STRICT
			// constant used to emit on PHP >= 8.4
			$levels = (new ReflectionProperty('CI_Exceptions', 'levels'))->getDefaultValue();
			$this->assertSame('Runtime Notice', $levels[2048]);
			$this->assertFalse(in_array('2048 => Runtime Notice', $levels, TRUE));
		});

		$this->assertSame([], $diagnostics, 'loading CI_Exceptions raised: '.implode('; ', $diagnostics));
	}

	public function testPaginationFallsBackWithoutPhpNullWarning(): void
	{
		$this->requireCore('libraries/Pagination.php', 'CI_Pagination');

		global $test_super_object;
		$test_super_object = new stdClass();
		$test_super_object->input = new class {
			public function get($key = NULL, $xss_clean = NULL) { return NULL; } // first page: no ?offset
		};
		$test_super_object->uri = new class {
			public function uri_string() { return ''; }
			public function segment_array() { return []; }
		};
		$test_super_object->config = new class {
			public function item($item, $index = '') { return ''; }
			public function site_url($uri = '') { return 'http://localhost/'.$uri; }
		};
		$test_super_object->load = new class {
			public function language($x) { return $this; }
		};
		$test_super_object->lang = new class {
			public function line($key) { return $key; }
		};

		[$html, $diagnostics] = $this->captureDeprecations(static function () {
			$pagination = new CI_Pagination([
				'base_url' => 'http://localhost/',
				'total_rows' => 20,
				'per_page' => 10,
				'page_query_string' => TRUE,
				'query_string_segment' => 'offset',
			]);
			return $pagination->create_links();
		});

		$this->assertSame([], $diagnostics, 'NULL query-string page raised: '.implode('; ', $diagnostics));
		$this->assertIsString($html);
		$this->assertNotFalse(strpos($html, 'offset=1'), 'links expected for the second page');
	}

	public function testSessionConfigureRunsWithoutIniDeprecations(): void
	{
		$this->requireCore('libraries/Session/Session.php', 'CI_Session');

		$session = (new ReflectionClass('CI_Session'))->newInstanceWithoutConstructor();

		[, $diagnostics] = $this->captureDeprecations(static function () use ($session) {
			$configure = new ReflectionMethod($session, '_configure');
			$configure->setAccessible(TRUE);
			$configure->invoke($session, []);
		});

		$this->assertSame([], $diagnostics, 'CI_Session::_configure raised: '.implode('; ', $diagnostics));

		$regexp = new ReflectionProperty($session, '_sid_regexp');
		$regexp->setAccessible(TRUE);
		$this->assertNotSame('', $regexp->getValue($session), '_configure_sid_length() must have run');
	}

	// --------------------------------------------------------------------
	// Layer 3: upgrade guards (stock refreshes silently undo core patches)

	/**
	 * @return array<string, array{0: string, 1: string}> path => required marker
	 */
	public static function patchMarkerProvider(): array
	{
		return [
			'pagination cast' => ['system/libraries/Pagination.php', 'ctype_digit((string) $this->cur_page)'],
			'uri ruri cast' => ['system/core/URI.php', "(string) load_class('Router'"],
			'uri attribute' => ['system/core/URI.php', '#[\\AllowDynamicProperties]'],
			'router attribute' => ['system/core/Router.php', '#[\\AllowDynamicProperties]'],
			'loader attribute' => ['system/core/Loader.php', '#[\\AllowDynamicProperties]'],
			'controller attribute' => ['system/core/Controller.php', '#[\\AllowDynamicProperties]'],
			'driver attribute' => ['system/libraries/Driver.php', '#[\\AllowDynamicProperties]'],
			'db driver attribute' => ['system/database/DB_driver.php', '#[\\AllowDynamicProperties]'],
			'exceptions literal' => ['system/core/Exceptions.php', "2048\t\t\t=>"],
			'session ini guard' => ['system/libraries/Session/Session.php', 'PHP_VERSION_ID < 80400'],
			'index strict removal' => ['index.php', 'error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED'],
			'captcha int bounds' => ['system/helpers/captcha_helper.php', '(int) ($img_height / 2)'],
			'email recipients cast' => ['system/libraries/Email.php', 'mail((string) $this->_recipients'],
			'session ini defaults' => ['docker/php/custom.ini', 'session.use_only_cookies = 1'],
		];
	}

	/**
	 * @dataProvider patchMarkerProvider
	 */
	public function testPatchMarkerSurvivesRefresh(string $path, string $marker): void
	{
		$file = FCPATH.$path;
		$this->assertFileExists($file);
		$this->assertStringContainsString($marker, (string) file_get_contents($file),
			$path.' lost the PHP >= 8.2 fix: '.$marker);
	}

	public function testIndexPhpNoLongerReferencesDeprecatedStrict(): void
	{
		$src = (string) file_get_contents(FCPATH.'index.php');
		$this->assertStringNotContainsString('~E_STRICT', $src);
	}
}
