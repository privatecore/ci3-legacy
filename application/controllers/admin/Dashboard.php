<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dashboard class
 */
class Dashboard extends Admin_Controller {

	/**
	 * Dashboard is the landing page after login, it is not gated by a
	 * dedicated permission key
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
	}

	// --------------------------------------------------------------------

	/**
	 * Default
	 */
	function index()
	{
		$this->theme
			->set_title(lang('admin_title_dashboard'))
			->set_description(lang('admin_description_dashboard'));

		$this->theme->render('dashboard');
	}

}
