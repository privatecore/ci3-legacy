<?php

/**
 * MY_date_helper tests. Timezone is pinned to UTC by tests/bootstrap.php, so
 * the date-derived assertions are deterministic.
 *
 * NOTE: Example unit tests, not a complete test suite.
 */
class DateHelperTest extends PHPUnit\Framework\TestCase
{
	public function testNiceDateEmptyAndInvalid(): void
	{
		$this->assertSame('Unknown', nice_date(''));
		// garbage string collapses to epoch 0 -> 'Invalid Date'
		$this->assertSame('Invalid Date', nice_date('garbage!!'));
	}

	public function testNiceDateSixDigitYearMonth(): void
	{
		// leading "20" => YYYYMM branch -> 2012-02
		$this->assertSame('2012-02', nice_date('201202', 'Y-m'));
	}

	public function testNiceDateEightDigitYmd(): void
	{
		$this->assertSame('2012-02-29', nice_date('20120229', 'Y-m-d'));
	}

	public function testNiceDateMonthDashDayDashYear(): void
	{
		$this->assertSame('2012-02-29', nice_date('02-29-2012', 'Y-m-d'));
	}

	public function testHumanToMysql(): void
	{
		$this->assertSame('0000-00-00 00:00:00', human_to_mysql(''));
		$this->assertSame('2012-02-29 10:00:00', human_to_mysql('2012-02-29 10:00:00'));
	}

	public function testMysqlToHuman(): void
	{
		$this->assertSame('Unknown', mysql_to_human(''));
		$this->assertSame('2012-02-29', mysql_to_human('2012-02-29 10:00:00', 'Y-m-d'));
	}

	public function testUnixToMysql(): void
	{
		// empty branch: 0 is treated as "no date"
		$this->assertSame('0000-00-00 00:00:00', unix_to_mysql(0));
		$this->assertSame('2012-02-29 10:00:00', unix_to_mysql(1330509600));
	}

	public function testZeroDate(): void
	{
		$this->assertTrue(zero_date(''));
		$this->assertTrue(zero_date('0000-00-00 00:00:00'));
		$this->assertFalse(zero_date('2012-02-29'));
	}
}
