<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $products = Product::all();
        return view('user.product.index' , compact('products'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('user.product.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        abort_if($user->isBlocked(), 403, 'حساب شما مسدود است.');

        $organization = $user->organizations()->first();
        abort_if(! $organization, 403, 'ابتدا باید یک تیم ایجاد کنید.');

        // مقدارهای مجاز (در صورت داشتن Enum: array_column(ProductCategory::cases(), 'value'))
        $categories = ['software', 'hardware', 'lab', 'service', 'combined'];
        $stages     = ['idea', 'research', 'design', 'prototype', 'mvp', 'beta', 'launched', 'scaling', 'mature'];

        // مشخصات فنی مجاز برای هر دسته‌بندی (هماهنگ با فرم)
        $specCategories = [
            'physical_specs' => ['hardware', 'combined'],
            'software_specs' => ['software', 'combined'],
            'lab_specs'      => ['lab', 'combined'],
        ];

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'name_en'     => ['nullable', 'string', 'max:255'],
            'summary'     => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'logo'        => ['nullable', 'image', 'max:2048'],

            'category'    => ['required', Rule::in($categories)],
            'stage'       => ['required', Rule::in($stages)],
            'trl_level'   => ['nullable', 'integer', 'between:1,9'],
            'launched_at' => ['nullable', 'date'],
            'tech_stack'  => ['nullable', 'string', 'max:1000'],
            'tags'        => ['nullable', 'string', 'max:1000'],

            'physical_specs'   => ['nullable', 'array'],
            'physical_specs.*' => ['nullable', 'string', 'max:255'],
            'software_specs'   => ['nullable', 'array'],
            'software_specs.*' => ['nullable', 'string', 'max:255'],
            'lab_specs'        => ['nullable', 'array'],
            'lab_specs.*'      => ['nullable', 'string', 'max:255'],

            'website'   => ['nullable', 'url', 'max:255'],
            'demo_url'  => ['nullable', 'url', 'max:255'],
            'video_url' => ['nullable', 'url', 'max:255'],

            'gallery'     => ['nullable', 'array', 'max:10'],
            'gallery.*'   => ['image', 'max:4096'],
            'documents'   => ['nullable', 'array', 'max:10'],
            'documents.*' => ['file', 'mimes:pdf,doc,docx,ppt,pptx,zip', 'max:10240'],

            'action' => ['required', Rule::in(['draft', 'submit'])],
        ]);

        // ── مشخصات فنی: فقط بخش‌های مرتبط با دسته‌بندی، بدون مقدارهای خالی ──
        $specs = [];
        foreach ($specCategories as $key => $allowedCategories) {
            $items = in_array($validated['category'], $allowedCategories, true)
                ? array_filter(array_map('trim', $validated[$key] ?? []), fn ($v) => $v !== '')
                : [];

            $specs[$key] = $items ?: null;
        }

        $storedPaths = []; // برای پاک‌سازی فایل‌ها در صورت بروز خطا

        try {
            $product = DB::transaction(function () use ($request, $validated, $specs, $organization, $user, &$storedPaths) {

                // ── آپلود فایل‌ها ──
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

                // ── ساخت محصول ──
                $product = Product::create([
                    'organization_id' => $organization->id,
                    'created_by'      => $user->id,
                    'slug'            => $this->uniqueSlug($validated['name_en'] ?? null),

                    'name'        => $validated['name'],
                    'name_en'     => $validated['name_en'] ?? null,
                    'summary'     => $validated['summary'],
                    'description' => $validated['description'] ?? null,
                    'logo'        => $logo,
                    'website'     => $validated['website'] ?? null,
                    'demo_url'    => $validated['demo_url'] ?? null,
                    'video_url'   => $validated['video_url'] ?? null,

                    'category'         => $validated['category'],
                    'stage'            => $validated['stage'],
                    'trl_level'        => $validated['trl_level'] ?? null,
                    'stage_changed_at' => now(),
                    'launched_at'      => $validated['launched_at'] ?? null,

                    'physical_specs' => $specs['physical_specs'],
                    'software_specs' => $specs['software_specs'],
                    'lab_specs'      => $specs['lab_specs'],
                    'tech_stack'     => $this->splitList($validated['tech_stack'] ?? null),
                    'tags'           => $this->splitList($validated['tags'] ?? null),

                    'status'      => $validated['action'] === 'submit' ? 'pending_review' : 'draft',
                    'is_featured' => false,

                    'gallery'   => $gallery ?: null,
                    'documents' => $documents ?: null,
                ]);

                // کد محصول بر اساس شناسه، مثلاً PRD-000042
                $product->update(['code' => 'PRD-' . str_pad((string) $product->id, 6, '0', STR_PAD_LEFT)]);

                return $product;
            });
        } catch (\Throwable $e) {
            // پاک کردن فایل‌های آپلود شده در صورت خطا
            Storage::disk('public')->delete($storedPaths);

            // لاگ کردن خطا برای بررسی در فایل storage/logs/laravel.log
            report($e);

            // نمایش خطای دقیق به کاربر برای دیباگ (فقط موقت)
            return back()->withInput()->with('error', 'خطای دقیق: ' . $e->getMessage() . ' | خط: ' . $e->getLine());
        }

        return redirect()
            ->route('user.products.index')
            ->with('success', $product->status === 'pending_review'
                ? 'محصول ثبت شد و برای بررسی ارسال گردید.'
                : 'محصول به‌عنوان پیش‌نویس ذخیره شد.');
    }

    /**
     * تولید slug یکتا (با احتساب رکوردهای حذف‌شده‌ی softDelete).
     */
    private function uniqueSlug(?string $nameEn): string
    {
        $base = Str::slug($nameEn ?? '') ?: 'product';
        $slug = $base;

        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . Str::lower(Str::random(6));
        }

        return $slug;
    }

    /**
     * تبدیل رشته‌ی جداشده با ویرگول (فارسی یا انگلیسی) به آرایه.
     */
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

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        //
    }
}
