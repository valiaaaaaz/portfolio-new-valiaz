<?php

namespace Tests\Feature;

use Illuminate\Cookie\Middleware\EncryptCookies;
use App\Models\User;
use App\Models\Werewolf\GameAction;
use App\Models\Werewolf\GameVote;
use App\Models\Werewolf\Role;
use App\Models\Werewolf\Room;
use App\Models\Werewolf\RoomPlayer;
use Database\Seeders\WerewolfSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class WerewolfGameTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private array $tokens = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Token pemain hanya string acak yang disimpan ber-hash, jadi enkripsi cookie tidak relevan untuk test ini.
        $this->withoutMiddleware(EncryptCookies::class);
        $this->seed(WerewolfSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->actingAs($this->admin);
    }

    // ---------- helper ----------

    private function step(string $msg): void
    {
        fwrite(STDERR, "  → $msg\n");
    }

    /** Aksi admin: adm('night', $room, [...]) => POST werewolf.admin.night */
    private function adm(string $name, Room $room, array $data = [])
    {
        return $this->post(route("werewolf.admin.$name", $room->code), $data);
    }

    private function asPlayer(RoomPlayer $p): static
    {
        $this->unencryptedCookies = []; // jangan bawa cookie pemain sebelumnya
        return $this->withUnencryptedCookie('ww_player', $this->tokens[$p->name]);
    }

    private function state(RoomPlayer $p): array
    {
        return $this->asPlayer($p)->getJson(route('werewolf.player.state'))->assertOk()->json();
    }

    private function vote(RoomPlayer $from, RoomPlayer $to)
    {
        return $this->asPlayer($from)->postJson(route('werewolf.player.vote'), ['target_id' => $to->id]);
    }

    private function join(Room $room, string $name): void
    {
        $this->post(route('werewolf.join.store', $room->code), ['name' => $name])
            ->assertRedirect(route('werewolf.room', $room->code));

        // Token asli ada di cookie respons; ditimpa token yang kita tahu agar test bisa bertindak sebagai pemain ini.
        $this->tokens[$name] = "token-$name";
        RoomPlayer::where('room_id', $room->id)->where('name', $name)
            ->update(['access_token_hash' => hash('sha256', "token-$name")]);

        $this->assertTrue(
            RoomPlayer::where('access_token_hash', hash('sha256', "token-$name"))->exists(),
            "Token pemain $name tidak tersimpan di database."
        );
    }

    /** Buat room, gabungkan pemain, acak role, mulai. Mengembalikan [room, roster per role key]. */
    private function newGame(array $qty): array
    {
        $this->post(route('werewolf.admin.rooms.store'), ['name' => 'Test Room']);
        $room = Room::latest('id')->firstOrFail();

        $n = array_sum($qty);
        for ($i = 1; $i <= $n; $i++) {
            $this->join($room, "P$i");
        }
        $this->step("$n pemain bergabung ke room {$room->code}");

        $form = ['action' => 'shuffle', 'roles' => []];
        foreach (Role::all() as $r) {
            $form['roles'][$r->id] = ['name' => $r->name, 'description' => $r->description,
                'task_description' => $r->task_description, 'quantity' => $qty[$r->key] ?? 0];
        }
        $this->adm('roles.save', $room, $form)->assertSessionHasNoErrors();
        $this->adm('start', $room)->assertRedirect(route('werewolf.admin.game', $room->code));

        $roster = [];
        foreach ($room->assignments()->with(['player', 'role'])->get() as $g) {
            $roster[$g->role->key][] = $g->player;
        }
        $this->step('Role diacak & permainan dimulai: ' . collect($roster)->map(fn ($p, $k) => $k . '=' . collect($p)->pluck('name')->implode('/'))->implode(', '));

        return [$room->fresh(), $roster];
    }

    // ---------- skenario ----------

    public function test_village_wins_full_game(): void
    {
        [$room, $r] = $this->newGame(['werewolf' => 1, 'seer' => 1, 'doctor' => 1, 'villager' => 2]);
        $w = $r['werewolf'][0];
        $seer = $r['seer'][0];
        $doc = $r['doctor'][0];
        [$v1, $v2] = $r['villager'];

        $this->step('Setiap pemain hanya melihat role miliknya');
        $this->assertStringContainsString('Villager', $this->state($v1)['html']);
        $this->assertStringNotContainsString('Werewolf', $this->state($v1)['html']);
        $this->assertStringNotContainsString('Seer', $this->state($v1)['html']);
        $this->assertStringContainsString('Werewolf', $this->state($w)['html']);

        $this->step('Malam 1: Werewolf menyerang villager, Doctor melindungi orang yang sama => selamat');
        $this->adm('night', $room, ['kill' => $v1->id, 'protect' => $v1->id, 'announce_name' => 1])->assertSessionHasNoErrors();
        $room->refresh();
        $this->assertSame('Tidak ada korban malam ini.', $room->announcement);
        $this->assertTrue($v1->fresh()->is_alive);
        $this->assertSame('saved', GameAction::where('room_id', $room->id)->where('action_type', 'kill')->value('result'));
        $this->adm('night', $room, ['kill' => $v2->id])->assertSessionHasErrors('night'); // tidak bisa konfirmasi dua kali

        $this->step('Seer memeriksa Werewolf; hanya Seer yang melihat hasilnya');
        $this->adm('seer', $room, ['seer' => $seer->id, 'target' => $w->id])->assertSessionHasNoErrors();
        $this->assertStringContainsString('Hasil pemeriksaanmu', $this->state($seer)['html']);
        $this->assertStringNotContainsString('Hasil pemeriksaanmu', $this->state($v1)['html']);

        $this->step('Siang: timer 1:30 (start, pause, resume, waktu habis, reset)');
        $this->freezeTime();
        $this->adm('phase', $room, ['phase' => 'day', 'minutes' => 1, 'seconds' => 30]);
        $t = $room->timer()->first();
        $this->assertSame(['day', 90, 'idle', 90], [$t->phase_name, $t->duration_seconds, $t->status, $t->remaining_seconds]);

        $this->adm('timer', $room, ['do' => 'start']);
        $this->assertSame('running', $room->timer()->first()->status);
        $this->assertStringContainsString('data-status="running"', $this->state($v1)['html']);

        $this->travel(30)->seconds();
        $this->adm('timer', $room, ['do' => 'pause']);
        $t = $room->timer()->first();
        $this->assertSame(['paused', 60], [$t->status, $t->remaining_seconds]);

        $this->adm('timer', $room, ['do' => 'resume']);
        $this->travel(70)->seconds();
        $live = $this->getJson(route('werewolf.admin.live', $room->code))->json('html');
        $this->assertStringNotContainsString('data-timeup class="hidden', $live); // indikator "WAKTU HABIS" tampil
        $this->assertSame('running', $room->timer()->first()->status);            // tidak ada aksi otomatis

        $this->adm('timer', $room, ['do' => 'reset']);
        $t = $room->timer()->first();
        $this->assertSame(['idle', 90], [$t->status, $t->remaining_seconds]);
        $this->travelBack();

        $this->step('Voting: semua warga memilih Werewolf, Werewolf memilih villager');
        $this->adm('phase', $room, ['phase' => 'voting', 'minutes' => 2, 'seconds' => 0]);
        foreach ([$seer, $doc, $v1, $v2] as $p) {
            $this->vote($p, $w)->assertOk();
        }
        $this->vote($w, $v1)->assertOk();
        $this->vote($w, $w)->assertStatus(422); // tidak boleh memilih diri sendiri
        $this->assertStringContainsString("{$w->name} → <b>{$v1->name}</b>", $this->state($v2)['html']); // voting publik
        $this->assertGreaterThanOrEqual(5, $room->events()->where('event_type', 'vote')->count());

        $this->step('Admin menutup voting => Werewolf kandidat eliminasi; voting tertutup untuk pemain');
        $this->adm('vote.close', $room);
        $room->refresh();
        $this->assertSame($w->id, $room->pending_elimination_id);
        $this->assertFalse($room->voting_open);
        $this->vote($v1, $w)->assertStatus(422);

        $this->step('Admin konfirmasi eliminasi => Village menang');
        $this->adm('vote.confirm', $room, ['reveal_role' => 1]);
        $room->refresh();
        $this->assertFalse($w->fresh()->is_alive);
        $this->assertSame(['finished', 'village'], [$room->status, $room->winner]);
        $this->assertStringContainsString('role: Werewolf', $room->announcement);

        $this->step('Hasil akhir baru terlihat pemain setelah admin menampilkannya');
        $this->assertStringContainsString('Menunggu admin menampilkan', $this->state($v1)['html']);
        $this->adm('reveal', $room);
        $html = $this->state($v1)['html'];
        $this->assertStringContainsString('Pemenang', $html);
        $this->assertStringContainsString('Village', $html);
    }

    public function test_werewolves_win_when_they_equal_villagers(): void
    {
        [$room, $r] = $this->newGame(['werewolf' => 1, 'villager' => 2]);
        [$a, $b] = $r['villager'];

        $this->step('Malam 1: Werewolf membunuh villager tanpa perlindungan => 1 Werewolf vs 1 Villager');
        $this->adm('night', $room, ['kill' => $a->id, 'announce_name' => 1, 'reveal_role' => 1]);
        $room->refresh();
        $this->assertFalse($a->fresh()->is_alive);
        $this->assertStringContainsString('tewas', $room->announcement);
        $this->assertStringContainsString('role: Villager', $room->announcement);
        $this->assertSame(['finished', 'werewolf'], [$room->status, $room->winner]);
        $this->assertSame('finished', $room->timer()->first()->phase_name);

        $this->step('Setelah selesai: aksi game ditolak dan pemain baru tidak bisa bergabung');
        $this->adm('night', $room, ['kill' => $b->id])->assertForbidden();
        $this->post(route('werewolf.join.store', $room->code), ['name' => 'Terlambat'])->assertSessionHasErrors('name');

        $this->get(route('werewolf.admin.game', $room->code))->assertOk()->assertSee('Pemenang: Werewolf');
    }

    public function test_voting_tie_goes_to_revote_then_no_elimination(): void
    {
        [$room, $r] = $this->newGame(['werewolf' => 1, 'villager' => 3]);
        $w = $r['werewolf'][0];
        [$a, $b, $c] = $r['villager'];

        $this->adm('phase', $room, ['phase' => 'voting', 'minutes' => 1, 'seconds' => 0]);

        $this->step('Ronde 1: C mengganti pilihan (B -> A). Hasil seri A=2, B=2');
        $this->vote($c, $b)->assertOk();
        $this->vote($c, $a)->assertOk();
        $this->vote($a, $b)->assertOk();
        $this->vote($b, $a)->assertOk();
        $this->vote($w, $b)->assertOk();
        $this->assertSame(1, GameVote::where('voting_round', 1)->where('voter_player_id', $c->id)->count()); // satu suara aktif
        $this->assertTrue($room->events()->where('description', 'like', '%mengubah pilihan%')->exists());      // riwayat tersimpan

        $this->step('Admin tutup voting => revote otomatis hanya untuk A dan B');
        $this->adm('vote.close', $room);
        $room->refresh();
        $this->assertTrue($room->is_revote && $room->voting_open);
        $this->assertSame(2, $room->voting_round);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $room->revote_ids);
        $this->vote($c, $w)->assertStatus(422)->assertJsonPath('error', 'Kandidat tidak termasuk revote.');

        $this->step('Ronde 2 masih seri => tidak ada eliminasi');
        $this->vote($c, $a)->assertOk();
        $this->vote($w, $b)->assertOk();
        $this->vote($a, $b)->assertOk();
        $this->vote($b, $a)->assertOk();
        $this->adm('vote.close', $room);
        $room->refresh();
        $this->assertFalse($room->voting_open);
        $this->assertNull($room->pending_elimination_id);
        $this->assertStringContainsString('Revote masih seri', $room->announcement);
        $this->assertSame(0, $room->players()->where('is_alive', false)->count());
        $this->adm('vote.close', $room)->assertSessionHasErrors('voting');
    }

    public function test_access_rules_and_validation(): void
    {
        $this->step('Tamu tanpa login tidak boleh membuka dashboard admin');
        Auth::logout();
        $this->get(route('werewolf.admin.dashboard'))->assertRedirect(route('werewolf.login'));
        $this->actingAs($this->admin);

        [$room, $r] = $this->newGame(['werewolf' => 1, 'seer' => 1, 'villager' => 2]);
        $w = $r['werewolf'][0];
        $s = $r['seer'][0];
        [$v1] = $r['villager'];

        $this->step('Tanpa token / token salah => halaman pemain ditolak');
        $this->getJson(route('werewolf.player.state'))->assertStatus(401);
        $this->get(route('werewolf.player'))->assertRedirect(route('werewolf.home'));
        $this->withUnencryptedCookie('ww_player', 'token-salah')->getJson(route('werewolf.player.state'))->assertStatus(401);

        $this->step('Voting sebelum dibuka ditolak');
        $this->vote($s, $w)->assertStatus(422)->assertJsonPath('error', 'Voting belum dibuka.');

        $this->step('Malam: villager terbunuh, permainan lanjut (1 Werewolf vs 2 non-Werewolf)');
        $this->adm('night', $room, ['kill' => $v1->id, 'announce_name' => 1]);
        $this->assertSame('started', $room->fresh()->status);
        $this->assertStringContainsString('Mati', $this->state($v1)['html']);

        $this->step('Panel malam ditolak di luar fase Night');
        $this->adm('phase', $room, ['phase' => 'voting', 'minutes' => 1, 'seconds' => 0]);
        $this->adm('night', $room, ['kill' => $s->id])->assertSessionHasErrors('night');

        $this->step('Aturan voting: pemain mati, diri sendiri, dan kandidat mati ditolak');
        $this->vote($v1, $s)->assertStatus(422)->assertJsonPath('error', 'Pemain mati tidak dapat voting.');
        $this->vote($s, $s)->assertStatus(422)->assertJsonPath('error', 'Kandidat tidak valid.');
        $this->vote($s, $v1)->assertStatus(422)->assertJsonPath('error', 'Kandidat tidak valid.');
        $this->vote($s, $w)->assertOk();
    }
}
