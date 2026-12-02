@extends('layouts.public')

@section('title', 'افزودن محصول')

@section('content')
@php
    // گزینه‌ها (در صورت داشتن Enum می‌توانید با Enum::cases() جایگزین کنید)
    $categories = [
        'software' => 'نرم‌افزاری',
        'hardware' => 'سخت‌افزاری',
        'lab'      => 'آزمایشگاهی',
        'service'  => 'خدماتی',
        'combined' => 'ترکیبی',
    ];
    $stages = [
        'idea'      => 'ایده',
        'research'  => 'پژوهش',
        'design'    => 'طراحی',
        'prototype' => 'نمونه اولیه',
        'mvp'       => 'محصول حداقلی (MVP)',
        'beta'      => 'بتا',
        'launched'  => 'عرضه‌شده',
        'scaling'   => 'در حال مقیاس‌پذیری',
        'mature'    => 'بالغ',
    ];

    // مشخصات فنی که بر اساس دسته‌بندی نمایش داده می‌شوند
    $specs = [
        'physical_specs' => [
            'title'  => 'مشخصات فیزیکی',
            'cats'   => ['hardware', 'combined'],
            'fields' => ['dimensions' => 'ابعاد', 'weight' => 'وزن', 'material' => 'جنس / متریال', 'power' => 'منبع تغذیه'],
        ],
        'software_specs' => [
            'title'  => 'مشخصات نرم‌افزاری',
            'cats'   => ['software', 'combined'],
            'fields' => ['platform' => 'پلتفرم', 'language' => 'زبان برنامه‌نویسی', 'license' => 'مجوز', 'version' => 'نسخه'],
        ],
        'lab_specs' => [
            'title'  => 'مشخصات آزمایشگاهی',
            'cats'   => ['lab', 'combined'],
            'fields' => ['lab_type' => 'نوع آزمایشگاه', 'equipment' => 'تجهیزات', 'standards' => 'استانداردها'],
        ],
    ];

    $selectedCategory = old('category');

    // کلاس‌های مشترک فرم (همان کلاس‌های صفحه‌ی مدیریت تیم)
    $input = 'w-full px-3 py-2.5 text-sm rounded-lg border border-slate-300 bg-slate-50 placeholder:text-slate-400 '
           . 'focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition';
    $file  = 'w-full text-sm text-slate-600 file:ml-3 file:px-3.5 file:py-2 file:text-xs file:font-bold file:text-indigo-700 '
           . 'file:bg-indigo-50 file:border-0 file:rounded-lg hover:file:bg-indigo-100 file:cursor-pointer';
    $label = 'block mb-1.5 text-xs font-medium text-slate-500';
    $card  = 'bg-white rounded-2xl border border-slate-200 shadow-sm';
    $head  = 'px-6 py-4 border-b border-slate-200 flex items-center gap-3';
@endphp

<section class="relative overflow-hidden bg-gradient-to-b from-indigo-50 via-white to-white min-h-[calc(100vh-5rem)]">

    {{-- Decorative blobs --}}
    <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-indigo-300/30 blur-3xl"></div>
    <div class="pointer-events-none absolute top-48 -left-24 w-80 h-80 rounded-full bg-fuchsia-300/20 blur-3xl"></div>

    <div class="relative max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">

        {{-- Back --}}
        <a href="{{ route('user.products.index') }}"
           class="inline-flex items-center gap-1.5 mb-6 text-sm font-medium text-slate-500 hover:text-indigo-600 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg>
            بازگشت به محصولات
        </a>

        {{-- Flash / errors --}}
        @if (session('error'))
            <div class="mb-6 px-4 py-3 text-sm text-red-700 bg-red-50 border border-red-200 rounded-xl">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-6 px-4 py-3 text-sm text-red-700 bg-red-50 border border-red-200 rounded-xl">
                لطفاً خطاهای فرم را بررسی کنید: {{ $errors->first() }}
            </div>
        @endif

        {{-- Header --}}
        <div class="mb-6 bg-white rounded-2xl border border-slate-200 shadow-xl shadow-slate-900/5 p-6 sm:p-8">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">افزودن محصول</h1>
            <p class="mt-2 text-sm text-slate-500">اطلاعات محصول را وارد کنید. فیلدهای ستاره‌دار الزامی هستند.</p>
        </div>

        @if (auth()->user()->isBlocked())
            <div class="px-4 py-3 text-sm font-bold text-red-800 bg-red-100 border border-red-200 rounded-xl">
                حساب شما مسدود است - امکان افزودن محصول وجود ندارد.
            </div>
        @else
        <form method="POST" action="{{ route('user.products.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            {{-- ============ 1. Basic ============ --}}
            <div class="{{ $card }}">
                <div class="{{ $head }}">
                    <span class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 21a9 9 0 100-18 9 9 0 000 18zM12 8h.01M11 12h1v4h1"/></svg>
                    </span>
                    <h2 class="text-base font-semibold text-slate-800">اطلاعات پایه</h2>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="name" class="{{ $label }}">نام محصول <span class="text-red-500">*</span></label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="255" required class="{{ $input }}">
                        @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="name_en" class="{{ $label }}">نام انگلیسی</label>
                        <input id="name_en" type="text" name="name_en" value="{{ old('name_en') }}" maxlength="255" dir="ltr" class="{{ $input }}">
                        @error('name_en')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="summary" class="{{ $label }}">خلاصه <span class="text-red-500">*</span> <span class="text-slate-400">(حداکثر ۵۰۰ کاراکتر)</span></label>
                        <textarea id="summary" name="summary" rows="3" maxlength="500" required class="{{ $input }}">{{ old('summary') }}</textarea>
                        @error('summary')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="description-editor" class="{{ $label }}">
                            توضیحات کامل
                        </label>

                        {{-- Quill Editor --}}
                        <div id="description-editor" class="bg-white rounded-lg"></div>

                        {{-- Hidden textarea --}}
                        <textarea
                            id="description"
                            name="description"
                            class="hidden"
                        >{{ old('description') }}</textarea>

                        @error('description')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="logo" class="{{ $label }}">لوگو</label>
                        <input id="logo" type="file" name="logo" accept="image/*" class="{{ $file }}">
                        @error('logo')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- ============ 2. Category & maturity ============ --}}
            <div class="{{ $card }}">
                <div class="{{ $head }}">
                    <span class="w-9 h-9 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5m0 0l9-5m-9 5v8"/></svg>
                    </span>
                    <h2 class="text-base font-semibold text-slate-800">دسته‌بندی و مرحله</h2>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="category" class="{{ $label }}">دسته‌بندی <span class="text-red-500">*</span></label>
                        <select id="category" name="category" required class="{{ $input }}">
                            <option value="">انتخاب کنید</option>
                            @foreach ($categories as $value => $text)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                        @error('category')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="stage" class="{{ $label }}">مرحله‌ی محصول <span class="text-red-500">*</span></label>
                        <select id="stage" name="stage" required class="{{ $input }}">
                            <option value="">انتخاب کنید</option>
                            @foreach ($stages as $value => $text)
                                <option value="{{ $value }}" @selected(old('stage') === $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                        @error('stage')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="trl_level" class="{{ $label }}">سطح آمادگی فناوری (TRL)</label>
                        <select id="trl_level" name="trl_level" class="{{ $input }}">
                            <option value="">نامشخص</option>
                            @for ($i = 1; $i <= 9; $i++)
                                <option value="{{ $i }}" @selected((string) old('trl_level') === (string) $i)>TRL {{ $i }}</option>
                            @endfor
                        </select>
                        @error('trl_level')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="launched_at" class="{{ $label }}">تاریخ عرضه</label>
                        <input id="launched_at" type="date" name="launched_at" value="{{ old('launched_at') }}" dir="ltr" class="{{ $input }}">
                        @error('launched_at')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tech_stack" class="{{ $label }}">فناوری‌های به‌کاررفته <span class="text-slate-400">(با ویرگول جدا کنید)</span></label>
                        <input id="tech_stack" type="text" name="tech_stack" value="{{ old('tech_stack') }}" placeholder="Laravel, MySQL, Arduino" class="{{ $input }}">
                        @error('tech_stack')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tags" class="{{ $label }}">برچسب‌ها <span class="text-slate-400">(با ویرگول جدا کنید)</span></label>
                        <input id="tags" type="text" name="tags" value="{{ old('tags') }}" placeholder="هوش مصنوعی, سلامت" class="{{ $input }}">
                        @error('tags')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- ============ 3. Specs (shown by category) ============ --}}
            @foreach ($specs as $key => $spec)
                <div data-cats="{{ implode(',', $spec['cats']) }}"
                     class="{{ $card }} {{ in_array($selectedCategory, $spec['cats'], true) ? '' : 'hidden' }}">
                    <div class="{{ $head }}">
                        <span class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                        </span>
                        <h2 class="text-base font-semibold text-slate-800">{{ $spec['title'] }}</h2>
                    </div>
                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        @foreach ($spec['fields'] as $field => $text)
                            <div>
                                <label for="{{ $key }}_{{ $field }}" class="{{ $label }}">{{ $text }}</label>
                                <input id="{{ $key }}_{{ $field }}" type="text" name="{{ $key }}[{{ $field }}]"
                                       value="{{ old($key . '.' . $field) }}" class="{{ $input }}">
                                @error($key . '.' . $field)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            {{-- ============ 4. Links & media ============ --}}
            <div class="{{ $card }}">
                <div class="{{ $head }}">
                    <span class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M10 14a5 5 0 007 0l3-3a5 5 0 00-7-7l-1 1M14 10a5 5 0 00-7 0l-3 3a5 5 0 007 7l1-1"/></svg>
                    </span>
                    <h2 class="text-base font-semibold text-slate-800">لینک‌ها و رسانه</h2>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                    @foreach (['website' => 'وب‌سایت', 'demo_url' => 'نسخه‌ی نمایشی (دمو)', 'video_url' => 'لینک ویدیو'] as $field => $text)
                        <div class="{{ $field === 'video_url' ? 'sm:col-span-2' : '' }}">
                            <label for="{{ $field }}" class="{{ $label }}">{{ $text }}</label>
                            <input id="{{ $field }}" type="url" name="{{ $field }}" value="{{ old($field) }}" placeholder="https://" dir="ltr" class="{{ $input }}">
                            @error($field)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                    <div class="sm:col-span-2">
                        <label for="gallery" class="{{ $label }}">گالری تصاویر</label>
                        <input id="gallery" type="file" name="gallery[]" accept="image/*" multiple class="{{ $file }}">
                        @error('gallery')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        @error('gallery.*')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="documents" class="{{ $label }}">مستندات <span class="text-slate-400">(PDF، Word و ...)</span></label>
                        <input id="documents" type="file" name="documents[]" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip" multiple class="{{ $file }}">
                        @error('documents')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        @error('documents.*')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- ============ Actions ============ --}}
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                <a href="{{ route('user.products.index') }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-bold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200 transition-colors">
                    انصراف
                </a>
                <button type="submit" name="action" value="draft"
                        class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-bold text-indigo-700 bg-indigo-50 rounded-xl hover:bg-indigo-100 transition-colors">
                    ذخیره به‌عنوان پیش‌نویس
                </button>
                <button type="submit" name="action" value="submit"
                        class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-bold text-white rounded-xl
                               bg-gradient-to-l from-indigo-600 to-fuchsia-500 shadow-md shadow-indigo-500/30
                               hover:shadow-lg hover:-translate-y-0.5 transition-all">
                    ثبت و ارسال برای بررسی
                </button>
            </div>
        </form>

        {{-- نمایش بخش مشخصات مرتبط با دسته‌بندی؛ فیلدهای مخفی ارسال نمی‌شوند --}}
        <script>
            (function () {
                var sel = document.getElementById('category');
                function sync() {
                    document.querySelectorAll('[data-cats]').forEach(function (el) {
                        var on = el.dataset.cats.split(',').indexOf(sel.value) !== -1;
                        el.classList.toggle('hidden', !on);
                        el.querySelectorAll('input').forEach(function (i) { i.disabled = !on; });
                    });
                }
                sel.addEventListener('change', sync);
                sync();
            })();
        </script>
        @endif
    </div>
</section>
@endsection
