<?php

namespace App\Console\Commands;

use App\Services\Printlet\Catalog\CatalogSync;
use App\Services\Printlet\Exceptions\PrintletException;
use Illuminate\Console\Command;

class SyncPrintletCatalog extends Command
{
    protected $signature = 'printlet:sync-catalog {--changes : Only apply changes since the last sync}';

    protected $description = 'Mirror the Printlet catalog (countries, products, variants, print areas, techniques, shipping methods).';

    public function handle(CatalogSync $sync): int
    {
        try {
            if ($this->option('changes')) {
                $result = $sync->changes();
                $this->info($result['full_resync']
                    ? 'Unrecognised catalog changes: ran a full resync.'
                    : "Applied catalog changes to {$result['changed_products']} product(s).");

                return self::SUCCESS;
            }

            $result = $sync->full();
            $this->info("Synced {$result['products']} product(s) and {$result['variants']} variant(s).");

            return self::SUCCESS;
        } catch (PrintletException $e) {
            $this->error("Printlet catalog sync failed [{$e->errorCode}]: {$e->getMessage()}".($e->requestId ? " (request {$e->requestId})" : ''));

            return self::FAILURE;
        }
    }
}
