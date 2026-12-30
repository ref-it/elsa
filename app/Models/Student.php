<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

/**
 * Everyone who signs in through the student identity provider: candidates,
 * and whoever may vote once that exists. Deliberately a table of its own, so
 * that no claim from that provider can ever reach an administrator's row.
 */
class Student extends Authenticatable
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'oidc_sub',
        'username',
        'name',
        'firstname',
        'lastname',
        'email',
        'groups',
        'avatar',
        'oidc_id_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'remember_token',
        'oidc_id_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'oidc_id_token' => 'encrypted',
        ];
    }

    /**
     * Takes over the candidacies the election commission entered by email
     * before this account existed. From then on the account counts, so a
     * changed or reassigned address no longer moves a candidacy.
     */
    public function claimCandidacies(): void
    {
        // Compared again in PHP: the database's collation treats "ü" and "u"
        // alike, which would hand one person's candidacy to another.
        $ids = DB::table('candidates')
            ->whereNull('student_id')
            ->whereRaw('LOWER(email) = LOWER(?)', [$this->email])
            ->pluck('email', 'id')
            ->filter(fn (string $email): bool => mb_strtolower($email) === mb_strtolower($this->email))
            ->keys();

        DB::table('candidates')
            ->whereIn('id', $ids)
            ->whereNull('student_id')
            ->update(['student_id' => $this->id]);
    }
}
