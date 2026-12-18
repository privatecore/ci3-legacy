<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_create_acl_user_access class
 */
class Migration_create_acl_user_access extends CI_Migration {

	/**
	 * up (create table)
	 *
	 * @return void
	 */
	public function up()
	{
		$this->dbforge->add_field([
			'id'         => ['type' => 'INT',     'constraint' => 10,  'null' => FALSE, 'unsigned' => TRUE, 'auto_increment' => TRUE],
			'user_id'    => ['type' => 'INT',     'constraint' => 10,  'null' => FALSE, 'unsigned' => TRUE],
			'controller' => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => FALSE],
		]);

		$this->dbforge->add_key('id');

		$this->dbforge->create_table('acl_user_access', TRUE);

		// composite UNIQUE index
		$this->db->query('ALTER TABLE '.$this->db->escape_identifiers($this->db->dbprefix('acl_user_access'))
			.' ADD UNIQUE '.$this->db->escape_identifiers('uq_acl_user_access_user_controller')
			.' ('.$this->db->escape_identifiers('user_id').', '.$this->db->escape_identifiers('controller').')');

		$this->db->insert_batch('acl_user_access', [
			['user_id' => 1, 'controller' => 'admin_user'],
			['user_id' => 1, 'controller' => 'admin_settings'],
			['user_id' => 2, 'controller' => 'admin_user'],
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
		$this->dbforge->drop_table('acl_user_access', TRUE);
	}

}
