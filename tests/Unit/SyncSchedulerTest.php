<?php
namespace Tests\Unit;
use App\Support\SyncScheduler;
use PHPUnit\Framework\TestCase;
class SyncSchedulerTest extends TestCase {
    public function test_intervals_include_sensible_defaults(): void {
        $this->assertContains(30, SyncScheduler::INTERVALS);
        $this->assertContains(5, SyncScheduler::INTERVALS);
        $this->assertContains(60, SyncScheduler::INTERVALS);
    }
    public function test_configure_rejects_unknown_interval(): void {
        $this->expectException(\InvalidArgumentException::class);
        SyncScheduler::configure(true, 7);
    }
}
