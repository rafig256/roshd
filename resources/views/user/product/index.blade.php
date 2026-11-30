@extends('layouts.public')

@section('title', 'مدیریت محصولات')

@section('content')
@php
    $isBlocked = auth()->user()->isBlocked();
    $products  = $products ?? collect();

    // تبدیل مقدار enum یا رشته به مقدار و برچسب (مشابه صفحه‌ی مدیریت تیم)
    $valueOf = fn ($v) => $v instanceof \BackedEnum ? $v->value : $v;
    $labelOf = fn ($v) => $v instanceof \BackedEnum && method_exists($v, 'label') ? $v->label() : ($v instanceof \BackedEnum ? $v->value : $v);
@endphp

<section class="relative overflow-hidden bg-gradient-to-b from-indigo-50 via-white to-white min-h-[calc(100vh-5rem)]">

    {{-- Decorative blobs --}}
    <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-indigo-300/30 blur-3xl"></div>
    <div class="pointer-events-none absolute top-48 -left-24 w-80 h-80 rounded-full bg-fuchsia-300/20 blur-3xl"></div>

    <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">

        {{-- Back --}}
        <a href="{{ route('user.dashboard') }}"
           class="inline-flex items-center gap-1.5 mb-6 text-sm font-medium text-slate-500 hover:text-indigo-600 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg>
            بازگشت به پنل کاربری
        </a>

        {{-- Flash messages --}}
        @if (session('success'))
            <div class="mb-6 flex items-center gap-2 px-4 py-3 text-sm text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 px-4 py-3 text-sm text-red-700 bg-red-50 border border-red-200 rounded-xl">
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-6 px-4 py-3 text-sm text-red-700 bg-red-50 border border-red-200 rounded-xl">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- ============ Header ============ --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl shadow-slate-900/5 p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">
                <div class="flex items-center gap-4 min-w-0">
                    <span class="w-14 h-14 shrink-0 rounded-2xl bg-gradient-to-br from-cyan-400 to-blue-600 text-white flex items-center justify-center shadow-lg shadow-cyan-500/30">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5m0 0l9-5m-9 5v8"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 truncate">محصولات من</h1>
                        @if ($products->count())
                            <p class="mt-1 text-sm text-slate-500">{{ $products instanceof \Illuminate\Pagination\AbstractPaginator ? $products->total() : $products->count() }} محصول ثبت شده است.</p>
                        @endif
                    </div>
                </div>

                @if (!$isBlocked)
                    <a href="{{ route('user.products.create') }}"
                       class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-bold text-white rounded-xl
                              bg-gradient-to-l from-indigo-600 to-fuchsia-500 shadow-md shadow-indigo-500/30
                              hover:shadow-lg hover:-translate-y-0.5 transition-all shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        افزودن محصول
                    </a>
                @else
                    <span class="inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-bold text-red-800 bg-red-100 border border-red-200 rounded-xl shrink-0">
                        حساب شما مسدود است - امکان انجام عملیات وجود ندارد
                    </span>
                @endif
            </div>
        </div>

        {{-- ============ Products ============ --}}
        <div class="mt-6">
            @if ($products->isEmpty())
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-6 py-14 text-center">
                    <span class="mx-auto w-14 h-14 rounded-2xl bg-slate-50 text-slate-400 flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5m0 0l9-5m-9 5v8"/></svg>
                    </span>
                    <p class="mt-4 text-sm font-medium text-slate-600">شما هنوز محصولی ثبت نکرده‌اید.</p>
                    <p class="mt-1 text-xs text-slate-400">با افزودن اولین محصول، آن را به سایرین معرفی کنید.</p>
                    @if (!$isBlocked)
                        <a href="{{ route('user.products.create') }}"
                           class="mt-6 inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-bold text-indigo-700 bg-indigo-50 rounded-xl hover:bg-indigo-100 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                            افزودن اولین محصول
                        </a>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach ($products as $product)
                        @php
                            $statusValue = $valueOf($product->status);
                            $statusLabel = $labelOf($product->status) ?: 'نامشخص';
                            $statusClass = match ($statusValue) {
                                'published', 'approved'  => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                'pending', 'under_review' => 'bg-amber-100 text-amber-800 border-amber-200',
                                'rejected'                => 'bg-red-100 text-red-800 border-red-200',
                                'draft'                   => 'bg-sky-100 text-sky-800 border-sky-200',
                                default                   => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                            $stageLabel    = $labelOf($product->stage);
                            $categoryLabel = is_object($product->category) && !($product->category instanceof \BackedEnum)
                                ? ($product->category->name ?? null)
                                : $labelOf($product->category);
                        @endphp

                        <div class="flex flex-col bg-white rounded-2xl border border-slate-200 shadow-sm">
                            <div class="p-5 flex-1">
                                <div class="flex items-start gap-3">
                                    @if (!empty($product->logo))
                                        <img src="{{ route('file.product', ['folder' => 'logos', 'filename' => basename($product->logo)]) }}" alt="{{ $product->name }}"\
                                             class="w-14 h-14 shrink-0 rounded-xl object-cover border border-slate-200">
                                    @else
                                        <div class="w-14 h-14 shrink-0 rounded-xl bg-gradient-to-br from-cyan-400 to-blue-600 text-white flex items-center justify-center text-xl font-extrabold">
                                            {{ mb_substr($product->name, 0, 1) }}
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        <h2 class="text-base font-semibold text-slate-800 truncate">{{ $product->name }}</h2>
                                        <span class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[11px] font-bold rounded-full border {{ $statusClass }}">
                                            <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                            {{ $statusLabel }}
                                        </span>
                                    </div>
                                </div>

                                @if ($stageLabel || $categoryLabel)
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        @if ($categoryLabel)
                                            <span class="px-2.5 py-0.5 text-xs font-bold text-cyan-800 bg-cyan-100 rounded-full">{{ $categoryLabel }}</span>
                                        @endif
                                        @if ($stageLabel)
                                            <span class="px-2.5 py-0.5 text-xs font-bold text-indigo-700 bg-indigo-50 rounded-full">{{ $stageLabel }}</span>
                                        @endif
                                    </div>
                                @endif

                                <p class="mt-4 text-sm leading-7 text-slate-600">
                                    {{ \Illuminate\Support\Str::limit($product->summary ?: 'خلاصه‌ای ثبت نشده است.', 120) }}
                                </p>
                            </div>

                            <div class="px-5 py-3 border-t border-slate-200 flex items-center justify-between gap-3">
                                <p class="text-xs text-slate-400">
                                    آخرین ویرایش:
                                    @if ($product->updated_at)
                                        <span dir="ltr" class="inline-block">{{ \Morilog\Jalali\Jalalian::fromCarbon($product->updated_at)->format('Y/m/d') }}</span>
                                    @else
                                        —
                                    @endif
                                </p>

                                @if (!$isBlocked)
                                    <a href="{{ route('user.products.edit', $product->id) }}"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-indigo-700 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M16 3l5 5L8 21H3v-5L16 3z"/></svg>
                                        ویرایش
                                    </a>
                                @else
                                    <button type="button" disabled
                                            class="px-3.5 py-2 text-xs font-bold text-slate-400 bg-slate-100 rounded-lg cursor-not-allowed">
                                        ویرایش (مسدود)
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if (method_exists($products, 'hasPages') && $products->hasPages())
                    <div class="mt-6">{{ $products->links() }}</div>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection
