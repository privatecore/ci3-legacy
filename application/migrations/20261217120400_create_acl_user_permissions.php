<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_create_acl_user_permissions class
 */
class Migration_create_acl_user_permissions extends CI_Migration {

	/**
	 * up (create table)
	 *
	 * @return void
	 */
	public function up()
	{
		$this->dbforge->add_field([
			'id'            => ['type' => 'INT', 'constraint' => 10, 'null' => FALSE, 'unsigned' => TRUE, 'auto_increment' => TRUE],
			'user_id'       => ['type' => 'INT', 'constraint' => 10, 'null' => FALSE, 'unsigned' => TRUE],
			'permission_id' => ['type' => 'INT', 'constraint' => 10, 'null' => FALSE, 'unsigned' => TRUE],
		]);

		$this->dbforge->add_key('id');

		$this->dbforge->create_table('acl_user_permissions', TRUE);

		// composite UNIQUE index
		$this->db->query('ALTER TABLE '.$this->db->escape_identifiers($this->db->dbprefix('acl_user_permissions'))
			.' ADD UNIQUE '.$this->db->escape_identifiers('uq_acl_user_permissions_user_permission')
			.' ('.$this->db->escape_identifiers('user_id').', '.$this->db->escape_identifiers('permission_id').')');

		$this->db->insert_batch('acl_user_permissions', [
			['user_id' => 1, 'permission_id' => 1],
			['user_id' => 1, 'permission_id' => 2],
			['user_id' => 2, 'permission_id' => 1],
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
		$this->dbforge->drop_table('acl_user_permissions', TRUE);
	}

}
