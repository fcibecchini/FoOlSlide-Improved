<?php

require_once __DIR__ . '/phpass-0.1/PasswordHash.php';

class Tank_auth_password
{
	public static function hash($password)
	{
		return password_hash($password, PASSWORD_ARGON2ID);
	}

	public static function verify($password, $stored_hash)
	{
		if (strlen($stored_hash) === 34 && strncmp($stored_hash, '$P$', 3) === 0)
		{
			$legacy = new PasswordHash(8, TRUE);
			return hash_equals($stored_hash, $legacy->crypt_private($password, $stored_hash));
		}

		if (strlen($stored_hash) === 20 && $stored_hash[0] === '_')
		{
			return hash_equals($stored_hash, crypt($password, $stored_hash));
		}

		return password_verify($password, $stored_hash);
	}

	public static function needs_rehash($password, $stored_hash)
	{
		// A legacy bcrypt match may only authenticate a prefix of this input.
		if (strncmp($stored_hash, '$2', 2) === 0 && (strlen($password) >= 72 || strpos($password, "\0") !== FALSE))
		{
			return FALSE;
		}

		return password_needs_rehash($stored_hash, PASSWORD_ARGON2ID);
	}
}
