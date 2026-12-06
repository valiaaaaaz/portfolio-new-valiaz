<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Project extends Model
{
    protected $fillable = [
        'title', 'tag', 'description', 'features', 'link_url', 'link_label',
        'main_image', 'gallery', 'sort_order', 'is_published',
    ];

    protected $casts = [
        'features' => 'array',
        'gallery' => 'array',
        'is_published' => 'boolean',
    ];
    
    protected static function booted(): void
    {
        // Hapus semua file saat project dihapus
        static::deleted(function (self $model) {
            $disk = Storage::disk('public');

            if ($model->main_image) {
                $disk->delete($model->main_image);
            }

            if (! empty($model->gallery)) {
                $disk->delete($model->gallery);
            }
        });

        // Hapus file lama saat gambar diganti atau dikurangi
        static::updating(function (self $model) {
            $disk = Storage::disk('public');

            // main_image: hapus yang lama kalau diganti atau dikosongkan
            if ($model->isDirty('main_image') && $model->getOriginal('main_image')) {
                $disk->delete($model->getOriginal('main_image'));
            }

            // gallery: hapus hanya file yang dibuang dari daftar
            if ($model->isDirty('gallery')) {
                $old = $model->getOriginal('gallery') ?? [];
                $old = is_array($old) ? $old : (json_decode($old, true) ?? []);
                $removed = array_diff($old, $model->gallery ?? []);

                if (! empty($removed)) {
                    $disk->delete($removed);
                }
            }
        });
    }
}
