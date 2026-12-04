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
        // 1. Hapus file gambar lama saat gambar diganti/diupdate
        static::updating(function (Project $project) {
            if ($project->isDirty('main_image') && $project->getOriginal('main_image')) {
                Storage::disk('public')->delete($project->getOriginal('main_image'));
            }
        });

        // 2. Hapus file gambar saat record data dihapus
        static::deleting(function (Project $project) {
            if ($project->main_image) {
                Storage::disk('public')->delete($project->main_image);
            }
        });
    }
}
