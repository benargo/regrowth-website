<?php

namespace App\Http\Controllers\Api\RaidHelper;

use App\Http\Controllers\Controller;
use App\Http\Integrations\RaidHelper\Data\Compositions\CompositionData;
use App\Http\Middleware\VerifyRaidHelperWebhook;
use App\Http\Requests\RaidHelper\UpdateCompositionRequest;
use App\Jobs\RaidHelper\SyncComposition;
use App\Models\Event;
use Illuminate\Http\Response;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

#[Middleware(VerifyRaidHelperWebhook::class)]
class UpdateCompositionController extends Controller
{
    /**
     * Handle a Raid Helper comp-update webhook by dispatching a SyncComposition job
     * when the comp's event is in the events table.
     */
    public function __invoke(UpdateCompositionRequest $request): Response
    {
        Log::info('UpdateCompositionController hit');

        if (Event::where('raid_helper_event_id', $request->input('id'))->doesntExist()) {
            return response()->noContent(202);
        }

        $data = CompositionData::from($request->all());

        SyncComposition::dispatch($data->id, $data);

        return response()->noContent(202);
    }
}
