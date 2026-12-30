<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Election extends Model
{
    protected $fillable = [
        'name',
        'infotext',
        'public',
        'candidates_exist',
        'all_votes_counted',
    ];
}
