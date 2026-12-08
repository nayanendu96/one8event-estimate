<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * One-time data backfill: organisation names typed on old quotations become real
 * parties and the quotations are linked to them. See `php artisan parties:backfill --help`.
 *
 * It runs once on the deploy that ships it. A failure here must not block the rest of
 * the deployment, so it is logged and the command can simply be run again by hand.
 */
return new class extends Migration
{
    public function up(): void
    {
        try {
            Artisan::call('parties:backfill');
            Log::info('parties:backfill', ['output' => trim(Artisan::output())]);
        } catch (Throwable $e) {
            Log::error('parties:backfill failed - run `php artisan parties:backfill` manually', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function down(): void
    {
        // Data backfill; undo with `php artisan parties:backfill --restore=<backup file>`.
    }
};
