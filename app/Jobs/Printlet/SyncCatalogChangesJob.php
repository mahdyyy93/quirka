<?php

namespace App\Jobs\Printlet;

use App\Services\Printlet\Catalog\CatalogSync;
use App\Services\Printlet\Exceptions\PrintletException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncCatalogChangesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithPrintlet, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 6;

    public function handle(CatalogSync $sync): void
    {
        try {
            $sync->changes();
        } catch (PrintletException $e) {
            $this->handlePrintletFailure($e, fn () => throw $e);
        }
    }
}
