<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class RecordSchedulerHeartbeat extends Command
{
    protected $signature = 'app:scheduler-heartbeat';
    protected $description = 'Record scheduler liveness in the configured shared cache';
    public function handle(): int
    {
        return Cache::put('phase1:scheduler:heartbeat', time(), 600) ? self::SUCCESS : self::FAILURE;
    }
}
