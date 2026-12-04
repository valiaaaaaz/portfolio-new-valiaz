<?php

namespace Database\Seeders;

use App\Models\SocialLink;
use Illuminate\Database\Seeder;

class SocialLinkSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $links = [
            [
                'platform' => 'discord',
                'username' => 'valiaz',
                'url' => 'https://discord.com',
            ],
            [
                'platform' => 'linkedin',
                'username' => 'Arvel Prayoga Praja',
                'url' => 'https://linkedin.com',
            ],
            [
                'platform' => 'instagram',
                'username' => 'arvel_valiaz',
                'url' => 'https://instagram.com',
            ],
            [
                'platform' => 'tiktok',
                'username' => 'valvalzi',
                'url' => 'https://tiktok.com/@valvalzi',
            ],
        ];

        foreach ($links as $link) {
            SocialLink::updateOrCreate(
                ['platform' => $link['platform']],
                [
                    'username' => $link['username'],
                    'url' => $link['url'],
                    'sort_order' => array_search($link, $links),
                ]
            );
        }
    }
}
