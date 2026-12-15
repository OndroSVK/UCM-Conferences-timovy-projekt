<?php

namespace App\Console\Commands;

use App\Modules\AnsDatabase\Actions\ImportAnsData;
use Illuminate\Console\Command;

/** Loads users, roles, conferences and registrations from the ANS tables into the application. */
class ImportAnsDataCommand extends Command
{
    protected $signature = 'ans:import';

    protected $description = 'Import mock data from the ANS tables (initDB.sql) into the application tables';

    public function handle(ImportAnsData $import): int
    {
        if (! ImportAnsData::available()) {
            $this->error('ANS tables not found or empty. Run php artisan migrate (MariaDB) or php artisan ans:init first.');

            return self::FAILURE;
        }

        $result = $import->handle();

        $this->info("Imported: {$result['conferences']} conference(s), {$result['users']} user(s), {$result['roles']} role assignment(s), {$result['registrations']} new registration(s).");
        foreach ($result['notes'] as $note) {
            $this->warn($note);
        }
        $this->line('Log in with the ANS e-mails and the password from SEED_USER_PASSWORD (default: '.config('conferences.seed_password').').');

        return self::SUCCESS;
    }
}
