<?php

/**
 * Language key integrity: every literal lang('key') usage in the application
 * and the themes must have a definition in
 * application/language/english/*_lang.php
 *
 * Example unit test (a pattern demonstration), not a complete test suite.
 */
class LanguageKeysTest extends PHPUnit\Framework\TestCase
{
	private function definedKeys(): array
	{
		$keys = [];
		foreach (glob(APPPATH.'language/english/*_lang.php') as $file)
		{
			$lang = [];
			include $file;
			$keys = array_merge($keys, array_keys($lang));
		}

		return $keys;
	}

	private function phpFiles(): array
	{
		$roots = [
			APPPATH,
			FCPATH.'themes'.DIRECTORY_SEPARATOR.'adminlte2'.DIRECTORY_SEPARATOR,
			FCPATH.'themes'.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR,
		];

		$files = [];
		foreach ($roots as $root)
		{
			if ( ! is_dir($root))
			{
				continue;
			}

			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
			);

			foreach ($iterator as $file)
			{
				$path = $file->getPathname();
				// skip language definitions themselves and bundled vendor assets
				if ($file->isFile() && $file->getExtension() === 'php'
					&& strpos($path, 'language'.DIRECTORY_SEPARATOR) === false
					&& strpos($path, DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR) === false)
				{
					$files[] = $path;
				}
			}
		}

		return $files;
	}

	public function testLiteralLangKeysAreDefined(): void
	{
		$defined = $this->definedKeys();
		$this->assertNotEmpty($defined);

		$missing = [];
		foreach ($this->phpFiles() as $file)
		{
			$source = (string) file_get_contents($file);

			// only literal single/double quoted static keys; dynamic keys with
			// interpolation are out of scope for this static check
			preg_match_all("/lang\(\s*'([a-z][a-z0-9_]*)'\s*\)/", $source, $matches);

			foreach (array_unique($matches[1]) as $key)
			{
				if ( ! in_array($key, $defined, true))
				{
					$missing[] = basename($file).': '.$key;
				}
			}
		}

		$this->assertSame([], $missing, 'Undefined language keys: '.implode(', ', $missing));
	}

	public function testLangColonRuleLabelsAreDefined(): void
	{
		$defined = $this->definedKeys();
		$missing = [];

		foreach ($this->phpFiles() as $file)
		{
			$source = (string) file_get_contents($file);

			// form_validation 'lang:...' labels (validation_rules/*)
			preg_match_all("/['\"]lang:([a-z][a-z0-9_]*)['\"]/", $source, $matches);

			foreach (array_unique($matches[1]) as $key)
			{
				if ( ! in_array($key, $defined, true))
				{
					$missing[] = basename($file).': '.$key;
				}
			}
		}

		$this->assertSame([], $missing, 'Undefined lang: rule labels: '.implode(', ', $missing));
	}
}
