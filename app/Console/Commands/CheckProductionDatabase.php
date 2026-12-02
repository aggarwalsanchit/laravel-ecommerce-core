<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class CheckProductionDatabase extends Command
{
    protected $signature = 'app:check-database {--require-tls : Require encrypted MySQL session}';
    protected $description = 'Check MySQL connectivity without printing credentials or changing data';

    public function handle(): int
    {
        try {
            $connection = DB::connection();
            if (!in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
                $this->error('Expected a MySQL or MariaDB connection.');
                return self::FAILURE;
            }
            $connection->selectOne('SELECT 1 AS connection_check');
            $this->info('Database connection successful.');
            $row = (array) $connection->selectOne("SHOW SESSION STATUS LIKE 'Ssl_cipher'");
            $encrypted = !empty($row['Value']);
            $this->line('TLS encryption: '.($encrypted ? 'active' : 'not detected'));
            if ($this->option('require-tls') && !$encrypted) {
                $this->error('TLS required but not detected.');
                return self::FAILURE;
            }
            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Database check failed. Review private connection configuration and server access.');
            return self::FAILURE;
        }
    }
}
