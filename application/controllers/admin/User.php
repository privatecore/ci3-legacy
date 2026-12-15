<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * User class
 *
 * @property user_model $default_model
 */
class User extends Admin_Controller {

	/**
	 * Constructor
	 */
	public function __construct()
	{
		parent::__construct();

		// load all necessary language files
		$this->lang->load('user');

		// set default model
		$this->load->model('user_model', 'default_model');

		$this->this_url = base_url('admin/user/index');
		$this->redirect_url = $this->get_redirect($this->this_url);

		// setup page header data
		$this->theme->set_title(lang('admin_title_user'));

		// set triggers to process
		array_push($this->before_update, '_trigger_before_update');
		array_push($this->after_update, '_trigger_after_update');
	}

	// --------------------------------------------------------------------

	/**
	 * Show list of all entries from the db. This method can also use filters
	 * to select only certain entries. By default, filters passed with POST
	 * data and then generates GET parameters.
	 *
	 * @return void
	 */
	public function index()
	{
		// set page sortings
		$this->page_sorts = ['status', 'email', 'date_added', 'date_updated'];

		// set page sort and dir
		$this->default_sort = 'date_added';
		$this->default_dir = 'desc';

		// set page data to process
		$this->page_view = 'user/list';
		$this->page_content = [
			'this_url'   => $this->this_url,
			'add_url'    => base_url('admin/user/add'),
			'edit_url'   => base_url('admin/user/edit'),
			'delete_url' => base_url('admin/user/delete'),
		];

		$this->process_method_index();
	}

	// --------------------------------------------------------------------

	/**
	 * Add/Create new entry to the db. By default show form with empty fields,
	 * on submit, if validation passes - display message and redirect.
	 *
	 * @return void
	 */
	public function add()
	{
		// set page data to process
		$this->page_view = 'user/form';
		$this->page_content = [
			'cancel_url'        => $this->redirect_url,
			'password_required' => TRUE,
		];

		$this->process_method_add();
	}

	// --------------------------------------------------------------------

	/**
	 * Edit/Update an existing entry in the db. If no POST data was submitted,
	 * show form with current entry's data. On submit redirect to the same page
	 * and display message with result (success or failure).
	 *
	 * @param  int $id
	 * @return void
	 */
	public function edit($id = NULL)
	{
		// set page data to process
		$this->page_view = 'user/form';
		$this->page_content = [
			'cancel_url'        => $this->redirect_url,
			'password_required' => FALSE,
		];

		$this->process_method_edit($id);
	}

	// --------------------------------------------------------------------

	/**
	 * Delete an existing entry from the db. By default show nothing and allow
	 * only post requests. Only one parameter to get entry is id.
	 *
	 * @return void
	 */
	public function delete()
	{
		if ($this->acl->get_user('id') == $this->input->post('id'))
		{
			$this->session->set_flashdata('error', lang('admin_error_entry_delete_failed'));

			// return to list and display message
			redirect($this->redirect_url);
		}

		$this->process_method_delete();
	}

}
