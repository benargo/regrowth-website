<?php

namespace Tests\Unit\Http\Integrations\RaidHelper\Data\Casts;

use App\Http\Integrations\RaidHelper\Data\Casts\DeadlineHoursCast;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Tests\TestCase;

#[Group('raidhelper-integration')]
class DeadlineHoursCastTest extends TestCase
{
    #[Test]
    public function it_converts_a_day_suffix_to_hours(): void
    {
        $this->assertSame(72, $this->cast('3d'));
    }

    #[Test]
    #[DataProvider('bareNumbers')]
    public function it_keeps_a_bare_number_as_hours(int|string $sent): void
    {
        $this->assertSame(24, $this->cast($sent));
    }

    /** @return array<string, array{int|string}> */
    public static function bareNumbers(): array
    {
        return [
            'numeric string' => ['24'],
            'json integer' => [24],
        ];
    }

    #[Test]
    #[DataProvider('unrecognisedDeadlines')]
    public function it_returns_null_for_a_deadline_it_does_not_recognise(string $sent): void
    {
        $this->assertNull($this->cast($sent));
    }

    /** @return array<string, array{string}> */
    public static function unrecognisedDeadlines(): array
    {
        return [
            'words' => ['soon'],
            'empty string' => [''],
            'unknown suffix' => ['2w'],
            'decimal days' => ['1.5d'],
            'negative days' => ['-3d'],
            'overflowing days' => ['99999999999999999999d'],
            'overflowing hours' => ['99999999999999999999'],
            'hours one past the maximum' => ['9223372036854775808'],
            'trailing newline' => ["24\n"],
        ];
    }

    private function cast(int|string $value): ?int
    {
        return (new DeadlineHoursCast)->cast(
            $this->createStub(DataProperty::class),
            $value,
            [],
            $this->createStub(CreationContext::class),
        );
    }
}
