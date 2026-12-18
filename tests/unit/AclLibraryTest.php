<?php

/**
 * Acl access/permission resolution (application/libraries/Acl.php).
 *
 * The constructor needs a live CI/session runtime, so the instance is created
 * without it and the internal caches are injected directly: the methods under
 * test are pure array logic over $acl_access / $acl_permissions.
 *
 * NOTE: Example unit tests, not a complete test suite.
 */
class AclLibraryTest extends PHPUnit\Framework\TestCase
{
	/**
	 * Build an Acl instance without running its constructor.
	 *
	 * @param  array $access
	 * @param  array $permissions
	 * @return Acl
	 */
	private function makeAcl(array $access = [], array $permissions = []): Acl
	{
		$acl = (new ReflectionClass(Acl::class))->newInstanceWithoutConstructor();

		$init = function () use ($access, $permissions) {
			$this->acl_access = $access;
			$this->acl_permissions = $permissions;
		};

		$init->call($acl);

		return $acl;
	}

	public function testHasAccessByControllerKey(): void
	{
		$acl = $this->makeAcl(['admin_user' => ['user_id' => 1, 'controller' => 'admin_user']]);

		$this->assertTrue($acl->has_access('admin_user'));
		$this->assertFalse($acl->has_access('admin_settings'));
		// empty controller is never granted
		$this->assertFalse($acl->has_access(''));
	}

	public function testHasAccessArrayReturnsIntersect(): void
	{
		$acl = $this->makeAcl(['admin_user' => [], 'admin_settings' => []]);

		$this->assertSame(['admin_user'], array_keys($acl->has_access(['admin_user', 'admin_missing'])));
		$this->assertSame([], array_keys($acl->has_access(['admin_missing'])));
	}

	public function testExplicitAccessArrayOverridesState(): void
	{
		$acl = $this->makeAcl([]);

		$this->assertTrue($acl->has_access('admin_user', ['admin_user' => []]));
	}

	public function testGrantedForbiddenAreInverse(): void
	{
		$acl = $this->makeAcl(['admin_user' => []]);

		$this->assertTrue($acl->is_granted('admin_user'));
		$this->assertFalse($acl->is_granted('admin_settings'));
		$this->assertFalse($acl->is_forbidden('admin_user'));
		$this->assertTrue($acl->is_forbidden('admin_settings'));
	}

	public function testHasPermissionByKey(): void
	{
		$acl = $this->makeAcl([], ['admin_user' => ['id' => 1, 'key' => 'admin_user', 'type' => 'admin']]);

		$this->assertTrue($acl->has_permission('admin_user'));
		$this->assertFalse($acl->has_permission('admin_settings'));
		$this->assertFalse($acl->has_permission(''));
	}

	public function testAllowedDeniedAreInverse(): void
	{
		$acl = $this->makeAcl([], ['admin_user' => []]);

		$this->assertTrue($acl->is_allowed('admin_user'));
		$this->assertFalse($acl->is_allowed('admin_settings'));
		$this->assertFalse($acl->is_denied('admin_user'));
		$this->assertTrue($acl->is_denied('admin_settings'));
	}

	public function testEmptyPermissionsDeny(): void
	{
		// a user without permission rows must be denied everything,
		// this is the gate Admin_Controller relies on
		$acl = $this->makeAcl([], []);

		$this->assertFalse($acl->is_allowed('admin_user'));
		$this->assertFalse($acl->is_allowed(''));
		$this->assertSame([], array_keys($acl->is_allowed(['admin_user', 'admin_settings'])));
	}
}
