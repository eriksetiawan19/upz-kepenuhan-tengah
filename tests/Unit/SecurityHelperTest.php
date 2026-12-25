<?php

namespace Tests\Unit;

use App\Helpers\SecurityHelper;
use Tests\TestCase;

class SecurityHelperTest extends TestCase
{
    public function test_encode_decode_roundtrip(): void
    {
        $encoded = SecurityHelper::encode(42);

        $this->assertNotSame('42', $encoded);
        $this->assertSame('42', SecurityHelper::decode($encoded));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]+$/', $encoded);
    }

    public function test_unique_encode_differs_each_call_but_fixed_does_not(): void
    {
        $this->assertNotSame(SecurityHelper::encode(7), SecurityHelper::encode(7));
        $this->assertSame(SecurityHelper::encode(7, false), SecurityHelper::encode(7, false));
        $this->assertSame('7', SecurityHelper::decode(SecurityHelper::encode(7, false), false));
    }

    public function test_default_decode_also_accepts_fixed_format(): void
    {
        // Id opsi select2 deterministik, tetapi request form memakai decode biasa.
        $this->assertSame('7', SecurityHelper::decode(SecurityHelper::encode(7, false)));
    }

    public function test_invalid_value_decodes_to_null(): void
    {
        $this->assertNull(SecurityHelper::decode('bukan-id-valid'));
        $this->assertNull(SecurityHelper::decode(''));
        $this->assertNull(SecurityHelper::decode(null));
    }
}
