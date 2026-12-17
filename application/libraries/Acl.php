<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * ACL class
 *
 * This class enables you to apply permissions to controllers, controller and
 * models, as well as more fine tuned permissions at code level.
 */
class Acl {

	/**
	 * CI Singleton
	 *
	 * @var object
	 */
	protected $CI;

	/**
	 * Session field with current user data
	 *
	 * @var string
	 */
	protected $acl_key = 'logged_in';

	/**
	 * Current user data
	 *
	 * @var object
	 */
	protected $acl_user = NULL;

	/**
	 * Current user access
	 *
	 * @var array
	 */
	protected $acl_access = [];

	/**
	 * Current user permissions
	 *
	 * @var array
	 */
	protected $acl_permissions = [];

	// --------------------------------------------------------------------

	/**
	 * Constructor
	 */
	public function __construct()
	{
		$this->CI =& get_instance();

		// load the session library
		$this->CI->load->library('session');

		if ($this->logged_in())
		{
			$this->acl_user = $this->get_user();
			$this->acl_access = $this->get_access();
			$this->acl_permissions = $this->get_permissions();
		}

		log_message('debug', 'ACL Class Initialized');
	}

	// --------------------------------------------------------------------

	/**
	 * login
	 *
	 * @param  array $data
	 * @return void
	 */
	public function login($data = [])
	{
		if ($data)
		{
			// regenerate the session (for security purpose: to avoid session fixation)
			$this->CI->session->sess_regenerate(FALSE);
			$this->CI->session->set_userdata($this->acl_key, $data);
		}
	}

	// --------------------------------------------------------------------

	/**
	 * logout
	 *
	 * @return void
	 */
	public function logout()
	{
		$this->CI->session->unset_userdata($this->acl_key);
		$this->CI->session->sess_destroy();
	}

	// --------------------------------------------------------------------

	/**
	 * Check whenever user is logged in
	 *
	 * @return bool
	 */
	public function logged_in()
	{
		return $this->CI->session->has_userdata($this->acl_key);
	}

	// --------------------------------------------------------------------

	/**
	 * Return the data of user from the session
	 *
	 * @param  string $key
	 * @return object
	 */
	public function get_user($key = NULL)
	{
		$user = $this->CI->session->userdata($this->acl_key);

		if (isset($key))
		{
			return isset($user[$key]) ? $user[$key] : NULL;
		}

		return $user;
	}

	// --------------------------------------------------------------------

	/**
	 * Get Access
	 *
	 * Get all user access and merges them to build a full
	 * list of access a specific user.
	 *
	 * @return array
	 */
	public function get_access()
	{
		// load the acl model
		$this->CI->load->model('acl_model');

		return $this->CI->acl_model->get_user_access($this->acl_user['id']);;
	}

	// --------------------------------------------------------------------

	/**
	 * Get Permissions
	 *
	 * Get all user permissions and merges them to build a full
	 * list of permissions a specific user.
	 *
	 * @return array
	 */
	public function get_permissions()
	{
		// load the acl model
		$this->CI->load->model('acl_model');

		return $this->CI->acl_model->get_user_permissions($this->acl_user['id']);
	}

	// --------------------------------------------------------------------

	/**
	 * Has Access
	 *
	 * Checks to see if a user should be granted an access or not
	 *
	 * @param  string $controller
	 * @param  array  $access
	 * @return bool
	 */
	public function has_access($controller, $access = [])
	{
		if ( ! $controller)
		{
			return FALSE;
		}

		$access OR $access = $this->acl_access;

		return is_array($controller)
			? array_intersect_key(array_flip($controller), $access)
			: array_key_exists($controller, $access);
	}

	// --------------------------------------------------------------------

	/**
	 * Has Permission
	 *
	 * Checks to see if a user should be granted a permission or not
	 *
	 * @param  string $key
	 * @param  array  $permissions
	 * @return bool
	 */
	public function has_permission($key, $permissions = [])
	{
		if ( ! $key)
		{
			return FALSE;
		}

		$permissions OR $permissions = $this->acl_permissions;

		return is_array($key)
			? array_intersect_key(array_flip($key), $permissions)
			: array_key_exists($key, $permissions);
	}

	// --------------------------------------------------------------------

	/**
	 * Is Granted
	 *
	 * Checks to see if an access should be granted
	 *
	 * @param  string $controller
	 * @param  array  $access
	 * @return bool
	 */
	public function is_granted($controller, $access = [])
	{
		if ( ! $controller)
		{
			return FALSE;
		}

		$access OR $access = $this->acl_access;

		return $this->has_access($controller, $access);
	}

	// --------------------------------------------------------------------

	/**
	 * Is Forbidden
	 *
	 * Checks to see if an access should be forbidden
	 *
	 * @param  string $controller
	 * @param  array  $access
	 * @return bool
	 */
	public function is_forbidden($controller, $access = [])
	{
		if ( ! $controller)
		{
			return FALSE;
		}

		$access OR $access = $this->acl_access;

		return ! $this->has_access($controller, $access);
	}

	// --------------------------------------------------------------------

	/**
	 * Is Allowed
	 *
	 * Checks to see if a permission should be allowed
	 *
	 * @param  string $key
	 * @param  array  $permissions
	 * @return bool
	 */
	public function is_allowed($key, $permissions = [])
	{
		if ( ! $key)
		{
			return FALSE;
		}

		$permissions OR $permissions = $this->acl_permissions;

		return $this->has_permission($key, $permissions);
	}

	// --------------------------------------------------------------------

	/**
	 * Is Denied
	 *
	 * Checks to see if a permission should be denied
	 *
	 * @param  string $key
	 * @param  array  $permissions
	 * @return bool
	 */
	public function is_denied($key, $permissions = [])
	{
		if ( ! $key)
		{
			return FALSE;
		}

		$permissions OR $permissions = $this->acl_permissions;

		return ! $this->has_permission($key, $permissions);
	}

}
