<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CountryStateCitySeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Starting country, state and city import...');

        if (DB::table('countries')->exists() || DB::table('states')->exists() || DB::table('cities')->exists()) {
            throw new RuntimeException('Location import requires empty location tables. Existing locations are preserved.');
        }
        DB::transaction(function () {
            $this->importSqlInserts('countries');
            $this->importSqlInserts('states');
            if (!DB::table('countries')->exists() || !DB::table('states')->exists()) {
                throw new RuntimeException('Location import produced no records.');
            }
        });
    }

    private function importSqlInserts(string $table): void
    {
        $sqlPath = database_path("sql/{$table}.sql");

        if (!file_exists($sqlPath)) {
            throw new RuntimeException(
                "SQL file not found: {$sqlPath}"
            );
        }

        $this->command->info("Importing {$table}...");

        $sql = file_get_contents($sqlPath);

        if ($sql === false) {
            throw new RuntimeException(
                "Unable to read SQL file: {$sqlPath}"
            );
        }

        $statement = '';
        $insideString = false;
        $escaped = false;
        $length = strlen($sql);
        $insertCount = 0;

        // Split SQL statements without breaking semicolons inside strings.
        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];

            $statement .= $char;

            if ($insideString) {
                if ($escaped) {
                    $escaped = false;
                    continue;
                }

                if ($char === '\\') {
                    $escaped = true;
                    continue;
                }

                if ($char === "'") {
                    // SQL also permits doubled single quotes: ''
                    if ($i + 1 < $length && $sql[$i + 1] === "'") {
                        $statement .= $sql[++$i];
                    } else {
                        $insideString = false;
                    }
                }

                continue;
            }

            if ($char === "'") {
                $insideString = true;
                continue;
            }

            if ($char === ';') {
                $query = trim($statement);
                $statement = '';

                // Execute INSERT statements only.
                if (
                    preg_match(
                        '/^INSERT\s+INTO\s+`?' . preg_quote($table, '/') . '`?\s/i',
                        $query
                    )
                ) {
                    DB::unprepared($query);
                    $insertCount++;
                }
            }
        }

        // A non-empty unfinished statement usually means a malformed dump.
        if (trim($statement) !== '') {
            $this->command->warn(
                "The SQL file for {$table} has an unfinished final statement."
            );
        }

        $this->command->info(
            "{$table}: processed {$insertCount} INSERT statements. " .
            "Rows now in table: " . DB::table($table)->count()
        );
    }
}
