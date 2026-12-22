<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\QuotaUsage;
use PHPUnit\Framework\TestCase;

class QuotaUsageTest extends TestCase
{
    public function test_zero_usage_is_labeled_zero_and_has_no_fill(): void
    {
        $percentage = QuotaUsage::percentage(0, 5000);

        $this->assertSame(0.0, $percentage);
        $this->assertSame('0%', QuotaUsage::label($percentage));
        $this->assertSame(0.0, QuotaUsage::barWidth($percentage));
    }

    public function test_positive_usage_below_one_percent_is_visible_without_rounding_to_zero(): void
    {
        $percentage = QuotaUsage::percentage(4, 5000);

        $this->assertSame(0.08, $percentage);
        $this->assertSame('< 1%', QuotaUsage::label($percentage));
        $this->assertSame(1.25, QuotaUsage::barWidth($percentage));
    }

    public function test_regular_usage_is_formatted_cleanly_and_preserves_scale(): void
    {
        $percentage = QuotaUsage::percentage(500, 5000);

        $this->assertSame(10.0, $percentage);
        $this->assertSame('10%', QuotaUsage::label($percentage));
        $this->assertSame(10.0, QuotaUsage::barWidth($percentage));
    }
}
