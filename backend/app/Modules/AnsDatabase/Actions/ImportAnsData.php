<?php

namespace App\Modules\AnsDatabase\Actions;

use App\Modules\Auth\Actions\CreateUserAccount;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Models\UserRole;
use App\Modules\Conferences\Enums\ParticipationCategoryCode;
use App\Modules\Conferences\Enums\SubmissionRequirement;
use App\Modules\Conferences\Models\Conference;
use App\Modules\Conferences\Models\ConferenceAssignment;
use App\Modules\Conferences\Models\ParticipationCategory;
use App\Modules\Registration\Actions\CreateRegistration;
use App\Modules\Registration\Actions\UpdateParticipantProfile;
use App\Modules\Registration\Models\Registration;
use App\Modules\Workflow\Actions\ChangeStatus;
use App\Modules\Workflow\Enums\RegistrationStatus;
use App\Modules\Workflow\Enums\StatusCategory;
use App\Shared\Actions\Action;
use App\Shared\Auth\Role;
use App\Shared\Conference\ConferenceContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Bridge from the team's ANS tables (database/sql/initDB.sql) to the tables the
 * application works with. PROPOSAL: temporary until the team agrees on one schema
 * (docs/backend.md, section ANS database).
 *
 * Reads: conference, edition, deadline, registration_categories, person, user_accounts,
 * role, user_role, registration. Writes only through the owning models and actions.
 * Repeatable: conferences are matched by subdomain, users by e-mail, registrations
 * by conference + user; nothing is created twice.
 *
 * Values the ANS schema does not have are filled with test placeholders (prices as in
 * the demo seed, test IBAN, "—" for billing address). ANS mock password hashes
 * (MOCK_HASH_*) are replaced by config('conferences.seed_password'); a real bcrypt/argon
 * hash is kept.
 */
final class ImportAnsData extends Action
{
    /** Placeholder for required values the ANS schema does not store. */
    public const MISSING = '—';

    private const TEST_PRICES = [
        'speaker' => 18000,
        'poster_author' => 12000,
        'passive_participant' => 9000,
    ];

    /** @var list<string> */
    private array $notes = [];

    public function __construct(
        private readonly ConferenceContext $context,
        private readonly CreateUserAccount $createAccount,
        private readonly UpdateParticipantProfile $updateProfile,
        private readonly CreateRegistration $createRegistration,
        private readonly ChangeStatus $changeStatus,
    ) {
    }

    /** The ANS tables exist and contain people (migration on MariaDB, or ans:init). */
    public static function available(): bool
    {
        foreach (['person', 'user_accounts', 'conference', 'edition'] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return DB::table('person')->exists();
    }

    /**
     * @return array{conferences: int, users: int, roles: int, registrations: int, notes: list<string>}
     */
    public function handle(): array
    {
        $this->notes = [];

        if (! self::available()) {
            return ['conferences' => 0, 'users' => 0, 'roles' => 0, 'registrations' => 0, 'notes' => ['ANS tables not found or empty.']];
        }

        $conferences = $this->importConferences();
        $users = $this->importUsers();
        $roles = $this->importRoles($users, $conferences);
        $registrations = $this->importRegistrations($users, $conferences);

        return [
            'conferences' => count($conferences),
            'users' => count($users),
            'roles' => $roles,
            'registrations' => $registrations,
            'notes' => $this->notes,
        ];
    }

    /**
     * ANS conference + edition → one Conference (one edition) with its categories.
     *
     * @return array<int, array{conference: Conference, categories: array<int, string>}> by edition_id
     */
    private function importConferences(): array
    {
        $result = [];

        $editions = DB::table('edition')
            ->join('conference', 'conference.conference_id', '=', 'edition.conference_id')
            ->orderBy('edition.edition_id')
            ->get(['edition.*', 'conference.name as conference_name']);

        foreach ($editions as $edition) {
            $start = Carbon::parse($edition->start_date);
            $deadlines = $this->deadlines((int) $edition->edition_id, $start);
            $name = str_contains($edition->conference_name, (string) $edition->year)
                ? $edition->conference_name
                : "{$edition->conference_name} {$edition->year}";

            $conference = Conference::query()->updateOrCreate(
                ['subdomain' => $this->subdomain($edition->conference_name, (int) $edition->year)],
                [
                    'name' => Str::limit($name, 255, ''),
                    'year' => (int) $edition->year,
                    'venue' => $edition->location,
                    'starts_on' => $start->toDateString(),
                    'ends_on' => Carbon::parse($edition->end_date)->toDateString(),
                    'registration_deadline' => $deadlines['registration'],
                    'payment_deadline' => $deadlines['payment'],
                    'submission_deadline' => $deadlines['submission'],
                    // Not in the ANS schema: test values as in the demo seed.
                    'currency' => 'EUR',
                    'iban' => 'SK3112000000198742637541', // test IBAN, not a real account
                    'bic' => 'TESTSKBX',
                    'payee_name' => 'Example Faculty (test)',
                    'issuer_name' => 'Example Faculty (test)',
                    'issuer_address' => 'Example Street 1, 917 01 Trnava, Slovakia',
                ],
            );

            $result[(int) $edition->edition_id] = [
                'conference' => $conference,
                'categories' => $this->importCategories($conference, (int) $edition->edition_id),
            ];
        }

        return $result;
    }

    /**
     * Deadlines from the ANS deadline table by name, otherwise derived from the start date.
     *
     * @return array{registration: string, payment: string, submission: string}
     */
    private function deadlines(int $editionId, Carbon $start): array
    {
        $result = [
            'registration' => $start->copy()->subMonth()->toDateString(),
            'payment' => $start->copy()->subWeeks(2)->toDateString(),
            'submission' => $start->copy()->subMonths(2)->toDateString(),
        ];

        if (! Schema::hasTable('deadline')) {
            return $result;
        }

        foreach (DB::table('deadline')->where('edition_id', $editionId)->get() as $deadline) {
            $name = Str::lower(Str::ascii($deadline->name));
            $key = match (true) {
                str_contains($name, 'regist') => 'registration',
                str_contains($name, 'pay') || str_contains($name, 'platb') => 'payment',
                str_contains($name, 'submi') || str_contains($name, 'prispev') || str_contains($name, 'abstract') => 'submission',
                default => null,
            };

            if ($key !== null) {
                $result[$key] = Carbon::parse($deadline->end_datetime)->toDateString();
            }
        }

        return $result;
    }

    /** "ANS 2027 – Applied Informatics" + 2027 → "ans2027" (conference address ans2027.<domain>). */
    private function subdomain(string $conferenceName, int $year): string
    {
        $prefix = Str::lower(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii(strtok($conferenceName, ' -–') ?: '')) ?? '');

        return Str::limit(($prefix !== '' ? $prefix : 'conference').$year, 63, '');
    }

    /**
     * @return array<int, string> ANS category_id → category code
     */
    private function importCategories(Conference $conference, int $editionId): array
    {
        $map = [];
        $rows = DB::table('registration_categories')->where('edition_id', $editionId)->orderBy('category_id')->get();

        foreach ($rows as $sort => $row) {
            $code = $this->categoryCode($row->name);

            $this->context->runForConference($conference->id, fn () => ParticipationCategory::query()->firstOrCreate(
                ['conference_id' => $conference->id, 'code' => $code->value],
                [
                    'name' => Str::limit($row->name, 255, ''),
                    'price_cents' => self::TEST_PRICES[$code->value],
                    'submission_requirement' => match ($code) {
                        ParticipationCategoryCode::Speaker => SubmissionRequirement::Abstract->value,
                        ParticipationCategoryCode::PosterAuthor => SubmissionRequirement::Poster->value,
                        ParticipationCategoryCode::PassiveParticipant => SubmissionRequirement::None->value,
                    },
                    'sort' => $sort,
                ],
            ));

            $map[(int) $row->category_id] = $code->value;
        }

        return $map;
    }

    private function categoryCode(string $name): ParticipationCategoryCode
    {
        $name = Str::lower(Str::ascii($name));

        return match (true) {
            str_contains($name, 'poster') => ParticipationCategoryCode::PosterAuthor,
            str_contains($name, 'speaker') || str_contains($name, 'prednas') || str_contains($name, 'aktiv') => ParticipationCategoryCode::Speaker,
            default => ParticipationCategoryCode::PassiveParticipant,
        };
    }

    /**
     * Active ANS accounts → users with a profile.
     *
     * @return array<int, array{user: User, ans_user_id: int, country: ?string}> by person_id
     */
    private function importUsers(): array
    {
        $result = [];
        $password = (string) config('conferences.seed_password');

        $rows = DB::table('person')
            ->join('user_accounts', 'user_accounts.person_id', '=', 'person.person_id')
            ->orderBy('person.person_id')
            ->get(['person.*', 'user_accounts.user_id', 'user_accounts.password_hash', 'user_accounts.account_status']);

        foreach ($rows as $row) {
            if (Str::lower((string) $row->account_status) !== 'active') {
                $this->notes[] = "Account of {$row->email} is not active ({$row->account_status}), skipped.";

                continue;
            }

            $email = Str::lower(trim($row->email));
            $user = User::query()->where('email', $email)->first();

            if ($user === null) {
                $user = User::query()->forceCreate([
                    'name' => trim("{$row->first_name} {$row->last_name}"),
                    'email' => $email,
                    // A real hash is kept; ANS mock values (MOCK_HASH_*) get the local seed password.
                    'password' => $this->isRealHash((string) $row->password_hash) ? $row->password_hash : $password,
                    'email_verified_at' => now(),
                ]);
            }

            $this->updateProfile->handle($user, [
                'first_name' => $row->first_name,
                'last_name' => $row->last_name,
                'title_before' => $row->title_prefix,
                'title_after' => $row->title_suffix,
                'organization' => $row->organization ?: self::MISSING,
            ]);

            $result[(int) $row->person_id] = ['user' => $user, 'ans_user_id' => (int) $row->user_id, 'country' => $row->country];
        }

        return $result;
    }

    private function isRealHash(string $hash): bool
    {
        return str_starts_with($hash, '$2y$') || str_starts_with($hash, '$argon2');
    }

    /**
     * ANS roles → global roles (superadmin, participant) or a staff role in every
     * imported conference (organizer, programme committee).
     *
     * @param  array<int, array{user: User, ans_user_id: int, country: ?string}>  $users
     * @param  array<int, array{conference: Conference, categories: array<int, string>}>  $conferences
     */
    private function importRoles(array $users, array $conferences): int
    {
        if (! Schema::hasTable('user_role') || ! Schema::hasTable('role')) {
            return 0;
        }

        $byAnsUser = [];
        foreach ($users as $entry) {
            $byAnsUser[$entry['ans_user_id']] = $entry['user'];
        }

        $count = 0;
        $rows = DB::table('user_role')->join('role', 'role.role_id', '=', 'user_role.role_id')->get(['user_role.user_id', 'role.name']);

        foreach ($rows as $row) {
            $user = $byAnsUser[(int) $row->user_id] ?? null;
            if ($user === null) {
                continue;
            }

            $role = self::role($row->name);

            if ($role === null) {
                $this->notes[] = "Unknown ANS role \"{$row->name}\" of {$user->email}, skipped.";

                continue;
            }

            // Prototype: reviewer and economist have no permissions yet (Role::permissions),
            // an assignment would send the account to an empty admin.
            if (in_array($role, [Role::Reviewer, Role::Economist], true)) {
                $this->notes[] = "Role {$role->value} of {$user->email} is not used in the prototype, skipped.";

                continue;
            }

            if (! $role->isConferenceScoped()) {
                UserRole::query()->firstOrCreate(['user_id' => $user->id, 'role' => $role->value]);
                $count++;

                continue;
            }

            foreach ($conferences as $entry) {
                $conferenceId = $entry['conference']->id;
                $this->context->runForConference($conferenceId, fn () => ConferenceAssignment::query()->firstOrCreate(
                    ['conference_id' => $conferenceId, 'user_id' => $user->id, 'role' => $role->value],
                ));
                $count++;
            }
        }

        return $count;
    }

    /** ANS role name (English or Slovak) → application role. */
    public static function role(string $name): ?Role
    {
        $key = trim(preg_replace('/[^a-z]+/', '_', Str::lower(Str::ascii($name))) ?? '', '_');

        return match ($key) {
            'superadmin', 'super_admin', 'admin', 'administrator' => Role::Superadmin,
            'organizer', 'organiser', 'organizator' => Role::Organizer,
            'program_committee', 'programme_committee', 'programovy_vybor' => Role::ProgrammeCommittee,
            'reviewer', 'recenzent' => Role::Reviewer,
            'economist', 'ekonom' => Role::Economist,
            'participant', 'ucastnik' => Role::Participant,
            default => null,
        };
    }

    /**
     * ANS registrations → registrations through CreateRegistration (price, VS, statuses,
     * submission record), then the ANS status through ChangeStatus.
     *
     * @param  array<int, array{user: User, ans_user_id: int, country: ?string}>  $users
     * @param  array<int, array{conference: Conference, categories: array<int, string>}>  $conferences
     */
    private function importRegistrations(array $users, array $conferences): int
    {
        if (! Schema::hasTable('registration')) {
            return 0;
        }

        $count = 0;

        foreach (DB::table('registration')->orderBy('registration_id')->get() as $row) {
            $entry = $users[(int) $row->person_id] ?? null;
            $target = $conferences[(int) $row->edition_id] ?? null;
            $category = $target['categories'][(int) $row->category_id] ?? null;

            if ($entry === null || $target === null || $category === null) {
                $this->notes[] = "Registration {$row->registration_id}: person, edition or category not imported, skipped.";

                continue;
            }

            $user = $entry['user'];
            $conference = $target['conference'];

            $exists = $this->context->runForConference($conference->id, fn () => Registration::query()->where('user_id', $user->id)->exists());
            if ($exists) {
                continue;
            }

            try {
                $this->createAccount->ensureParticipantRole($user);

                $registration = $this->createRegistration->handle($user, $conference, [
                    'category' => $category,
                    'industry' => null,
                    'billing_type' => 'participant',
                    'billing_name' => $user->name,
                    'billing_street' => self::MISSING,
                    'billing_city' => self::MISSING,
                    'billing_postal_code' => self::MISSING,
                    'billing_country' => $entry['country'] ?: self::MISSING,
                ], newAccount: false);

                $this->context->runForConference($conference->id, function () use ($registration, $row) {
                    $status = match (Str::lower((string) $row->status)) {
                        'confirmed', 'potvrdena' => RegistrationStatus::Confirmed,
                        'cancelled', 'canceled', 'zrusena' => RegistrationStatus::Cancelled,
                        default => null, // submitted / pending stay "received"
                    };

                    if ($status !== null) {
                        $this->changeStatus->handle($registration, StatusCategory::Registration, $status, null, 'Imported from the ANS database');
                    }

                    // Keep the original registration date for lists and exports.
                    Registration::query()->whereKey($registration->id)->update(['created_at' => Carbon::parse($row->registration_date)]);
                });

                $count++;
            } catch (Throwable $e) {
                $this->notes[] = "Registration {$row->registration_id} ({$user->email}): {$e->getMessage()}";
            }
        }

        return $count;
    }
}
