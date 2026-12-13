<?php

namespace App\Console\Commands;

use App\Modules\AnsDatabase\Support\AnsSqlScript;
use Illuminate\Console\Command;

/** Runs database/sql/initDB.sql again (ANS tables + mock data). The migration does it once. */
class InitializeDatabase extends Command
{
    protected $signature = 'ans:init';

    protected $description = 'Run database/sql/initDB.sql (ANS tables and mock data) on the MariaDB connection';

    public function handle(AnsSqlScript $script): int
    {
        if (! $script->supportsConnection()) {
            $this->error('initDB.sql needs a MariaDB/MySQL connection (DB_CONNECTION=mariadb).');

            return self::FAILURE;
        }

        $result = $script->run();

        $this->info("ANS database initialized ({$result['executed']} statements).");
        if ($result['skipped_tables'] !== []) {
            $this->warn('Skipped, the name is used by a Laravel table: '.implode(', ', $result['skipped_tables']));
        }
        $this->line('Load the data into the application with: php artisan ans:import');

        return self::SUCCESS;
    }
}
