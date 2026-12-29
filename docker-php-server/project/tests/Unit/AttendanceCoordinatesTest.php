<?php

namespace Tests\Unit;

use App\Services\AttendanceCoordinates;
use PHPUnit\Framework\TestCase;

class AttendanceCoordinatesTest extends TestCase
{
    public function test_accepts_numeric_coordinates_including_boundaries(): void
    {
        $this->assertTrue(AttendanceCoordinates::valid('13.7563', '100.5018'));
        $this->assertTrue(AttendanceCoordinates::valid(-90, 180));
        $this->assertTrue(AttendanceCoordinates::valid(90, -180));
        $this->assertTrue(AttendanceCoordinates::valid(0, 0));
    }

    public function test_rejects_missing_malformed_and_out_of_range_coordinates(): void
    {
        foreach ([[null, 100], ['', 100], ['abc', 100], [[], 100], [90.001, 100], [-90.001, 100], [0, 180.001], [0, -180.001], ['1e999', 0]] as [$lat, $lng]) {
            $this->assertFalse(AttendanceCoordinates::valid($lat, $lng));
        }
    }
}
