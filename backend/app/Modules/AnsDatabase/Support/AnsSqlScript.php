<?php

namespace App\Modules\AnsDatabase\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Runs the team's ANS schema and mock data (database/sql/initDB.sql) without changing
 * the file itself. Used by the migration execute_ans_sql_script and by `ans:init`.
 *
 * What it adds around the file, so that it works next to the Laravel tables:
 *  - statements run one by one, so an error is never swallowed (PDO multi-statements);
 *  - foreign key checks are off while the script runs, so DELETE + INSERT can be repeated;
 *  - constraint names get the table as a prefix (fk_parent_1 is repeated in the file,
 *    MariaDB requires constraint names unique in a database);
 *  - a table whose name is already used by a Laravel table with other columns
 *    (submission_versions) is left alone: no CREATE, DELETE or INSERT on it.
 */
final class AnsSqlScript
{
    public function path(): string
    {
        return database_path('sql/initDB.sql');
    }

    /** The script is MariaDB/MySQL SQL; tests run on SQLite and skip it. */
    public function supportsConnection(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mariadb', 'mysql'], true);
    }

    /**
     * @return array{executed: int, skipped_tables: list<string>}
     */
    public function run(): array
    {
        if (! File::exists($this->path())) {
            throw new RuntimeException("SQL file not found: {$this->path()}");
        }

        $statements = $this->statements(File::get($this->path()));
        $foreign = $this->tablesOwnedByLaravel($statements);
        $executed = 0;

        DB::statement('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($statements as $statement) {
                $table = self::targetTable($statement);
                if ($table !== null && in_array($table, $foreign, true)) {
                    continue;
                }

                DB::unprepared($statement);
                $executed++;
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        }

        return ['executed' => $executed, 'skipped_tables' => $foreign];
    }

    /**
     * Splits the file into single statements without comments and with unique constraint names.
     *
     * @return list<string>
     */
    public function statements(string $sql): array
    {
        $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
        $sql = str_replace("\r\n", "\n", $sql);

        $lines = array_filter(explode("\n", $sql), fn (string $line) => ! str_starts_with(ltrim($line), '--'));
        $parts = preg_split('/;\s*(?:\n|$)/', implode("\n", $lines)) ?: [];

        $statements = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part !== '') {
                $statements[] = self::uniqueConstraintNames($part);
            }
        }

        return $statements;
    }

    /** Table a CREATE TABLE / DELETE FROM / INSERT INTO statement works on. */
    public static function targetTable(string $statement): ?string
    {
        if (preg_match('/^(?:CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|DELETE\s+FROM|INSERT\s+INTO)\s+`?(\w+)`?/i', $statement, $m)) {
            return $m[1];
        }

        return null;
    }

    private static function uniqueConstraintNames(string $statement): string
    {
        if (! preg_match('/^CREATE\s+TABLE/i', $statement)) {
            return $statement;
        }

        $table = self::targetTable($statement);

        return preg_replace_callback(
            '/CONSTRAINT\s+`(\w+)`/i',
            fn (array $m) => str_starts_with($m[1], $table.'_') ? $m[0] : "CONSTRAINT `{$table}_{$m[1]}`",
            $statement,
        ) ?? $statement;
    }

    /**
     * Tables of the script whose name already exists without the script's first column,
     * i.e. a Laravel table of the same name.
     *
     * @param  list<string>  $statements
     * @return list<string>
     */
    private function tablesOwnedByLaravel(array $statements): array
    {
        $foreign = [];

        foreach ($statements as $statement) {
            if (! preg_match('/^CREATE\s+TABLE[^(]*\(\s*`(\w+)`/i', $statement, $m)) {
                continue;
            }

            $table = self::targetTable($statement);
            if ($table !== null && Schema::hasTable($table) && ! Schema::hasColumn($table, $m[1])) {
                $foreign[] = $table;
            }
        }

        return $foreign;
    }
}
