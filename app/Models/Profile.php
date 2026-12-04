<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $fillable = [
        'profile_image', 'greeting', 'name_main', 'name_accent',
        'typewriter_texts', 'button_primary_label', 'button_secondary_label',
        'button_secondary_url', 'about_paragraph_1', 'about_paragraph_2',
        'order_title', 'order_subtitle', 'order_card_title', 'order_card_text',
        'order_button_label', 'order_url', 'socmed_title', 'socmed_subtitle',
        'footer_text', 'service_texts',
    ];

    protected $casts = [
        'typewriter_texts' => 'array',
        'service_texts' => 'array',
    ];
}
