<?php

/**
 * MY_url_helper tests. base_domain() is intentionally not covered: it needs a
 * live CI runtime (get_instance()->config), so it is out of scope for the offline
 * suite. url_alias() relies on url_title()/convert_accented_characters() from the
 * stock helpers loaded by tests/bootstrap.php.
 *
 * NOTE: Example unit tests, not a complete test suite.
 */
class UrlHelperTest extends PHPUnit\Framework\TestCase
{
	public function testUrlPathSplitsPathSegments(): void
	{
		$this->assertSame(['admin', 'users', 'edit', '5'], url_path('/admin/users/edit/5'));
	}

	public function testUrlPathEmptyReturnsFalse(): void
	{
		$this->assertFalse(url_path(''));
	}

	public function testCleanUrlStripsQueryAndFragment(): void
	{
		$this->assertSame('https://example.com/page', clean_url('https://example.com/page?a=1#frag'));
	}

	public function testCleanUrlEmptyReturnsEmptyString(): void
	{
		$this->assertSame('', clean_url(''));
	}

	public function testUrlAliasAsciiSlug(): void
	{
		// ascii=TRUE: convert_accented_characters maps é->e, oe->... then url_title lowercases
		$this->assertSame('hello-woerld', url_alias('Héllo Wörld'));
		$this->assertSame('hello_world', url_alias('Hello World', '_'));
	}

	public function testUrlencodeRfc3986DecodesReservedEntities(): void
	{
		// contract: percent-encoded RFC3986 reserved characters become literals
		$this->assertSame("!*'", urlencode_rfc3986('%21%2A%27'));
		// passthrough: plain text with no %-entities is returned unchanged
		$this->assertSame('plain text', urlencode_rfc3986('plain text'));
	}

	public function testHttpBuildQueryRfc3986ReturnsRawReservedCharacters(): void
	{
		// contract per docblock: http_build_query encodes & = # into %26 %3D %23,
		// the helper brings the reserved characters back to their raw form
		$this->assertSame('f=a&b=c#d', http_build_query_rfc3986(['f' => 'a&b=c#d']));
		$this->assertSame('a=1&b=x,y', http_build_query_rfc3986(['a' => 1, 'b' => 'x,y']));
	}
}
