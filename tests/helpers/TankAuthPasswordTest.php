<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../application/libraries/Tank_auth.php';

class TankAuthPasswordTest extends TestCase
{
	public function testNewHashesVerifyTheWholePassword(): void
	{
		$password = str_repeat('a', 72) . "\0suffix";
		$hash = Tank_auth_password::hash($password);

		$this->assertSame('argon2id', password_get_info($hash)['algoName']);
		$this->assertTrue(Tank_auth_password::verify($password, $hash));
		$this->assertFalse(Tank_auth_password::verify(substr($password, 0, 72), $hash));
		$this->assertFalse(Tank_auth_password::needs_rehash($password, $hash));
	}

	public function testLegacyHashesRemainVerifiable(): void
	{
		$password = 'legacy account password';
		$phpass = (new PasswordHash(8, TRUE))->HashPassword($password);
		$hashes = array($phpass, (new PasswordHash(8, FALSE))->HashPassword($password));

		foreach ($hashes as $hash)
		{
			$this->assertTrue(Tank_auth_password::verify($password, $hash));
			$this->assertFalse(Tank_auth_password::verify('wrong password', $hash));
			$this->assertTrue(Tank_auth_password::needs_rehash($password, $hash));
		}

		$this->assertFalse(Tank_auth_password::verify($password, '$P$invalid'));
		$this->assertFalse(Tank_auth_password::verify($password, '*0'));
	}

	public function testBcryptMatchWithAnAmbiguousSuffixIsNotAutomaticallyRehashed(): void
	{
		$prefix = str_repeat('a', 72);
		$hash = password_hash($prefix, PASSWORD_BCRYPT, array('cost' => 4));

		$this->assertTrue(Tank_auth_password::verify($prefix . 'suffix', $hash));
		$this->assertFalse(Tank_auth_password::needs_rehash($prefix . 'suffix', $hash));
	}
}
