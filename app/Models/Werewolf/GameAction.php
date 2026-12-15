<?php

namespace App\Models\Werewolf;

use Illuminate\Database\Eloquent\Model;

class GameAction extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function actor() { return $this->belongsTo(RoomPlayer::class, 'actor_player_id'); }
    public function target() { return $this->belongsTo(RoomPlayer::class, 'target_player_id'); }
}
