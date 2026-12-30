<?php

namespace App\Auth;

use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SessionRegistry
{
    /**
     * Ends every session a given account is signed in on, for one realm.
     *
     * The sessions table has a single user_id column, and Laravel only ever
     * fills it from the default guard - with two guards it can no longer tell
     * the realms apart, and a student's id would read as an administrator's.
     * The login itself sits in the session payload under a key the guard
     * names itself, so that is what gets matched.
     *
     * @param  iterable<int|string>  $ids
     * @return int the number of sessions ended
     */
    public static function forget(Realm $realm, iterable $ids): int
    {
        $ids = collect($ids)->map(fn ($id): string => (string) $id)->all();

        if ($ids === []) {
            return 0;
        }

        $guard = Auth::guard($realm->guard());

        if (! $guard instanceof SessionGuard) {
            return 0;
        }

        return self::forgetWhere($guard->getName(), $ids);
    }

    /**
     * Ends the session that belongs to one session at the identity provider.
     *
     * @return int the number of sessions ended
     */
    public static function forgetSid(Realm $realm, string $sid): int
    {
        return $sid === '' ? 0 : self::forgetWhere($realm->sidKey(), [$sid]);
    }

    /**
     * @param  array<int, string>  $values
     */
    private static function forgetWhere(string $key, array $values): int
    {
        if (! Schema::hasTable('sessions')) {
            return 0;
        }

        $stale = [];

        foreach (DB::table('sessions')->select('id', 'payload')->cursor() as $session) {
            $payload = self::decode($session->payload);

            if (in_array((string) ($payload[$key] ?? ''), $values, true)) {
                $stale[] = $session->id;
            }
        }

        return $stale === []
            ? 0
            : DB::table('sessions')->whereIn('id', $stale)->delete();
    }

    /**
     * Unpacks a stored payload the way Illuminate\Session does: base64 from
     * the database handler, then the encryption and serialisation the session
     * config asks for.
     *
     * @return array<string, mixed>
     */
    private static function decode(string $payload): array
    {
        $data = base64_decode($payload, true);

        if ($data === false) {
            return [];
        }

        try {
            if (config('session.encrypt')) {
                $data = Crypt::decryptString($data);
            }

            $decoded = config('session.serialization') === 'json'
                ? json_decode($data, true)
                : unserialize($data, ['allowed_classes' => false]);
        } catch (\Throwable) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }
}
