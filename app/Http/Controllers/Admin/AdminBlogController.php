<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\BlogCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminBlogController extends Controller
{
    use \App\Traits\HasBulkActions;
    protected $model = \App\Models\BlogPost::class;
    public function index(Request $request)
    {
        $baseQuery = BlogPost::query();
        if (!auth()->user()->hasRole('admin')) {
            $baseQuery->where('user_id', auth()->id());
        }

        $counts = [
            'all'       => (clone $baseQuery)->count(),
            'published' => (clone $baseQuery)->published()->count(),
            'scheduled' => (clone $baseQuery)->scheduled()->count(),
            'draft'     => (clone $baseQuery)->drafted()->count(),
            'trash'     => (clone $baseQuery)->onlyTrashed()->count(),
        ];

        $status = $request->query('status', 'all');
        if ($status === 'trash') {
            $query = (clone $baseQuery)->onlyTrashed()->with('category', 'author');
        } else {
            $query = (clone $baseQuery)->with('category', 'author');
            if ($status === 'published') {
                $query->published();
            } elseif ($status === 'scheduled') {
                $query->scheduled();
            } elseif ($status === 'draft') {
                $query->drafted();
            }
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 20;
        }

        $posts = ($status === 'trash' ? $query->latest('deleted_at') : $query->latest('id'))
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.blog.index', compact('posts', 'counts', 'status'));
    }

    public function create()
    {
        $categories = BlogCategory::all();
        return view('admin.blog.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $rawSlug = trim((string) $request->input('slug', ''));
        if ($rawSlug !== '' && BlogPost::onlyTrashed()->where('slug', $rawSlug)->exists()) {
            return redirect()->back()->withInput()->withErrors([
                'slug' => 'This slug is currently used by a post in Trash. Permanently delete or restore that post from the Trash tab to reuse this slug.',
            ]);
        }

        $validated = $request->validate([
            'title'            => ['required','string','max:255'],
            'slug'             => ['nullable','string','max:255','unique:blog_posts,slug'],
            'body'             => ['required','string'],
            'excerpt'          => ['nullable','string','max:500'],
            'blog_category_id' => ['nullable','exists:blog_categories,id'],
            'status'           => ['required','in:draft,scheduled,published'],
            'published_at'     => ['nullable','date'],
            'image'            => ['nullable','image','mimes:jpeg,png,webp','max:2048'],
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = $this->generateUniqueSlug($validated['title']);
        }
        $validated['user_id'] = auth()->id();
        
        if ($request->hasFile('image')) {
            $validated['image'] = \App\Services\ImageOptimizerService::storeAndOptimize($request->file('image'), 'blog', 1200);
        }

        $status = $validated['status'];
        if ($status === 'published') {
            $validated['published_at'] = now();
        } elseif ($status === 'scheduled') {
            if (empty($validated['published_at'])) {
                return redirect()->back()->withInput()->withErrors(['published_at' => 'Please select a date and time for scheduling.']);
            }
            $validated['published_at'] = \Carbon\Carbon::parse($validated['published_at']);
        } else {
            $validated['status'] = 'draft';
            $validated['published_at'] = null;
        }

        $post = BlogPost::create($validated);

        if ($request->has('seo')) {
            $seoData = $request->input('seo');
            if ($request->hasFile('seo.og_image_file')) {
                $seoData['og_image'] = \App\Services\ImageOptimizerService::storeAndOptimize($request->file('seo.og_image_file'), 'seo/og', 1200);
            }
            $post->updateSeo($seoData);
        }
        return redirect()->route('admin.blog-posts.index')->with('success', 'Blog post created successfully.');
    }

    public function edit(BlogPost $blogPost)
    {
        if (!auth()->user()->hasRole('admin') && $blogPost->user_id !== auth()->id()) {
            abort(403);
        }
        $categories = BlogCategory::all();
        return view('admin.blog.edit', compact('blogPost', 'categories'));
    }

    public function update(Request $request, BlogPost $blogPost)
    {
        if (!auth()->user()->hasRole('admin') && $blogPost->user_id !== auth()->id()) {
            abort(403);
        }

        $rawSlug = trim((string) $request->input('slug', ''));
        if ($rawSlug !== '' && BlogPost::onlyTrashed()->where('slug', $rawSlug)->where('id', '!=', $blogPost->id)->exists()) {
            return redirect()->back()->withInput()->withErrors([
                'slug' => 'This slug is currently used by a post in Trash. Permanently delete or restore that post from the Trash tab to reuse this slug.',
            ]);
        }
        
        $validated = $request->validate([
            'title'            => ['required','string','max:255'],
            'slug'             => ['nullable','string','max:255','unique:blog_posts,slug,'.$blogPost->id],
            'body'             => ['required','string'],
            'excerpt'          => ['nullable','string','max:500'],
            'blog_category_id' => ['nullable','exists:blog_categories,id'],
            'status'           => ['required','in:draft,scheduled,published'],
            'published_at'     => ['nullable','date'],
            'image'            => ['nullable','image','mimes:jpeg,png,webp','max:2048'],
        ]);

        if ($rawSlug === '') {
            $validated['slug'] = !empty($blogPost->slug)
                ? $blogPost->slug
                : $this->generateUniqueSlug($validated['title'], $blogPost->id);
        } else {
            $validated['slug'] = $rawSlug;
        }

        if ($request->hasFile('image')) {
            if ($blogPost->image) Storage::disk('public')->delete($blogPost->image);
            $validated['image'] = \App\Services\ImageOptimizerService::storeAndOptimize($request->file('image'), 'blog', 1200);
        } elseif ($request->boolean('remove_image') && $blogPost->image) {
            Storage::disk('public')->delete($blogPost->image);
            $validated['image'] = null;
        }

        $status = $validated['status'];
        if ($status === 'published') {
            if ($blogPost->published_at && $blogPost->published_at->isPast()) {
                $validated['published_at'] = $blogPost->published_at;
            } else {
                $validated['published_at'] = now();
            }
        } elseif ($status === 'scheduled') {
            if (!empty($validated['published_at'])) {
                $validated['published_at'] = \Carbon\Carbon::parse($validated['published_at']);
            } elseif ($blogPost->published_at && $blogPost->published_at->isFuture()) {
                $validated['published_at'] = $blogPost->published_at;
            } else {
                return redirect()->back()->withInput()->withErrors(['published_at' => 'Please select a date and time for scheduling.']);
            }
        } else {
            $validated['status'] = 'draft';
            $validated['published_at'] = null;
        }

        $blogPost->update($validated);

        if ($request->has('seo')) {
            $seoData = $request->input('seo');
            if ($request->hasFile('seo.og_image_file')) {
                if ($blogPost->seoMeta && $blogPost->seoMeta->og_image && !Str::startsWith($blogPost->seoMeta->og_image, 'http')) {
                    Storage::disk('public')->delete($blogPost->seoMeta->og_image);
                }
                $seoData['og_image'] = \App\Services\ImageOptimizerService::storeAndOptimize($request->file('seo.og_image_file'), 'seo/og', 1200);
            }
            $blogPost->updateSeo($seoData);
        }
        return redirect()->route('admin.blog-posts.index')->with('success', 'Post updated successfully.');
    }

    public function destroy(BlogPost $blogPost)
    {
        if (!auth()->user()->hasRole('admin') && $blogPost->user_id !== auth()->id()) {
            abort(403);
        }
        
        $blogPost->delete();
        return redirect()->route('admin.blog-posts.index')->with('success', 'Post moved to Trash.');
    }

    public function restore($id)
    {
        $blogPost = BlogPost::onlyTrashed()->findOrFail($id);
        if (!auth()->user()->hasRole('admin') && $blogPost->user_id !== auth()->id()) {
            abort(403);
        }

        $blogPost->restore();
        return redirect()->route('admin.blog-posts.index', ['status' => 'trash'])->with('success', 'Post restored successfully.');
    }

    public function forceDelete($id)
    {
        $blogPost = BlogPost::onlyTrashed()->findOrFail($id);
        if (!auth()->user()->hasRole('admin') && $blogPost->user_id !== auth()->id()) {
            abort(403);
        }

        $this->purgePost($blogPost);
        return redirect()->route('admin.blog-posts.index', ['status' => 'trash'])->with('success', 'Post permanently deleted. Its slug is now available for reuse.');
    }

    public function emptyTrash()
    {
        $query = BlogPost::onlyTrashed();
        if (!auth()->user()->hasRole('admin')) {
            $query->where('user_id', auth()->id());
        }

        $trashedPosts = $query->with('seoMeta')->get();
        $count = $trashedPosts->count();

        foreach ($trashedPosts as $post) {
            $this->purgePost($post);
        }

        return redirect()->route('admin.blog-posts.index', ['status' => 'trash'])->with('success', "{$count} trashed post(s) permanently deleted.");
    }

    public function bulkAction(Request $request)
    {
        $action = $request->input('action');
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return back()->with('error', 'No items selected.');
        }

        $isAdmin = auth()->user()->hasRole('admin');

        switch ($action) {
            case 'delete':
                $query = BlogPost::whereIn('id', $ids);
                if (!$isAdmin) $query->where('user_id', auth()->id());
                $count = $query->count();
                $query->delete();
                return back()->with('success', "{$count} post(s) moved to Trash.");

            case 'publish':
                $query = BlogPost::whereIn('id', $ids);
                if (!$isAdmin) $query->where('user_id', auth()->id());
                $posts = $query->get();
                foreach ($posts as $post) {
                    $post->status = 'published';
                    if (!$post->published_at || $post->published_at->isFuture()) {
                        $post->published_at = now();
                    }
                    $post->save();
                }
                return back()->with('success', $posts->count() . ' post(s) published.');

            case 'draft':
                $query = BlogPost::whereIn('id', $ids);
                if (!$isAdmin) $query->where('user_id', auth()->id());
                $count = $query->update(['status' => 'draft', 'published_at' => null]);
                return back()->with('success', "{$count} post(s) moved to Draft.");

            case 'restore':
                $query = BlogPost::onlyTrashed()->whereIn('id', $ids);
                if (!$isAdmin) $query->where('user_id', auth()->id());
                $count = $query->count();
                $query->restore();
                return back()->with('success', "{$count} post(s) restored.");

            case 'force_delete':
                $query = BlogPost::onlyTrashed()->whereIn('id', $ids)->with('seoMeta');
                if (!$isAdmin) $query->where('user_id', auth()->id());
                $posts = $query->get();
                foreach ($posts as $post) {
                    $this->purgePost($post);
                }
                return back()->with('success', $posts->count() . ' post(s) permanently deleted.');

            default:
                return back()->with('error', 'Unsupported bulk action.');
        }
    }

    protected function purgePost(BlogPost $post): void
    {
        if ($post->image) {
            Storage::disk('public')->delete($post->image);
        }

        if ($post->seoMeta) {
            if ($post->seoMeta->og_image && !Str::startsWith($post->seoMeta->og_image, 'http')) {
                Storage::disk('public')->delete($post->seoMeta->og_image);
            }
            $post->seoMeta->delete();
        }

        $post->forceDelete();
    }

    protected function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'post-' . Str::lower(Str::random(6));
        $slug = $base;
        $counter = 1;

        while (
            BlogPost::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }

    public function show(BlogPost $blogPost)
    {
        return redirect()->route('admin.blog-posts.edit', $blogPost->id);
    }

    public function uploadImage(Request $request)
    {
        $request->validate([
            'file' => 'required|image|max:5120',
        ]);

        $path = \App\Services\ImageOptimizerService::storeAndOptimize($request->file('file'), 'blog/content', 1200);

        return response()->json([
            'location' => asset('storage/' . $path)
        ]);
    }
}
