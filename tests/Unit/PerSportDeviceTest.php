<?php
namespace Tests\Unit;
use App\Support\PerSportDevice;
use PHPUnit\Framework\TestCase;
class PerSportDeviceTest extends TestCase
{
    public function test_mapping(): void
    {
        $this->assertSame('cycling', PerSportDevice::category('cycling'));
        $this->assertSame('cycling', PerSportDevice::category('VirtualRide'));
        $this->assertSame('cycling', PerSportDevice::category('BIKE'));
        $this->assertSame('running', PerSportDevice::category('running'));
        $this->assertSame('running', PerSportDevice::category('Treadmill Run'));
        $this->assertSame('unknown', PerSportDevice::category('swimming'));
        $this->assertSame('unknown', PerSportDevice::category(null));
        $this->assertSame('unknown', PerSportDevice::category(''));
    }
}
