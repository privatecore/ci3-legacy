<?php

/**
 * MY_path_helper tests (get_relpath / get_abspath). The helper is POSIX-only
 * by design; the trailing-separator branch depends on is_dir(), so the
 * "real directory" cases use a path that exists on disk (APPPATH.'core').
 *
 * NOTE: Example unit tests, not a complete test suite.
 */
class PathHelperTest extends PHPUnit\Framework\TestCase
{
	public function testGetRelpathReturnsTailPath(): void
	{
		$this->assertSame('/store/library.php', get_relpath('/website', '/website/store/library.php'));
	}

	public function testGetRelpathKeepsTrailingSeparatorForRealDir(): void
	{
		$dir = APPPATH.'core';
		$this->assertTrue(is_dir($dir), 'fixture directory must exist: '.$dir);
		$this->assertStringEndsWith('/', get_relpath(APPPATH, $dir));
	}

	public function testGetRelpathNoTrailingSeparatorForNonDir(): void
	{
		// a path that does not resolve to a real directory has no trailing separator
		$this->assertStringEndsNotWith('/', get_relpath('/website', '/website/store/library.php'));
	}

	public function testGetAbspathJoinsOntoBase(): void
	{
		$this->assertSame(
			'/var/www/website/store/library.php',
			get_abspath('/var/www/website', '/store/library.php')
		);
	}

	public function testGetAbspathKeepsTrailingSeparatorForRealDir(): void
	{
		// second argument that is a real directory gets a trailing separator
		$this->assertStringEndsWith('/', get_abspath('/base', APPPATH.'core'));
	}
}
