<?php

namespace Database\Seeders;

use App\Models\Profile;
use Illuminate\Database\Seeder;

class ProfileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Profile::updateOrCreate(
            ['id' => 1],
            [
                'profile_image'          => './public/uploads/profile/BXdrZi2V7gC9g65ZSkY3pUcVJYIIzvv2W8yGSTim.jpg',
                'greeting'               => 'Halo, Saya',
                'name_main'              => 'Val',
                'name_accent'            => 'iaz',
                'typewriter_texts'       => ['Web Developer', 'Laravel Enthusiast', 'UI/UX Designer', 'Roblox Game Developer'],
                'button_primary_label'   => 'About Me',
                'button_secondary_label' => 'Valiaz Community',
                'button_secondary_url'   => 'https://example.com',
                'about_paragraph_1'      => 'Selamat datang di portofolio saya. Saya berfokus pada pengembangan aplikasi web modern yang cepat dan responsif.',
                'about_paragraph_2'      => 'Mari berkolaborasi untuk membangun solusi digital terbaik bersama.',
                'footer_text'            => '© 2026 Valiaz. All rights reserved.',
                'service_texts'          => ['Map Building  ', 'Environment Design', 'Lighting & FX', 'Custom Commission'],
                
            ]
        );
    }
}
