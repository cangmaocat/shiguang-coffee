<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ShopService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private ShopService $shop) {}

    public function show(Request $request)
    {
        return response()->json($this->shop->cartPayload($request->user(), true));
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer',
            'qty' => 'nullable|integer|min:1|max:99',
            'options' => 'nullable|array',
            'options.cup' => 'nullable|string|max:10',
            'options.temp' => 'nullable|string|max:10',
            'options.sugar' => 'nullable|string|max:10',
        ]);
        $cart = $this->shop->addItem($request->user(), (int) $data['product_id'], $data['options'] ?? [], (int) ($data['qty'] ?? 1));
        return response()->json(['ok' => true, 'message' => '已加入购物车', 'cart' => $cart]);
    }

    public function updateItem(Request $request, int $item)
    {
        $data = $request->validate(['qty' => 'required|integer|min:0|max:99']);
        $cart = $this->shop->updateItem($request->user(), $item, (int) $data['qty']);
        return response()->json(['ok' => true, 'cart' => $cart]);
    }

    public function deleteItem(Request $request, int $item)
    {
        $cart = $this->shop->deleteItem($request->user(), $item);
        return response()->json(['ok' => true, 'message' => '已删除', 'cart' => $cart]);
    }

    public function coupon(Request $request)
    {
        $data = $request->validate([
            'mode' => 'required|string|in:auto,manual,none',
            'user_coupon_id' => 'nullable|integer',
        ]);
        $cart = $this->shop->setCoupon($request->user(), $data['mode'], isset($data['user_coupon_id']) ? (int) $data['user_coupon_id'] : null);
        return response()->json(['ok' => true, 'cart' => $cart]);
    }

    public function note(Request $request)
    {
        $data = $request->validate(['note' => 'nullable|string|max:60']);
        $cart = $this->shop->setNote($request->user(), $data['note'] ?? null);
        return response()->json(['ok' => true, 'cart' => $cart]);
    }

    public function invoice(Request $request)
    {
        $data = $request->validate(['invoice_title' => 'nullable|string|max:40']);
        $cart = $this->shop->setInvoice($request->user(), $data['invoice_title'] ?? null);
        return response()->json(['ok' => true, 'cart' => $cart]);
    }
}
