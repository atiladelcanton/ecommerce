<?php

declare(strict_types=1);

namespace Tests\Unit\Payment;

use App\Infrastructure\Payments\AsaasGateway;
use PHPUnit\Framework\TestCase;

final class AsaasGatewayMoneyTest extends TestCase
{
    public function test_external_decimal_strings_are_parsed_to_integer_cents(): void
    {
        $this->assertSame(1961, AsaasGateway::cents('19.61'));
        $this->assertSame(20000, AsaasGateway::cents('200.0'));
        $this->assertSame(20000, AsaasGateway::cents('200'));
        $this->assertNull(AsaasGateway::cents('19.6100'));
    }

    public function test_json_floats_with_high_serialize_precision_are_normalized(): void
    {
        $previous = ini_get('serialize_precision');
        ini_set('serialize_precision', '17');

        try {
            $encoded = json_encode(19.61);
            $this->assertIsString($encoded);
            $this->assertStringStartsWith('19.60999', $encoded);
            $this->assertNull(AsaasGateway::cents($encoded));
            $this->assertSame(1961, AsaasGateway::centsFromMixed(19.61));
            $this->assertSame(20000, AsaasGateway::centsFromMixed(200.0));
            $this->assertSame(1961, AsaasGateway::centsFromMixed('19.61'));
            $this->assertSame(1900, AsaasGateway::centsFromMixed(19));
            $this->assertNull(AsaasGateway::centsFromMixed(19.609));
            $this->assertNull(AsaasGateway::centsFromMixed(null));
            $this->assertNull(AsaasGateway::centsFromMixed(NAN));
        } finally {
            ini_set('serialize_precision', (string) $previous);
        }
    }
}
