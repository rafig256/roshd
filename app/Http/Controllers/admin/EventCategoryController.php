<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = EventCategory::latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $categories = $query->paginate(10)->withQueryString();

        return view('admin.event-categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.event-categories.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'order'       => 'nullable|integer|min:0',
            'is_active'   => 'boolean',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active');

        EventCategory::create($validated);

        return redirect()->route('admin.event-categories.index')
            ->with('success', 'دسته‌بندی رویداد با موفقیت ایجاد شد.');
    }

    public function edit(EventCategory $eventCategory)
    {
        return view('admin.event-categories.edit', compact('eventCategory'));
    }

    public function update(Request $request, EventCategory $eventCategory)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'order'       => 'nullable|integer|min:0',
            'is_active'   => 'boolean',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active');

        $eventCategory->update($validated);

        return redirect()->route('admin.event-categories.index')
            ->with('success', 'دسته‌بندی رویداد با موفقیت به‌روزرسانی شد.');
    }

    public function destroy(EventCategory $eventCategory)
    {
        if ($eventCategory->events()->exists()) {
            return back()->with('error', 'نمی‌توان این دسته‌بندی را حذف کرد، زیرا رویدادی به آن متصل است.');
        }

        $eventCategory->delete();

        return redirect()->route('admin.event-categories.index')
            ->with('success', 'دسته‌بندی رویداد با موفقیت حذف شد.');
    }
}