<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUploadService
{
    // Maps folder name → disk → subfolder path
    // All public images go to storage/app/public/<folder>/
    // Web URL: /storage/<folder>/filename.jpg
    private const FOLDERS = [
        'project'  => ['disk' => 'public', 'path' => 'projects'],
        'plan'     => ['disk' => 'public', 'path' => 'plans'],
        'blog'     => ['disk' => 'public', 'path' => 'blogs'],
        'profile'  => ['disk' => 'public', 'path' => 'profiles'],
        'banner'   => ['disk' => 'public', 'path' => 'banners'],
        'document' => ['disk' => 'public', 'path' => 'documents'],
        // KYC goes to private disk
        'kyc_pan'      => ['disk' => 'kyc', 'path' => 'pan'],
        'kyc_aadhaar'  => ['disk' => 'kyc', 'path' => 'aadhaar'],
        'kyc_bank'     => ['disk' => 'kyc', 'path' => 'bank'],
        'kyc_selfie'   => ['disk' => 'kyc', 'path' => 'selfie'],
    ];

    public function upload(UploadedFile $file, string $type, ?string $oldPath = null): string
    {
        $config = self::FOLDERS[$type] ?? ['disk' => 'public', 'path' => $type];

        // Delete old file if replacing
        if ($oldPath) {
            $this->delete($oldPath, $config['disk']);
        }

        $ext      = $file->getClientOriginalExtension();
        $filename = Str::uuid() . '.' . $ext;
        $path     = $config['path'] . '/' . $filename;

        Storage::disk($config['disk'])->putFileAs($config['path'], $file, $filename);

        // For public disk, return the web-accessible URL
        if ($config['disk'] === 'public') {
            return Storage::disk('public')->url($path);
        }

        // For private disk, return the storage path (served via controller)
        return $path;
    }

    public function delete(string $path, string $disk = 'public'): void
    {
        // Strip the /storage/ prefix to get the relative path
        $relativePath = ltrim(str_replace(config('app.url') . '/storage/', '', $path), '/');
        if (Storage::disk($disk)->exists($relativePath)) {
            Storage::disk($disk)->delete($relativePath);
        }
    }

    public function url(string $path): string
    {
        return Storage::disk('public')->url($path);
    }
}
