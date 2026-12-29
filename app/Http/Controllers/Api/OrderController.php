<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ShopService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private ShopService $shop) {}

    public function index(Request $request)
    {
        $tab = (string) $request->query('tab', 'all');
        return response()->json($this->shop->orders($request->user(), $tab));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'pickup_time' => ['required', 'string', Rule::in(config('shiguang.pickup_slots'))],
            'payment_method' => ['required', 'string', Rule::in(array_keys(config('shiguang.payment_methods')))],
        ], [
            'pickup_time.required' => '请选择取餐时间',
            'pickup_time.in' => '请选择有效的取餐时间',
            'payment_method.required' => '请选择支付方式',
            'payment_method.in' => '请选择支付方式',
        ]);
        $order = $this->shop->createOrder($request->user(), $data['pickup_time'], $data['payment_method']);
        return response()->json([
            'ok' => true,
            'message' => '支付成功',
            'order' => $order,
            'me' => $this->shop->userPayload($request->user()->fresh()),
            'redirect' => '/payment-success/' . $order['id'],
        ]);
    }

    public function show(Request $request, int $order)
    {
        return response()->json(['order' => $this->shop->serializeOrder($this->shop->findOrder($request->user(), $order))]);
    }

    public function confirm(Request $request, int $order)
    {
        $data = $this->shop->confirmPickup($request->user(), $order);
        return response()->json(['ok' => true, 'message' => '已确认取餐，请慢用', 'order' => $data]);
    }

    public function reorder(Request $request, int $order)
    {
        $cart = $this->shop->reorder($request->user(), $order);
        return response()->json(['ok' => true, 'message' => '已加入购物车', 'cart' => $cart, 'redirect' => '/cart']);
    }

    public function afterSale(Request $request, int $order)
    {
        $data = $this->shop->requestAfterSale($request->user(), $order);
        return response()->json(['ok' => true, 'message' => '售后申请已提交，请等待店员处理', 'order' => $data]);
    }
}
