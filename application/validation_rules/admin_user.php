<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * _validate_email
 *
 * @param  string $value
 * @return bool
 */
$_validate_email = function($value)
{
	// 'required' case is checked with other rule
	if (empty($value))
	{
		return TRUE;
	}

	$this->load->model('user_model', 'callback_default_model');
	$entry_exists = $this->callback_default_model
		->set_filters(['id <>' => $this->validation_input['id'] ?? 0, 'email' => $value])
		->entry_exists();

	if ($entry_exists)
	{
		$this->form_validation->set_message('_validate_email', lang('admin_error_email_exists'));
		return FALSE;
	}

	return TRUE;
};

// --------------------------------------------------------------------

$validation_rules = [
	['field' => 'email', 'label' => 'lang:admin_input_email', 'rules' => ['trim','valid_email',['_validate_email', $_validate_email]]],
	['field' => 'first_name', 'label' => 'lang:admin_input_first_name', 'rules' => 'required|trim|min_length[2]|max_length[32]'],
	['field' => 'last_name', 'label' => 'lang:admin_input_last_name', 'rules' => 'required|trim|min_length[2]|max_length[32]'],
	['field' => 'password_repeat', 'label' => 'lang:admin_input_password_repeat', 'rules' => 'required|trim|matches[password]'],
	['field' => 'password', 'label' => 'lang:admin_input_password', 'rules' => 'required|trim|min_length[5]'],
	['field' => 'status', 'label' => 'lang:admin_input_status', 'rules' => 'required'],
];

if (isset($this->validation_input['id']) && $this->validation_input['id'])
{
	// do not require password & password_repeat when edit existing entry, but
	// if one is set -> validate submited data
	$validation_rules = array_merge($validation_rules, [
		['field' => 'password', 'label' => 'lang:admin_input_password', 'rules' => 'trim|min_length[5]'],
		['field' => 'password_repeat', 'label' => 'lang:admin_label_password_repeat', 'rules' => 'trim|matches[password]'],
	]);
}
