<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TABLES = ['users', 'students'];

    /**
     * Drops the access and refresh tokens, which nothing ever read, and
     * encrypts the id token, which the logout still needs.
     */
    public function up(): void
    {
        foreach (self::TABLES as $table) {
            foreach (DB::table($table)->select('id', 'oidc_id_token')->orderBy('id')->get() as $account) {
                if (! $this->isEncrypted($account->oidc_id_token)) {
                    DB::table($table)->where('id', $account->id)->update([
                        'oidc_id_token' => Crypt::encryptString($account->oidc_id_token),
                    ]);
                }
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn(['oidc_token', 'oidc_refresh_token']);
            });
        }
    }

    /**
     * The dropped tokens are gone; the columns come back empty.
     */
    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->longText('oidc_token')->nullable();
                $blueprint->longText('oidc_refresh_token')->nullable();
            });

            foreach (DB::table($table)->select('id', 'oidc_id_token')->orderBy('id')->get() as $account) {
                if ($this->isEncrypted($account->oidc_id_token)) {
                    DB::table($table)->where('id', $account->id)->update([
                        'oidc_id_token' => Crypt::decryptString($account->oidc_id_token),
                    ]);
                }
            }
        }
    }

    /**
     * Lets a run that was interrupted halfway be repeated.
     */
    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }
};
