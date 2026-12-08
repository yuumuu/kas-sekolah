<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolProfile extends Model
{
    protected $fillable = [
        'id',
        'name',
        'address',
        'logo_path',
        'treasurer_name',
        'principal_name',
    ];
}
