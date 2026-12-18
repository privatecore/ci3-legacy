<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_create_users class
 */
class Migration_create_users extends CI_Migration {

	/**
	 * up (create table)
	 *
	 * @return void
	 */
	public function up()
	{
		$this->dbforge->add_field([
			'id'           => ['type' => 'INT',      'constraint' => 10,  'null' => FALSE, 'unsigned' => TRUE, 'auto_increment' => TRUE],
			'email'        => ['type' => 'VARCHAR',  'constraint' => 128, 'null' => FALSE, 'unique' => TRUE],
			'password'     => ['type' => 'VARCHAR',  'constraint' => 255, 'null' => FALSE],
			'salt'         => ['type' => 'VARCHAR',  'constraint' => 255, 'null' => FALSE, 'default' => ''],
			'first_name'   => ['type' => 'VARCHAR',  'constraint' => 32,  'null' => FALSE, 'default' => ''],
			'last_name'    => ['type' => 'VARCHAR',  'constraint' => 32,  'null' => FALSE, 'default' => ''],
			'status'       => ['type' => 'TINYINT',  'constraint' => 1,   'null' => FALSE, 'default' => 0],
			'deleted'      => ['type' => 'TINYINT',  'constraint' => 1,   'null' => FALSE, 'default' => 0],
			'date_added'   => ['type' => 'DATETIME',                      'null' => TRUE],
			'date_updated' => ['type' => 'DATETIME',                      'null' => TRUE],
		]);

		$this->dbforge->add_key('id');

		$this->dbforge->create_table('users', TRUE);

		// Demo data: passwords are password_hash() bcrypt (PASSWORD_DEFAULT, cost 12):
		//   admin@example.com   -> Admin!2026
		//   editor@example.com  -> Editor!2026
		//   blocked@example.com -> Blocked!2026 (disabled, cannot log in)
		$users = [
			['email' => 'admin@example.com', 'password' => '$2y$12$s8zFGCQiGTucGn03c04q8.9SXqlwipsDSEsvxAqcEk4f9xyZV0LtC', 'first_name' => 'John', 'last_name' => 'Doe', 'status' => 1],
			['email' => 'editor@example.com', 'password' => '$2y$12$zytJfDoexDlYhFmReKMD6eS7WO8pHFNPQIWL5dzvqBmKXBkXhTmv.', 'first_name' => 'Jane', 'last_name' => 'Roe', 'status' => 1],
			['email' => 'blocked@example.com', 'password' => '$2y$12$Fdxxjicat1Ky6wK/XnyAoOzMZjXeCW9PrVHYyAd/p8yYkZ6TTWX2O', 'first_name' => 'Sam', 'last_name' => 'Fox', 'status' => 0],
		];

		$now = date('Y-m-d H:i:s');
		foreach ($users as $key => $user)
		{
			$users[$key]['salt'] = '';
			$users[$key]['deleted'] = 0;
			$users[$key]['date_added'] = $now;
			$users[$key]['date_updated'] = $now;
		}

		$this->db->insert_batch('users', $users);
	}

	// --------------------------------------------------------------------

	/**
	 * down (drop table)
	 *
	 * @return void
	 */
	public function down()
	{
		$this->dbforge->drop_table('users', TRUE);
	}

}
