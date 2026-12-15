<?php

namespace App\Modules\Submissions;

use App\Modules\Submissions\Models\Submission;
use App\Shared\Modules\ModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;

/** M5 — submissions, versions, committee decisions. Owner: B (decision with C). */
final class SubmissionsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Short name in status_history.subject_type (40 characters); the class name does not fit on MariaDB.
        Relation::morphMap(['submission' => Submission::class]);
    }
}
