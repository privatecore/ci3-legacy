<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_create_acl_permissions class
 */
class Migration_create_acl_permissions extends CI_Migration {

	/**
	 * up (create table)
	 *
	 * @return void
	 */
	public function up()
	{
		$this->dbforge->add_field([
			'id'         => ['type' => 'INT',     'constraint' => 10,  'null' => FALSE, 'unsigned' => TRUE, 'auto_increment' => TRUE],
			'name'       => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => FALSE],
			'key'        => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => FALSE, 'unique' => TRUE],
			'type'       => ['type' => 'VARCHAR', 'constraint' => 32,  'null' => FALSE, 'default' => 'admin'],
			'sort_order' => ['type' => 'INT',     'constraint' => 10,  'null' => FALSE, 'default' => 0],
		]);

		$this->dbforge->add_key('id');

		$this->dbforge->create_table('acl_permissions', TRUE);

		$this->db->insert_batch('acl_permissions', [
			['name' => 'Manage Users',    'key' => 'admin_user',     'type' => 'admin', 'sort_order' => 1],
			['name' => 'Manage Settings', 'key' => 'admin_settings', 'type' => 'admin', 'sort_order' => 2],
		]);
	}

	// --------------------------------------------------------------------

	/**
	 * down (drop table)
	 *
	 * @return void
	 */
	public function down()
	{
		$this->dbforge->drop_table('acl_permissions', TRUE);
	}

}
