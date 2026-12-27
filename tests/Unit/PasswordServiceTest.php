<?php

namespace Tests\Unit;

use App\Services\PasswordService;
use Tests\TestCase;

class PasswordServiceTest extends TestCase
{
    public function test_hashes_and_verifies_modern_password(): void
    {
        $hash = PasswordService::hash('Senh@Forte123');
        $this->assertNotSame(md5('Senh@Forte123'), $hash);
        $this->assertTrue(PasswordService::verify('Senh@Forte123', $hash));
        $this->assertFalse(PasswordService::verify('errada', $hash));
        $this->assertFalse(PasswordService::needsRehash($hash));
    }

    public function test_rejects_empty_or_null_passwords(): void
    {
        $this->assertFalse(PasswordService::verify('', ''));
        $this->assertFalse(PasswordService::verify(null, md5('123')));
    }

    public function test_verifies_legacy_md5_and_flags_rehash(): void
    {
        $legacy = md5('senha_antiga');
        $this->assertTrue(PasswordService::verify('senha_antiga', $legacy));
        $this->assertTrue(PasswordService::needsRehash($legacy));
    }
}
