<?php

/**
 * MY_string_helper tests: phone_format() / phone_clean() / sprintf_assoc().
 *
 * NOTE: Example unit tests, not a complete test suite.
 */
class StringHelperTest extends PHPUnit\Framework\TestCase
{
	public function testPhoneFormatKeepsLastDigit(): void
	{
		// the last digit must survive every conversion format
		$this->assertSame('+79991234567', phone_format('89991234567', 'e164'));
		$this->assertSame('+79991234567', phone_format('79991234567', 'e164'));
		$this->assertSame('+7 999 123-45-67', phone_format('89991234567', 'international'));
		$this->assertSame('8 999 123-45-67', phone_format('79991234567', 'national'));
		$this->assertSame('8 999 123-45-67', phone_format('89991234567', 'national'));
		$this->assertSame('+7 999 123-45-67', phone_format('79991234567', 'mixed'));
		$this->assertSame('+7 999 123-45-67', phone_format('+7 (999) 123-45-67', 'mixed'));
		$this->assertSame('', phone_format('not-a-phone'));
	}

	public function testPhoneCleanStripsNonDigits(): void
	{
		// phone_clean() removes every non-digit, including the leading '+'
		$this->assertSame('79991234567', phone_clean('+7 (999) 123-45-67'));
		$this->assertSame('', phone_clean(''));
		$this->assertSame('', phone_clean('not-a-phone'));
		$this->assertSame('42', phone_clean('a4b2c'));
	}

	public function testSprintfAssocSubstitutesPlaceholders(): void
	{
		$this->assertSame('1=2; {c}=', sprintf_assoc('{a}={b}; {c}=', ['a' => 1, 'b' => 2, 'c' => null]));
		$this->assertSame('{c}=', sprintf_assoc('{c}=', ['c' => null]));
		$this->assertSame('plain', sprintf_assoc('plain', []));
	}
}
