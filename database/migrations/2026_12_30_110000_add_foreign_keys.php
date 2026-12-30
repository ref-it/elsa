<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Table => column => [referenced table, what deleting that row does].
     *
     * An election takes everything belonging to it along. Committees, courses
     * and faculties are shared between elections, so they cannot be deleted
     * while a candidate or a result still refers to them. Without its list, a
     * candidate stays and simply has none.
     */
    private const array KEYS = [
        'lists' => [
            'election' => ['elections', 'cascade'],
            'committee' => ['committees', 'cascade'],
        ],
        'questions' => [
            'election' => ['elections', 'cascade'],
            'committee' => ['committees', 'cascade'],
        ],
        'results' => [
            'election' => ['elections', 'cascade'],
            'committee' => ['committees', 'restrict'],
        ],
        'candidates' => [
            'election' => ['elections', 'cascade'],
            'committee' => ['committees', 'restrict'],
            'course' => ['courses', 'restrict'],
            'faculty' => ['faculties', 'restrict'],
            'list' => ['lists', 'set null'],
        ],
    ];

    public function up(): void
    {
        // Before anything is altered: MariaDB cannot roll back a half-done
        // schema change.
        $this->refuseOrphans();

        // A list that no longer exists already counts as none.
        DB::table('candidates')
            ->whereNotNull('list')
            ->whereNotIn('list', DB::table('lists')->select('id'))
            ->update(['list' => null]);

        foreach (self::KEYS as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                foreach ($columns as $column => [$parent, $onDelete]) {
                    $blueprint->unsignedBigInteger($column)->nullable($onDelete === 'set null')->change();
                }
            });

            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                foreach ($columns as $column => [$parent, $onDelete]) {
                    $blueprint->foreign($column)->references('id')->on($parent)->onDelete($onDelete);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::KEYS) as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                foreach (array_keys($columns) as $column) {
                    $blueprint->dropForeign([$column]);
                }
            });

            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns): void {
                foreach ($columns as $column => [$parent, $onDelete]) {
                    // MariaDB keeps the index it needed for the key.
                    if (Schema::hasIndex($table, "{$table}_{$column}_foreign")) {
                        $blueprint->dropIndex("{$table}_{$column}_foreign");
                    }

                    $blueprint->integer($column)->nullable($onDelete === 'set null')->change();
                }
            });
        }
    }

    /**
     * Rows pointing nowhere may hold votes or a candidacy, so what becomes of
     * them is not for a migration to decide.
     */
    private function refuseOrphans(): void
    {
        $orphans = [];

        foreach (self::KEYS as $table => $columns) {
            foreach ($columns as $column => [$parent, $onDelete]) {
                if ($onDelete === 'set null') {
                    continue;
                }

                $ids = DB::table($table)
                    ->whereNotIn($column, DB::table($parent)->select('id'))
                    ->orderBy('id')
                    ->pluck('id');

                if ($ids->isNotEmpty()) {
                    $orphans[] = "{$table}.{$column} -> {$parent}: id ".$ids->implode(', ');
                }
            }
        }

        if ($orphans !== []) {
            throw new RuntimeException(
                'Refusing to add foreign keys: these rows refer to records that no longer exist. '
                ."Correct or delete them, then migrate again.\n".implode("\n", $orphans)
            );
        }
    }
};
