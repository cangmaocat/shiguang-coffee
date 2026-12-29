<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Product;
use App\Services\ShopService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private ShopService $shop) {}

    public function profile(Request $request)
    {
        return response()->json(['me' => $this->shop->userPayload($request->user())]);
    }

    public function favorites(Request $request)
    {
        $ids = Favorite::where('user_id', $request->user()->id)->pluck('product_id');
        $products = Product::with('category')->whereIn('id', $ids)->orderBy('sort')->get()
            ->map(fn (Product $p) => $this->shop->productPayload($p, $request->user()))->values();
        return response()->json(['products' => $products]);
    }

    public function toggleFavorite(Request $request, int $product)
    {
        $p = Product::where('is_active', true)->find($product);
        if (! $p) {
            return response()->json(['message' => '这款商品已下架'], 404);
        }
        $res = $this->shop->toggleFavorite($request->user(), $p);
        return response()->json(['ok' => true] + $res + ['me' => $this->shop->userPayload($request->user())]);
    }

    public function claimCoupon(Request $request)
    {
        $data = $request->validate(['coupon_id' => 'nullable|integer']);
        $res = $this->shop->claimCoupon($request->user(), $data['coupon_id'] ?? null);
        return response()->json(['ok' => true] + $res + ['me' => $this->shop->userPayload($request->user())]);
    }

    public function coupons(Request $request)
    {
        return response()->json([
            'wallet' => $this->shop->couponWallet($request->user()),
            'coupon_count' => $this->shop->userPayload($request->user())['coupon_count'],
        ]);
    }

    public function addresses(Request $request)
    {
        $list = $request->user()->addresses()->orderByDesc('is_default')->orderBy('id')->get()->map(fn ($a) => [
            'id' => $a->id, 'label' => $a->label, 'contact' => $a->contact, 'phone' => $a->phone, 'detail' => $a->detail, 'is_default' => (bool) $a->is_default,
        ])->values();
        return response()->json(['addresses' => $list]);
    }

    public function rewards(Request $request)
    {
        return response()->json(['rewards' => $this->shop->rewardsPayload($request->user()), 'me' => $this->shop->userPayload($request->user())]);
    }

    public function redeem(Request $request, int $reward)
    {
        $res = $this->shop->redeemReward($request->user(), $reward);
        $fresh = $request->user()->fresh();
        return response()->json([
            'ok' => true, 'message' => $res['message'],
            'me' => $this->shop->userPayload($fresh),
            'rewards' => $this->shop->rewardsPayload($fresh),
        ]);
    }

    public function search(Request $request)
    {
        $q = (string) $request->query('q', '');
        // 输入联想（save=0）不写入历史；回车/点击热词（默认 save=1）才记录
        $save = $request->query('save', '1') !== '0';
        $res = $this->shop->search($request->user(), $q, $save);
        return response()->json($res);
    }

    public function deleteHistory(Request $request, int $history)
    {
        $res = $this->shop->deleteHistory($request->user(), $history);
        return response()->json(['ok' => true] + $res);
    }

    public function clearHistory(Request $request)
    {
        $res = $this->shop->clearHistories($request->user());
        return response()->json(['ok' => true] + $res);
    }
}
