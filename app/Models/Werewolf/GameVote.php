<?php

namespace App\Models\Werewolf;

use Illuminate\Database\Eloquent\Model;

class GameVote extends Model
{
    protected $guarded = [];

    public function voter() { return $this->belongsTo(RoomPlayer::class, 'voter_player_id'); }
    public function target() { return $this->belongsTo(RoomPlayer::class, 'target_player_id'); }
}
