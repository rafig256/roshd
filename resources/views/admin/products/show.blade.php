@extends('admin.layouts.app')

@section('title', 'جزئیات محصول')
@section('page-title', 'جزئیات محصول')

@section('content')
@php
    $statusLabels = [
        'draft'          => 'پیش‌نویس',
        'pending_review' => 'در انتظار بررسی',
        'published'      => 'منتشر شده',
        'archived'       => 'بایگانی شده',
    ];
    $statusStyles = [
        'draft'          => ['class' => 'bg-sky-100 text-sky-800 border-sky-200',       'dot' => 'bg-sky-500'],
        'pending_review' => ['class' => 'bg-amber-100 text-amber-800 border-amber-200', 'dot' => 'bg-amber-500'],
        'published'      => ['class' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'dot' => 'bg-emerald-500'],
        'archived'       => ['class' => 'bg-slate-100 text-slate-700 border-slate-200',       'dot' => 'bg-slate-400'],
    ];

    $statusValue = $product->status;
    $st = $statusStyles[$statusValue] ?? ['class' => 'bg-slate-100 text-slate-700 border-slate-200', 'dot' => 'bg-slate-400'];

    $org     = $product->organization;
    $creator = $product->creator;
    $creatorName = trim(($creator?->name ?? '') . ' ' . ($creator?->family ?? ''));
    $createdJalali = $product->created_at ? \Morilog\Jalali\Jalalian::fromCarbon($product->created_at)->format('Y/m/d H:i') : '-';
@endphp

<div class="max-w-4xl mx-auto">

    {{-- Flash messages --}}
    @if (session('success'))
        <div class="mb-6 flex items-center gap-2 px-4 py-3 text-sm text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-6 px-4 py-3 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg">
            {{ session('error') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-slate-800">جزئیات محصول</h2>
            <p class="mt-1 text-sm text-slate-500">
                شناسه‌ی محصول: <span class="font-semibold text-slate-700">#{{ $product->code }}</span>
                @if ($product->created_at)
                    <span class="mx-1 text-slate-300">|</span>
                    ثبت‌شده در <span dir="ltr" class="inline-block">{{ $createdJalali }}</span>
                @endif
            </p>
        </div>

        <span class="inline-flex items-center gap-2 self-start px-4 py-1.5 text-sm font-bold rounded-full border {{ $st['class'] }}">
            <span class="w-2 h-2 rounded-full {{ $st['dot'] }}"></span>
            {{ $statusLabels[$statusValue] ?? $statusValue }}
        </span>
    </div>

    <div class="space-y-6">

        {{-- Product info --}}
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center gap-3">
                <span class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 21a9 9 0 100-18 9 9 0 000 18zM12 8h.01M11 12h1v4h1"/></svg>
                </span>
                <h3 class="text-base font-semibold text-slate-800">اطلاعات محصول</h3>
            </div>

            <dl class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5">
                <div>
                    <dt class="text-xs text-slate-400">نام محصول</dt>
                    <dd class="mt-1 text-base font-bold text-slate-900">{{ $product->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">نام انگلیسی</dt>
                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">{{ $product->name_en ?? 'ثبت نشده' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-400">خلاصه</dt>
                    <dd class="mt-1 text-sm text-slate-700 whitespace-pre-line">{{ $product->summary ?? 'ثبت نشده' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-400">توضیحات کامل</dt>
                    <dd class="mt-2 p-4 text-sm leading-8 text-slate-700 bg-slate-50 rounded-lg border border-slate-100 whitespace-pre-line">{{ $product->description ?? 'ثبت نشده' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">دسته‌بندی</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ ucfirst($product->category) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">مرحله‌ی محصول</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ ucfirst($product->stage) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">سطح آمادگی (TRL)</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800" dir="ltr">{{ $product->trl_level ?? 'ثبت نشده' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">تاریخ عرضه</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800" dir="ltr">
                        @if ($product->launched_at)
                            {{ \Morilog\Jalali\Jalalian::fromCarbon($product->launched_at)->format('Y/m/d') }}
                        @else
                            <span class="text-slate-400">ثبت نشده</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">فناوری‌های به‌کاررفته</dt>
                    <dd class="mt-1 text-sm text-slate-700">{{ implode('، ', (array) $product->tech_stack) ?? 'ثبت نشده' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">برچسب‌ها</dt>
                    <dd class="mt-1 text-sm text-slate-700">{{ implode('، ', (array) $product->tags) ?? 'ثبت نشده' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">وب‌سایت</dt>
                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">
                        @if ($product->website)
                            <a href="{{ $product->website }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline">{{ $product->website }}</a>
                        @else
                            <span class="text-slate-400">ثبت نشده</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">لینک دمو</dt>
                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">
                        @if ($product->demo_url)
                            <a href="{{ $product->demo_url }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline">{{ $product->demo_url }}</a>
                        @else
                            <span class="text-slate-400">ثبت نشده</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">لینک ویدیو</dt>
                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">
                        @if ($product->video_url)
                            <a href="{{ $product->video_url }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline">{{ $product->video_url }}</a>
                        @else
                            <span class="text-slate-400">ثبت نشده</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">منتشر卓越</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $product->is_featured ? 'بله' : 'خیر' }}</dd>
                </div>
            </dl>
        </section>

        {{-- Organization info --}}
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center gap-3">
                <span class="w-9 h-9 rounded-lg bg-fuchsia-50 text-fuchsia-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                </span>
                <h3 class="text-base font-semibold text-slate-800">سازمان مالک</h3>
            </div>

            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5">
                <div>
                    <dt class="text-xs text-slate-400">نام سازمان</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $org?->name ?? 'ثبت نشده' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">نماینده</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $org?->representative?->name ?? 'ثبت نشده' }}</dd>
                </div>
            </div>
        </section>

        {{-- Creator info --}}
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center gap-3">
                <span class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 0a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                <h3 class="text-base font-semibold text-slate-800">ایجادکننده</h3>
            </div>

            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5">
                <div>
                    <dt class="text-xs text-slate-400">نام و نام خانوادگی</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $creatorName !== '' ? $creatorName : 'ثبت نشده' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">کد ملی</dt>
                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">{{ $creator?->national_code ?? 'ثبت نشده' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">موبایل</dt>
                    <dd class="mt-1 text-sm text-slate-700" dir="ltr">{{ $creator?->mobile ?? 'ثبت نشده' }}</dd>
                </div>
            </div>
        </section>

        {{-- Media --}}
        @if (!empty($product->logo) || count((array) $product->gallery) > 0 || count((array) $product->documents) > 0)
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center gap-3">
                <span class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M4 16l4.58-4.59a2 2 0 112.82 2.82l-3 3.07a2 2 0 01-2.83 0l-3.3-3.31a2 2 0 010-2.82zM16 12a2 2 0 100-4 2 2 0 000 4z"/></svg>
                </span>
                <h3 class="text-base font-semibold text-slate-800">رسانه‌ها و مستندات</h3>
            </div>

            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5">
                <div>
                    <dt class="text-xs text-slate-400">لوگو</dt>
                    <dd class="mt-1">
                        @if (!empty($product->logo))
                            <img src="{{ route('file.product', ['folder' => 'logos', 'filename' => basename($product->logo)]) }}" alt="{{ $product->name }}"
                                 class="w-24 h-24 shrink-0 rounded-lg object-cover border border-slate-200 bg-white">
                        @else
                            <span class="text-slate-400">ثبت نشده</span>
                        @endif
                    </dd>
                </div>

                @if (count((array) $product->gallery) > 0)
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-400">گالری تصاویر</dt>
                    <dd class="mt-1 flex flex-wrap gap-2">
                        @foreach ((array) $product->gallery as $imgPath)
                            <img src="{{ Storage::disk('public')->url($imgPath) }}" alt=""
                                 class="w-20 h-20 shrink-0 rounded-lg object-cover border border-slate-200 bg-white">
                        @endforeach
                    </dd>
                </div>
                @endif

                @if (count((array) $product->documents) > 0)
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-400">مستندات</dt>
                    <dd class="mt-1 space-y-2">
                        @foreach ((array) $product->documents as $doc)
                            @php($docPath = is_array($doc) ? ($doc['path'] ?? null) : $doc)
                            @php($docName = is_array($doc) ? ($doc['name'] ?? basename($docPath)) : basename($docPath))
                            <div class="flex items-center gap-2 p-2 bg-slate-50 rounded-lg border border-slate-100">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M16 13H8M16 19H8"/></svg>
                                <a href="{{ Storage::disk('public')->url($docPath) }}" target="_blank" rel="noopener"
                                   class="text-sm text-indigo-600 hover:underline truncate max-w-xs">{{ $docName }}</a>
                            </div>
                        @endforeach
                    </dd>
                </div>
                @endif
            </div>
        </section>
        @endif

        {{-- Actions --}}
        <div class="flex flex-col sm:flex-row sm:justify-end gap-3">
            <a href="{{ route('admin.products.edit', $product->id) }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-indigo-700 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M16 3l5 5L8 21H3v-5L16 3z"/></svg>
                ویرایش محصول
            </a>

            <a href="{{ route('admin.products.index') }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-slate-600 border border-slate-300 rounded-lg hover:bg-slate-50 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg>
                بازگشت به لیست
            </a>
        </div>
    </div>
</div>

@endsection
