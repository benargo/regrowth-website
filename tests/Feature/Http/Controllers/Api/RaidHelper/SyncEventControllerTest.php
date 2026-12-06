<?php

namespace Tests\Feature\Http\Controllers\Api\RaidHelper;

use App\Jobs\RaidHelper\SyncEvent;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\EventWebhookBody;
use Tests\TestCase;

#[Group('raiding')]
#[Group('raidhelper-integration')]
class SyncEventControllerTest extends TestCase
{
    use EventWebhookBody;

    protected function setUp(): void
    {
        parent::setUp();

        Log::spy();
        Bus::fake();
    }

    #[Test]
    #[DataProvider('eventEndpoints')]
    public function it_returns_202_and_dispatches_sync_event_for_a_valid_webhook(string $url): void
    {
        $response = $this->postJson(
            $url,
            $this->eventBody,
            ['Authorization' => 'test_webhook_key'],
        );

        $response->assertStatus(202);
        Bus::assertDispatched(SyncEvent::class);
    }

    #[Group('error-handling')]
    #[Test]
    #[DataProvider('eventEndpoints')]
    public function it_still_processes_the_webhook_when_raid_helper_adds_unknown_keys(string $url): void
    {
        $body = array_merge($this->eventBody, [
            'creator' => ['id' => '241299706695778305', 'name' => 'Fizzywigs'],
            'coLeaders' => [],
        ]);

        $response = $this->postJson($url, $body, ['Authorization' => 'test_webhook_key']);

        $response->assertStatus(202);
        Bus::assertDispatched(SyncEvent::class);
    }

    #[Group('authorization')]
    #[Test]
    #[DataProvider('eventEndpoints')]
    public function it_rejects_requests_with_an_invalid_authorization_header(string $url): void
    {
        $response = $this->postJson(
            $url,
            $this->eventBody,
            ['Authorization' => 'wrong_webhook_key'],
        );

        $response->assertUnauthorized();
        Bus::assertNotDispatched(SyncEvent::class);
    }

    #[Group('error-handling')]
    #[Test]
    #[DataProvider('currentDeadlineCases')]
    public function it_stores_a_numeric_deadline_as_hours(string $url, string|int $deadline, int $expected): void
    {
        $body = array_merge($this->eventBody, ['advancedSettings' => ['deadline' => $deadline]]);

        $this->postJson($url, $body, ['Authorization' => 'test_webhook_key'])->assertStatus(202);

        Bus::assertDispatchedTimes(SyncEvent::class, 1);
        Bus::assertDispatched(SyncEvent::class, fn (SyncEvent $job): bool => $job->data->advancedSettings?->deadline === $expected);
    }

    #[Group('error-handling')]
    #[Test]
    #[DataProvider('newDeadlineCases')]
    public function it_accepts_a_deadline_that_is_not_a_bare_number(string $url, string $deadline, ?int $expected): void
    {
        $body = array_merge($this->eventBody, ['advancedSettings' => ['deadline' => $deadline]]);

        $this->postJson($url, $body, ['Authorization' => 'test_webhook_key'])->assertStatus(202);

        Bus::assertDispatchedTimes(SyncEvent::class, 1);
        Bus::assertDispatched(SyncEvent::class, fn (SyncEvent $job): bool => $job->data->advancedSettings?->deadline === $expected);
    }

    #[Group('error-handling')]
    #[Test]
    #[DataProvider('eventEndpoints')]
    public function it_rejects_a_deadline_that_is_not_a_string_or_integer(string $url): void
    {
        $body = array_merge($this->eventBody, ['advancedSettings' => ['deadline' => ['5d']]]);

        $this->postJson($url, $body, ['Authorization' => 'test_webhook_key'])->assertStatus(400);

        Bus::assertNotDispatched(SyncEvent::class);
    }

    #[Group('error-handling')]
    #[Test]
    #[DataProvider('overflowingDeadlineCases')]
    public function it_rejects_a_deadline_too_large_to_convert_to_hours(string $url, string $deadline): void
    {
        $body = array_merge($this->eventBody, ['advancedSettings' => ['deadline' => $deadline]]);

        $this->postJson($url, $body, ['Authorization' => 'test_webhook_key'])->assertStatus(400);

        Bus::assertNotDispatched(SyncEvent::class);
    }

    /** @return array<string, array{string}> */
    public static function eventEndpoints(): array
    {
        return [
            'event-create' => ['/api/raidhelper/event-create'],
            'event-update' => ['/api/raidhelper/event-update'],
        ];
    }

    /** @return array<string, array{string, string|int, int}> */
    public static function currentDeadlineCases(): array
    {
        $cases = [];

        foreach (self::eventEndpoints() as $endpoint => [$url]) {
            foreach (['zero string' => ['0', 0], 'hours string' => ['24', 24], 'json integer' => [24, 24]] as $label => [$sent, $expected]) {
                $cases["{$endpoint}, {$label}"] = [$url, $sent, $expected];
            }
        }

        return $cases;
    }

    /** @return array<string, array{string, string, int|null}> */
    public static function newDeadlineCases(): array
    {
        $cases = [];

        foreach (self::eventEndpoints() as $endpoint => [$url]) {
            foreach (['days suffix' => ['5d', 120], 'unrecognised string' => ['soon', null]] as $label => [$sent, $expected]) {
                $cases["{$endpoint}, {$label}"] = [$url, $sent, $expected];
            }
        }

        return $cases;
    }

    /** @return array<string, array{string, string}> */
    public static function overflowingDeadlineCases(): array
    {
        $cases = [];

        foreach (self::eventEndpoints() as $endpoint => [$url]) {
            foreach (['hours' => '99999999999999999999', 'days' => '99999999999999999999d'] as $label => $sent) {
                $cases["{$endpoint}, {$label}"] = [$url, $sent];
            }
        }

        return $cases;
    }
}
