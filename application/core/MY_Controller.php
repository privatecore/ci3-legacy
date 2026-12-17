<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * MY_Controller class
 *
 * Base parent class which should used for all pages. All user's data (session),
 * views and content generated here.
 */
class MY_Controller extends CI_Controller {

	/**
	 * Application settings stored in the db
	 *
	 * @var object
	 */
	public $settings;

	/**
	 * Default controller model
	 *
	 * @var object
	 */
	public $default_model;

	/**
	 * Hooks mechanism to extend the base system w/o hacking
	 *
	 * @var object
	 */
	public $hooks;

	/**
	 * Request defaults: sort, dir, limit and offset
	 *
	 * @var array
	 */
	public $request_defaults = ['limit', 'offset', 'sort', 'dir'];

	/**
	 * Request filters separator for array values
	 *
	 * @var string
	 */
	public $request_separator = ',';

	/**
	 * Request related filters
	 *
	 * @var array
	 */
	public $request_filters = [];
	public $custom_filters = [];

	/**
	 * URL related filters
	 *
	 * @var array
	 */
	public $url_filters = [];

	/**
	 * The data is used during upload callback function and contains all
	 * information about uploaded files.
	 *
	 * @var array
	 */
	public $upload_data = [];

	/**
	 * The folder name is used to generate media absolute and relative
	 * paths. Should be set for all controllers with upload callbacks,
	 * otherwise files will be saved to the wrong path.
	 *
	 * @var string
	 */
	public $upload_folder = '';

	// --------------------------------------------------------------------

	/**
	 * Base url for the current controller
	 *
	 * @var string
	 */
	protected $this_url = '';

	/**
	 * The url is used in session (if available) to return to the previous
	 * filter/sorted/paginated list.
	 *
	 * @var string
	 */
	protected $redirect_url = '';

	/**
	 *  Primary sort parameter
	 *
	 * @var string
	 */
	protected $primary_sort = 'id';

	/**
	 *  Primary dir parameter
	 *
	 * @var string
	 */
	protected $primary_dir = 'asc';

	/**
	 * Default sort parameter
	 *
	 * @var string
	 */
	protected $default_sort;

	/**
	 * Default dir parameter
	 *
	 * @var string
	 */
	protected $default_dir;

	/**
	 * Default limit parameter
	 *
	 * @var int
	 */
	protected $default_limit;

	/**
	 * Default offset parameter
	 *
	 * @var int
	 */
	protected $default_offset;

	/**
	 * Default and extra filters parameters
	 *
	 * @var array
	 */
	protected $default_filters = ['q', 'status', 'deleted', 'before', 'after'];
	protected $extra_filters = [];

	/**
	 * Validation input data array
	 *
	 * @var array
	 */
	protected $validation_input = [];

	/**
	 * Validation set for add/edit/delete actions
	 *
	 * @var string
	 */
	protected $validation_set = '';

	/**
	 * Validation rules for add/edit/delete actions
	 *
	 * @var array
	 */
	protected $validation_rules = [];

	/**
	 * Page related order sortings
	 *
	 * @var array
	 */
	protected $page_sorts = ['id', 'status', 'name', 'date_added', 'date_updated'];

	/**
	 * Page related order directions
	 *
	 * @var array
	 */
	protected $page_dirs = ['asc', 'desc'];

	/**
	 * Page related per-page limits accepted from the request (mirrors the
	 * MY_Pagination default). Overridable per controller like $page_sorts;
	 * keep the config 'default_limit' within this list (or override it).
	 *
	 * @var array
	 */
	protected $page_limits = [10, 20, 30, 40, 50];

	/**
	 * Page view file
	 *
	 * @var string
	 */
	protected $page_view = '';

	/**
	 * Page related content
	 *
	 * @var array
	 */
	protected $page_content = [];

	/**
	 * The various callbacks available to the controller. Each are simple lists
	 * of method names (methods will be run on $this).
	 *
	 * @var array
	 */
	protected $before_create = [];
	protected $after_create = [];
	protected $before_update = [];
	protected $after_update = [];
	protected $before_delete = [];
	protected $after_delete = [];
	protected $before_validate = [];
	protected $before_output = [];

	protected $callback_parameters = [];

	// --------------------------------------------------------------------

	/**
	 * Constructor
	 */
	public function __construct()
	{
		parent::__construct();

		// get hooks
		$this->hooks =& load_class('Hooks', 'core');

		// get settings (per-request memo, always an array)
		$this->settings = new stdClass();
		$settings = $this->setting_model->get_settings();
		foreach ($settings as $setting)
		{
			$this->settings->{$setting['name']} = Setting_model::decode_value($setting['value']);
		}

		// set default timezone
		$timezone = $this->config->item('time_reference');
		if (function_exists('date_default_timezone_set') && $timezone !== 'local')
		{
			date_default_timezone_set($timezone);
		}

		// set left + right error delimiters
		$this->form_validation->set_error_delimiters(
			$this->config->item('error_delimeter_left'), $this->config->item('error_delimeter_right')
		);

		// set constants
		$this->default_limit = $this->config->item('default_limit');
		$this->default_offset = 0;
		$this->default_sort = 'date_added';
		$this->default_dir = 'desc';

		// load triggers
		$this->load_callback_triggers();

		// force disable profiler
		$this->output->enable_profiler(FALSE);
	}

	// --------------------------------------------------------------------

	/**
	 * get_db_filters
	 *
	 * Return db filters used to filter entries
	 *
	 * @return array
	 */
	protected function get_db_filters()
	{
		$filters = [];
		if (empty($this->default_filters))
		{
			return $filters;
		}

		$this->default_filters = (array) $this->default_filters;
		if ($this->extra_filters && is_array($this->extra_filters))
		{
			$this->default_filters = array_merge($this->default_filters, $this->extra_filters);
		}

		foreach ($this->default_filters as $key)
		{
			if (($value = $this->input->get($key)) === NULL)
			{
				continue;
			}

			$value = $this->_prepare_filter_value($key, $value);
			$filters[$key] = $value;
		}

		return $filters;
	}

	// --------------------------------------------------------------------

	/**
	 * get_url_filters
	 *
	 * Return url filters to build correct url with parameters
	 *
	 * @return array
	 */
	protected function get_url_filters()
	{
		$filters = [];
		if (empty($this->request_filters))
		{
			return $filters;
		}

		$this->request_filters = (array) $this->request_filters;

		// flatten nested arrays with bracket notation
		$filters = $this->flatten_filters($this->request_filters);

		// by default, do not allow to pass null values, empty strings or
		// arrays as post data values to filter entries
		$filters = array_filter($filters, function($value) {
			return !is_null($value) && $value !== '' && $value !== [];
		});

		return $filters;
	}

	// --------------------------------------------------------------------

	/**
	 * flatten_filters
	 *
	 * Recursively flatten nested arrays with bracket notation
	 *
	 * @param  array  $array
	 * @param  string $prefix
	 * @return array
	 */
	protected function flatten_filters($array, $prefix = '')
	{
		$result = [];

		foreach ($array as $key => $value)
		{
			// build the full key with bracket notation
			$full_key = ($prefix === '') ? $key : $prefix.'['.$key.']';

			if (is_array($value))
			{
				if (array_is_list($value))
				{
					$result[$full_key] = implode($this->request_separator, $value);
					continue;
				}

				$result = array_merge($result, $this->flatten_filters($value, $full_key));
			}
			else
			{
				$result[$full_key] = $value;
			}
		}

		return $result;
	}

	// --------------------------------------------------------------------

	/**
	 * get_defaults
	 *
	 * @return array
	 */
	protected function get_defaults()
	{
		// one table-driven pipeline for all four keys: GET value -> scalar
		// check -> cast -> whitelist/range check -> fallback to the default
		$definitions = [
			'sort'   => ['cast' => 'strval',     'allowed' => $this->page_sorts,  'default' => $this->default_sort],
			'dir'    => ['cast' => 'strtolower', 'allowed' => $this->page_dirs,   'default' => $this->default_dir],
			'limit'  => ['cast' => 'intval',     'allowed' => $this->page_limits, 'default' => $this->default_limit],
			'offset' => ['cast' => 'intval',     'allowed' => NULL, 'min' => 0,   'default' => $this->default_offset],
		];

		$defaults = [];
		foreach ($definitions as $key => $def)
		{
			$value = $this->input->get($key, TRUE);
			$value = is_scalar($value) ? $def['cast']((string) $value) : NULL;
			if ($value === NULL OR $value === ''
				OR ($def['allowed'] !== NULL && ! in_array($value, $def['allowed'], TRUE))
				OR (isset($def['min']) && $value < $def['min']))
			{
				$value = $def['default'];
			}

			$defaults[$key] = $value;
		}

		return $defaults;
	}

	// --------------------------------------------------------------------

	/**
	 * get_validation_rules
	 *
	 * Get predefined validation rules based on the current directory+class in
	 * the filename, or use a specified one. By default, the $_POST data array
	 * is used.
	 *
	 * @param  array $input_data
	 * @return array
	 */
	protected function get_validation_rules($input_data = [])
	{
		$this->validation_set OR $this->validation_set = $this->_gen_filename_by_class();
		if (file_exists(APPPATH.'validation_rules/'.$this->validation_set.'.php'))
		{
			// populate input data with $_POST array to access within include
			if (empty($input_data))
			{
				$input_data = $this->input->post();
			}

			// expose the input data to the included rules file via the
			// controller property, so the rule closures can detect edit mode
			// and validate against the submitted values
			$this->validation_input = (array) $input_data;

			include(APPPATH.'validation_rules/'.$this->validation_set.'.php');
		}

		return $validation_rules ?? [];
	}

	// --------------------------------------------------------------------

	/**
	 * load_callback_triggers
	 *
	 * Load the controller's callback triggers based on the current directory+class
	 * in the file name, or use a specified one. By default, pass the filename
	 * or generate a new one.
	 *
	 * @param  string $filename
	 * @return void
	 */
	protected function load_callback_triggers($filename = '')
	{
		$filename OR $filename = $this->_gen_filename_by_class();
		if (file_exists(APPPATH.'triggers/'.$filename.'.php'))
		{
			include(APPPATH.'triggers/'.$filename.'.php');
		}
	}

	// --------------------------------------------------------------------

	/**
	 * Trigger an event and call its observers. Pass through the event name
	 * (which looks for an instance variable $this->event_name), an array of
	 * parameters to pass through and an optional 'last in iteration'
	 * boolean.
	 *
	 * @param  string $event
	 * @param  array  $data
	 * @param  bool   $last
	 * @return array
	 */
	protected function trigger($event, $data = [], $last = TRUE)
	{
		if ( ! isset($this->$event) OR ! is_array($this->$event))
		{
			return $data;
		}

		foreach ($this->$event as $method)
		{
			if (strpos($method, '(') !== FALSE)
			{
				preg_match('/([a-zA-Z0-9\_\-]+)(\(([a-zA-Z0-9\_\-\., ]+)\))?/', $method, $matches);
				$method = $matches[1];
				$this->callback_parameters = (isset($matches[3]) && $matches[3] !== '')
					? explode(',', $matches[3])
					: [];
			}

			if (method_exists($this, $method) && is_callable(array($this, $method)))
			{
				$callback = [$this, $method];
			}
			elseif (function_exists($method))
			{
				$callback = $method;
			}
			else
			{
				continue;
			}

			$data = call_user_func_array($callback, [$data, $last]);
			unset($callback);
		}

		return $data;
	}

	// --------------------------------------------------------------------

	/**
	 * Show Error Page
	 *
	 * @param  int  $status_code
	 * @return void
	 */
	protected function show_error($status_code)
	{
		// load the errors language file
		$this->lang->load('errors');

		// setting response header
		set_status_header($status_code);

		$this->theme->set_title(lang("errors_title_{$status_code}"));

		// prepare page content data before output
		$content = $this->trigger('before_output', [
			'heading'     => lang("errors_title_{$status_code}"),
			'message'     => lang("errors_message_{$status_code}"),
			'status_code' => $status_code,
			'show_error'  => TRUE,
		]);

		$this->theme->render("errors/error_{$status_code}", $content);
	}

	// --------------------------------------------------------------------

	/**
	 * Prefixing method names with an underscore will also prevent them from being called.
	 * This is a legacy feature that is left for backwards-compatibility.
	 */

	// --------------------------------------------------------------------

	/**
	 * _prepare_filter_value
	 *
	 * Prepare $_GET value which should be passed to request filters
	 *
	 * @param string       $key
	 * @param array|string $value
	 */
	protected function _prepare_filter_value($key, $value)
	{
		if (is_array($value))
		{
			foreach($value as $k => $v)
			{
				$value[$k] = $this->_prepare_filter_value($k, $v);
			}
		}
		else
		{
			$value = trim($value);

			$value = (strpos($value, $this->request_separator) !== FALSE)
				? array_unique(explode($this->request_separator, $value))
				: $value;
		}

		return $value;
	}

	// --------------------------------------------------------------------

	/**
	 * Private methods - typically, some kind of helpers, used inside other
	 * public/protected methods in the class.
	 */

	// --------------------------------------------------------------------

	/**
	 * _gen_filename_by_class
	 *
	 * Generate filename based on the current controller/class path
	 *
	 * @return string
	 */
	private function _gen_filename_by_class()
	{
		$current_directory = $this->router->directory ? rtrim(strtolower($this->router->directory), '/\\') : '';
		$current_directory = preg_replace('/[\W\s\/]+/', '_', $current_directory);
		$current_class = strtolower($this->router->class);

		return implode('_', [$current_directory, $current_class]);
	}

}
