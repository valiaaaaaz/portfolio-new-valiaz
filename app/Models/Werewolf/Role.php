<?php

namespace App\Models\Werewolf;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $guarded = [];

    public function hint(): string
    {
        return match ($this->key) {
            // WEREWOLF TEAM
            'werewolf' => 'Kamu adalah Werewolf biasa. Saat malam, berunding secara diam-diam dengan anggota Werewolf lainnya untuk menentukan target pembunuhan.',

            'alpha_werewolf' => 'Kamu adalah pemimpin kelompok Werewolf. Bekerja sama dengan Werewolf lainnya untuk menguasai desa. Ikuti arahan moderator mengenai kemampuan khususmu.',

            // VILLAGE TEAM
            'seer' => 'Kamu adalah Seer. Setiap malam, beri tahu moderator satu pemain yang ingin kamu periksa untuk mengetahui identitasnya.',

            'doctor' => 'Kamu adalah Doctor. Setiap malam, pilih satu pemain untuk dilindungi dari serangan Werewolf.',

            'witch' => 'Kamu adalah Witch. Kamu punya satu ramuan penyembuh dan satu ramuan racun, masing-masing hanya sekali seumur game. Moderator akan memberitahu korban Werewolf malam itu.',

            'hunter' => 'Kamu adalah Hunter. Jika tewas karena apa pun, kamu boleh membawa satu pemain bersamamu.',

            'bodyguard' => 'Kamu adalah Bodyguard. Setiap malam, pilih atau lindungi pemain sesuai aturan moderator untuk mencegah mereka terbunuh.',

            'mayor' => 'Kamu adalah Mayor. Suaramu bernilai dua saat voting. Gunakan dengan bijak untuk membantu desa.',

            'villager' => 'Kamu adalah Villager biasa. Kamu tidak memiliki kemampuan khusus pada malam hari. Berdiskusilah dengan pemain lain dan gunakan suaramu untuk menemukan Werewolf.',

            // NEUTRAL TEAM
            'jester' => 'Kamu adalah Jester. Kamu menang jika berhasil dieliminasi lewat voting siang hari.',

            'cupid' => 'Kamu adalah Cupid. Di malam pertama kamu memilih dua pemain sebagai pasangan. Jika salah satu tewas, yang lain ikut tewas.',

            'serial_killer' => 'Kamu adalah Serial Killer. Tiap malam kamu membunuh satu pemain. Kamu menang jika tersisa sendirian atau tinggal berdua. Jangan sampai identitasmu diketahui.',

            default => 'Ikuti arahan moderator untuk menggunakan kemampuanmu.',
        };
    }

}
