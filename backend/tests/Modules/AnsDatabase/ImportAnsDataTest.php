<?php

use App\Modules\AnsDatabase\Actions\ImportAnsData;
use App\Modules\AnsDatabase\Support\AnsSqlScript;
use App\Modules\Auth\Actions\ResolvePostLoginDestination;
use App\Modules\Auth\Enums\LoginDestination;
use App\Modules\Auth\Models\User;
use App\Modules\Conferences\Models\Conference;
use App\Modules\Registration\Models\Registration;
use App\Shared\Auth\AccessControl;
use App\Shared\Auth\Permission;
use App\Shared\Auth\Role;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/*
 * The ANS tables are created here with the columns of database/sql/initDB.sql
 * (the script itself is MariaDB SQL and the suite runs on SQLite).
 */
function createAnsTables(): void
{
    Schema::create('person', function (Blueprint $t) {
        $t->increments('person_id');
        $t->string('first_name', 100);
        $t->string('last_name', 100);
        $t->string('title_prefix', 50)->nullable();
        $t->string('title_suffix', 50)->nullable();
        $t->string('email', 254)->unique();
        $t->string('organization', 200)->nullable();
        $t->string('department', 200)->nullable();
        $t->string('country', 100)->nullable();
    });
    Schema::create('conference', function (Blueprint $t) {
        $t->increments('conference_id');
        $t->string('name', 200);
        $t->text('description')->nullable();
    });
    Schema::create('edition', function (Blueprint $t) {
        $t->increments('edition_id');
        $t->unsignedInteger('conference_id');
        $t->unsignedSmallInteger('year');
        $t->string('location', 150)->nullable();
        $t->date('start_date');
        $t->date('end_date');
    });
    Schema::create('deadline', function (Blueprint $t) {
        $t->increments('deadline_id');
        $t->unsignedInteger('edition_id');
        $t->string('name', 150);
        $t->text('description')->nullable();
        $t->dateTime('start_datetime');
        $t->dateTime('end_datetime');
    });
    Schema::create('registration_categories', function (Blueprint $t) {
        $t->increments('category_id');
        $t->unsignedInteger('edition_id');
        $t->string('name', 100);
        $t->text('description')->nullable();
    });
    Schema::create('user_accounts', function (Blueprint $t) {
        $t->increments('user_id');
        $t->unsignedInteger('person_id')->unique();
        $t->string('password_hash');
        $t->string('account_status', 30)->default('active');
        $t->dateTime('created_at')->nullable();
    });
    Schema::create('role', function (Blueprint $t) {
        $t->increments('role_id');
        $t->string('name', 50)->unique();
        $t->text('description')->nullable();
    });
    Schema::create('user_role', function (Blueprint $t) {
        $t->unsignedInteger('user_id');
        $t->unsignedInteger('role_id');
        $t->primary(['user_id', 'role_id']);
    });
    Schema::create('registration', function (Blueprint $t) {
        $t->increments('registration_id');
        $t->unsignedInteger('person_id');
        $t->unsignedInteger('edition_id');
        $t->unsignedInteger('category_id');
        $t->dateTime('registration_date');
        $t->string('status', 30)->default('submitted');
    });
}

/** A subset of the mock data in initDB.sql (fictional people only). */
function seedAnsMockData(): void
{
    DB::table('conference')->insert(['conference_id' => 1, 'name' => 'ANS 2027 – Applied Informatics']);
    DB::table('edition')->insert(['edition_id' => 1, 'conference_id' => 1, 'year' => 2027, 'location' => 'Trnava, Slovakia', 'start_date' => '2027-05-20', 'end_date' => '2027-05-21']);
    DB::table('registration_categories')->insert([
        ['category_id' => 1, 'edition_id' => 1, 'name' => 'Registered speaker'],
        ['category_id' => 2, 'edition_id' => 1, 'name' => 'Poster author'],
        ['category_id' => 3, 'edition_id' => 1, 'name' => 'Passive participant'],
    ]);

    $people = [
        [1, 'Jana', 'Nováková', 'jana.novakova@example.test', 'active'],
        [2, 'Martin', 'Kováč', 'martin.kovac@example.test', 'active'],
        [3, 'Petra', 'Horváthová', 'petra.horvathova@example.test', 'active'],
        [4, 'Tomáš', 'Bielik', 'tomas.bielik@example.test', 'active'],
        [7, 'Eva', 'Poláková', 'eva.polakova@example.test', 'active'],
        [10, 'Zuzana', 'Malá', 'zuzana.mala@example.test', 'active'],
        [11, 'Filip', 'Černý', 'filip.cerny@example.test', 'blocked'],
    ];
    foreach ($people as [$id, $first, $last, $email, $status]) {
        DB::table('person')->insert(['person_id' => $id, 'first_name' => $first, 'last_name' => $last, 'email' => $email, 'organization' => $id === 7 ? null : 'UCM v Trnave', 'country' => 'Slovakia']);
        DB::table('user_accounts')->insert(['user_id' => $id, 'person_id' => $id, 'password_hash' => "MOCK_HASH_USER_{$id}", 'account_status' => $status]);
    }

    DB::table('role')->insert([
        ['role_id' => 1, 'name' => 'Superadmin'],
        ['role_id' => 2, 'name' => 'Organizer'],
        ['role_id' => 3, 'name' => 'Program Committee'],
        ['role_id' => 4, 'name' => 'Reviewer'],
        ['role_id' => 5, 'name' => 'Participant'],
    ]);
    DB::table('user_role')->insert([
        ['user_id' => 1, 'role_id' => 1], ['user_id' => 2, 'role_id' => 2], ['user_id' => 3, 'role_id' => 3],
        ['user_id' => 4, 'role_id' => 4], ['user_id' => 7, 'role_id' => 5], ['user_id' => 10, 'role_id' => 5],
        ['user_id' => 11, 'role_id' => 5],
    ]);

    DB::table('registration')->insert([
        ['registration_id' => 1, 'person_id' => 7, 'edition_id' => 1, 'category_id' => 1, 'registration_date' => '2026-11-05 09:15:00', 'status' => 'confirmed'],
        ['registration_id' => 4, 'person_id' => 10, 'edition_id' => 1, 'category_id' => 2, 'registration_date' => '2026-11-06 11:45:00', 'status' => 'pending'],
        ['registration_id' => 7, 'person_id' => 4, 'edition_id' => 1, 'category_id' => 3, 'registration_date' => '2026-11-08 10:10:00', 'status' => 'confirmed'],
        ['registration_id' => 5, 'person_id' => 11, 'edition_id' => 1, 'category_id' => 1, 'registration_date' => '2026-11-07 13:00:00', 'status' => 'confirmed'],
    ]);
}

beforeEach(function () {
    $this->travelTo('2026-12-01 10:00:00');
    createAnsTables();
    seedAnsMockData();
});

it('imports the ANS edition as a conference with its categories', function () {
    $result = app(ImportAnsData::class)->handle();

    $conference = Conference::query()->where('subdomain', 'ans2027')->firstOrFail();
    inConference($conference);

    expect($result['conferences'])->toBe(1)
        ->and($conference->name)->toBe('ANS 2027 – Applied Informatics')
        ->and($conference->venue)->toBe('Trnava, Slovakia')
        ->and($conference->starts_on->toDateString())->toBe('2027-05-20')
        ->and($conference->registration_deadline->toDateString())->toBe('2027-04-20')
        ->and($conference->participationCategories()->pluck('code')->map->value->all())
        ->toBe(['speaker', 'poster_author', 'passive_participant']);
});

it('imports active accounts with the seed password and their roles', function () {
    $result = app(ImportAnsData::class)->handle();
    $access = app(AccessControl::class);
    $conference = Conference::query()->where('subdomain', 'ans2027')->firstOrFail();

    $superadmin = User::query()->where('email', 'jana.novakova@example.test')->firstOrFail();
    $organizer = User::query()->where('email', 'martin.kovac@example.test')->firstOrFail();
    $committee = User::query()->where('email', 'petra.horvathova@example.test')->firstOrFail();

    expect($result['users'])->toBe(6)
        ->and(Hash::check((string) config('conferences.seed_password'), $superadmin->password))->toBeTrue()
        ->and($access->isSuperadmin($superadmin))->toBeTrue()
        ->and($access->conferenceRoles($organizer, $conference->id))->toBe([Role::Organizer])
        ->and($access->can($committee, Permission::SubmissionsDecide, $conference->id))->toBeTrue()
        ->and(app(ResolvePostLoginDestination::class)->handle($organizer))->toBe(LoginDestination::Admin)
        // Inactive account is not imported; reviewer role is not used in the prototype.
        ->and(User::query()->where('email', 'filip.cerny@example.test')->exists())->toBeFalse()
        ->and(collect($result['notes'])->contains(fn ($n) => str_contains($n, 'reviewer')))->toBeTrue();
});

it('imports registrations with category, status and profile', function () {
    $result = app(ImportAnsData::class)->handle();
    $conference = inConference(Conference::query()->where('subdomain', 'ans2027')->firstOrFail());

    $eva = User::query()->where('email', 'eva.polakova@example.test')->firstOrFail();
    $speaker = Registration::query()->where('user_id', $eva->id)->firstOrFail();
    $poster = Registration::query()->whereHas('user', fn ($q) => $q->where('email', 'zuzana.mala@example.test'))->firstOrFail();

    expect($result['registrations'])->toBe(3)
        ->and($speaker->category_code->value)->toBe('speaker')
        ->and($speaker->status->value)->toBe('confirmed')
        ->and($speaker->price_cents)->toBe(18000)
        ->and($speaker->created_at->toDateString())->toBe('2026-11-05')
        ->and($poster->status->value)->toBe('received')
        ->and(app(AccessControl::class)->isParticipant($eva))->toBeTrue()
        ->and(DB::table('participant_profiles')->where('user_id', $eva->id)->value('organization'))->toBe(ImportAnsData::MISSING)
        ->and(app(ResolvePostLoginDestination::class)->handle($eva))->toBe(LoginDestination::ParticipantPortal);
});

it('can run again without creating duplicates', function () {
    app(ImportAnsData::class)->handle();
    $second = app(ImportAnsData::class)->handle();

    expect($second['registrations'])->toBe(0)
        ->and(Conference::query()->count())->toBe(1)
        ->and(User::query()->count())->toBe(6);
});

it('takes deadlines from the ANS deadline table when present', function () {
    DB::table('deadline')->insert([
        'edition_id' => 1, 'name' => 'Registration deadline',
        'start_datetime' => '2026-11-01 00:00:00', 'end_datetime' => '2027-03-31 23:59:59',
    ]);

    app(ImportAnsData::class)->handle();

    expect(Conference::query()->where('subdomain', 'ans2027')->firstOrFail()->registration_deadline->toDateString())->toBe('2027-03-31');
});

it('maps ANS role names in English and Slovak', function () {
    expect(ImportAnsData::role('Program Committee'))->toBe(Role::ProgrammeCommittee)
        ->and(ImportAnsData::role('Organizátor'))->toBe(Role::Organizer)
        ->and(ImportAnsData::role('Superadmin'))->toBe(Role::Superadmin)
        ->and(ImportAnsData::role('Guest'))->toBeNull();
});

it('splits initDB.sql into statements with unique constraint names', function () {
    $script = app(AnsSqlScript::class);
    $statements = $script->statements(file_get_contents($script->path()));

    $creates = array_filter($statements, fn ($s) => str_starts_with($s, 'CREATE TABLE'));
    preg_match_all('/CONSTRAINT `(\w+)`/', implode("\n", $statements), $m);

    expect($creates)->toHaveCount(16)
        ->and(collect($statements)->contains(fn ($s) => str_starts_with($s, '--')))->toBeFalse()
        ->and($m[1])->toContain('edition_fk_parent_1', 'registration_fk_parent_3')
        ->and(count($m[1]))->toBe(count(array_unique($m[1])))
        ->and(AnsSqlScript::targetTable('DELETE FROM `submission_versions`'))->toBe('submission_versions');
});
