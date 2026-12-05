<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Video, VideoCategory};
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VideoController extends Controller
{
    public function index(Request $request)
    {
        $videos = Video::with('category')
            ->when($request->category, fn($q) => $q->where('category_id', $request->category))
            ->when($request->search, fn($q) => $q->where('title', 'like', "%{$request->search}%"))
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate(20);

        $categories = VideoCategory::where('is_active', 1)->get();
        return view('admin.videos.index', compact('videos', 'categories'));
    }

    public function create()
    {
        $categories = VideoCategory::where('is_active', 1)->orderBy('sort_order')->get();
        return view('admin.videos.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'       => 'required|string|max:300',
            'type'        => 'required|in:youtube,vimeo,direct,embed',
            'video_url'   => 'required|string|max:1000',
            'category_id' => 'nullable|exists:video_categories,id',
            'description' => 'nullable|string',
            'duration'    => 'nullable|string|max:20',
            'sort_order'  => 'nullable|integer',
        ]);

        $videoId = $this->extractVideoId($request->type, $request->video_url);

        Video::create([
            'category_id'    => $request->category_id,
            'title'          => $request->title,
            'slug'           => $this->uniqueSlug($request->title),
            'description'    => $request->description,
            'type'           => $request->type,
            'video_url'      => $request->video_url,
            'video_id'       => $videoId,
            'thumbnail_url'  => $request->thumbnail_url ?? $this->autoThumbnail($request->type, $videoId),
            'duration'       => $request->duration,
            'tags'           => $request->tags ? json_encode(explode(',', $request->tags)) : null,
            'is_featured'    => $request->boolean('is_featured'),
            'is_public'      => $request->boolean('is_public', true),
            'requires_kyc'   => $request->boolean('requires_kyc'),
            'is_active'      => $request->boolean('is_active', true),
            'sort_order'     => $request->sort_order ?? 0,
            'uploaded_by'    => auth()->id(),
        ]);

        return redirect()->route('admin.videos.index')->with('success', 'Video added successfully.');
    }

    public function edit(Video $video)
    {
        $categories = VideoCategory::where('is_active', 1)->orderBy('sort_order')->get();
        return view('admin.videos.edit', compact('video', 'categories'));
    }

    public function update(Request $request, Video $video)
    {
        $request->validate([
            'title'       => 'required|string|max:300',
            'type'        => 'required|in:youtube,vimeo,direct,embed',
            'video_url'   => 'required|string|max:1000',
            'category_id' => 'nullable|exists:video_categories,id',
        ]);

        $videoId = $this->extractVideoId($request->type, $request->video_url);

        $video->update([
            'category_id'   => $request->category_id,
            'title'         => $request->title,
            'slug'          => $video->title !== $request->title ? $this->uniqueSlug($request->title) : $video->slug,
            'description'   => $request->description,
            'type'          => $request->type,
            'video_url'     => $request->video_url,
            'video_id'      => $videoId,
            'thumbnail_url' => $request->thumbnail_url ?? $this->autoThumbnail($request->type, $videoId),
            'duration'      => $request->duration,
            'tags'          => $request->tags ? json_encode(explode(',', $request->tags)) : null,
            'is_featured'   => $request->boolean('is_featured'),
            'is_public'     => $request->boolean('is_public', true),
            'requires_kyc'  => $request->boolean('requires_kyc'),
            'is_active'     => $request->boolean('is_active', true),
            'sort_order'    => $request->sort_order ?? 0,
        ]);

        return redirect()->route('admin.videos.index')->with('success', 'Video updated.');
    }

    public function destroy(Video $video)
    {
        $video->delete();
        return back()->with('success', 'Video deleted.');
    }

    public function toggle(Video $video)
    {
        $video->update(['is_active' => !$video->is_active]);
        return back()->with('success', 'Video status updated.');
    }

    public function feature(Video $video)
    {
        $video->update(['is_featured' => !$video->is_featured]);
        return back()->with('success', 'Video featured status updated.');
    }

    private function extractVideoId(string $type, string $url): ?string
    {
        return match($type) {
            'youtube' => $this->extractYoutubeId($url),
            'vimeo'   => $this->extractVimeoId($url),
            default   => null,
        };
    }

    private function extractYoutubeId(string $url): ?string
    {
        preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_\-]{11})/', $url, $m);
        return $m[1] ?? null;
    }

    private function extractVimeoId(string $url): ?string
    {
        preg_match('/vimeo\.com\/(\d+)/', $url, $m);
        return $m[1] ?? null;
    }

    private function autoThumbnail(string $type, ?string $videoId): ?string
    {
        return match($type) {
            'youtube' => $videoId ? "https://img.youtube.com/vi/{$videoId}/hqdefault.jpg" : null,
            default   => null,
        };
    }

    private function uniqueSlug(string $title): string
    {
        $slug = Str::slug($title);
        $count = Video::where('slug', 'like', "{$slug}%")->count();
        return $count ? "{$slug}-{$count}" : $slug;
    }
}
