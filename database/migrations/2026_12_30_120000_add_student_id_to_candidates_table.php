<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ties a candidacy to an account instead of an email address, which may
     * change or be given to somebody else.
     *
     * Empty for a candidate who has never signed in; see
     * App\Models\Student::claimCandidacies(). An account with a candidacy
     * cannot be deleted - the candidacy would otherwise be up for claiming.
     */
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table): void {
            $table->foreignId('student_id')->nullable()->after('id')->constrained('students')->restrictOnDelete();
        });

        // Compared in PHP: the database's collation treats "ü" and "u" alike.
        $students = DB::table('students')
            ->pluck('id', 'email')
            ->mapWithKeys(fn (int $id, string $email): array => [mb_strtolower($email) => $id]);

        foreach (DB::table('candidates')->select('id', 'email')->orderBy('id')->get() as $candidate) {
            $student = $students->get(mb_strtolower($candidate->email));

            if ($student !== null) {
                DB::table('candidates')->where('id', $candidate->id)->update(['student_id' => $student]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('student_id');
        });
    }
};
