<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'key' => 'werewolf',
                'name' => 'Werewolf',
                'description' => 'Anggota kelompok Werewolf. Kamu menyamar sebagai warga biasa dan berusaha menghabisi warga desa satu per satu tanpa ketahuan.',
                'task_description' => 'Setiap malam, bersama Werewolf lain, tunjuk satu pemain untuk dibunuh. Siang hari, berpura-pura jadi warga dan arahkan kecurigaan ke orang lain. Kelompokmu menang jika jumlah Werewolf sama atau lebih banyak dari pemain lainnya.',
            ],
            [
                'key' => 'alpha_werewolf',
                'name' => 'Alpha Werewolf',
                'description' => 'Pemimpin kelompok Werewolf. Kamu berada di pihak yang sama dengan Werewolf biasa dan dihitung sebagai Werewolf.',
                'task_description' => 'Setiap malam, pimpin kelompokmu menunjuk satu pemain untuk dibunuh. Siang hari, menyamarlah sebagai warga dan jangan sampai identitas kelompokmu terbongkar. Kelompokmu menang jika jumlah Werewolf sama atau lebih banyak dari pemain lainnya.',
            ],
            [
                'key' => 'seer',
                'name' => 'Seer',
                'description' => 'Warga desa yang bisa mengintip identitas orang lain. Kamu adalah senjata terbesar desa untuk menemukan Werewolf.',
                'task_description' => 'Setiap malam, tunjuk satu pemain yang ingin kamu periksa. Moderator akan memberitahumu secara diam-diam apakah pemain itu "Werewolf" atau "Bukan Werewolf". Gunakan informasi ini dengan hati-hati, karena jika identitasmu ketahuan, Werewolf akan mengincarmu. Desa menang jika semua Werewolf tereliminasi.',
            ],
            [
                'key' => 'doctor',
                'name' => 'Doctor',
                'description' => 'Warga desa yang bisa menyelamatkan nyawa. Kamu melindungi pemain dari serangan di malam hari.',
                'task_description' => 'Setiap malam, tunjuk satu pemain untuk dilindungi. Jika pemain itu diserang Werewolf atau Serial Killer malam itu, ia selamat. Kamu tidak bisa menghalangi racun Witch. Desa menang jika semua Werewolf tereliminasi.',
            ],
            [
                'key' => 'witch',
                'name' => 'Witch',
                'description' => 'Warga desa yang memegang dua ramuan sekali pakai: satu untuk menyembuhkan dan satu untuk meracuni.',
                'task_description' => 'Saat malam, moderator memberitahumu siapa korban Werewolf. Kamu boleh memakai ramuan penyembuh untuk menyelamatkannya, memakai ramuan racun untuk membunuh pemain lain, atau tidak memakai keduanya. Masing-masing ramuan hanya bisa dipakai satu kali sepanjang permainan, dan racun tidak bisa dihalangi oleh perlindungan. Desa menang jika semua Werewolf tereliminasi.',
            ],
            [
                'key' => 'hunter',
                'name' => 'Hunter',
                'description' => 'Warga desa yang tidak mau pergi sendirian. Saat kamu tewas, kamu bisa membalas dendam.',
                'task_description' => 'Tidak ada aksi di malam hari. Jika kamu tewas, baik karena voting, diserang, atau diracun, kamu boleh menunjuk satu pemain yang ikut tewas bersamamu. Pilih dengan bijak, sebaiknya orang yang paling kamu curigai sebagai Werewolf. Desa menang jika semua Werewolf tereliminasi.',
            ],
            [
                'key' => 'bodyguard',
                'name' => 'Bodyguard',
                'description' => 'Warga desa yang bertugas menjaga pemain lain agar tidak terbunuh di malam hari.',
                'task_description' => 'Setiap malam, tunjuk satu pemain untuk dijaga. Jika pemain itu diserang Werewolf atau Serial Killer malam itu, serangan gagal dan ia selamat. Kamu tidak bisa menghalangi racun Witch. Desa menang jika semua Werewolf tereliminasi.',
            ],
            [
                'key' => 'mayor',
                'name' => 'Mayor',
                'description' => 'Warga desa dengan pengaruh lebih besar. Suaramu lebih berharga daripada pemain lain.',
                'task_description' => 'Saat voting siang hari, suaramu dihitung dua kali. Tidak ada aksi di malam hari. Gunakan suaramu untuk menyingkirkan Werewolf, tapi hati-hati karena Werewolf juga akan mengincarmu jika tahu kamu Mayor. Desa menang jika semua Werewolf tereliminasi.',
            ],
            [
                'key' => 'villager',
                'name' => 'Villager',
                'description' => 'Warga desa biasa tanpa kemampuan khusus. Kekuatanmu ada pada pengamatan dan suaramu.',
                'task_description' => 'Tidak ada aksi di malam hari. Saat diskusi, perhatikan siapa yang bertingkah mencurigakan, lalu gunakan suaramu saat voting untuk menyingkirkan Werewolf. Desa menang jika semua Werewolf tereliminasi.',
            ],
            [
                'key' => 'jester',
                'name' => 'Jester',
                'description' => 'Pihak netral dengan tujuan unik: kamu justru ingin dieliminasi oleh warga.',
                'task_description' => 'Tidak ada aksi di malam hari. Buat dirimu tampak mencurigakan agar warga memilihmu saat voting siang hari. Kamu menang jika berhasil dieliminasi lewat voting. Jika kamu mati dengan cara lain, kamu tidak menang.',
            ],
            [
                'key' => 'cupid',
                'name' => 'Cupid',
                'description' => 'Pihak netral yang menyatukan dua orang menjadi pasangan. Nasib keduanya terikat satu sama lain.',
                'task_description' => 'Di malam pertama, tunjuk dua pemain sebagai pasangan. Jika salah satu dari mereka tewas, pasangannya ikut tewas. Jika hanya kedua pasangan itu yang tersisa hidup, mereka menang berdua.',
            ],
            [
                'key' => 'serial_killer',
                'name' => 'Serial Killer',
                'description' => 'Pihak netral yang berbahaya. Kamu bekerja sendiri dan menjadi musuh bagi desa maupun Werewolf.',
                'task_description' => 'Setiap malam, tunjuk satu pemain untuk kamu bunuh. Siang hari, berbaurlah dengan warga agar tidak dicurigai. Kamu menang jika hanya tersisa kamu sendirian atau tinggal berdua dengan satu pemain lain.',
            ],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['key' => $role['key']],
                array_merge($role, [
                    'updated_at' => now(),
                    'created_at' => now(),
                ])
            );
        }
    }
}
