<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Splits the single users table in two: "users" keeps the administrators
     * and the election commission, everyone else moves to "students".
     *
     * Who belongs where is decided by the OIDC groups claim already stored on
     * every row - the very claim the gates in AppServiceProvider read.
     */
    public function up(): void
    {
        $adminGroups = $this->adminGroups();

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('oidc_sub')->nullable()->unique();
            $table->string('username')->unique();
            $table->string('name');
            $table->string('firstname');
            $table->string('lastname');
            $table->string('email')->unique();
            $table->json('groups');
            $table->text('avatar')->nullable();
            $table->longText('oidc_token');
            $table->longText('oidc_refresh_token');
            $table->longText('oidc_id_token');
            $table->rememberToken();
            $table->timestamps();
        });

        $movers = DB::table('users')
            ->orderBy('id')
            ->get()
            ->reject(fn (object $user): bool => $this->belongsToAnyGroup($user, $adminGroups));

        foreach ($movers->chunk(500) as $chunk) {
            DB::table('students')->insert(
                $chunk->map(fn (object $user): array => Arr::except((array) $user, ['id']))->all()
            );

            DB::table('users')->whereIn('id', $chunk->pluck('id'))->delete();
        }

        // The login is kept in the session under a key built from the guard
        // name, and that name just changed from "web" to "admin"/"student".
        // The leftover rows could never authenticate again anyway, and a
        // moved student's user_id would now point at an unrelated row in
        // users - so everyone signs in once more.
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->delete();
        }
    }

    /**
     * Moves the students back into the users table. Should an account have
     * been created on either side in the meantime that collides with the
     * other's unique username or email, this fails loudly rather than
     * silently merging two people into one.
     */
    public function down(): void
    {
        if (Schema::hasTable('students')) {
            foreach (DB::table('students')->orderBy('id')->get()->chunk(500) as $chunk) {
                DB::table('users')->insert(
                    $chunk->map(fn (object $student): array => Arr::except((array) $student, ['id']))->all()
                );
            }
        }

        Schema::dropIfExists('students');

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->delete();
        }
    }

    /**
     * @return list<string>
     */
    private function adminGroups(): array
    {
        $groups = array_values(array_filter([
            config('app.group_admin'),
            config('app.group_election_commission'),
        ]));

        if ($groups === []) {
            throw new RuntimeException(
                'Refusing to split the users table: neither app.group_admin nor '
                .'app.group_election_commission is configured, so every single '
                .'administrator would be moved into the students table.'
            );
        }

        return $groups;
    }

    /**
     * @param  list<string>  $groups
     */
    private function belongsToAnyGroup(object $user, array $groups): bool
    {
        $claimed = json_decode($user->groups ?? '[]', true);

        return is_array($claimed) && array_intersect($groups, $claimed) !== [];
    }
};
