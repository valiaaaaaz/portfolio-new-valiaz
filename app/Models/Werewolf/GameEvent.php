<?php

namespace App\Models\Werewolf;

use Illuminate\Database\Eloquent\Model;

class GameEvent extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];
}
