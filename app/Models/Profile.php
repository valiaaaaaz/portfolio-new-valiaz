<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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

    protected static function booted(): void
    {
        static::deleted(function (self $model) {
            if ($model->profile_image) {
                Storage::disk('public')->delete($model->profile_image);
            }
        });

        static::updating(function (self $model) {
            if ($model->isDirty('profile_image') && $model->getOriginal('profile_image')) {
                Storage::disk('public')->delete($model->getOriginal('profile_image'));
            }
        });
    }
}
