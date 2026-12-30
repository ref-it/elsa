<?php

namespace App\Support;

use App\Auth\Realm;
use Illuminate\Support\Facades\DB;

/**
 * Writes the administration's changes together with a record of who made them.
 *
 * Change and record share a transaction, so neither exists without the other.
 */
class AuditLog
{
    /**
     * Columns of which only the fact that they changed is recorded. The log
     * outlives the candidacy and must not turn into a second copy of it.
     */
    private const array PERSONAL = [
        'candidates' => ['firstname', 'lastname', 'email', 'answers', 'picture'],
    ];

    private const array IGNORED = ['id', 'created_at', 'updated_at'];

    /**
     * @param  array<string, mixed>  $values
     */
    public static function insert(string $table, array $values): int
    {
        return DB::transaction(function () use ($table, $values): int {
            $id = DB::table($table)->insertGetId($values);

            self::record('created', $table, $id, [], self::row($table, $id));

            return $id;
        });
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function update(string $table, int $id, array $values): void
    {
        DB::transaction(function () use ($table, $id, $values): void {
            $before = self::row($table, $id, lock: true);

            DB::table($table)->where('id', $id)->update($values);

            self::record('updated', $table, $id, $before, self::row($table, $id));
        });
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(string $table, int $id, bool $lock = false): array
    {
        return (array) DB::table($table)->where('id', $id)->lock($lock)->first();
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private static function record(string $action, string $table, int $id, array $before, array $after): void
    {
        $changes = [];

        foreach ($after as $column => $value) {
            $old = $before[$column] ?? null;

            if ($old === $value || in_array($column, self::IGNORED, true)) {
                continue;
            }

            $changes[$column] = in_array($column, self::PERSONAL[$table] ?? [], true)
                ? 'changed'
                : ['old' => $old, 'new' => $value];
        }

        if ($changes === []) {
            return;
        }

        $admin = Realm::Admin->user();

        DB::table('audit_log')->insert([
            'user_id' => $admin?->id,
            'username' => $admin?->username,
            'action' => $action,
            'record_table' => $table,
            'record_id' => $id,
            'changes' => json_encode($changes),
            'created_at' => now(),
        ]);
    }
}
