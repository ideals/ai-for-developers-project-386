<?php

declare(strict_types=1);

namespace App\Tests\MeetingType;

use App\MeetingType\MeetingTypeCatalog;
use PHPUnit\Framework\TestCase;

final class MeetingTypeCatalogTest extends TestCase
{
    public function testCatalogIsNotEmpty(): void
    {
        self::assertNotEmpty(new MeetingTypeCatalog()->all());
    }

    public function testCodesAreUnique(): void
    {
        $codes = array_column(new MeetingTypeCatalog()->all(), 'code');

        self::assertSame($codes, array_unique($codes));
    }

    public function testDurationsArePositive(): void
    {
        foreach (new MeetingTypeCatalog()->all() as $meetingType) {
            self::assertGreaterThan(0, $meetingType->durationMinutes, $meetingType->code);
        }
    }
}
