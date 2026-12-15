<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * _validate_login
 *
 * @return bool
 */
$_validate_login = function()
{
	// do nothing if username and/or password is not set
	if (empty($this->validation_input['username']) OR empty($this->validation_input['password']))
	{
		return TRUE;
	}

	// restrict login attempts count and if user pass though this limit -
	// show error message and do not let him login
	if ($this->user_model->login_attempts($this->input->ip_address()) === FALSE)
	{
		$this->form_validation->set_message('_validate_login',
			sprintf(lang('user_error_max_login_attempts'), $this->config->item('login_max_time'))
		);
		return FALSE;
	}

	if ( ! ($user = $this->user_model->login($this->validation_input['username'], $this->validation_input['password'])))
	{
		$this->form_validation->set_message('_validate_login', lang('user_error_login_failed'));
		return FALSE;
	}

	$this->acl->login($user);

	return TRUE;
};

// --------------------------------------------------------------------

$validation_rules = [
	['field' => 'username', 'label' => 'lang:admin_input_email', 'rules' => 'required|trim|max_length[128]'],
	['field' => 'password', 'label' => 'lang:admin_input_password', 'rules' => 'required|trim|max_length[128]'],
	['field' => 'login', 'rules' => [['_validate_login', $_validate_login]]],
];
