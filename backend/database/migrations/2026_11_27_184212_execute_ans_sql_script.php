<?php

use App\Modules\AnsDatabase\Support\AnsSqlScript;
use Illuminate\Database\Migrations\Migration;

/*
 * ANS tables and mock data from database/sql/initDB.sql (the file is kept as the team wrote it).
 * The Laravel side (statement splitting, constraint names, name clash) is in AnsSqlScript.
 * The application reads these data through AnsDatabase\Actions\ImportAnsData (db:seed, ans:import).
 */
return new class extends Migration
{
    public function up(): void
    {
        $script = app(AnsSqlScript::class);

        // The script is MariaDB SQL; the test suite runs on SQLite (phpunit.xml).
        if (! $script->supportsConnection()) {
            return;
        }

        $script->run();
    }

    public function down(): void
    {
        // The script is not rolled back automatically; migrate:fresh drops all tables.
    }
};
