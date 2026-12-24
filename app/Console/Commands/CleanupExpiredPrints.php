<?php

namespace App\Console\Commands;

use App\Models\PrintLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupExpiredPrints extends Command
{
    protected $signature = 'prints:cleanup';

    protected $description = 'Delete temporary print files older than ten minutes';

    public function handle(): int
    {
        $cutoff = now()->subMinutes(10)->getTimestamp();
        $deleted = 0;

        foreach (Storage::disk('local')->allFiles('temp_prints') as $path) {
            if (Storage::disk('local')->lastModified($path) < $cutoff) {
                Storage::disk('local')->delete($path);
                $deleted++;
            }
        }

        PrintLog::query()
            ->where('status', 'received')
            ->where('created_at', '<=', now()->subMinutes(10))
            ->update(['status' => 'expired']);

        $this->info("Deleted {$deleted} expired temporary print file(s).");

        return self::SUCCESS;
    }
}
