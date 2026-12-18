<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_create_login_attempt class
 */
class Migration_create_login_attempt extends CI_Migration {

	/**
	 * up (create table)
	 *
	 * @return void
	 */
	public function up()
	{
		$this->dbforge->add_field([
			'id'      => ['type' => 'INT',      'constraint' => 10, 'null' => FALSE, 'unsigned' => TRUE, 'auto_increment' => TRUE],
			'ip'      => ['type' => 'VARCHAR',  'constraint' => 45, 'null' => FALSE],
			'attempt' => ['type' => 'DATETIME',                     'null' => FALSE],
		]);

		$this->dbforge->add_key('id');
		$this->dbforge->add_key('ip');

		$this->dbforge->create_table('login_attempt', TRUE);
	}

	// --------------------------------------------------------------------

	/**
	 * down (drop table)
	 *
	 * @return void
	 */
	public function down()
	{
		$this->dbforge->drop_table('login_attempt', TRUE);
	}

}
