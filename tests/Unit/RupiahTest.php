<?php

namespace Tests\Unit;

use App\Support\Rupiah;
use PHPUnit\Framework\TestCase;

class RupiahTest extends TestCase
{
    public function test_format(): void
    {
        $this->assertSame('Rp1.250.000', Rupiah::format(1250000));
        $this->assertSame('Rp0', Rupiah::format(0));
        $this->assertSame('-Rp5.000', Rupiah::format(-5000));
        $this->assertSame('Rp500', Rupiah::format(500));
        $this->assertSame('-Rp1.250.000', Rupiah::format(-1250000));
    }
}
