<?php

namespace Tests\Feature\Rules;

use App\Rules\DeadlineFitsInHours;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[Group('raidhelper-integration')]
#[Group('validation')]
class DeadlineFitsInHoursTest extends TestCase
{
    #[Test]
    #[DataProvider('deadlinesThatFit')]
    public function it_accepts_a_deadline_whose_hours_fit_in_an_integer(int|string $deadline): void
    {
        $this->assertTrue($this->validate($deadline)->passes());
    }

    #[Test]
    #[DataProvider('deadlinesThatOverflow')]
    public function it_rejects_a_deadline_whose_hours_exceed_the_maximum_integer(string $deadline): void
    {
        $validator = $this->validate($deadline);

        $this->assertTrue($validator->fails());
        $this->assertSame('The deadline is too large to convert to hours.', $validator->errors()->first('deadline'));
    }

    /** @return array<string, array{int|string}> */
    public static function deadlinesThatFit(): array
    {
        return [
            'json integer' => [24],
            'hours string' => ['24'],
            'zero-padded hours' => ['024'],
            'largest hours' => [(string) PHP_INT_MAX],
            'days suffix' => ['3d'],
            'largest days' => [intdiv(PHP_INT_MAX, 24).'d'],
            'unrecognised string' => ['soon'],
        ];
    }

    /** @return array<string, array{string}> */
    public static function deadlinesThatOverflow(): array
    {
        return [
            'hours one past the maximum' => ['9223372036854775808'],
            'very large hours' => ['99999999999999999999'],
            'days one past the maximum' => [(intdiv(PHP_INT_MAX, 24) + 1).'d'],
            'very large days' => ['99999999999999999999d'],
        ];
    }

    private function validate(int|string $deadline): Validator
    {
        return validator(['deadline' => $deadline], ['deadline' => [new DeadlineFitsInHours]]);
    }
}
