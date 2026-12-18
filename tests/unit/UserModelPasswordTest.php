<?php

/**
 * User_model password layer (application/models/User_model.php): password_hash()
 * storage, verification of modern hashes and safe rejection of everything else.
 *
 * NOTE: Example unit tests, not a complete test suite.
 */
class UserModelPasswordTest extends PHPUnit\Framework\TestCase
{
	private function model(): User_model
	{
		return (new ReflectionClass(User_model::class))->newInstanceWithoutConstructor();
	}

	private function call($object, string $method, array $args)
	{
		$ref = new ReflectionMethod($object, $method);
		$ref->setAccessible(TRUE);
		return $ref->invoke($object, ...$args);
	}

	public function testHashPasswordProducesVerifiableBcrypt(): void
	{
		$hash = $this->call($this->model(), '_hash_password', ['Secret!2026']);

		$this->assertStringStartsWith('$2y$', $hash);
		$this->assertTrue(password_verify('Secret!2026', $hash));
		// hash must not require an immediate rehash at current defaults
		$this->assertFalse(password_needs_rehash($hash, PASSWORD_DEFAULT));
	}

	public function testVerifyModernHashOnCorrectPassword(): void
	{
		$hash = password_hash('Right!Pass', PASSWORD_DEFAULT);
		$row = ['id' => 1, 'password' => $hash, 'salt' => ''];

		$this->assertTrue($this->call($this->model(), '_verify_password', [$row, 'Right!Pass']));
	}

	public function testVerifyRejectsWrongPassword(): void
	{
		$hash = password_hash('Right!Pass', PASSWORD_DEFAULT);
		$row = ['id' => 1, 'password' => $hash, 'salt' => ''];

		$this->assertFalse($this->call($this->model(), '_verify_password', [$row, 'wrong-pass']));
	}

	public function testVerifyRejectsLegacyRowOnWrongPassword(): void
	{
		$row = ['id' => 1, 'password' => hash('sha512', 'old-pass.xsalt'), 'salt' => 'xsalt'];

		$this->assertFalse($this->call($this->model(), '_verify_password', [$row, 'bad-pass']));
	}

	public function testVerifyWithoutSaltNeverUsesLegacyBranch(): void
	{
		// sha512(password) with an empty salt column must not authenticate:
		// the legacy branch is gated on a non-empty salt
		$row = ['id' => 1, 'password' => hash('sha512', 'some-pass'), 'salt' => ''];

		$this->assertFalse($this->call($this->model(), '_verify_password', [$row, 'some-pass']));
	}

	public function testVerifyEmptyStoredHashFailsClosed(): void
	{
		$row = ['id' => 1, 'password' => '', 'salt' => ''];

		$this->assertFalse($this->call($this->model(), '_verify_password', [$row, '']));
		$this->assertFalse($this->call($this->model(), '_verify_password', [$row, 'anything']));
	}
}
