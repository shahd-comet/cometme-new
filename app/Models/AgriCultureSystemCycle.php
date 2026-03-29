<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgriCultureSystemCycle extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'agriculture_system_cycles';

    protected $fillable = ['name',
        'description',
        'is_archived'
    ];
    
}