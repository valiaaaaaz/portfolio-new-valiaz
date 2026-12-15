<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $t->string('name');
            $t->string('code', 8)->unique();
            $t->string('share_token', 40)->unique();
            $t->string('status', 16)->default('waiting'); // waiting|started|finished
            $t->unsignedInteger('night_no')->default(0);
            $t->unsignedInteger('voting_round')->default(0);
            $t->boolean('voting_open')->default(false);
            $t->boolean('is_revote')->default(false);
            $t->json('revote_ids')->nullable();
            $t->unsignedBigInteger('pending_elimination_id')->nullable();
            $t->text('announcement')->nullable();
            $t->string('winner', 16)->nullable(); // village|werewolf|null
            $t->boolean('show_results')->default(false);
            $t->timestamps();
        });

        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('key', 20)->unique(); // werewolf|villager|seer|doctor|witch|hunter (logika game)
            $t->string('name');
            $t->text('description')->nullable();
            $t->text('task_description')->nullable();
            $t->timestamps();
        });

        Schema::create('room_role_configs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('quantity')->default(0);
            $t->timestamps();
            $t->unique(['room_id', 'role_id']);
        });

        Schema::create('room_players', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained()->cascadeOnDelete();
            $t->string('name', 30);
            $t->string('access_token_hash', 64)->unique();
            $t->boolean('is_alive')->default(true);
            $t->timestamp('joined_at')->nullable();
            $t->timestamps();
            $t->unique(['room_id', 'name']);
        });

        Schema::create('game_players', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained()->cascadeOnDelete();
            $t->foreignId('player_id')->constrained('room_players')->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['room_id', 'player_id']);
        });

        Schema::create('game_timers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('phase_name', 16)->default('lobby');
            $t->unsignedInteger('duration_seconds')->default(0);
            $t->timestamp('started_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedInteger('remaining_seconds')->default(0);
            $t->string('status', 16)->default('idle'); // idle|running|paused
            $t->timestamps();
        });

        Schema::create('game_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained()->cascadeOnDelete();
            $t->foreignId('actor_player_id')->nullable()->constrained('room_players')->nullOnDelete();
            $t->foreignId('target_player_id')->constrained('room_players')->cascadeOnDelete();
            $t->string('action_type', 20); // kill|protect|seer_check
            $t->unsignedInteger('night_no')->default(0);
            $t->string('result')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('game_votes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained()->cascadeOnDelete();
            $t->foreignId('voter_player_id')->constrained('room_players')->cascadeOnDelete();
            $t->foreignId('target_player_id')->constrained('room_players')->cascadeOnDelete();
            $t->unsignedInteger('voting_round');
            $t->timestamps();
            $t->unique(['room_id', 'voter_player_id', 'voting_round']); // satu suara aktif per ronde
        });

        Schema::create('game_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained()->cascadeOnDelete();
            $t->string('event_type', 30);
            $t->text('description');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['game_events', 'game_votes', 'game_actions', 'game_timers', 'game_players', 'room_players', 'room_role_configs', 'roles', 'rooms'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
