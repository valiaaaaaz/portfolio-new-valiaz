<?php

namespace App\Models\Werewolf;

use Illuminate\Database\Eloquent\Model;

class RoomPlayer extends Model
{
    protected $guarded = [];
    protected $hidden = ['access_token_hash'];
    protected $casts = ['is_alive' => 'bool', 'joined_at' => 'datetime'];

    public function room() { return $this->belongsTo(Room::class); }
    public function assignment() { return $this->hasOne(GamePlayer::class, 'player_id'); }
}
