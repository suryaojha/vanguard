<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GovernmentProjectController extends Controller
{
    public function __construct(private ImageUploadService $imageUpload) {}

    public function index()
    {
        $projects = DB::table('government_projects')->orderByDesc('created_at')->paginate(20);
        return view('admin.projects.index', compact('projects'));
    }

    public function create()
    {
        return view('admin.projects.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:200',
            'city'        => 'required|string|max:100',
            'state'       => 'required|string|max:100',
            'category'    => 'required|string|max:100',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072', // 3MB max
            'investment_amount' => 'nullable|numeric',
        ]);

        $imageUrl = null;
        if ($request->hasFile('image')) {
            // Saves to: storage/app/public/projects/<uuid>.jpg
            // Web URL:  /storage/projects/<uuid>.jpg
            $imageUrl = $this->imageUpload->upload($request->file('image'), 'project');
        }

        DB::table('government_projects')->insert([
            'name'              => $request->name,
            'slug'              => Str::slug($request->name) . '-' . Str::random(5),
            'city'              => $request->city,
            'state'             => $request->state,
            'category'          => $request->category,
            'description'       => $request->description,
            'image_url'         => $imageUrl,
            'investment_amount' => $request->investment_amount,
            'expected_return'   => $request->expected_return,
            'is_active'         => $request->boolean('is_active', true),
            'is_featured'       => $request->boolean('is_featured', false),
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        return redirect()->route('admin.featured-projects.index')
            ->with('success', 'Project created. Image saved to storage/projects/');
    }

    public function edit(int $id)
    {
        $project = DB::table('government_projects')->findOrFail($id);
        return view('admin.projects.edit', compact('project'));
    }

    public function update(Request $request, int $id)
    {
        $request->validate([
            'name'  => 'required|string|max:200',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $project  = DB::table('government_projects')->where('id', $id)->first();
        $imageUrl = $project->image_url;

        if ($request->hasFile('image')) {
            // Deletes old image, saves new one to storage/app/public/projects/
            $imageUrl = $this->imageUpload->upload($request->file('image'), 'project', $imageUrl);
        }

        DB::table('government_projects')->where('id', $id)->update([
            'name'              => $request->name,
            'city'              => $request->city,
            'state'             => $request->state,
            'category'          => $request->category,
            'description'       => $request->description,
            'image_url'         => $imageUrl,
            'investment_amount' => $request->investment_amount,
            'expected_return'   => $request->expected_return,
            'is_active'         => $request->boolean('is_active', true),
            'is_featured'       => $request->boolean('is_featured', false),
            'updated_at'        => now(),
        ]);

        return redirect()->route('admin.featured-projects.index')
            ->with('success', 'Project updated.');
    }

    public function destroy(int $id)
    {
        $project = DB::table('government_projects')->where('id', $id)->first();
        if ($project?->image_url) {
            $this->imageUpload->delete($project->image_url);
        }
        DB::table('government_projects')->where('id', $id)->delete();
        return redirect()->route('admin.featured-projects.index')->with('success', 'Project deleted.');
    }

    public function toggle(int $id)
    {
        $project = DB::table('government_projects')->where('id', $id)->first();
        DB::table('government_projects')->where('id', $id)->update(['is_active' => !$project->is_active]);
        return back()->with('success', 'Status toggled.');
    }

    public function feature(int $id)
    {
        $project = DB::table('government_projects')->where('id', $id)->first();
        DB::table('government_projects')->where('id', $id)->update(['is_featured' => !$project->is_featured]);
        return back()->with('success', 'Featured status toggled.');
    }

    public function show(int $id)
    {
        $project = DB::table('government_projects')->where('id', $id)->firstOrFail();
        return view('admin.projects.show', compact('project'));
    }
}
