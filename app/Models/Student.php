<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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
        'oidc_token',
        'oidc_refresh_token',
        'oidc_id_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'remember_token',
        'oidc_token',
        'oidc_refresh_token',
        'oidc_id_token',
    ];
}
