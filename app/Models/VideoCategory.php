<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoCategory extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'slug', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    public function videos()
    {
        return $this->hasMany(Video::class, 'category_id');
    }

    public function scopeActive($q) { return $q->where('is_active', 1); }
}
