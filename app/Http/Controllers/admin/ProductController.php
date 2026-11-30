<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Morilog\Jalali\Jalalian;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['organization', 'creator']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('name_en', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('organization')) {
            $query->where('organization_id', $request->organization);
        }

        $products = $query->latest()->paginate(15)->withQueryString();

        $statuses = [
            'draft'          => 'پیش‌نویس',
            'pending_review' => 'در انتظار بررسی',
            'published'      => 'منتشر شده',
            'archived'       => 'بایگانی شده',
        ];

        $statusStyles = [
            'draft'          => ['class' => 'bg-sky-100 text-sky-800 border-sky-200', 'dot' => 'bg-sky-500'],
            'pending_review' => ['class' => 'bg-amber-100 text-amber-800 border-amber-200', 'dot' => 'bg-amber-500'],
            'published'      => ['class' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'dot' => 'bg-emerald-500'],
            'archived'       => ['class' => 'bg-slate-100 text-slate-700 border-slate-200', 'dot' => 'bg-slate-400'],
        ];

        $organizations = Organization::orderBy('name')->get();

        return view('admin.products.index', compact(
            'products', 'statuses', 'statusStyles', 'organizations'
        ));
    }

    public function create()
    {
        $organizations = Organization::orderBy('name')->get();
        return view('admin.products.create', compact('organizations'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'exists:organizations,id'],
            'name'            => ['required', 'string', 'max:255'],
            'name_en'         => ['nullable', 'string', 'max:255'],
            'summary'         => ['required', 'string', 'max:500'],
            'description'     => ['nullable', 'string'],
            'logo'            => ['nullable', 'image', 'max:2048'],
            'category'        => ['required', Rule::in(['software', 'hardware', 'lab', 'service', 'combined'])],
            'stage'           => ['required', Rule::in(['idea', 'research', 'design', 'prototype', 'mvp', 'beta', 'launched', 'scaling', 'mature'])],
            'trl_level'       => ['nullable', 'integer', 'between:1,9'],
            'launched_at'     => ['nullable', 'date'],
            'tech_stack'      => ['nullable', 'string', 'max:1000'],
            'tags'            => ['nullable', 'string', 'max:1000'],
            'website'         => ['nullable', 'url', 'max:255'],
            'demo_url'        => ['nullable', 'url', 'max:255'],
            'video_url'       => ['nullable', 'url', 'max:255'],
            'gallery'         => ['nullable', 'array', 'max:10'],
            'gallery.*'       => ['image', 'max:4096'],
            'documents'       => ['nullable', 'array', 'max:10'],
            'documents.*'     => ['file', 'mimes:pdf,doc,docx,ppt,pptx,zip', 'max:10240'],
            'status'          => ['required', Rule::in(['draft', 'pending_review', 'published', 'archived'])],
            'is_featured'     => ['sometimes', 'boolean'],
        ]);

        $storedPaths = [];

        try {
            $product = DB::transaction(function () use ($request, $validated, &$storedPaths) {
                $logo = null;
                if ($request->hasFile('logo')) {
                    $logo = $request->file('logo')->store('products/logos', 'public');
                    $storedPaths[] = $logo;
                }

                $gallery = [];
                foreach ($request->file('gallery', []) as $image) {
                    $gallery[] = $storedPaths[] = $image->store('products/gallery', 'public');
                }

                $documents = [];
                foreach ($request->file('documents', []) as $doc) {
                    $path = $storedPaths[] = $doc->store('products/documents', 'public');
                    $documents[] = ['name' => $doc->getClientOriginalName(), 'path' => $path];
                }

                return Product::create([
                    'organization_id' => $validated['organization_id'],
                    'created_by'      => auth()->id(),
                    'slug'            => $this->uniqueSlug($validated['name_en'] ?? null),
                    'name'            => $validated['name'],
                    'name_en'         => $validated['name_en'] ?? null,
                    'summary'         => $validated['summary'],
                    'description'     => $validated['description'] ?? null,
                    'logo'            => $logo,
                    'website'         => $validated['website'] ?? null,
                    'demo_url'        => $validated['demo_url'] ?? null,
                    'video_url'       => $validated['video_url'] ?? null,
                    'category'        => $validated['category'],
                    'stage'           => $validated['stage'],
                    'trl_level'       => $validated['trl_level'] ?? null,
                    'stage_changed_at'=> now(),
                    'launched_at'     => $validated['launched_at'] ?? null,
                    'physical_specs'  => null,
                    'software_specs'  => null,
                    'lab_specs'       => null,
                    'tech_stack'      => $this->splitList($validated['tech_stack'] ?? null),
                    'tags'            => $this->splitList($validated['tags'] ?? null),
                    'status'          => $validated['status'],
                    'is_featured'     => $validated['is_featured'] ?? false,
                    'gallery'         => $gallery ?: null,
                    'documents'       => $documents ?: null,
                ]);
            });

            $product->update(['code' => 'PRD-' . str_pad((string) $product->id, 6, '0', STR_PAD_LEFT)]);

        } catch (\Throwable $e) {
            Storage::disk('public')->delete($storedPaths);
            report($e);

            return back()->withInput()->with('error', 'ثبت محصول با خطا مواجه شد. لطفاً دوباره تلاش کنید.');
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'محصول با موفقیت ثبت شد.');
    }

    public function show(Product $product)
    {
        $product->load(['organization', 'creator']);
        $statusStyles = [
            'draft'          => ['class' => 'bg-sky-100 text-sky-800 border-sky-200', 'dot' => 'bg-sky-500'],
            'pending_review' => ['class' => 'bg-amber-100 text-amber-800 border-amber-200', 'dot' => 'bg-amber-500'],
            'published'      => ['class' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'dot' => 'bg-emerald-500'],
            'archived'       => ['class' => 'bg-slate-100 text-slate-700 border-slate-200', 'dot' => 'bg-slate-400'],
        ];
        $statusValue = $product->status;
        $st = $statusStyles[$statusValue] ?? ['class' => 'bg-slate-100 text-slate-700 border-slate-200', 'dot' => 'bg-slate-400'];

        return view('admin.products.show', compact('product', 'st', 'statusValue'));
    }

    /**
     * تایید و انتشار محصول (تغییر وضعیت به published).
     */
    public function approve(Request $request, Product $product)
    {
        $product->update([
            'status'      => 'published',
            'launched_at' => $product->launched_at ?? now(),
        ]);

        return redirect()
            ->route('admin.products.show', $product)
            ->with('success', 'محصول با موفقیت منتشر شد.');
    }

    /**
     * بایگانی محصول (تغییر وضعیت به archived).
     */
    public function archive(Request $request, Product $product)
    {
        $product->update(['status' => 'archived']);

        return redirect()
            ->route('admin.products.show', $product)
            ->with('success', 'محصول با موفقیت بایگانی شد.');
    }

    public function edit(Product $product)
    {
        $organizations = Organization::orderBy('name')->get();
        return view('admin.products.edit', compact('product', 'organizations'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'exists:organizations,id'],
            'name'            => ['required', 'string', 'max:255'],
            'name_en'         => ['nullable', 'string', 'max:255'],
            'summary'         => ['required', 'string', 'max:500'],
            'description'     => ['nullable', 'string'],
            'logo'            => ['nullable', 'image', 'max:2048'],
            'category'        => ['required', Rule::in(['software', 'hardware', 'lab', 'service', 'combined'])],
            'stage'           => ['required', Rule::in(['idea', 'research', 'design', 'prototype', 'mvp', 'beta', 'launched', 'scaling', 'mature'])],
            'trl_level'       => ['nullable', 'integer', 'between:1,9'],
            'launched_at'     => ['nullable', 'date'],
            'tech_stack'      => ['nullable', 'string', 'max:1000'],
            'tags'            => ['nullable', 'string', 'max:1000'],
            'website'         => ['nullable', 'url', 'max:255'],
            'demo_url'        => ['nullable', 'url', 'max:255'],
            'video_url'       => ['nullable', 'url', 'max:255'],
            'gallery'         => ['nullable', 'array', 'max:10'],
            'gallery.*'       => ['image', 'max:4096'],
            'documents'       => ['nullable', 'array', 'max:10'],
            'documents.*'     => ['file', 'mimes:pdf,doc,docx,ppt,pptx,zip', 'max:10240'],
            'remove_gallery'  => ['nullable', 'array'],
            'remove_gallery.*'=> ['string'],
            'remove_documents'=> ['nullable', 'array'],
            'remove_documents.*'=> ['string'],
            'status'          => ['required', Rule::in(['draft', 'pending_review', 'published', 'archived'])],
            'is_featured'     => ['sometimes', 'boolean'],
        ]);

        $storedPaths = [];
        $pathsToDelete = [];

        try {
            DB::transaction(function () use ($request, $validated, $product, &$storedPaths, &$pathsToDelete) {
                $logo = $product->logo;
                if ($request->hasFile('logo')) {
                    if ($logo) {
                        $pathsToDelete[] = $logo;
                    }
                    $logo = $request->file('logo')->store('products/logos', 'public');
                    $storedPaths[] = $logo;
                }

                $gallery = (array) $product->gallery;
                foreach ($validated['remove_gallery'] ?? [] as $path) {
                    if (($key = array_search($path, $gallery, true)) !== false) {
                        unset($gallery[$key]);
                    }
                    $pathsToDelete[] = $path;
                }
                foreach ($request->file('gallery', []) as $image) {
                    $gallery[] = $storedPaths[] = $image->store('products/gallery', 'public');
                }
                $gallery = array_values($gallery);

                $documents = (array) $product->documents;
                foreach ($validated['remove_documents'] ?? [] as $path) {
                    foreach ($documents as $i => $doc) {
                        $docPath = is_array($doc) ? ($doc['path'] ?? null) : $doc;
                        if ($docPath === $path) {
                            unset($documents[$i]);
                            break;
                        }
                    }
                    $pathsToDelete[] = $path;
                }
                foreach ($request->file('documents', []) as $doc) {
                    $path = $storedPaths[] = $doc->store('products/documents', 'public');
                    $documents[] = ['name' => $doc->getClientOriginalName(), 'path' => $path];
                }
                $documents = array_values($documents);

                $slug = $product->slug;
                if (!empty($validated['name_en'])) {
                    $newSlug = $this->uniqueSlug($validated['name_en'], $product->id);
                    if ($newSlug !== $product->slug) {
                        $slug = $newSlug;
                    }
                }

                $product->update([
                    'organization_id' => $validated['organization_id'],
                    'slug'            => $slug,
                    'name'            => $validated['name'],
                    'name_en'         => $validated['name_en'] ?? null,
                    'summary'         => $validated['summary'],
                    'description'     => $validated['description'] ?? null,
                    'logo'            => $logo,
                    'website'         => $validated['website'] ?? null,
                    'demo_url'        => $validated['demo_url'] ?? null,
                    'video_url'       => $validated['video_url'] ?? null,
                    'category'        => $validated['category'],
                    'stage'           => $validated['stage'],
                    'trl_level'       => $validated['trl_level'] ?? null,
                    'stage_changed_at'=> $validated['stage'] !== $product->stage ? now() : $product->stage_changed_at,
                    'launched_at'     => $validated['launched_at'] ?? null,
                    'physical_specs'  => null,
                    'software_specs'  => null,
                    'lab_specs'       => null,
                    'tech_stack'      => $this->splitList($validated['tech_stack'] ?? null),
                    'tags'            => $this->splitList($validated['tags'] ?? null),
                    'status'          => $validated['status'],
                    'is_featured'     => $validated['is_featured'] ?? false,
                    'gallery'         => $gallery ?: null,
                    'documents'       => $documents ?: null,
                ]);
            });

            foreach ($pathsToDelete as $path) {
                Storage::disk('public')->delete($path);
            }

        } catch (\Throwable $e) {
            Storage::disk('public')->delete($storedPaths);
            report($e);
            return back()->withInput()->with('error', 'بروزرسانی محصول با خطا مواجه شد. لطفاً دوباره تلاش کنید.');
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'محصول با موفقیت به‌روزرسانی شد.');
    }

    public function destroy(Product $product)
    {
        $paths = [];
        if ($product->logo) {
            $paths[] = $product->logo;
        }
        foreach ((array) $product->gallery as $path) {
            $paths[] = $path;
        }
        foreach ((array) $product->documents as $doc) {
            $paths[] = is_array($doc) ? ($doc['path'] ?? null) : $doc;
        }

        $product->delete();

        foreach ($paths as $path) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'محصول با موفقیت حذف شد.');
    }

    private function uniqueSlug(?string $nameEn, ?int $exceptId = null): string
    {
        $base = Str::slug($nameEn ?? '') ?: 'product';
        $slug = $base;

        $query = Product::withTrashed()->where('slug', $slug);
        if ($exceptId) {
            $query->where('id', '!=', $exceptId);
        }

        while ($query->exists()) {
            $slug = $base . '-' . Str::lower(Str::random(6));
            $query = Product::withTrashed()->where('slug', $slug);
            if ($exceptId) {
                $query->where('id', '!=', $exceptId);
            }
        }

        return $slug;
    }

    private function splitList(?string $value): ?array
    {
        if ($value === null) {
            return null;
        }
        $items = array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[,،]/u', $value))
        )));
        return $items ?: null;
    }
}
