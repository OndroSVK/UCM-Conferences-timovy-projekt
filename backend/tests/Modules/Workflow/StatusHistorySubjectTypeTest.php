<?php

use App\Modules\Workflow\Models\StatusHistory;

// status_history.subject_type has 40 characters; SQLite does not enforce it, MariaDB does.
it('stores short subject types that fit the status_history column', function () {
    $conference = makeConference();
    registerParticipant($conference, 'speaker');
    inConference($conference);

    $types = StatusHistory::query()->distinct()->pluck('subject_type')->all();

    expect($types)->toEqualCanonicalizing(['registration', 'submission'])
        ->and(collect($types)->every(fn (string $type) => strlen($type) <= 40))->toBeTrue();
});
