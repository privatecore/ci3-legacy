<?php defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('_trigger_before_update'))
{
	/**
	 * _trigger_before_update
	 *
	 * @param  array $data
	 * @return array
	 */
	function _trigger_before_update($data)
	{
		// do not update password when updating user related data, cuz
		// password is not required for edit
		if (isset($data['password']) && empty($data['password']))
		{
			unset($data['password'], $data['password_repeat']);
		}

		return $data;
	}
}

// --------------------------------------------------------------------

if ( ! function_exists('_trigger_after_update'))
{
	/**
	 * _trigger_after_update
	 *
	 * @param  array $data
	 * @return void
	 */
	function _trigger_after_update($data)
	{
		$CI =& get_instance();

		// only a password change invalidates the current session, harmless
		// profile edits (name etc.) must not force a re-login
		if ( ! empty($data['password']) && $data['id'] == $CI->acl->get_user('id'))
		{
			// logout current user if he changes his own password
			$CI->acl->logout();
		}
	}
}
