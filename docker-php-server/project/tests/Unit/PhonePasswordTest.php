<?php

namespace Tests\Unit;

use App\Support\PhonePassword;
use PHPUnit\Framework\TestCase;

class PhonePasswordTest extends TestCase
{
    public function test_detects_equivalent_phone_formats(): void
    {
        $this->assertTrue(PhonePassword::matches('0812345678', '081-234-5678'));
        $this->assertTrue(PhonePassword::matches('+66812345678', '0812345678'));
        $this->assertTrue(PhonePassword::matches('0812345678', '+66 81 234 5678'));
    }

    public function test_does_not_reject_other_passwords_or_missing_phone(): void
    {
        $this->assertFalse(PhonePassword::matches('0812345678x', '0812345678'));
        $this->assertFalse(PhonePassword::matches('0812345679', '0812345678'));
        $this->assertFalse(PhonePassword::matches('12345678', null));
        $this->assertFalse(PhonePassword::matches('1234', '1234'));
        $this->assertFalse(PhonePassword::matches(['0812345678'], '0812345678'));
    }
}
