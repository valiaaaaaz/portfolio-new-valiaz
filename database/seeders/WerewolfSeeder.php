<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Werewolf\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class WerewolfSeeder extends Seeder
{
    public function run(): void
    {


        $roles = [
            ['werewolf', 'Werewolf biasa', 'Serigala yang menyamar sebagai warga.', 'Bekerja sama dengan Werewolf lain untuk menentukan target pembunuhan malam.'],
            ['alpha_werewolf', 'Alpha Werewolf', 'Pemimpin kelompok Werewolf.', 'Memimpin kelompok Werewolf dan memiliki kemampuan khusus.'],
            ['seer', 'Seer', 'Warga yang dapat memeriksa identitas pemain.', 'Memeriksa satu pemain melalui moderator setiap malam.'],
            ['doctor', 'Doctor', 'Warga yang dapat melindungi pemain.', 'Memilih satu pemain untuk dilindungi setiap malam.'],
            ['witch', 'Witch', 'Warga dengan kemampuan ramuan.', 'Menggunakan ramuan sesuai aturan moderator.'],
            ['hunter', 'Hunter', 'Warga dengan kemampuan menyerang.', 'Menggunakan kemampuan khusus ketika kondisi terpenuhi.'],
            ['bodyguard', 'Bodyguard', 'Pelindung warga.', 'Melindungi pemain dari serangan malam.'],
            ['mayor', 'Mayor', 'Pemimpin desa.', 'Memiliki pengaruh khusus dalam voting.'],
            ['villager', 'Villager biasa', 'Warga biasa tanpa kemampuan khusus.', 'Berdiskusi dan melakukan voting pada siang hari.'],
            ['jester', 'Jester', 'Karakter independen dengan tujuan khusus.', 'Mencapai kondisi kemenangan khusus sesuai aturan permainan.'],
            ['cupid', 'Cupid', 'Karakter yang dapat memasangkan dua pemain.', 'Memilih dua pemain menjadi pasangan pada awal permainan.'],
            ['serial_killer', 'Serial Killer', 'Pembunuh independen.', 'Mengeliminasi pemain untuk mencapai tujuan kemenangan sendiri.'],
        ];


        foreach ($roles as [$key, $name, $desc, $task]) {
            Role::firstOrCreate(['key' => $key], ['name' => $name, 'description' => $desc, 'task_description' => $task]);
        }

        // Akun admin awal. GANTI password setelah login pertama / pakai user yang sudah ada.
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'password' => Hash::make('ganti-password-ini')]
        );
    }
}
