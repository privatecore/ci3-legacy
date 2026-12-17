<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * File_Controller class
 *
 * Should be used as parent class for all FILE related classes.
 */
class File_Controller extends MY_Controller {

	/**
	 * Constructor
	 */
	public function __construct()
	{
		parent::__construct();
	}

	// --------------------------------------------------------------------

	/**
	 * is_allowed_file
	 *
	 * Check if the file download is allowed. Key protection is opt-in: w/o a
	 * configured (non-empty) 'download_key' files are publicly downloadable.
	 * With a key set, hash_hmac('sha256', $id, $download_key) is expected in
	 * the query (parameter name: 'download_key_name', default 'key'); requests
	 * w/o a key fall back to the session / ACL check.
	 *
	 * @param  int    $id
	 * @param  string $acl_key
	 * @return bool
	 */
	protected function is_allowed_file($id, $acl_key = NULL)
	{
		$download_key = $this->config->item('download_key');

		// key protection is opt-in: w/o download_key - files are publicly downloadable
		if (empty($download_key))
		{
			return TRUE;
		}

		$key = $this->input->get($this->config->item('download_key_name') ?: 'key');
		if ( ! is_null($key))
		{
			return hash_equals(hash_hmac('sha256', $id, $download_key), strval($key));
		}

		// no key in the request - fall back to the ACL check (original behavior)
		$this->load->library('session');
		$this->load->library('acl');

		return $acl_key ? $this->acl->is_allowed($acl_key) : $this->acl->logged_in();
	}

	// --------------------------------------------------------------------

	/**
	 * output_file
	 *
	 * Output file content with relevant HTTP headers to properly display in
	 * the browser.
	 *
	 * @param  string $file
	 * @param  string $file_name
	 * @return void
	 */
	protected function output_file($file, $file_name = NULL)
	{
		if ( ! is_file($file) OR ! is_readable($file) OR ($file_size = filesize($file)) === FALSE)
		{
			set_status_header(HTTP_NOT_FOUND);
			exit(EXIT_ERROR);
		}

		$file_type = get_mime_by_extension($file);
		$file_name OR $file_name = basename($file);
		$file_name = str_replace(['"', "\r", "\n"], '', $file_name);

		$this->output->set_header('Cache-Control: no-cache');
		$this->output->set_header('Content-Length: '.$file_size);
		$this->output->set_header('Content-Disposition: inline; filename="'.$file_name.'";');
		$this->output->set_content_type($file_type);

		// flush the prepared headers first and then stream the file content,
		// so large files are not loaded into memory at once
		$this->output->_display('');
		readfile($file);

		exit(EXIT_SUCCESS);
	}

}
