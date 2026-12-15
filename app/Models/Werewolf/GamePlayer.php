<?php

namespace App\Models\Werewolf;

use Illuminate\Database\Eloquent\Model;

class GamePlayer extends Model
{
    protected $guarded = [];

    public function player() { return $this->belongsTo(RoomPlayer::class, 'player_id'); }
    public function role() { return $this->belongsTo(Role::class); }
}
