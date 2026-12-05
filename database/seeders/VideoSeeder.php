<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VideoSeeder extends Seeder
{
    public function run(): void
    {
        // Video categories already seeded in complete-schema.sql
        // This seeds 3 starter videos for the gallery

        $catId = DB::table('video_categories')->where('slug', 'nagpur-development')->value('id');

        $videos = [
            [
                'category_id'   => $catId,
                'title'         => 'MIHAN SEZ Nagpur — Full Project Overview 2026',
                'slug'          => 'mihan-sez-nagpur-overview-2026',
                'description'   => 'Complete tour of MIHAN SEZ — Asia\'s largest multi-modal hub at Nagpur Airport zone.',
                'type'          => 'youtube',
                'video_url'     => 'https://www.youtube.com/watch?v=eE7ET90iSVQ',
                'video_id'      => 'eE7ET90iSVQ',
                'thumbnail_url' => 'https://img.youtube.com/vi/eE7ET90iSVQ/hqdefault.jpg',
                'duration'      => '12:34',
                'is_featured'   => 1,
                'is_public'     => 1,
                'is_active'     => 1,
                'sort_order'    => 1,
                'uploaded_by'   => 1,
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
            [
                'category_id'   => $catId,
                'title'         => 'Nagpur Metro Phase 2 — Investor Briefing',
                'slug'          => 'nagpur-metro-phase-2-investor-briefing',
                'description'   => 'Everything investors need to know about Nagpur Metro Phase 2 TOD opportunities.',
                'type'          => 'youtube',
                'video_url'     => 'https://www.youtube.com/watch?v=PLACEHOLDER1',
                'video_id'      => 'PLACEHOLDER1',
                'thumbnail_url' => null,
                'duration'      => '08:21',
                'is_featured'   => 1,
                'is_public'     => 1,
                'is_active'     => 1,
                'sort_order'    => 2,
                'uploaded_by'   => 1,
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
            [
                'category_id'   => DB::table('video_categories')->where('slug', 'testimonials')->value('id'),
                'title'         => 'How I Earned ₹1.8 Lakh in 12 Months — Nagpur Investor',
                'slug'          => 'nagpur-investor-story-18-lakh',
                'description'   => 'Real investor testimonial — Rajesh Kumar shares his experience with Vanguard Group MIHAN SEZ plan.',
                'type'          => 'youtube',
                'video_url'     => 'https://www.youtube.com/watch?v=PLACEHOLDER2',
                'video_id'      => 'PLACEHOLDER2',
                'thumbnail_url' => null,
                'duration'      => '05:47',
                'is_featured'   => 0,
                'is_public'     => 1,
                'is_active'     => 1,
                'sort_order'    => 3,
                'uploaded_by'   => 1,
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
        ];

        DB::table('videos')->insert($videos);

        $this->command->info('✅ 3 starter videos seeded.');
    }
}
