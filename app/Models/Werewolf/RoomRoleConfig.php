<?php

namespace App\Models\Werewolf;

use Illuminate\Database\Eloquent\Model;

class RoomRoleConfig extends Model
{
    protected $guarded = [];

    public function role() { return $this->belongsTo(Role::class); }
}
