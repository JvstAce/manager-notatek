<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;

/**
 * Retencja logu audytowego – 12 miesięcy (Część 2, rozdz. 9.5). Uruchamiana codziennie przez Scheduler.
 */
class PruneAuditLogs extends Command
{
    protected $signature = 'audit:prune {--months=12 : Okres przechowywania w miesiącach}';

    protected $description = 'Usuwa wpisy logu audytowego starsze niż okres retencji';

    public function handle(): int
    {
        $months = max(1, (int) $this->option('months'));
        $deleted = AuditLog::where('created_at', '<', now()->subMonths($months))->delete();

        $this->info("Usunięto wpisy starsze niż {$months} mies. Liczba usuniętych wpisów: {$deleted}.");

        return self::SUCCESS;
    }
}
