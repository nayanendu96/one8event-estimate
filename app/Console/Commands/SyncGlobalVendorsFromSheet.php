<?php

namespace App\Console\Commands;

use App\Services\GlobalVendorSheetSync;
use Illuminate\Console\Command;
use Throwable;

class SyncGlobalVendorsFromSheet extends Command
{
    protected $signature = 'vendors:sync-global-sheet';

    protected $description = 'Pull Google Form vendor responses into global vendors';

    public function handle(GlobalVendorSheetSync $sync): int
    {
        try {
            $result = $sync->sync();
            $this->info($result['status']);

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
