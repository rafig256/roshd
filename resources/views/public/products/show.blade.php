@extends('layouts.public')

@section('title', $product->name ?? 'محصول')

@section('content')
    @php
        use Illuminate\Support\Carbon;
        use Morilog\Jalali\Jalalian;

        $valueOf = fn ($v) => $v instanceof \BackedEnum ? $v->value : $v;

        $categories = [
            'software' => 'نرم‌افزاری',
            'hardware' => 'سخت‌افزاری',
            'lab'      => 'آزمایشگاهی',
            'service'  => 'خدماتی',
            'combined' => 'ترکیبی',
        ];

        $jdate = fn ($d) => $d ? Jalalian::fromCarbon(Carbon::parse($d))->format('Y/m/d H:i') : null;

        $categoryValue = $valueOf($product->category);
        $categoryLabel = $categories[$categoryValue] ?? $categoryValue;
        $orgName       = $product->organization?->name;
        $creatorName   = trim(($product->creator?->name ?? '') . ' ' . ($product->creator?->family ?? ''));
        $demoUrl       = \Illuminate\Support\Str::startsWith((string) $product->demo_url, ['http://', 'https://']) ? $product->demo_url : null;

        // مخفی کردن کد ملی: نگه داشتن 3 رقم اول و 3 رقم آخر و ستاره کردن 5 رقم وسط
        $nationalCode = $product->creator?->national_code;
        $maskedNationalCode = null;
        if ($nationalCode && strlen($nationalCode) >= 10) {
            $maskedNationalCode = substr($nationalCode, 0, 3) . '*****' . substr($nationalCode, -3);
        } elseif ($nationalCode) {
            $maskedNationalCode = $nationalCode;
        }

        $statusLabels = [
            'draft'          => 'پیش‌نویس',
            'pending_review' => 'در انتظار بررسی',
            'published'      => 'منتشر شده',
            'archived'       => 'بایگانی شده',
        ];
        $statusStyles = [
            'draft'          => 'bg-sky-100 text-sky-800 border-sky-200',
            'pending_review' => 'bg-amber-100 text-amber-800 border-amber-200',
            'published'      => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'archived'       => 'bg-slate-100 text-slate-700 border-slate-200',
        ];
        $st = $statusStyles[$product->status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
    @endphp

    <section class="relative overflow-hidden bg-gradient-to-b from-indigo-50 via-white to-white min-h-[calc(100vh-5rem)]">
        <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-indigo-300/30 blur-3xl"></div>
        <div class="pointer-events-none absolute top-48 -left-24 w-80 h-80 rounded-full bg-fuchsia-300/20 blur-3xl"></div>

        <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">

            {{-- ============ Header ============ --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xl shadow-slate-900/5 p-6 sm:p-8 mb-8">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 mb-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-full border {{ $st }}">
                            {{ $statusLabels[$product->status] ?? $product->status }}
                        </span>
                            @if ($product->is_featured)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-bold text-yellow-800 bg-yellow-100 rounded-full">
                                محصول ویژه
                            </span>
                            @endif
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">{{ $product->name }}</h1>
                        @if ($categoryLabel)
                            <span class="mt-2 inline-block px-2.5 py-0.5 text-xs font-bold text-cyan-800 bg-cyan-100 rounded-full">{{ $categoryLabel }}</span>
                        @endif
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 shrink-0">
                        <a href="{{ route('public.products.index') }}"
                           class="px-4 py-2.5 text-sm font-medium text-slate-600 border border-slate-300 rounded-xl hover:bg-slate-50 transition-colors">
                            بازگشت به لیست
                        </a>
                        @if ($demoUrl)
                            <a href="{{ $demoUrl }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-bold text-white rounded-xl bg-gradient-to-l from-indigo-600 to-fuchsia-500 shadow-md shadow-indigo-500/30 hover:shadow-lg transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M14 3h7v7M10 14L21 3M18 14v5a2 2 0 01-2 2H5a2 2 0 012-2V8a2 2 0 012-2h5"/></svg>
                                مشاهده دمو
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ============ Product Content ============ --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

                {{-- Left: Sticky Column (Media, Org, Creator) --}}
                <div class="lg:col-span-5 space-y-6 lg:sticky lg:top-6 lg:h-fit">
                    {{-- Logo --}}
                    @if (!empty($product->logo))
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                            {{-- تغییر: object-contain برای جلوگیری از بریدگی تصویر --}}
                            <img src="{{ route('file.product', ['folder' => 'logos', 'filename' => basename($product->logo)]) }}" alt="{{ $product->name }}"
                                 class="w-full h-64 object-contain rounded-xl border border-slate-200 bg-white">
                            <p class="mt-2 text-xs text-slate-500 text-center">لوگو محصول</p>
                        </div>
                    @endif

                    {{-- Gallery --}}
                    @if (count((array) $product->gallery) > 0)
                        <div class="grid grid-cols-2 gap-3">
                            @foreach ((array) $product->gallery as $imgPath)
                                <img src="{{ route('file.product', ['folder' => 'gallery', 'filename' => basename($imgPath)]) }}" alt=""
                                     class="w-full h-32 object-cover rounded-xl border border-slate-200 bg-white">
                            @endforeach
                        </div>
                    @endif

                    {{-- Organization --}}
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                        {{-- تغییر: هدر باکس‌ها با bg-slate-50 و پدینگ --}}
                        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-fuchsia-100 bg-fuchsia-50 p-3 rounded-lg">
    <span class="w-8 h-8 rounded-lg bg-fuchsia-100 text-fuchsia-600 flex items-center justify-center">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
    </span>
                            <h3 class="text-base font-semibold text-fuchsia-900">سازمان مالک</h3>
                        </div>

                        <dl class="space-y-3">
                            @if($orgName)
                                <div>
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">نام سازمان</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $orgName }}</dd>
                                </div>
                            @endif
                            @if($product->organization?->representative?->name)
                                <div>
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">نماینده</dt>
                                    <dd class="mt-1 text-sm text-slate-700">{{ $product->organization?->representative?->name }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    {{-- Creator --}}
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-sky-100 bg-sky-50 p-3 rounded-lg">
                            <span class="w-8 h-8 rounded-lg bg-sky-100 text-sky-600 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 0a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </span>
                            <h3 class="text-base font-semibold text-sky-900">ایجادکننده</h3>
                        </div>

                        <dl class="space-y-3">
                            @if($creatorName)
                                <div>
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">نام و نام خانوادگی</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $creatorName }}</dd>
                                </div>
                            @endif
                            @if($maskedNationalCode)
                                <div>
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">کد ملی</dt>
                                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">{{ $maskedNationalCode }}</dd>
                                </div>
                            @endif
                            @if($product->creator?->mobile)
                                <div>
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">موبایل</dt>
                                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">{{ $product->creator?->mobile }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                </div>

                {{-- Right: Details --}}
                <div class="lg:col-span-7 space-y-6">

                    {{-- Meta info --}}
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
                        <div class="flex items-center gap-3 mb-5 pb-3 border-b border-indigo-100 bg-indigo-50 p-3 rounded-lg">
                            <h3 class="text-base font-semibold text-indigo-900 m-0">مشخصات محصول</h3>
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
                            @if($product->name)
                                <div class="sm:col-span-2">
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">نام محصول</dt>
                                    <dd class="mt-1 text-lg font-bold text-slate-900">{{ $product->name }}</dd>
                                </div>
                            @endif
                            @if($product->name_en)
                                <div class="sm:col-span-2">
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">نام انگلیسی</dt>
                                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">{{ $product->name_en }}</dd>
                                </div>
                            @endif
                            @if($categoryLabel)
                                <div>
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">دسته‌بندی</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $categoryLabel }}</dd>
                                </div>
                            @endif
                            @if($product->stage)
                                <div>
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">مرحله‌ی محصول</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ ucfirst($product->stage) }}</dd>
                                </div>
                            @endif
                            @if($product->trl_level)
                                <div>
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">سطح فناوری (TRL)</dt>
                                    <dd class="mt-1">
                                        <span dir="ltr" class="inline-block px-2.5 py-0.5 text-xs font-bold text-indigo-700 bg-indigo-50 rounded-full">TRL {{ $product->trl_level }}</span>
                                    </dd>
                                </div>
                            @endif
                            @if($product->created_at)
                                <div>
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">تاریخ ثبت</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">
                                        <span dir="ltr" class="inline-block">{{ $jdate($product->created_at) ?? '—' }}</span>
                                    </dd>
                                </div>
                            @endif
                            @if($product->launched_at)
                                <div class="sm:col-span-2">
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">تاریخ انتشار</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">
                                        <span dir="ltr" class="inline-block">{{ $jdate($product->launched_at) }}</span>
                                    </dd>
                                </div>
                            @endif
                            @if($product->website)
                                <div class="sm:col-span-2">
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">وب‌سایت</dt>
                                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">
                                        <a href="{{ $product->website }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline">{{ $product->website }}</a>
                                    </dd>
                                </div>
                            @endif
                            @if($product->demo_url)
                                <div class="sm:col-span-2">
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">لینک دمو</dt>
                                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">
                                        <a href="{{ $product->demo_url }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline">{{ $product->demo_url }}</a>
                                    </dd>
                                </div>
                            @endif
                            @if($product->video_url)
                                <div class="sm:col-span-2">
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">لینک ویدیو</dt>
                                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">
                                        <a href="{{ $product->video_url }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline">{{ $product->video_url }}</a>
                                    </dd>
                                </div>
                            @endif
                            {{-- ویژگی خاص: اگر false بود نمایش داده نشود (یا اگر خواستی بماند، کامنت را برداری) --}}
                            @if($product->is_featured)
                                <div class="sm:col-span-2">
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider">محصول ویژه</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">بله</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    {{-- Summary & Description --}}
                    @if($product->summary || $product->description)
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
                            <div class="flex items-center gap-3 mb-4 pb-3 border-b border-emerald-100 bg-emerald-50 p-3 rounded-lg">
                                <h3 class="text-base font-semibold text-emerald-900 m-0">خلاصه و توضیحات</h3>
                            </div>

                            @if($product->summary)
                                <div class="mb-6">
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider mb-2 block">خلاصه</dt>
                                    <dd class="text-sm text-slate-700 leading-7 whitespace-pre-line">{{ $product->summary }}</dd>
                                </div>
                            @endif

                            @if($product->description)
                                <div>
                                    <dt class="text-xs text-slate-400 uppercase tracking-wider mb-2 block">توضیحات کامل</dt>
                                    <dd class="text-sm text-slate-700 leading-7 whitespace-pre-line">{{ $product->description }}</dd>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Tags & Tech Stack --}}
                    @if (count((array) $product->tags) > 0 || count((array) $product->tech_stack) > 0)
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
                            <div class="flex items-center gap-3 mb-4 pb-3 border-b border-amber-100 bg-amber-50 p-3 rounded-lg">
                                <h3 class="text-base font-semibold text-amber-900 m-0">برچسب‌ها و تکنولوژی‌ها</h3>
                            </div>

                            @if (count((array) $product->tags) > 0)
                                <div class="flex flex-wrap gap-2 mb-4">
                                    @foreach ((array) $product->tags as $tag)
                                        <span class="px-2.5 py-1 text-xs font-medium text-slate-700 bg-slate-50 rounded-full border border-slate-200">{{ $tag }}</span>
                                    @endforeach
                                </div>
                            @endif

                            @if (count((array) $product->tech_stack) > 0)
                                <div class="flex flex-wrap gap-2">
                                    @foreach ((array) $product->tech_stack as $tech)
                                        <span class="px-2.5 py-1 text-xs font-medium text-slate-700 bg-slate-50 rounded-full border border-slate-200">{{ $tech }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </section>

@endsection
