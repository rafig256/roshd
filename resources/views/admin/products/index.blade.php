@extends('admin.layouts.app')

@section('title', 'مدیریت محصولات')
@section('page-title', 'مدیریت محصولات')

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
@endphp

<div>
    {{-- Header --}}
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-800">محصولات</h2>
        <p class="mt-1 text-sm text-slate-500">فهرست همه‌ی محصولات ثبت‌شده و مدیریت وضعیت آن‌ها.</p>
    </div>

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

    {{-- Search & filter --}}
    <form method="GET" action="{{ route('admin.products.index') }}" class="mb-6 flex flex-col sm:flex-row sm:items-end gap-3">
        <div class="flex-1 min-w-0">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="جست‌وجو در نام، slug یا کد محصول..."
                   aria-label="جست‌وجو محصول"
                   class="w-full px-4 py-2.5 text-sm rounded-lg border border-slate-300 bg-white placeholder:text-slate-400
                          focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
        </div>
        <div class="flex-1 min-w-0">
            <select name="status" class="w-full px-4 py-2.5 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                <option value="">تمام وضعیت‌ها</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-0">
            <select name="organization" class="w-full px-4 py-2.5 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                <option value="">تمام سازمان‌ها</option>
                @foreach ($organizations as $org)
                    <option value="{{ $org->id }}" @selected(request('organization') == $org->id)>{{ $org->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit"
                    class="px-5 py-2.5 text-sm font-semibold text-white bg-slate-800 rounded-lg hover:bg-slate-900 transition-colors">
                جست‌وجو
            </button>
            @if (request()->filled('search') || request()->filled('status') || request()->filled('organization'))
                <a href="{{ route('admin.products.index') }}"
                   class="px-5 py-2.5 text-sm font-semibold text-slate-600 border border-slate-300 rounded-lg hover:bg-slate-50 transition-colors">
                    پاک کردن
                </a>
            @endif
        </div>
    </form>

    {{-- Table card --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-semibold whitespace-nowrap">نمایش</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold whitespace-nowrap">نام محصول</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold whitespace-nowrap">سازمان</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold whitespace-nowrap">دسته‌بندی</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold whitespace-nowrap">وضعیت</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold whitespace-nowrap">تاریخ ایجاد</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold whitespace-nowrap">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        @php
                            $st = $statusStyles[$product->status] ?? ['class' => 'bg-slate-100 text-slate-700 border-slate-200', 'dot' => 'bg-slate-400'];
                            $orgName = $product->organization?->name ?? 'بدون سازمان';
                            $createdJalali = $product->created_at ? \Morilog\Jalali\Jalalian::fromCarbon($product->created_at)->format('Y/m/d') : '-';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4">
                                @if (!empty($product->logo))
                                    <img src="{{ route('file.product', ['folder' => 'logos', 'filename' => basename($product->logo)]) }}" alt="" loading="lazy"
                                         class="w-10 h-10 shrink-0 rounded-lg object-cover border border-slate-200 bg-white">
                                @else
                                    <div class="w-10 h-10 shrink-0 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center text-sm font-bold">
                                        {{ mb_substr($product->name, 0, 1) }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="font-semibold text-slate-800 line-clamp-1 block max-w-xs">{{ $product->name }}</span>
                                <span class="text-xs text-slate-400 block mt-0.5">#{{ $product->code }}</span>
                            </td>
                            <td class="px-5 py-4 text-slate-600 whitespace-nowrap">
                                {{ $orgName }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="text-xs text-slate-600">{{ ucfirst($product->category) }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-full border {{ $st['class'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $st['dot'] }}"></span>
                                    {{ $statusLabels[$product->status] ?? $product->status }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-slate-600">
                                <span dir="ltr" class="inline-block">{{ $createdJalali }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.products.show', $product->id) }}"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                        مشاهده
                                    </a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}"
                                          onsubmit="return confirm('آیا از حذف این محصول مطمئن هستید؟ این عمل قابل بازگشت نیست.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-red-700 bg-red-50 rounded-lg hover:bg-red-100 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3"/></svg>
                                            حذف
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center">
                                <div class="mx-auto w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                        <path d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-slate-500">
                                    {{ request()->filled('search') || request()->filled('status') || request()->filled('organization') ? 'محصولی با این مشخصات پیدا نشد.' : 'هنوز محصولی ثبت نشده است.' }}
                                </p>
                                @unless (request()->filled('search') || request()->filled('status') || request()->filled('organization'))
                                    <a href="{{ route('admin.products.create') }}" class="mt-3 inline-block text-sm font-semibold text-indigo-600 hover:text-indigo-800 transition-colors">
                                        ثبت اولین محصول
                                    </a>
                                @endunless
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($products->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <p class="text-xs text-slate-500">
                    نمایش {{ $products->firstItem() }} تا {{ $products->lastItem() }} از {{ $products->total() }} محصول
                </p>
                <div dir="ltr">
                    {{ $products->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
