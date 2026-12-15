<?php

namespace App\Http\Controllers\Werewolf;

use App\Http\Controllers\Controller;
use App\Models\Werewolf\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeveloperTestingController extends Controller
{
    private function ensureLocal(): void
    {
        abort_unless(app()->environment('local'), 404);
    }

    public function index()
    {
        $this->ensureLocal();

        $rooms = Room::where('admin_id', Auth::id())
            ->where('is_test', true)
            ->withCount('players')
            ->latest()
            ->get();

        $activeTestPlayerId = session('ww_test_player_id');

        return view('werewolf.admin.testing', compact('rooms', 'activeTestPlayerId'));
    }

    public function create(Request $request)
    {
        $this->ensureLocal();

        $data = $request->validate([
            'name' => 'nullable|string|max:60',
            'player_count' => 'required|integer|min:5|max:30',
        ]);

        $room = DB::transaction(function () use ($data) {
            do {
                $code = strtoupper(Str::random(6));
                $code = strtr($code, ['0' => '2', '1' => '3', 'I' => 'J', 'O' => 'Q']);
            } while (Room::where('code', $code)->exists());

            $room = Room::create([
                'admin_id' => Auth::id(),
                'name' => $data['name'] ?: 'Simulasi Developer',
                'code' => $code,
                'share_token' => Str::random(32),
                'status' => 'waiting',
                'is_test' => true,
            ]);

            $room->timer()->create(['phase_name' => 'lobby']);

            for ($i = 1; $i <= (int) $data['player_count']; $i++) {
                // Dummy players still have distinct token hashes, but no browser cookie is issued.
                $room->players()->create([
                    'name' => 'Test Player ' . $i,
                    'access_token_hash' => hash('sha256', Str::random(40)),
                    'joined_at' => now()->addSeconds($i),
                ]);
            }

            $room->log('testing', 'Room simulasi developer dibuat dengan ' . $data['player_count'] . ' pemain dummy.');
            return $room;
        }, 3);

        return redirect()->route('werewolf.admin.testing')
            ->with('ok', 'Room simulasi berhasil dibuat. Atur role dan acak dari halaman role room.');
    }

    public function switchPlayer(Request $request, string $code, int $player)
    {
        $this->ensureLocal();

        $room = Room::where('code', strtoupper($code))
            ->where('admin_id', Auth::id())
            ->where('is_test', true)
            ->firstOrFail();

        $testPlayer = $room->players()->whereKey($player)->firstOrFail();
        $request->session()->put('ww_test_player_id', $testPlayer->id);

        return redirect()->route('werewolf.player')
            ->with('ok', 'Sekarang kamu melihat game sebagai ' . $testPlayer->name . '.');
    }

    public function stopImpersonating(Request $request)
    {
        $this->ensureLocal();
        $request->session()->forget('ww_test_player_id');

        return redirect()->route('werewolf.admin.testing')->with('ok', 'Mode pemain simulasi dihentikan.');
    }

    public function destroy(string $code)
    {
        $this->ensureLocal();

        $room = Room::where('code', strtoupper($code))
            ->where('admin_id', Auth::id())
            ->where('is_test', true)
            ->firstOrFail();

        if (session('ww_test_player_id') && $room->players()->whereKey(session('ww_test_player_id'))->exists()) {
            session()->forget('ww_test_player_id');
        }

        $room->delete(); // Related test data cascade through the existing foreign keys.

        return redirect()->route('werewolf.admin.testing')->with('ok', 'Room simulasi dan seluruh datanya berhasil dihapus.');
    }
}
