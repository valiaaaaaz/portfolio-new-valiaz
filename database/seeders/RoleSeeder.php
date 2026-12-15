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
                'description' => 'Anggota kelompok Werewolf.',
                'task_description' => 'Bekerja sama dengan kelompok Werewolf.',
            ],
            [
                'key' => 'alpha_werewolf',
                'name' => 'Alpha Werewolf',
                'description' => 'Pemimpin kelompok Werewolf.',
                'task_description' => 'Bekerja sama dengan kelompok Werewolf.',
            ],
            [
                'key' => 'seer',
                'name' => 'Seer',
                'description' => 'Role khusus pihak desa.',
                'task_description' => 'Gunakan kemampuan investigasi sesuai aturan game.',
            ],
            [
                'key' => 'doctor',
                'name' => 'Doctor',
                'description' => 'Role khusus pihak desa.',
                'task_description' => 'Gunakan kemampuan perlindungan sesuai aturan game.',
            ],
            [
                'key' => 'witch',
                'name' => 'Witch',
                'description' => 'Role khusus dengan kemampuan khusus.',
                'task_description' => 'Gunakan kemampuan sesuai aturan game.',
            ],
            [
                'key' => 'hunter',
                'name' => 'Hunter',
                'description' => 'Role khusus pihak desa.',
                'task_description' => 'Gunakan kemampuan sesuai aturan game.',
            ],
            [
                'key' => 'bodyguard',
                'name' => 'Bodyguard',
                'description' => 'Role khusus pihak desa.',
                'task_description' => 'Lindungi pemain sesuai aturan game.',
            ],
            [
                'key' => 'mayor',
                'name' => 'Mayor',
                'description' => 'Role khusus pihak desa.',
                'task_description' => 'Jalankan peran sesuai aturan game.',
            ],
            [
                'key' => 'villager',
                'name' => 'Villager',
                'description' => 'Warga desa biasa.',
                'task_description' => 'Bantu desa menemukan kelompok Werewolf.',
            ],
            [
                'key' => 'jester',
                'name' => 'Jester',
                'description' => 'Role khusus dengan tujuan tersendiri.',
                'task_description' => 'Jalankan tujuan sesuai aturan game.',
            ],
            [
                'key' => 'cupid',
                'name' => 'Cupid',
                'description' => 'Role khusus yang berkaitan dengan pasangan.',
                'task_description' => 'Gunakan kemampuan sesuai aturan game.',
            ],
            [
                'key' => 'serial_killer',
                'name' => 'Serial Killer',
                'description' => 'Role khusus dengan tujuan tersendiri.',
                'task_description' => 'Jalankan tujuan sesuai aturan game.',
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
