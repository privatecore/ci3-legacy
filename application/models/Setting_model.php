<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Setting_model class
 */
class Setting_model extends MY_Model {

	/**
	 * Per-request memo of get_settings() rows. Static because the loader may
	 * hand out separate model instances; invalidated by update().
	 *
	 * @var array|null
	 */
	protected static $settings_cache = NULL;

	// --------------------------------------------------------------------

	/**
	 * Constructor
	 */
	public function __construct()
	{
		parent::__construct();

		// do not allow 'soft-delete' method here
		$this->soft_delete = FALSE;
	}

	// --------------------------------------------------------------------

	/**
	 * Decode a stored setting value. Values are stored with PHP serialize(),
	 * so this is a plain unserialize(); objects are never expected, hence
	 * `allowed_classes => FALSE` eliminates the object-injection surface.
	 * Anything that does not decode is returned as-is.
	 *
	 * @param  mixed $value
	 * @return mixed
	 */
	public static function decode_value($value)
	{
		if ( ! is_string($value) OR $value === '')
		{
			return $value;
		}

		$decoded = @unserialize($value, ['allowed_classes' => FALSE]);
		if ($decoded !== FALSE)
		{
			return $decoded;
		}

		return $value;
	}

	// --------------------------------------------------------------------

	/**
	 * Get sorted entries from the db with limit/offset and specified filters.
	 * If limit eq. zero - get all entries w/o limit.
	 *
	 * @return array|null
	 */
	public function get_all(...$attrs)
	{
		$query = $this->db->get($this->default_table);
		if ($query && $query->num_rows())
		{
			return $query->result_array();
		}

		return NULL;
	}

	// --------------------------------------------------------------------

	/**
	 * Get all setting rows ordered by sort_order. The query runs once per
	 * request: rows are memoized on the class (always an array, never NULL)
	 * and the memo is invalidated by update().
	 *
	 * @return array
	 */
	public function get_settings()
	{
		if (static::$settings_cache === NULL)
		{
			static::$settings_cache = (array) $this->set_orders('sort_order', 'asc')->get_all();
		}

		return static::$settings_cache;
	}

	// --------------------------------------------------------------------

	/**
	 * Get single entry from the db with specified filters. If no filters
	 * was set - return empty result.
	 *
	 * @return array|null
	 */
	public function get(...$attrs)
	{
		$query = $this->db->get($this->default_table, 1);
		if ($query && $query->num_rows())
		{
			return $query->row_array();
		}

		return NULL;
	}

	// --------------------------------------------------------------------

	/**
	 * Update all existing entries in the db. Return TRUE, if the data was
	 * processed and at least one targeted setting row exists, FALSE in case
	 * of errors or empty data provided. Re-saving unchanged values still
	 * counts as success.
	 *
	 * @param  int|array $primary_value
	 * @param  array     $data
	 * @return bool
	 */
	public function update($primary_value, $data)
	{
		$result = FALSE;

		if ($data)
		{
			foreach ($data as $key => $value)
			{
				$this->db
					->set('value', is_array($value) ? serialize($value) : $value)
					->set($this->updated_key, unix_to_mysql(time()))
					->where('name', $key)
					->update($this->default_table);

				// success is keyed on the query having run against an existing
				// row, not on the changed-row count: an unchanged value
				// re-saved in the same second reports zero changes but must
				// succeed; a missing setting name must still not report success
				if ($this->db->where('name', $key)->count_all_results($this->default_table))
				{
					$result = TRUE;
				}
			}

			// post-save renders must see the fresh values
			static::$settings_cache = NULL;
		}

		return $result;
	}

	// --------------------------------------------------------------------

	/**
	 * Disabled methods - prevent query calls and other processing for the
	 * specified methods. Only parent methods from CI_Model should be set
	 * in here.
	 */

	// --------------------------------------------------------------------

	public function create($data) { return FALSE; }
	public function delete($primary_value) { return FALSE; }

}
