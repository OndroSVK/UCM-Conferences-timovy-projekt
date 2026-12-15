<?php

namespace App\Modules\AnsDatabase;

use App\Shared\Modules\ModuleServiceProvider;

/**
 * Bridge to the team's ANS database (database/sql/initDB.sql): runs the script and
 * imports its mock data into the application tables. Temporary (backend.md, ANS database).
 */
final class AnsDatabaseServiceProvider extends ModuleServiceProvider
{
}
