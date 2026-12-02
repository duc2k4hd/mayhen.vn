<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\PalmistryRequest;
use App\Services\Palmistry\PalmistryPipelineService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessPalmistryAnalysisJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 1100;

    public function __construct(
        public int $palmistryRequestId
    ) {}

    public function handle(PalmistryPipelineService $pipeline): void
    {
        @ignore_user_abort(true);
        @set_time_limit(1100);

        $request = PalmistryRequest::query()->find($this->palmistryRequestId);
        if (! $request) {
            return;
        }

        $pipeline->process($request);
    }
}
