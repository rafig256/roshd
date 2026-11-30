@extends('layouts.public')

@section('title', 'محصولات')

@section('content')
@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Str;
    use Morilog\Jalali\Jalalian;

    $products = $products ?? collect();
    $search   = trim((string) request('q'));

    // مقدار enum یا رشته
    $valueOf = fn ($v) => $v instanceof \BackedEnum ? $v->value : $v;

    $categories = [
        'software' => 'نرم‌افزاری',
        'hardware' => 'سخت‌افزاری',
        'lab'      => 'آزمایشگاهی',
        'service'  => 'خدماتی',
        'combined' => 'ترکیبی',
    ];

    // تاریخ شمسی (ورودی می‌تواند Carbon یا رشته باشد)
    $jdate = fn ($d) => $d ? Jalalian::fromCarbon(Carbon::parse($d))->format('Y/m/d') : null;

    $total = $products instanceof \Illuminate\Pagination\AbstractPaginator ? $products->total() : $products->count();
@endphp

<section class="relative overflow-hidden bg-gradient-to-b from-indigo-50 via-white to-white min-h-[calc(100vh-5rem)]">

    {{-- Decorative blobs --}}
    <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-indigo-300/30 blur-3xl"></div>
    <div class="pointer-events-none absolute top-48 -left-24 w-80 h-80 rounded-full bg-fuchsia-300/20 blur-3xl"></div>

    <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">

        {{-- ============ Header + search ============ --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl shadow-slate-900/5 p-6 sm:p-8">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="min-w-0">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">محصولات</h1>
                    <p class="mt-2 text-sm text-slate-500">محصولات و فناوری‌های معرفی‌شده توسط واحدهای فناور را ببینید.</p>
                </div>

                <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2 w-full lg:max-w-md">
                    <div class="relative flex-1 min-w-0">
                        <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                        <input type="search" name="q" value="{{ $search }}" placeholder="جستجوی نام محصول، شرکت یا برچسب..."
                               aria-label="جستجو در محصولات"
                               class="w-full pr-9 pl-3 py-2.5 text-sm rounded-lg border border-slate-300 bg-slate-50 placeholder:text-slate-400
                                      focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    </div>
                    <button type="submit"
                            class="px-5 py-2.5 text-sm font-bold text-white rounded-xl bg-gradient-to-l from-indigo-600 to-fuchsia-500
                                   shadow-md shadow-indigo-500/30 hover:shadow-lg hover:-translate-y-0.5 transition-all shrink-0">
                        جستجو
                    </button>
                </form>
            </div>

            @if ($search !== '')
                <div class="mt-5 flex flex-wrap items-center gap-3 text-sm text-slate-500">
                    <span>{{ $total }} نتیجه برای «{{ $search }}»</span>
                    <a href="{{ url()->current() }}" class="text-xs font-bold text-indigo-700 bg-indigo-50 rounded-lg px-3 py-1.5 hover:bg-indigo-100 transition-colors">
                        پاک کردن جستجو
                    </a>
                </div>
            @endif
        </div>

        {{-- ============ Products ============ --}}
        <div class="mt-6">
            @if ($products->isEmpty())
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-6 py-14 text-center">
                    <span class="mx-auto w-14 h-14 rounded-2xl bg-slate-50 text-slate-400 flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5m0 0l9-5m-9 5v8"/></svg>
                    </span>
                    <p class="mt-4 text-sm font-medium text-slate-600">
                        {{ $search !== '' ? 'محصولی با این عبارت پیدا نشد.' : 'هنوز محصولی منتشر نشده است.' }}
                    </p>
                    @if ($search !== '')
                        <p class="mt-1 text-xs text-slate-400">عبارت دیگری را جستجو کنید یا جستجو را پاک کنید.</p>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach ($products as $product)
                        @php
                            $categoryValue = $valueOf($product->category);
                            $categoryLabel = $categories[$categoryValue] ?? $categoryValue;
                            $orgName       = $product->organization?->name;
                            $demoUrl       = Str::startsWith((string) $product->demo_url, ['http://', 'https://']) ? $product->demo_url : null;
                        @endphp

                        <div class="flex flex-col bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all">
                            <div class="p-5 flex-1">
                                {{-- Logo + name --}}
                                <div class="flex items-start gap-3">
                                    @if (!empty($product->logo))
                                        <img src="{{ route('file.product', ['folder' => 'logos', 'filename' => basename($product->logo)]) }}" alt="{{ $product->name }}"
                                             class="w-14 h-14 shrink-0 rounded-xl object-cover border border-slate-200">
                                    @else
                                        <div class="w-14 h-14 shrink-0 rounded-xl bg-gradient-to-br from-cyan-400 to-blue-600 text-white flex items-center justify-center text-xl font-extrabold">
                                            {{ mb_substr($product->name, 0, 1) }}
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        <h2 class="text-base font-semibold text-slate-800 truncate">{{ $product->name }}</h2>
                                        @if ($categoryLabel)
                                            <span class="mt-1.5 inline-block px-2.5 py-0.5 text-xs font-bold text-cyan-800 bg-cyan-100 rounded-full">{{ $categoryLabel }}</span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Meta --}}
                                <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-4">
                                    <div>
                                        <dt class="text-xs text-slate-400">شرکت / واحد فناور</dt>
                                        <dd class="mt-1 text-sm font-medium text-slate-800 truncate">{{ $orgName ?: 'نامشخص' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-slate-400">سطح فناوری</dt>
                                        <dd class="mt-1">
                                            @if ($product->trl_level)
                                                <span dir="ltr" class="inline-block px-2.5 py-0.5 text-xs font-bold text-indigo-700 bg-indigo-50 rounded-full">TRL {{ $product->trl_level }}</span>
                                            @else
                                                <span class="text-sm text-slate-400">نامشخص</span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-slate-400">تاریخ ثبت</dt>
                                        <dd class="mt-1 text-sm font-medium text-slate-800">
                                            @if ($jdate($product->created_at))
                                                <span dir="ltr" class="inline-block">{{ $jdate($product->created_at) }}</span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-slate-400">تاریخ انتشار</dt>
                                        <dd class="mt-1 text-sm font-medium text-slate-800">
                                            @if ($jdate($product->launched_at))
                                                <span dir="ltr" class="inline-block">{{ $jdate($product->launched_at) }}</span>
                                            @else
                                                <span class="text-slate-400">اعلام نشده</span>
                                            @endif
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            {{-- فوتر کارت: لینک دمو و مشاهده محصول --}}
                            <div class="px-5 py-3 border-t border-slate-200 mt-auto flex items-center justify-between gap-2">
                                @if ($demoUrl)
                                    <a href="{{ $demoUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-indigo-700 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M14 3h7v7M10 14L21 3M18 14v5a2 2 0 01-2 2H5a2 2 0 012-2V8a2 2 0 012-2h5"/></svg>
                                        دمو
                                    </a>
                                @else
                                    <div></div> {{-- برای حفظ چیدمان اگر دمو وجود نداشت --}}
                                @endif

                                <a href="{{ route('public.products.show', $product) }}"
                                   class="inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-700 hover:text-indigo-800 transition-colors">
                                    مشاهده محصول
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if (method_exists($products, 'hasPages') && $products->hasPages())
                    <div class="mt-6">{{ $products->withQueryString()->links() }}</div>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection
