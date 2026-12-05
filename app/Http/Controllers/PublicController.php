<?php

namespace App\Http\Controllers;

use App\Models\{Video, VideoCategory};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicController extends Controller
{
    public function home()
    {
        $featuredVideos = Video::active()->public()->featured()->take(3)->get();
        $plans = DB::table('investment_plans')->where('is_active', 1)->orderBy('sort_order')->take(6)->get();
        $projects = DB::table('government_projects')->where('is_active', 1)->orderByDesc('is_featured')->take(6)->get();
        $stats = [
            'investors'   => DB::table('users')->where('status', 'active')->count(),
            'aum'         => DB::table('investments')->where('status', 'active')->sum('amount'),
            'paid'        => DB::table('wallet_transactions')->where('type', 'roi_credit')->sum('amount'),
        ];
        return view('public.home', compact('featuredVideos', 'plans', 'projects', 'stats'));
    }

    public function plans()
    {
        $plans = DB::table('investment_plans')->where('is_active', 1)->orderBy('sort_order')->get();
        return view('public.plans', compact('plans'));
    }

    public function planDetail(string $slug)
    {
        $plan = DB::table('investment_plans')->where('slug', $slug)->where('is_active', 1)->firstOrFail();
        return view('public.plan-detail', compact('plan'));
    }

    public function nagpur()
    {
        $nagpurProjects = DB::table('government_projects')
            ->where('is_active', 1)
            ->where('city', 'Nagpur')
            ->orderByDesc('is_featured')
            ->get();
        return view('public.nagpur', compact('nagpurProjects'));
    }

    public function featuredProjects()
    {
        $projects = DB::table('government_projects')->where('is_active', 1)->orderByDesc('is_featured')->get();
        return view('public.projects', compact('projects'));
    }

    public function featuredProjectDetail(string $slug)
    {
        $project = DB::table('government_projects')->where('slug', $slug)->where('is_active', 1)->firstOrFail();
        return view('public.project-detail', compact('project'));
    }

    public function blog()
    {
        $posts = DB::table('blogs')->where('status', 'published')->orderByDesc('published_at')->paginate(12);
        return view('public.blog', compact('posts'));
    }

    public function blogPost(string $slug)
    {
        $post = DB::table('blogs')->where('slug', $slug)->where('status', 'published')->firstOrFail();
        return view('public.blog-post', compact('post'));
    }

    public function about()
    {
        return view('public.about');
    }

    public function contact()
    {
        return view('public.contact');
    }

    public function faq()
    {
        $faqs = DB::table('faqs')->where('is_active', 1)->orderBy('sort_order')->get();
        return view('public.faq', compact('faqs'));
    }

    public function submitLead(Request $request)
    {
        $request->validate([
            'name'   => 'required|string|max:150',
            'mobile' => 'required|string|max:15',
        ]);

        DB::table('leads')->insert([
            'name'       => $request->name,
            'mobile'     => $request->mobile,
            'email'      => $request->email,
            'city'       => $request->city,
            'interest'   => $request->interest,
            'message'    => $request->message,
            'source'     => 'homepage',
            'status'     => 'new',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Thank you! Our team will contact you within 2–4 hours.');
    }

    public function newsletter(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        // Store in DB or forward to email service
        return back()->with('success', 'You\'re subscribed!');
    }
}
