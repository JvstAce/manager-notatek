<?php

namespace App\Console\Commands;

use App\Models\Attachment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Migracja danych 1.0 → 1.1: przenosi pliki załączników z dysku public
 * (storage/app/public) na prywatny dysk local (storage/app/private) – ADR-03 / Z-02.
 * Komenda jest idempotentna: pliki już przeniesione są pomijane.
 */
class MoveAttachmentsToPrivate extends Command
{
    protected $signature = 'attachments:move-to-private {--dry-run : Tylko pokaż, co zostanie przeniesione}';

    protected $description = 'Przenosi pliki załączników z dysku public na prywatny dysk local';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $moved = $skipped = $missing = 0;

        foreach (Attachment::cursor() as $attachment) {
            if ($private->exists($attachment->path)) {
                $skipped++;
                continue;
            }
            if (! $public->exists($attachment->path)) {
                $missing++;
                $this->warn("Brak pliku: {$attachment->path} (załącznik #{$attachment->id})");
                continue;
            }
            if (! $this->option('dry-run')) {
                $private->writeStream($attachment->path, $public->readStream($attachment->path));
                $public->delete($attachment->path);
            }
            $moved++;
        }

        $this->info("Przeniesiono: {$moved}, pominięto (już prywatne): {$skipped}, brak pliku: {$missing}".
            ($this->option('dry-run') ? ' [dry-run – nic nie zmieniono]' : ''));

        return $missing > 0 ? self::FAILURE : self::SUCCESS;
    }
}
