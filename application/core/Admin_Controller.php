<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin_Controller class
 *
 * Base Admin class which should be used for all administration panel pages.
 * Every request here is checked if user is logged in.
 *
 * @property acl $acl
 */
class Admin_Controller extends MY_Controller {

	/**
	 * User defaults: limit, sort and dir. Used to save parameters for the
	 * current user (session).
	 *
	 * @var array
	 */
	protected $user_defaults = ['limit', 'sort', 'dir'];

	/**
	 * Permission key used to gate access to the current controller. When NULL
	 * the key is generated from the directory+class ('admin_user'), set to ''
	 * explicitly to opt out of the permission check.
	 *
	 * @var string|null
	 */
	protected $acl_key = NULL;

	// --------------------------------------------------------------------

	/**
	 * Constructor
	 */
	public function __construct()
	{
		parent::__construct();

		// load all necessary libraries
		$this->load->library('session');
		$this->load->library('acl');
		$this->load->library('theme');

		// user must be logged in
		if ($this->acl->logged_in() === FALSE)
		{
			if ($this->uri->uri_string() !== 'admin/auth/login')
			{
				$current_url = current_url();
				if ($current_url !== base_url())
				{
					// store requested URL to session - will load once logged in
					$this->session->set_userdata(['redirect' => $current_url]);
				}

				redirect('admin/auth/login');
			}
		}

		// load the admin configuration file
		$this->config->load('admin');

		// load the admin language file
		$this->lang->load('admin');

		// prepare admin theme
		$this->theme->set_theme($this->config->item('admin_theme'));
		$this->theme->set_template($this->config->item('admin_template'));

		// per-controller ACL permission gate, only for logged in users;
		// runs after set_theme() so the themed error_403 page can render
		if ($this->acl->logged_in() && $this->acl_key !== '')
		{
			if ($this->acl->is_allowed($this->acl_key) === FALSE)
			{
				log_message('error', 'ACL: user #'.$this->acl->get_user('id').' denied key "'.$this->acl_key
					.'" on '.$this->uri->uri_string());

				$this->show_error(HTTP_FORBIDDEN);
				exit(EXIT_ERROR);
			}
		}

		// load core callback triggers
		$this->load_callback_triggers('@admin_controller');

		// enable the profiler?
		$this->output->enable_profiler($this->config->item('profiler'));
	}

	// --------------------------------------------------------------------

	/**
	 * Show list of all entries from the db. This method can also use filters
	 * to select only certain entries. By default, filters passed with POST
	 * data and then generates GET parameters.
	 *
	 * @return void
	 */
	protected function process_method_index()
	{
		// get user defined page defaults
		$this->get_user_defaults();

		// get parameters
		$this->request_defaults = $this->get_defaults();

		// set user defined page defaults
		$this->set_user_defaults();

		// get db and url filters from the get request
		$this->request_filters = $this->get_db_filters();
		$this->url_filters = $this->get_url_filters();

		// save the current url to session for returning
		$this->session->set_userdata('referrer', $this->this_url.'?'.http_build_query_rfc3986(
			array_merge($this->request_defaults, $this->url_filters)
		));

		// set filters on form submition
		$this->form_filters();

		// get the data
		$request_filters = array_merge($this->request_filters, $this->custom_filters);
		$data['total'] = $this->default_model->set_filters($request_filters)->total_entries();
		if ($data['total'] > 0)
		{
			$data['results'] = $this->default_model
				->set_orders($this->request_defaults['sort'], $this->request_defaults['dir'])
				->set_limits($this->request_defaults['limit'], $this->request_defaults['offset'])
				->set_filters($request_filters)
				->get_all();
		}

		// remove offset key to build proper pagination and filters urls, in other
		// case it will fail with additional offset parameter and invalid filters
		$diff_offset = array_diff_key($this->request_defaults, array_flip(['offset']));

		// build pagination; the admin config section wins over the globally
		// auto-loaded config/pagination.php (offset-based links, AdminLTE markup)
		$this->pagination->initialize(array_merge(
			(array) $this->config->item('pagination'),
			[
				'base_url'    => $this->this_url.'?'.http_build_query_rfc3986(array_merge($diff_offset, $this->url_filters)),
				'total_rows'  => $data['total'],
				'per_page'    => $this->request_defaults['limit'],
				'page_sorts'  => $this->page_sorts,
				// the limit dropdown and the get_defaults() whitelist share one source
				'page_limits' => $this->page_limits,
			]
		));

		// setup page header data
		if ( ! $this->theme->get_variable('description'))
		{
			$this->theme->set_description(lang('admin_description_entry_list'));
		}

		// prepare page content data before output
		$this->page_content = $this->trigger('before_output', array_merge($this->page_content, [
			'this_url'    => $this->this_url,
			'filters_url' => $this->this_url.'?'.http_build_query_rfc3986($diff_offset),
			'results'     => $data['results'] ?? NULL,
			'total'       => $data['total'] ?? 0,
			'total_from'  => $this->request_defaults['offset'] + 1,
			'total_to'    => $this->request_defaults['offset'] + $this->request_defaults['limit'],
			'filters'     => $this->request_filters,
			'pagination'  => $this->pagination->create_links(),
			'limit'       => $this->pagination->create_limits(),
			'order'       => $this->pagination->create_orders(),
		]));

		$this->theme->render($this->page_view, $this->page_content);
	}

	// --------------------------------------------------------------------

	/**
	 * Add/Create new entry to the db. By default show form with empty fields,
	 * on submit, if validation passes - display message and redirect.
	 *
	 * @return void
	 */
	protected function process_method_add()
	{
		if ($this->input->method() == 'post')
		{
			$input_data = $this->trigger('before_validate', $this->input->post());
			$this->validation_rules = $this->get_validation_rules($input_data);
			$this->form_validation->set_rules($this->validation_rules);

			// Form_validation::run() returns FALSE when zero rules were set,
			// so controllers without a validation_rules file must pass through
			if (empty($this->validation_rules) OR $this->form_validation->run() === TRUE)
			{
				$input_data = $this->trigger('before_create', $input_data);
				if ($input_data['id'] = $this->default_model->create($input_data))
				{
					$this->trigger('after_create', $input_data);
					$this->session->set_flashdata('success', lang('admin_message_entry_add_success'));
				}
				else
				{
					$this->session->set_flashdata('error', lang('admin_error_entry_add_failed'));
				}

				// return to list and display message
				redirect($this->redirect_url);
			}
		}

		// setup page header data
		if ( ! $this->theme->get_variable('description'))
		{
			$this->theme->set_description(lang('admin_description_entry_add'));
		}

		// prepare page content data before output
		$this->page_content = $this->trigger('before_output', array_merge($this->page_content, [
			'cancel_url' => $this->redirect_url,
			'item'       => NULL,
		]));

		$this->theme->render($this->page_view, $this->page_content);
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
	protected function process_method_edit($id)
	{
		if (is_null($id) OR ! is_numeric($id))
		{
			redirect($this->redirect_url);
		}

		$item = $this->default_model->set_filters($id)->get();
		if (empty($item))
		{
			$this->session->set_flashdata('error', lang('admin_error_entry_not_exists'));
			redirect($this->redirect_url);
		}

		if ($this->input->method() == 'post')
		{
			$input_data = array_merge($this->input->post(), ['_current' => $item]);

			// the row identity comes from the URL, never from client input, so
			// validation closures and the update target reference the same row
			$input_data['id'] = (int) $id;

			$input_data = $this->trigger('before_validate', $input_data);
			$this->validation_rules = $this->get_validation_rules($input_data);
			$this->form_validation->set_rules($this->validation_rules);

			// Form_validation::run() returns FALSE when zero rules were set,
			// so controllers without a validation_rules file must pass through
			if (empty($this->validation_rules) OR $this->form_validation->run() === TRUE)
			{
				$input_data = $this->trigger('before_update', $input_data);
				if ($this->default_model->update((int) $id, $input_data))
				{
					$this->trigger('after_update', $input_data);
					$this->session->set_flashdata('success', lang('admin_message_entry_edit_success'));
				}
				else
				{
					$this->session->set_flashdata('error', lang('admin_error_entry_edit_failed'));
				}

				// redirect to current page and display message
				redirect($this->uri->uri_string());
			}
		}

		// setup page header data
		if ( ! $this->theme->get_variable('description'))
		{
			$this->theme->set_description(sprintf(lang('admin_description_entry_edit'), $id));
		}

		// prepare page content data before output
		$this->page_content = $this->trigger('before_output', array_merge($this->page_content, [
			'cancel_url' => $this->redirect_url,
			'item'       => $item,
		]));

		$this->theme->render($this->page_view, $this->page_content);
	}

	// --------------------------------------------------------------------

	/**
	 * Delete an existing entry from the db. By default show nothing and allow
	 * only post requests. Only one parameter to get entry is id.
	 *
	 * @return void
	 */
	protected function process_method_delete()
	{
		if ($this->input->method() == 'post')
		{
			$id = (int) $this->input->post('id');

			$item = $this->default_model->set_filters($id)->get();
			if (empty($item))
			{
				$this->session->set_flashdata('error', lang('admin_error_entry_not_exists'));
				redirect($this->redirect_url);
			}

			$item = $this->trigger('before_delete', $item);
			if ($this->default_model->delete($id))
			{
				$this->trigger('after_delete', $item);
				$this->session->set_flashdata('success', lang('admin_message_entry_delete_success'));
			}
			else
			{
				$this->session->set_flashdata('error', lang('admin_error_entry_delete_failed'));
			}
		}

		// return to list and display message
		redirect($this->redirect_url);
	}

	// --------------------------------------------------------------------

	/**
	 * Clone/Duplicate entry to the db. By default show nothing and allow only
	 * post requests. Only one parameter to get entry is id.
	 *
	 * @return void
	 */
	protected function process_method_clone()
	{
		if ($this->input->method() == 'post')
		{
			$id = (int) $this->input->post('id');

			$item = $this->default_model->set_filters($id)->get();
			if (empty($item))
			{
				$this->session->set_flashdata('error', lang('admin_error_entry_not_exists'));
				redirect($this->redirect_url);
			}

			unset($item['id']);

			$item = $this->trigger('before_create', $item);
			if ($item['id'] = $this->default_model->create($item))
			{
				$this->trigger('after_create', $item);
				$this->session->set_flashdata('success', lang('admin_message_entry_clone_success'));
			}
			else
			{
				$this->session->set_flashdata('error', lang('admin_error_entry_clone_failed'));
			}
		}

		// return to list and display message
		redirect($this->redirect_url);
	}

	// --------------------------------------------------------------------

	/**
	 * get_user_defaults
	 *
	 * @return void
	 */
	protected function get_user_defaults()
	{
		// directory + class + method prefix used to store parameters
		$prefix = ($this->router->directory ? (rtrim(strtolower($this->router->directory), '/\\').'.') : '')
			.strtolower($this->router->class).'.'.strtolower($this->router->method).'.';

		foreach (array_values($this->user_defaults) as $key)
		{
			if (property_exists($this, 'default_'.$key))
			{
				if ($value = $this->session->userdata($prefix.$key))
				{
					$this->{'default_'.$key} = $value;
				}
			}
		}
	}

	// --------------------------------------------------------------------

	/**
	 * set_user_defaults
	 *
	 * @return void
	 */
	protected function set_user_defaults()
	{
		// directory + class + method prefix used to store parameters
		$prefix = ($this->router->directory ? (rtrim(strtolower($this->router->directory), '/\\').'.') : '')
			.strtolower($this->router->class).'.'.strtolower($this->router->method).'.';

		foreach (array_keys($this->request_defaults) as $key)
		{
			if (in_array($key, $this->user_defaults))
			{
				$this->session->set_userdata($prefix.$key, $this->request_defaults[$key]);
			}
		}
	}

	// --------------------------------------------------------------------

	/**
	 * get_redirect
	 *
	 * @param  string $url
	 * @return string
	 */
	protected function get_redirect($url)
	{
		return ($this->session->userdata('referrer'))
			? $this->session->userdata('referrer')
			: $url;
	}

	// --------------------------------------------------------------------

	/**
	 * form_filters
	 *
	 * @return void
	 */
	protected function form_filters()
	{
		// are filters being submitted?
		if ($this->input->method() == 'post')
		{
			if ($this->input->post('clear'))
			{
				// reset button clicked
				redirect($this->this_url);
			}

			if ($this->default_filters)
			{
				$filtered_post = array_filter($this->input->post(), function($key) {
					return in_array($key, $this->default_filters);
				}, ARRAY_FILTER_USE_KEY);

				// flatten nested arrays with bracket notation
				$filters = $this->flatten_filters($filtered_post);

				// by default, do not allow to pass null values, empty strings or
				// arrays as post data values to filter entries
				$filters = array_filter($filters, function($value) {
					return !is_null($value) && $value !== '' && $value !== [];
				});

				// redirect using new url filters
				redirect($this->this_url.'?'.http_build_query_rfc3986(
					array_merge($this->request_defaults, $filters)
				));
			}
		}
	}

	// --------------------------------------------------------------------

	/**
	 * Prefixing method names with an underscore will also prevent them from being called.
	 * This is a legacy feature that is left for backwards-compatibility.
	 */

	// --------------------------------------------------------------------

	/**
	 * _callback_do_upload
	 *
	 * @param  string $null
	 * @param  string $key
	 * @param  string $postfix
	 * @return bool
	 */
	public function _callback_do_upload($null, $key, $postfix = '_upload')
	{
		$files = $this->input->files($key);

		// pass validation if input with specified key is not set or upload error
		// is not UPLOAD_ERR_OK (Value: 0; There is no error, the file uploaded with success)
		if ( ! $files OR ! in_array(UPLOAD_ERR_OK, (array) $files['error']))
		{
			return TRUE;
		}

		// load the upload helper
		$this->load->helper('upload');

		$upload_data = do_upload($key, [
			'upload_path'      => $this->config->item('upload_path'),
			'max_size'         => $this->config->item('upload_max_size'),
			'allowed_types'    => $this->config->item('upload_allowed_types'),
			'encrypt_name'     => TRUE,
			'file_ext_tolower' => TRUE,
		]);

		if ( ! is_array($upload_data))
		{
			$this->form_validation->set_message('_callback_do_upload', $upload_data);
			return FALSE;
		}

		// update upload input file name -> remove '_upload' postfix if set
		// only usable for multiple items upload
		if (substr($key, -strlen($postfix)) === $postfix)
		{
			$key = substr($key, 0, -strlen($postfix));
		}
		$this->upload_data[$key] = prepare_upload($upload_data);

		return TRUE;
	}

}
