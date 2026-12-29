<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\ShopService;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function __construct(private ShopService $shop) {}

    public function home(Request $request)
    {
        return response()->json($this->shop->homePayload($request->user()));
    }

    public function menu(Request $request)
    {
        $cat = $request->query('cat');
        $series = $request->query('series');
        $products = $this->shop->menuProducts($cat, $series, true, $request->user());
        return response()->json([
            'products' => $products,
            'categories' => Category::orderBy('sort')->get(['key', 'name']),
            'cart_count' => $request->user() ? (int) $this->shop->ensureCart($request->user())->items()->sum('qty') : 0,
        ]);
    }

    public function product(Request $request, int $id)
    {
        $product = Product::with('category')->where('is_active', true)->find($id);
        if (! $product) {
            return response()->json(['message' => '这款商品已下架，换一款试试吧'], 404);
        }
        return response()->json(['product' => $this->shop->productPayload($product, $request->user())]);
    }
}
