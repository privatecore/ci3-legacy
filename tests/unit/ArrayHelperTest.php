<?php

/**
 * MY_array_helper tests: is_multi_array().
 *
 * NOTE: Example unit tests, not a complete test suite.
 */
class ArrayHelperTest extends PHPUnit\Framework\TestCase
{
	public function testIsMultiArrayDetectsNestedArrays(): void
	{
		$this->assertTrue(is_multi_array([['a'], ['b']]));
		$this->assertFalse(is_multi_array(['a', 'b']));
		$this->assertFalse(is_multi_array('string'));
	}

	public function testIsMultiArrayNonStrictAllowsPartialNesting(): void
	{
		$this->assertFalse(is_multi_array([['a'], 'b']));
		$this->assertTrue(is_multi_array([['a'], 'b'], false));
	}
}
