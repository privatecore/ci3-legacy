<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * User_model class
 */
class User_model extends MY_Model {

	/**
	 * Associative array with model related attributes
	 *
	 * @var array
	 */
	protected $attributes = [
		'id'            => ['type' => 'integer', 'protected' => TRUE],
		'email'         => ['type' => 'string', 'xss_clean' => TRUE],
		'password'      => ['type' => 'string', 'hidden' => TRUE],
		'salt'          => ['type' => 'string', 'hidden' => TRUE],
		'first_name'    => ['type' => 'string', 'xss_clean' => TRUE],
		'last_name'     => ['type' => 'string', 'xss_clean' => TRUE],
		'status'        => ['type' => 'integer'],
		'deleted'       => ['type' => 'integer'],
		'date_added'    => ['type' => 'datetime', 'format' => 'd.m.Y H:i', 'protected' => TRUE],
		'date_updated'  => ['type' => 'datetime', 'format' => 'd.m.Y H:i', 'protected' => TRUE],
		'time_updated'  => ['type' => 'generic', 'key' => 'date_updated', 'method' => 'strtotime', 'protected' => TRUE, 'sortable' => FALSE],
	];

	// --------------------------------------------------------------------

	/**
	 * Constructor
	 */
	public function __construct()
	{
		parent::__construct();

		array_push($this->before_create, '_trigger_create_password');
		array_push($this->before_update, '_trigger_update_password');
	}

	// --------------------------------------------------------------------

	/**
	 * Check for valid login credentials. Used pairs of: email + password,
	 * email + password.
	 *
	 * @param  string $email
	 * @param  string $password
	 * @return mixed
	 */
	public function login($email = NULL, $password = NULL)
	{
		if ($email && $password)
		{
			$this->trigger('before_get');

		$query = $this->db
			->select("{$this->default_table}.*")
			->where("{$this->default_table}.status", 1)
			->where("{$this->default_table}.deleted", 0)
			->where("{$this->default_table}.email", $email)
			->get($this->default_table, 1);

			if ($query && $query->num_rows())
			{
				$row = $query->row_array();

				if ($this->_verify_password($row, $password))
				{
					return $this->trigger('after_get', $row);
				}
			}
		}

		return NULL;
	}

	// --------------------------------------------------------------------

	/**
	 * Process login attempts for users. Return FALSE if user has too many
	 * login attempts, TRUE - otherwise.
	 *
	 * @param  string $ip
	 * @return bool
	 */
	public function login_attempts($ip)
	{
		// delete old entries for login attempts
		$last_attempt = date('Y-m-d H:i:s', strtotime("-{$this->config->item('login_max_time')} seconds"));
		$this->db->where('attempt <', $last_attempt)->delete('login_attempt');

		// add new entry for login attempt
		$this->db
			->set('ip', $ip)
			->set('attempt', unix_to_mysql(time()))
			->insert('login_attempt');

		// count attempts for the current user ip
		$total = $this->db->from('login_attempt')->where('ip', $ip)->count_all_results();
		if ($total > $this->config->item('login_max_attempts'))
		{
			return FALSE;
		}

		return TRUE;
	}

	// --------------------------------------------------------------------

	/**
	 * Common methods - typically, kind of helpers, which are used by triggers
	 * or other methods in the current class.
	 */

	// --------------------------------------------------------------------

	/**
	 * _hash_password
	 *
	 * Hash the plain-text password using the modern PHP password API.
	 *
	 * @param  string $password
	 * @return string
	 */
	protected function _hash_password($password)
	{
		return password_hash($password, PASSWORD_DEFAULT);
	}

	// --------------------------------------------------------------------

	/**
	 * _verify_password
	 *
	 * Verify the plain-text password against the stored hash. Supports the
	 * modern password_hash() format and the legacy `sha512(password.salt)`
	 * scheme, transparently upgrading legacy hashes on successful login.
	 *
	 * @param  array  $row
	 * @param  string $password
	 * @return bool
	 */
	protected function _verify_password($row, $password)
	{
		$hash = (string) $row['password'];

		// modern password_hash() based verification
		if (password_verify($password, $hash))
		{
			if (password_needs_rehash($hash, PASSWORD_DEFAULT))
			{
				$this->_store_password($row['id'], $password);
			}

			return TRUE;
		}

		// legacy sha512(password + salt) verification, timing-safe compare
		if ( ! empty($row['salt']) && hash_equals($hash, hash('sha512', $password.$row['salt'])))
		{
			// transparently migrate the legacy hash to the modern format
			$this->_store_password($row['id'], $password);

			return TRUE;
		}

		return FALSE;
	}

	// --------------------------------------------------------------------

	/**
	 * _store_password
	 *
	 * Store a freshly hashed password for the user, clearing the legacy salt.
	 *
	 * @param  int    $id
	 * @param  string $password
	 * @return void
	 */
	protected function _store_password($id, $password)
	{
		$this->db
			->set('password', $this->_hash_password($password))
			->set('salt', '')
			->where('id', (int) $id)
			->update($this->default_table);
	}

	// --------------------------------------------------------------------

	/**
	 * _trigger_create_password
	 *
	 * @param  array $data
	 * @return array
	 */
	protected function _trigger_create_password($data)
	{
		// secure password using the modern password hashing API
		$data['password'] = $this->_hash_password($data['password']);
		$data['salt'] = '';

		return $data;
	}

	// --------------------------------------------------------------------

	/**
	 * _trigger_update_password
	 *
	 * @param  array $data
	 * @return array
	 */
	protected function _trigger_update_password($data)
	{
		if (isset($data['password']) && $data['password'])
		{
			// secure password using the modern password hashing API
			$data['password'] = $this->_hash_password($data['password']);
			$data['salt'] = '';
		}

		return $data;
	}

}
