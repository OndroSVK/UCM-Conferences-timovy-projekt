<?php

namespace App\Modules\Registration;

use App\Modules\Registration\Models\Registration;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;

/** M3 — participant profiles and registrations. Owner: B. */
final class RegistrationServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Short name in status_history.subject_type (40 characters); the class name does not fit on MariaDB.
        Relation::morphMap(['registration' => Registration::class]);
    }
}
