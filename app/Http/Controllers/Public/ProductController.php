<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('organization')
            ->where('status', 'published')
            ->latest();

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('name_en', 'like', "%{$search}%")
                  ->orWhere('tags', 'like', "%{$search}%")
                  ->orWhereHas('organization', function ($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $products = $query->paginate(12)->withQueryString();

        return view('public.products.index', compact('products'));
    }

    public function show(Product $product)
    {
        if ($product->status !== 'published') {
            abort(404);
        }

        $product->load(['organization', 'creator']);

        return view('public.products.show', compact('product'));
    }
}
