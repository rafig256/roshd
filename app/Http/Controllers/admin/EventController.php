<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventSpeaker;
use App\Models\EventSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\EventRegistration;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::with(['creator', 'categories'])
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $events = $query->paginate(10)->withQueryString();

        return view('admin.events.index', compact('events'));
    }

    public function create()
    {
        $users = User::orderBy('name')->get();
        $categories = EventCategory::where('is_active', true)->get();
        return view('admin.events.create', compact('users', 'categories'));
    }

        public function store(Request $request)
    {
        $validated = $request->validate([
            'title'                => 'required|string|max:255',
            'slug'                 => 'nullable|string|max:255|unique:events,slug',
            'description'          => 'required|string', // 👈 اجباری شد
            'cover_image_path'     => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'starts_at'            => ['required', 'regex:/^\d{4}\/\d{2}\/\d{2} \d{2}:\d{2}$/'],
            'ends_at'              => ['required', 'regex:/^\d{4}\/\d{2}\/\d{2} \d{2}:\d{2}$/'],
            'registration_deadline'=> ['nullable', 'regex:/^\d{4}\/\d{2}\/\d{2} \d{2}:\d{2}$/'],
            'location_type'        => 'required|in:physical,online,hybrid',
            'location_address'     => 'nullable|string',
            'location_link'        => 'nullable|url',
            'platform'             => 'nullable|string|max:255',
            'capacity'             => 'nullable|integer|min:1',
            'registration_required'=> 'boolean',
            'requires_payment'     => 'boolean',
            'price_amount'         => 'nullable|integer|min:0',
            'price_currency'       => 'nullable|string|max:10',
            'status'               => 'required|in:draft,published,cancelled,finished',
            'categories'           => 'nullable|array',
            'categories.*'         => 'exists:event_categories,id',
            'speakers'             => 'nullable|array',
            'speakers.*.user_id'   => 'required|exists:users,id',
            'speakers.*.title'     => 'nullable|string|max:255',
            'speakers.*.bio'       => 'nullable|string',
            'speakers.*.order'     => 'nullable|integer|min:0',
            'sessions'             => 'nullable|array',
            'sessions.*.title'     => 'required|string|max:255',
            'sessions.*.time_string' => 'required|string|max:255',
            'sessions.*.location'  => 'nullable|string|max:255',
            'sessions.*.duration'  => 'nullable|string|max:100',
            'sessions.*.description' => 'nullable|string',
            'sessions.*.order'     => 'nullable|integer|min:0',
        ], [
            'starts_at.regex' => 'تاریخ و ساعت شروع را کامل وارد کنید (مثال: 1403/08/15 14:30).',
            'ends_at.regex' => 'تاریخ و ساعت پایان را کامل وارد کنید (مثال: 1403/08/15 14:30).',
            'registration_deadline.regex' => 'تاریخ و ساعت مهلت ثبت‌نام را کامل وارد کنید.',
        ]);

        // تبدیل تاریخ شمسی به میلادی
        $starts = \Morilog\Jalali\Jalalian::fromFormat('Y/m/d H:i', $validated['starts_at'])->toCarbon();
        $ends = \Morilog\Jalali\Jalalian::fromFormat('Y/m/d H:i', $validated['ends_at'])->toCarbon();
        $deadline = isset($validated['registration_deadline']) && $validated['registration_deadline'] 
            ? \Morilog\Jalali\Jalalian::fromFormat('Y/m/d H:i', $validated['registration_deadline'])->toCarbon() 
            : null;

        // اعتبارسنجی منطقی
        if ($ends->lte($starts)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['ends_at' => 'زمان پایان باید بعد از شروع باشد.']);
        }
        if ($deadline && $deadline->gt($starts)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['registration_deadline' => 'مهلت ثبت‌نام نباید بعد از شروع رویداد باشد.']);
        }

        $slug = $validated['slug'] ?? Str::slug($validated['title']);
        $originalSlug = $slug;
        $counter = 1;
        while (Event::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter++;
        }

        $coverPath = null;
        if ($request->hasFile('cover_image_path')) {
            $coverPath = $request->file('cover_image_path')->store('event-covers', 'public');
        }

        $event = Event::create([
            'slug'                 => $slug,
            'title'                => $validated['title'],
            'description'          => $validated['description'],
            'cover_image_path'     => $coverPath,
            'starts_at'            => $starts,
            'ends_at'              => $ends,
            'location_type'        => $validated['location_type'],
            'location_address'     => $validated['location_address'] ?? null,
            'location_link'        => $validated['location_link'] ?? null,
            'platform'             => $validated['platform'] ?? null,
            'capacity'             => $validated['capacity'] ?? null,
            'registration_required'=> $request->boolean('registration_required'),
            'requires_payment'     => $request->boolean('requires_payment'),
            'price_amount'         => $request->boolean('requires_payment') ? ($validated['price_amount'] ?? 0) : null,
            'price_currency'       => $validated['price_currency'] ?? 'IRT',
            'registration_deadline'=> $deadline,
            'status'               => $validated['status'],
            'created_by'           => auth()->id(),
            'views_count'          => 0,
        ]);

        // 👈 ذخیره دسته‌بندی‌ها
        $event->categories()->sync($validated['categories'] ?? []);

        // 👈 ذخیره سخنرانان
        if (!empty($validated['speakers'])) {
            foreach ($validated['speakers'] as $speaker) {
                EventSpeaker::create([
                    'event_id' => $event->id,
                    'user_id'  => $speaker['user_id'],
                    'title'    => $speaker['title'] ?? null,
                    'bio'      => $speaker['bio'] ?? null,
                    'order'    => $speaker['order'] ?? 0,
                ]);
            }
        }

        // 👈 ذخیره جلسات
        if (!empty($validated['sessions'])) {
            foreach ($validated['sessions'] as $session) {
                EventSession::create([
                    'event_id'     => $event->id,
                    'title'        => $session['title'],
                    'time_string'  => $session['time_string'],
                    'location'     => $session['location'] ?? null,
                    'duration'     => $session['duration'] ?? null,
                    'description'  => $session['description'] ?? null,
                    'order'        => $session['order'] ?? 0,
                ]);
            }
        }

        return redirect()->route('admin.events.index')
            ->with('success', 'رویداد با موفقیت ایجاد شد.');
    }

    public function edit(Event $event)
    {
        $event->load(['categories', 'speakers.user', 'sessions']);
        $users = User::orderBy('name')->get();
        $categories = EventCategory::where('is_active', true)->get();
        return view('admin.events.edit', compact('event', 'users', 'categories'));
    }

    public function update(Request $request, Event $event)
    {
        $validated = $request->validate([
            'title'                => 'required|string|max:255',
            'slug'                 => 'nullable|string|max:255|unique:events,slug,' . $event->id,
            'description'          => 'nullable|string',
            'cover_image_path'     => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            // 👇 تغییرات تاریخ در این بخش اعمال شد
            'starts_at'            => ['required', 'regex:/^\d{4}\/\d{2}\/\d{2} \d{2}:\d{2}$/'],
            'ends_at'              => ['required', 'regex:/^\d{4}\/\d{2}\/\d{2} \d{2}:\d{2}$/'],
            'registration_deadline'=> ['nullable', 'regex:/^\d{4}\/\d{2}\/\d{2} \d{2}:\d{2}$/'],
            'location_type'        => 'required|in:physical,online,hybrid',
            'location_address'     => 'nullable|string',
            'location_link'        => 'nullable|url',
            'platform'             => 'nullable|string|max:255',
            'capacity'             => 'nullable|integer|min:1',
            'registration_required'=> 'boolean',
            'requires_payment'     => 'boolean',
            'price_amount'         => 'nullable|integer|min:0',
            'price_currency'       => 'nullable|string|max:10',
            'status'               => 'required|in:draft,published,cancelled,finished',
            'categories'           => 'nullable|array',
            'categories.*'         => 'exists:event_categories,id',
            'speakers'             => 'nullable|array',
            'speakers.*.user_id'   => 'required|exists:users,id',
            'speakers.*.title'     => 'nullable|string|max:255',
            'speakers.*.bio'       => 'nullable|string',
            'speakers.*.order'     => 'nullable|integer|min:0',
            'sessions'             => 'nullable|array',
            'sessions.*.title'     => 'required|string|max:255',
            'sessions.*.time_string' => 'required|string|max:255',
            'sessions.*.location'  => 'nullable|string|max:255',
            'sessions.*.duration'  => 'nullable|string|max:100',
            'sessions.*.description' => 'nullable|string',
            'sessions.*.order'     => 'nullable|integer|min:0',
        ], [
            'starts_at.regex' => 'تاریخ و ساعت شروع را کامل وارد کنید (مثال: 1403/08/15 14:30).',
            'ends_at.regex' => 'تاریخ و ساعت پایان را کامل وارد کنید (مثال: 1403/08/15 14:30).',
            'registration_deadline.regex' => 'تاریخ و ساعت مهلت ثبت‌نام را کامل وارد کنید.',
        ]);

        // 👇 تبدیل تاریخ شمسی به میلادی
        $starts = \Morilog\Jalali\Jalalian::fromFormat('Y/m/d H:i', $validated['starts_at'])->toCarbon();
        $ends = \Morilog\Jalali\Jalalian::fromFormat('Y/m/d H:i', $validated['ends_at'])->toCarbon();
        $deadline = isset($validated['registration_deadline']) && $validated['registration_deadline'] 
            ? \Morilog\Jalali\Jalalian::fromFormat('Y/m/d H:i', $validated['registration_deadline'])->toCarbon() 
            : null;

        // 👇 اعتبارسنجی منطقی
        if ($ends->lte($starts)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['ends_at' => 'زمان پایان باید بعد از شروع باشد.']);
        }
        if ($deadline && $deadline->gt($starts)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['registration_deadline' => 'مهلت ثبت‌نام نباید بعد از شروع رویداد باشد.']);
        }

        $slug = $validated['slug'] ?? Str::slug($validated['title']);
        $originalSlug = $slug;
        $counter = 1;
        while (Event::where('slug', $slug)->where('id', '!=', $event->id)->exists()) {
            $slug = $originalSlug . '-' . $counter++;
        }

        $coverPath = $event->cover_image_path;
        if ($request->hasFile('cover_image_path')) {
            if ($coverPath && Storage::disk('public')->exists($coverPath)) {
                Storage::disk('public')->delete($coverPath);
            }
            $coverPath = $request->file('cover_image_path')->store('event-covers', 'public');
        }

        $event->update([
            'slug'                 => $slug,
            'title'                => $validated['title'],
            'description'          => $validated['description'] ?? null,
            'cover_image_path'     => $coverPath,
            'starts_at'            => $starts,
            'ends_at'              => $ends,
            'location_type'        => $validated['location_type'],
            'location_address'     => $validated['location_address'] ?? null,
            'location_link'        => $validated['location_link'] ?? null,
            'platform'             => $validated['platform'] ?? null,
            'capacity'             => $validated['capacity'] ?? null,
            'registration_required'=> $request->boolean('registration_required'),
            'requires_payment'     => $request->boolean('requires_payment'),
            'price_amount'         => $request->boolean('requires_payment') ? ($validated['price_amount'] ?? 0) : null,
            'price_currency'       => $validated['price_currency'] ?? 'IRT',
            'registration_deadline'=> $deadline,
            'status'               => $validated['status'],
        ]);

        $event->categories()->sync($validated['categories'] ?? []);

        if (!empty($validated['speakers'])) {
            $event->speakers()->delete();
            foreach ($validated['speakers'] as $speaker) {
                EventSpeaker::create([
                    'event_id' => $event->id,
                    'user_id'  => $speaker['user_id'],
                    'title'    => $speaker['title'] ?? null,
                    'bio'      => $speaker['bio'] ?? null,
                    'order'    => $speaker['order'] ?? 0,
                ]);
            }
        }

        if (!empty($validated['sessions'])) {
            $event->sessions()->delete();
            foreach ($validated['sessions'] as $session) {
                EventSession::create([
                    'event_id'     => $event->id,
                    'title'        => $session['title'],
                    'time_string'  => $session['time_string'],
                    'location'     => $session['location'] ?? null,
                    'duration'     => $session['duration'] ?? null,
                    'description'  => $session['description'] ?? null,
                    'order'        => $session['order'] ?? 0,
                ]);
            }
        }

        return redirect()->route('admin.events.index')
            ->with('success', 'رویداد با موفقیت به‌روزرسانی شد.');
    }

    public function destroy(Event $event)
    {
        $cover = $event->cover_image_path;

        DB::transaction(function () use ($event) {
            $event->categories()->detach();
            $event->speakers()->delete();
            $event->sessions()->delete();
            $event->delete();
        });

        if ($cover && Storage::disk('public')->exists($cover)) {
            Storage::disk('public')->delete($cover);
        }

        return redirect()->route('admin.events.index')
            ->with('success', 'رویداد با موفقیت حذف شد.');
    }
    public function registrations(Request $request, Event $event)
    {
        $query = $event->registrations()->with('user');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('family', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('national_code', '=', $search);
            });
        }

        $registrations = $query->orderBy('registered_at', 'desc')
            ->paginate(20)
            ->appends(['search' => $request->input('search')]);

        $search = $request->input('search', '');

        return view('admin.events.registrations', compact('event', 'registrations', 'search'));
    }
}