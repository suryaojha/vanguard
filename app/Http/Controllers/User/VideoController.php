<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\{Video, VideoCategory};
use Illuminate\Http\Request;

class VideoController extends Controller
{
    public function index(Request $request)
    {
        $categories = VideoCategory::where('is_active', 1)->orderBy('sort_order')->get();

        $videos = Video::with('category')
            ->where('is_active', 1)
            ->where('is_public', 1)
            ->when($request->category, fn($q) => $q->where('category_id', $request->category))
            ->when($request->search, fn($q) => $q->where('title', 'like', "%{$request->search}%"))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate(12);

        $featured = Video::where('is_active', 1)->where('is_featured', 1)->where('is_public', 1)->take(3)->get();

        return view('user.videos.index', compact('videos', 'categories', 'featured'));
    }

    public function show(string $slug)
    {
        $video = Video::where('slug', $slug)
            ->where('is_active', 1)
            ->firstOrFail();

        // Check if KYC is required to watch this video
        if ($video->requires_kyc && !auth()->user()->isKycApproved()) {
            return redirect()->route('user.kyc')
                ->with('warning', 'Please complete KYC verification to watch this video.');
        }

        $video->increment('view_count');

        $related = Video::where('category_id', $video->category_id)
            ->where('id', '!=', $video->id)
            ->where('is_active', 1)
            ->take(6)
            ->get();

        return view('user.videos.show', compact('video', 'related'));
    }
}
