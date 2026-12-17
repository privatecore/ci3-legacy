<?php defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('is_multi_array'))
{
	/**
	 * Is Multi-dimensional Array
	 *
	 * Finds strictly or not whether a variable is a multi-dimensional array.
	 * Returns true if value is a multi-dimensional array, false otherwise.
	 *
	 * @param  mixed $value
	 * @param  bool  $strict
	 * @return bool
	 */
	function is_multi_array(mixed $value, bool $strict = TRUE)
	{
		if ( ! is_array($value))
		{
			return FALSE;
		}

		$array = array_filter($value, 'is_array');
		if (count($array) > 0)
		{
			return $strict ? count($array) == count($value) : TRUE;
		}

		return FALSE;
	}
}

// --------------------------------------------------------------------

if ( ! function_exists('array_key_first'))
{
	/**
	 * Array Key First
	 *
	 * Get the first key of the given array without affecting the internal array
	 * pointer. Fallback implementation for PHP < 7.3.0.
	 *
	 * @param  array $array
	 * @return mixed
	 */
	function array_key_first(array $array)
	{
		if ($array)
		{
			foreach ($array as $key => $unused)
			{
				return $key;
			}
		}

		return NULL;
	}
}

// --------------------------------------------------------------------

if ( ! function_exists('array_key_last'))
{
	/**
	 * Array Key Last
	 *
	 * Get the last key of the given array without affecting the internal array
	 * pointer. Fallback implementation for PHP < 7.3.0.
	 *
	 * @param  array $array
	 * @return mixed
	 */
	function array_key_last(array $array)
	{
		if ($array)
		{
			return key(array_slice($array, -1, 1, TRUE));
		}

		return NULL;
	}
}

// --------------------------------------------------------------------

if ( ! function_exists('array_is_list'))
{
	/**
	 * Determines if the given array is a list. An array is considered a list
	 * if its keys consist of consecutive numbers from 0 to count($array)-1.
	 * Returns true if array is a list, false otherwise.
	 *
	 * @param  array $array
	 * @return bool
	 */
	function array_is_list(array $array)
	{
		$i = 0;
		foreach ($array as $key => $value)
		{
			if ($key !== $i++) return FALSE;
		}

		return TRUE;
	}
}
