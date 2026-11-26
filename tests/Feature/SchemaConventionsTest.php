<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchemaConventionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Framework migrations are excluded because they are not part of the booking domain.
     */
    private const FRAMEWORK_MIGRATIONS = [
        '0001_01_01_000000_create_users_table.php',
        '0001_01_01_000001_create_cache_table.php',
        '0001_01_01_000002_create_jobs_table.php',
    ];

    private const FRAMEWORK_TABLES = [
        'migrations',
        'users',
        'password_reset_tokens',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
    ];

    public function test_project_migrations_do_not_use_enum_or_json_columns(): void
    {
        $violations = [];

        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (in_array(basename($file), self::FRAMEWORK_MIGRATIONS, true)) {
                continue;
            }

            $contents = file_get_contents($file);

            foreach (['->enum(', '->json(', '->jsonb('] as $forbidden) {
                if (str_contains($contents, $forbidden)) {
                    $violations[] = basename($file).' uses '.$forbidden;
                }
            }
        }

        $this->assertSame([], $violations, implode(PHP_EOL, $violations));
    }

    public function test_project_table_names_are_singular(): void
    {
        $tables = array_map(
            fn (object $row): string => array_values((array) $row)[0],
            DB::select('SHOW TABLES')
        );

        $violations = [];

        foreach ($tables as $table) {
            if (in_array($table, self::FRAMEWORK_TABLES, true)) {
                continue;
            }

            if (Str::endsWith($table, 's')) {
                $violations[] = $table;
            }
        }

        $this->assertSame([], $violations, 'Plural table names found: '.implode(', ', $violations));
    }
}
