<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\{Cache, DB, Schema};
use Illuminate\Database\Migrations\Migrator;

class CheckDeployment extends Command
{
    protected $signature = 'app:check-deployment {--monitor : Also require a recent scheduler heartbeat and no failed jobs}';
    protected $description = 'Read-only deployment checks; does not certify commercial readiness';

    public function handle(Migrator $migrator): int
    {
        $checks = [];
        foreach (['pdo_mysql','mbstring','curl','gd','dom','fileinfo','openssl','zip','xml'] as $extension) {
            $checks['PHP extension '.$extension] = extension_loaded($extension);
        }
        $checks['GD WebP support'] = function_exists('imagewebp');
        $checks['Dompdf dependency'] = class_exists(\Dompdf\Dompdf::class);
        foreach (['app/public','app/private','framework/cache','framework/sessions','framework/views','logs'] as $directory) {
            $checks['Writable storage/'.$directory] = is_dir(storage_path($directory)) && is_writable(storage_path($directory));
        }
        $checks['Writable bootstrap/cache'] = is_writable(base_path('bootstrap/cache'));
        $target = realpath(storage_path('app/public'));
        $checks['Public storage link points only to public uploads'] = $target !== false && is_link(public_path('storage')) && realpath(public_path('storage')) === $target;
        $checks['No development Vite hot file'] = !is_file(public_path('hot'));
        $checks['Payment configuration uses permitted test gateway or is disabled'] = !config('razorpay.enabled') || app(\App\Services\RazorpayService::class)->enabled();
        $checks['Hosted production is explicitly demo-only'] = !app()->isProduction() || config('release.hosted_demo');
        $checks['No production settlement simulations or Route test transfers'] = !app()->isProduction() || (!config('settlements.simulation_enabled') && !config('settlements.route_test_enabled'));
        $checks['Production SMTP transport (no log/array fallback)'] = !app()->isProduction() || (config('mail.default') === 'smtp' && filled(config('mail.mailers.smtp.host')) && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL) !== false);
        $checks['Database queue retry_after exceeds 60s worker timeout'] = config('queue.default') !== 'database' || (int)config('queue.connections.database.retry_after') > 60;
        try {
            DB::connection()->getPdo();
            $checks['Database connection'] = true;
            foreach (['migrations','sessions','cache','cache_locks','jobs','failed_jobs','checkout_payment_attempts','shop_daily_engagement','notification_email_deliveries'] as $table) {
                $checks['Table '.$table] = Schema::hasTable($table);
            }
            $checks['All application migrations applied'] = $migrator->repositoryExists() && !array_diff(array_keys($migrator->getMigrationFiles(array_merge([database_path('migrations')],$migrator->paths()))), $migrator->getRepository()->getRan());
            if ($this->option('monitor')) {
                $heartbeat = (int)Cache::get('phase1:scheduler:heartbeat', 0);
                $checks['Scheduler heartbeat within five minutes'] = $heartbeat > 0 && abs(time() - $heartbeat) <= 300;
                $checks['No unresolved failed queue jobs'] = Schema::hasTable('failed_jobs') && !DB::table('failed_jobs')->exists();
                $checks['No interrupted email sends older than one hour'] = Schema::hasTable('notification_email_deliveries') && !DB::table('notification_email_deliveries')->where('status','sending')->where('updated_at','<',now()->subHour())->exists();
            }
        } catch (\Throwable $exception) {
            $checks['Database or monitoring checks completed'] = false;
        }
        foreach ($checks as $name => $ok) $this->line(($ok ? 'PASS ' : 'FAIL ').$name);
        $this->warn('These checks do not prove inbox delivery, queue execution, payout safety, backup restoration, or commercial readiness.');
        return in_array(false, array_map(fn($v)=>(bool)$v,$checks), true) ? self::FAILURE : self::SUCCESS;
    }
}
