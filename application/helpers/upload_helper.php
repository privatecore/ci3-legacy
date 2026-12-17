<?php defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('do_upload'))
{
	/**
	 * do_upload
	 *
	 * @param  string $key
	 * @param  array  $config
	 * @return mixed
	 */
	function do_upload($key, $config = [])
	{
		$CI =& get_instance();

		// load the upload library
		$CI->load->library('upload');

		$CI->upload->initialize($config);

		$upload_data = [];
		$files = $CI->input->files($key);
		if (is_array($files['name']))
		{
			for ($i = 0; $i < count($files['name']); $i++)
			{
				// overwrite the default $_FILES array with a single file's data
				// to make the $_FILES array consumable by the upload library
				$_FILES['userfile']['name']     = $files['name'][$i];
				$_FILES['userfile']['type']     = $files['type'][$i];
				$_FILES['userfile']['tmp_name'] = $files['tmp_name'][$i];
				$_FILES['userfile']['error']    = $files['error'][$i];
				$_FILES['userfile']['size']     = $files['size'][$i];

				if ($CI->upload->do_upload('userfile') === TRUE)
				{
					$upload_data[] = $CI->upload->data();
				}
			}
		}
		else
		{
			if ($CI->upload->do_upload($key) === TRUE)
			{
				$upload_data = $CI->upload->data();
			}
		}

		return $upload_data ?: $CI->upload->display_errors_plain();
	}
}

// --------------------------------------------------------------------

if ( ! function_exists('prepare_upload'))
{
	/**
	 * prepare_upload
	 *
	 * @param  array $upload_data
	 * @param  array $config
	 * @return array
	 */
	function prepare_upload($upload_data, $config = [])
	{
		$CI =& get_instance();

		// transform flat array into multi-dimensional if need
		$is_multi_array = is_multi_array($upload_data);
		$upload_data = $is_multi_array ? $upload_data : [$upload_data];

		// load the image_lib library
		$CI->load->library('image_lib');

		foreach ($upload_data as $idx => $data)
		{
			$CI->image_lib->clear();
			$CI->image_lib->initialize(array_merge([
				'source_image' => $data['full_path'],
				'new_image'    => $data['full_path'],
			], $config));

			if ($CI->image_lib->resize() !== TRUE)
			{
				@unlink($data['full_path']);
				unset($upload_data[$idx]);
			}
		}

		// flattern multi-dimensional array if flat one was provided
		return $is_multi_array ? $upload_data : array_merge(...array_values($upload_data));
	}
}

// --------------------------------------------------------------------

if ( ! function_exists('cleanup_upload'))
{
	/**
	 * cleanup_upload
	 *
	 * @param  array $upload_data
	 * @return bool
	 */
	function cleanup_upload($upload_data)
	{
		// do nothing if upload data is empty or not array
		if (empty($upload_data) OR ! is_array($upload_data))
		{
			return FALSE;
		}
		if ( ! is_multi_array($upload_data))
		{
			$upload_data = [$upload_data];
		}

		$files = array_column($upload_data, 'full_path');
		foreach ($files as $file)
		{
			@unlink($file);
		}

		return TRUE;
	}
}
