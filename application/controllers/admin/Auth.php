<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Auth class
 *
 * @property acl $acl
 * @property user_model $user_model
 */
class Auth extends Admin_Controller {

	/**
	 * All admin users access login/logout/profile with their own record,
	 * so this controller is not gated by a dedicated permission key
	 *
	 * @var string
	 */
	protected $acl_key = '';

	// --------------------------------------------------------------------

	/**
	 * Constructor
	 */
	public function __construct()
	{
		parent::__construct();

		// load all necessary language files
		$this->lang->load('user');

		// load all necessary models
		$this->load->model('user_model');
	}

	// --------------------------------------------------------------------

	/**
	 * Validate login credentials
	 */
	public function login()
	{
		if ($this->acl->logged_in())
		{
			redirect('admin/index');
		}

		$input_data = $this->trigger('before_validate', $this->input->post());
		$this->validation_rules = $this->get_validation_rules($input_data);
		$this->form_validation->set_rules($this->validation_rules);

		if ($this->form_validation->run() === TRUE)
		{
			if ($this->session->userdata('redirect'))
			{
				// redirect to desired page
				$redirect = $this->session->userdata('redirect');
				$this->session->unset_userdata('redirect');

				redirect($redirect);
			}

			redirect('admin/index');
		}

		// setup page header data
		$this->theme->set_title(lang('user_title_login'));

		// declare login template
		$this->theme->set_template('login');
		$this->theme->render('auth/login');
	}

	// --------------------------------------------------------------------

	/**
	 * Profile Editor
	 */
	public function profile()
	{
		// setup page header data
		$this->theme
			->set_title(lang('user_title_profile'))
			->set_description(lang('user_description_profile'));

		// set content data
		$content = [
			'cancel_url'        => base_url(),
			'password_required' => TRUE,
			'item'              => $this->acl->get_user(),
		];

		$this->theme->render('auth/profile', $content);
	}

	// --------------------------------------------------------------------

	/**
	 * Logout
	 */
	public function logout()
	{
		$this->acl->logout();
		redirect('admin/auth/login');
	}

}
