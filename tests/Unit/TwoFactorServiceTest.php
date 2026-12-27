<?php

namespace Tests\Unit;

use App\Services\TwoFactorService;
use PHPUnit\Framework\TestCase;

class TwoFactorServiceTest extends TestCase
{
    public function test_generates_secret_and_verifies_totp_code(): void
    {
        $service = new TwoFactorService();
        $secret = $service->generateSecret();
        $this->assertSame(32, strlen($secret));

        $timestamp = 1700000000;
        $code = $service->calculateCode($secret, (int) floor($timestamp / 30));

        $this->assertTrue($service->verifyCode($secret, $code, 1, $timestamp));
        $this->assertFalse($service->verifyCode($secret, '000000', 0, $timestamp));
    }
}
