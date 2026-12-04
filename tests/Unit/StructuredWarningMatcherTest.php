<?php

namespace Tests\Unit;

use App\Services\StructuredWarningMatcher;
use PHPUnit\Framework\TestCase;

class StructuredWarningMatcherTest extends TestCase
{
    public function test_warning_without_structured_district_codes_is_not_matched_from_area_text(): void
    {
        $result = (new StructuredWarningMatcher)->match([
            ['title' => 'Peringatan cuaca', 'affected_area' => 'Padang dan sekitarnya'],
        ], '1371', true);

        self::assertSame('unavailable', $result['status']);
        self::assertSame([], $result['items']);
        self::assertSame(1, $result['unmatchable_count']);
        self::assertSame('structured_affected_area_codes_unavailable', $result['reason']);
    }

    public function test_warning_matches_only_an_exact_structured_district_code(): void
    {
        $matchingWarning = ['id' => 'w-1', 'affected_district_codes' => ['1371', '1372']];
        $nonMatchingWarning = ['id' => 'w-2', 'affected_district_codes' => ['3171']];

        $result = (new StructuredWarningMatcher)->match([$matchingWarning, $nonMatchingWarning], '1371', true);

        self::assertSame('available', $result['status']);
        self::assertSame([
            [...$matchingWarning, 'match_reason' => 'exact_district_code_match'],
        ], $result['items']);
        self::assertSame(0, $result['unmatchable_count']);
        self::assertSame('no_matching_warning', (new StructuredWarningMatcher)
            ->match([$nonMatchingWarning], '1371', true)['reason']);
    }

    public function test_empty_source_is_available_and_distinguishes_no_active_warnings(): void
    {
        $result = (new StructuredWarningMatcher)->match([], '1371', true);

        self::assertSame('available', $result['status']);
        self::assertSame([], $result['items']);
        self::assertSame('no_active_warnings', $result['reason']);
    }

    public function test_warning_source_unavailability_is_not_reported_as_no_active_warning(): void
    {
        $result = (new StructuredWarningMatcher)->match([], '1371', false);

        self::assertSame('unavailable', $result['status']);
        self::assertSame('structured_warning_source_unavailable', $result['reason']);
    }

    public function test_missing_location_code_counts_only_warnings_without_structured_regions(): void
    {
        $result = (new StructuredWarningMatcher)->match([
            ['affected_district_codes' => ['1371']],
            ['affected_district_codes' => []],
        ], null, true);

        self::assertSame('location_unavailable', $result['status']);
        self::assertSame(1, $result['unstructured_count']);
        self::assertSame('administrative_code_unavailable', $result['reason']);
    }
}
