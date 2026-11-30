<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
