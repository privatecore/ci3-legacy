<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_create_settings class
 */
class Migration_create_settings extends CI_Migration {

	/**
	 * up (create table)
	 *
	 * @return void
	 */
	public function up()
	{
		$this->dbforge->add_field([
			'id'           => ['type' => 'INT',     'constraint' => 10,  'null' => FALSE, 'unsigned' => TRUE, 'auto_increment' => TRUE],
			'name'         => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => FALSE, 'unique' => TRUE],
			'value'        => ['type' => 'TEXT',                         'null' => TRUE],
			'label'        => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => FALSE, 'default' => ''],
			'help_text'    => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => FALSE, 'default' => ''],
			'input_type'   => ['type' => 'ENUM',    'constraint' => ['input', 'textarea', 'radio', 'dropdown', 'timezones'], 'null' => FALSE, 'default' => 'input'],
			'options'      => ['type' => 'TEXT',                         'null' => TRUE],
			'show_editor'  => ['type' => 'TINYINT', 'constraint' => 1,   'null' => FALSE,  'default' => 0],
			'validation'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => FALSE, 'default' => ''],
			'sort_order'   => ['type' => 'INT',     'constraint' => 10,  'null' => FALSE, 'default' => 0],
			'date_added'   => ['type' => 'DATETIME',                     'null' => TRUE],
			'date_updated' => ['type' => 'DATETIME',                     'null' => TRUE],
		]);

		$this->dbforge->add_key('id');

		$this->dbforge->create_table('settings', TRUE);

		$settings = [
			['name' => 'meta_title', 'label' => 'settings_input_meta_title', 'help_text' => '', 'input_type' => 'input', 'options' => NULL, 'validation' => 'trim|max_length[255]', 'value' => 'Demo Application', 'sort_order' => 1],
			['name' => 'meta_description', 'label' => 'settings_input_meta_description', 'help_text' => '', 'input_type' => 'textarea', 'options' => NULL, 'validation' => 'trim|max_length[1024]', 'value' => 'A CodeIgniter 3 demo application with a modernized, hardened base.', 'sort_order' => 2],
			['name' => 'meta_keywords', 'label' => 'settings_input_meta_keywords', 'help_text' => '', 'input_type' => 'textarea', 'options' => NULL, 'validation' => 'trim|max_length[1024]', 'value' => 'demo, codeigniter, php', 'sort_order' => 3],
			['name' => 'site_email', 'label' => 'settings_input_site_email', 'help_text' => '', 'input_type' => 'input', 'options' => NULL, 'validation' => 'trim|max_length[128]|valid_email', 'value' => 'info@example.com', 'sort_order' => 4],
			['name' => 'site_phone', 'label' => 'settings_input_site_phone', 'help_text' => '', 'input_type' => 'input', 'options' => NULL, 'validation' => 'trim|max_length[32]', 'value' => '+1 555 0100', 'sort_order' => 5],
			['name' => 'site_address', 'label' => 'settings_input_site_address', 'help_text' => '', 'input_type' => 'textarea', 'options' => NULL, 'validation' => 'trim|max_length[512]', 'value' => '123 Demo Street, Suite 42, Metropolis', 'sort_order' => 6],
			['name' => 'site_home', 'label' => 'settings_input_site_home', 'help_text' => '', 'input_type' => 'input', 'options' => NULL, 'validation' => 'trim|max_length[128]', 'value' => 'welcome', 'sort_order' => 7],
			['name' => 'site_search', 'label' => 'settings_input_site_search', 'help_text' => '', 'input_type' => 'input', 'options' => NULL, 'validation' => 'trim|max_length[128]', 'value' => 'search', 'sort_order' => 8],
			['name' => 'email_from', 'label' => 'settings_input_email_from', 'help_text' => '', 'input_type' => 'input', 'options' => NULL, 'validation' => 'trim|max_length[128]|valid_email', 'value' => 'noreply@example.com', 'sort_order' => 9],
			['name' => 'email_to', 'label' => 'settings_input_email_to', 'help_text' => '', 'input_type' => 'input', 'options' => NULL, 'validation' => 'trim|max_length[128]|valid_email', 'value' => 'admin@example.com', 'sort_order' => 10],
			['name' => 'per_page', 'label' => 'settings_input_per_page', 'help_text' => 'settings_help_per_page', 'input_type' => 'radio', 'options' => "10|10\n25|25\n50|50", 'validation' => 'trim|numeric|greater_than[0]', 'value' => '10', 'sort_order' => 11],
			['name' => 'timezones', 'label' => 'settings_input_timezones', 'help_text' => '', 'input_type' => 'timezones', 'options' => NULL, 'validation' => '', 'value' => 'UTC', 'sort_order' => 12],
		];

		$now = date('Y-m-d H:i:s');
		foreach ($settings as $key => $setting)
		{
			$settings[$key]['date_added'] = $now;
			$settings[$key]['date_updated'] = $now;
		}

		$this->db->insert_batch('settings', $settings);
	}

	// --------------------------------------------------------------------

	/**
	 * down (drop table)
	 *
	 * @return void
	 */
	public function down()
	{
		$this->dbforge->drop_table('settings', TRUE);
	}

}
