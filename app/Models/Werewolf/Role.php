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

            'witch' => 'Kamu adalah Witch. Kamu memiliki ramuan khusus yang dapat digunakan sesuai aturan permainan. Tanyakan kepada moderator kapan kemampuanmu dapat digunakan.',

            'hunter' => 'Kamu adalah Hunter. Kamu memiliki kemampuan khusus untuk membawa pemain lain bersamamu ketika tereliminasi, sesuai aturan permainan.',

            'bodyguard' => 'Kamu adalah Bodyguard. Setiap malam, pilih atau lindungi pemain sesuai aturan moderator untuk mencegah mereka terbunuh.',

            'mayor' => 'Kamu adalah Mayor. Identitasmu memiliki pengaruh khusus dalam pemungutan suara. Gunakan hak suaramu dengan bijak untuk membantu desa.',

            'villager' => 'Kamu adalah Villager biasa. Kamu tidak memiliki kemampuan khusus pada malam hari. Berdiskusilah dengan pemain lain dan gunakan suaramu untuk menemukan Werewolf.',

            // NEUTRAL TEAM
            'jester' => 'Kamu adalah Jester. Kamu memiliki tujuan kemenangan sendiri. Cobalah mencapai kondisi kemenangan khusus yang ditentukan dalam aturan permainan.',

            'cupid' => 'Kamu adalah Cupid. Pada awal permainan, pilih dua pemain untuk menjadi pasangan. Ikuti arahan moderator mengenai aturan pasangan dan konsekuensinya.',

            'serial_killer' => 'Kamu adalah Serial Killer. Kamu bekerja sendiri dan memiliki tujuan untuk mengeliminasi pemain lain. Jangan sampai identitasmu diketahui oleh pemain lainnya.',

            default => 'Ikuti arahan moderator untuk menggunakan kemampuanmu.',
        };
    }

}
