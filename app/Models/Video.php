<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Video extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'title', 'slug', 'description',
        'type', 'video_url', 'video_id', 'thumbnail_url',
        'duration', 'tags', 'is_featured', 'is_public',
        'requires_kyc', 'is_active', 'view_count', 'sort_order', 'uploaded_by',
    ];

    protected $casts = [
        'tags'         => 'array',
        'is_featured'  => 'boolean',
        'is_public'    => 'boolean',
        'requires_kyc' => 'boolean',
        'is_active'    => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(VideoCategory::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getEmbedUrlAttribute(): ?string
    {
        return match($this->type) {
            'youtube' => $this->video_id ? "https://www.youtube.com/embed/{$this->video_id}" : null,
            'vimeo'   => $this->video_id ? "https://player.vimeo.com/video/{$this->video_id}" : null,
            'direct'  => $this->video_url,
            'embed'   => $this->video_url,
            default   => null,
        };
    }

    public function getAutoThumbnailAttribute(): ?string
    {
        if ($this->thumbnail_url) return $this->thumbnail_url;
        return match($this->type) {
            'youtube' => $this->video_id ? "https://img.youtube.com/vi/{$this->video_id}/hqdefault.jpg" : null,
            default   => null,
        };
    }

    public function scopeActive($q)   { return $q->where('is_active', 1); }
    public function scopePublic($q)   { return $q->where('is_public', 1); }
    public function scopeFeatured($q) { return $q->where('is_featured', 1); }
}
