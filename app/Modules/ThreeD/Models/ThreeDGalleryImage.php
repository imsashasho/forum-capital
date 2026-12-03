<?php

namespace App\Modules\ThreeD\Models;

use Illuminate\Database\Eloquent\Model;

class ThreeDGalleryImage extends Model
{
    protected $table = 'three_d_gallery_images';

    protected $fillable = [
        'path',
        'file_name',
        'mime_type',
        'size',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'size' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
}
