<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Banner;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Favorite;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reward;
use App\Models\SearchHistory;
use App\Models\Store;
use App\Models\User;
use App\Models\UserCoupon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * 拾光咖啡 · 业务核心：目录、购物车计价、优惠券、会员、订单状态机。
 * 所有金额以元为单位，统一用 fmt() 输出不带多余小数位的字符串。
 */
class ShopService
{
    public const OPTION_TITLES = ['cup' => '选择杯型', 'temp' => '温度', 'sugar' => '甜度'];
    public const STATUS_LABELS = ['making' => '制作中', 'ready' => '待取餐', 'completed' => '已完成', 'cancelled' => '已取消', 'pending_payment' => '待付款'];

    public function fmt(float|int|string|null $n): string
    {
        $s = number_format((float) $n, 2, '.', '');
        return rtrim(rtrim($s, '0'), '.');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['error' => $message]);
    }

    // ---------- 会员 ----------
    public function tierInfo(int $growth): array
    {
        $tiers = config('shiguang.tiers');
        $cur = $tiers[0];
        $next = null;
        foreach ($tiers as $i => $t) {
            if ($growth >= $t['threshold']) {
                $cur = $t;
                $next = $tiers[$i + 1] ?? null;
            }
        }
        $top = $tiers[count($tiers) - 1]['threshold'];
        // 进度条按「距离最高等级（黑卡 880 成长值）」的总体进度绘制，与设计稿 560 → 188px 一致
        $progress = $next ? (int) round($growth / max(1, $top) * 295) : 295;

        return [
            'key' => $cur['key'],
            'name' => $cur['name'],
            'threshold' => $cur['threshold'],
            'next_key' => $next['key'] ?? null,
            'next_name' => $next['name'] ?? null,
            'next_threshold' => $next['threshold'] ?? $top,
            'remaining' => $next ? max(0, $next['threshold'] - $growth) : 0,
            'progress_width' => max(0, min(295, $progress)),
        ];
    }

    public function syncLevel(User $user): User
    {
        $level = $this->tierInfo((int) $user->growth_value)['key'];
        if ($user->member_level !== $level) {
            $user->member_level = $level;
            $user->save();
        }
        return $user;
    }

    // ---------- 目录 ----------
    public function productPayload(Product $p, ?User $user = null): array
    {
        $p->loadMissing('category');
        $isFav = false;
        if ($user) {
            $isFav = Favorite::where('user_id', $user->id)->where('product_id', $p->id)->exists();
        }

        return [
            'id' => $p->id,
            'name' => $p->name,
            'name_en' => $p->name_en,
            'category_key' => $p->category?->key,
            'category_name' => $p->category?->name,
            'series' => $p->series,
            'short_desc' => $p->short_desc,
            'description' => $p->description,
            'price' => (float) $p->price,
            'price_fmt' => $this->fmt($p->price),
            'image' => $p->image,
            'rating' => (float) $p->rating,
            'rating_count' => (int) $p->rating_count,
            'tag' => $p->tag,
            'fixed_spec' => $p->fixed_spec,
            'options' => $p->options ?: [],
            'defaults' => $p->defaults ?: [],
            'is_drink' => (bool) $p->is_drink,
            'is_menu' => (bool) $p->is_menu,
            'is_addon' => (bool) $p->is_addon,
            'is_featured' => (bool) $p->is_featured,
            'is_new' => (bool) $p->is_new ?? false,
            'is_favorite' => $isFav,
        ];
    }

    public function menuProducts(?string $cat = null, ?string $series = null, bool $onlyMenu = true, ?User $user = null): array
    {
        $q = Product::with('category')->where('is_active', true)->orderBy('sort')->orderBy('id');
        if ($onlyMenu) {
            $q->where('is_menu', true);
        }
        if ($cat && $cat !== 'all') {
            $q->whereHas('category', fn ($c) => $c->where('key', $cat));
        }
        if ($series && $series !== 'all') {
            $q->where('series', $series);
        }
        return $q->get()->map(fn (Product $p) => $this->productPayload($p, $user))->values()->all();
    }

    /**
     * 把前端的选择（cup/temp/sugar 的 key）规范化为 spec_key / spec_text / 单价。
     */
    public function normalizeOptions(Product $product, array $input = []): array
    {
        if (! $product->is_drink) {
            return [
                'spec_key' => 'fixed',
                'spec_text' => $product->fixed_spec ?: '标准',
                'options' => null,
                'unit_price' => (float) $product->price,
            ];
        }
        $options = $product->options ?: [];
        $defaults = $product->defaults ?: [];
        $picked = [];
        $labels = [];
        $delta = 0.0;
        foreach (['cup', 'temp', 'sugar'] as $group) {
            $items = collect($options[$group] ?? [])->keyBy('key');
            if ($items->isEmpty()) {
                continue;
            }
            $key = (string) ($input[$group] ?? $defaults[$group] ?? $items->keys()->first());
            if (! $items->has($key)) {
                $this->fail('所选规格已售罄，请重新选择');
            }
            $item = $items->get($key);
            $picked[$group] = $key;
            $labels[] = $item['label'];
            $delta += (float) ($item['delta'] ?? 0);
        }
        $specKey = $picked ? implode('-', $picked) : 'fixed';

        return [
            'spec_key' => $specKey,
            'spec_text' => implode(' · ', $labels),
            'options' => $picked,
            'unit_price' => round((float) $product->price + $delta, 2),
        ];
    }

    // ---------- 购物车 ----------
    public function ensureCart(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id], [
            'note' => null, 'coupon_mode' => 'auto', 'user_coupon_id' => null, 'invoice_title' => null,
        ]);
    }

    public function usableCoupons(User $user)
    {
        return UserCoupon::with('coupon.product')
            ->where('user_id', $user->id)
            ->where('status', 'unused')
            ->whereHas('coupon', function ($q) {
                $q->where('is_active', true)->where(function ($w) {
                    $w->whereNull('valid_until')->orWhereDate('valid_until', '>=', now()->toDateString());
                });
            })
            ->orderBy('id')->get();
    }

    public function computeDiscount(Coupon $coupon, $items, array $context = []): float
    {
        $subtotal = (float) ($context['subtotal'] ?? 0);
        if ($subtotal + 0.00001 < (float) $coupon->min_order) {
            return 0.0;
        }
        $discount = 0.0;
        if ($coupon->type === 'fixed') {
            $discount = (float) $coupon->value;
        } elseif ($coupon->type === 'percent') {
            $discount = $subtotal * ((float) $coupon->value / 100);
            if ($coupon->max_discount !== null) {
                $discount = min($discount, (float) $coupon->max_discount);
            }
        } elseif ($coupon->type === 'free_item') {
            $prices = collect($items)->where('product_id', $coupon->product_id)->pluck('unit_price');
            if ($prices->isNotEmpty()) {
                $discount = (float) $prices->min();
            }
        }
        $discount = min($discount, $subtotal);
        return round(max(0, $discount), 2);
    }

    public function priceCart(Cart $cart, User $user): array
    {
        $items = $cart->items()->get()->map(fn (CartItem $i) => [
            'product_id' => $i->product_id, 'unit_price' => (float) $i->unit_price, 'qty' => $i->qty,
        ])->all();
        $subtotal = 0.0;
        $count = 0;
        foreach ($items as $it) {
            $subtotal += $it['unit_price'] * $it['qty'];
            $count += $it['qty'];
        }
        $subtotal = round($subtotal, 2);
        $usable = $this->usableCoupons($user);
        $chosen = null;
        $discount = 0.0;
        $mode = $cart->coupon_mode ?: 'auto';
        if ($mode === 'manual' && $cart->user_coupon_id) {
            $uc = $usable->firstWhere('id', (int) $cart->user_coupon_id);
            if ($uc) {
                $d = $this->computeDiscount($uc->coupon, $items, ['subtotal' => $subtotal]);
                if ($d > 0) {
                    $chosen = $uc;
                    $discount = $d;
                }
            }
        } elseif ($mode === 'auto' && $usable->isNotEmpty()) {
            $best = null;
            $bestD = 0.0;
            foreach ($usable as $uc) {
                $d = $this->computeDiscount($uc->coupon, $items, ['subtotal' => $subtotal]);
                if ($d > $bestD + 0.00001) {
                    $best = $uc;
                    $bestD = $d;
                }
            }
            $chosen = $best;
            $discount = round($bestD, 2);
        }
        $packing = (float) config('shiguang.packing_fee', 0);
        $total = round(max(0, $subtotal - $discount + $packing), 2);

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'packing_fee' => $packing,
            'total' => $total,
            'item_count' => $count,
            'coupon_mode' => $mode,
            'selected_user_coupon_id' => $chosen?->id,
            'selected_coupon' => $chosen ? [
                'user_coupon_id' => $chosen->id,
                'title' => $chosen->coupon->title,
                'discount' => $discount,
                'discount_fmt' => $this->fmt($discount),
            ] : null,
        ];
    }

    /** 券包列表（带本单可减金额，供结算页/购物车选择） */
    public function couponWallet(User $user, ?Cart $cart = null): array
    {
        $cart = $cart ?: $this->ensureCart($user);
        $items = $cart->items()->get()->map(fn (CartItem $i) => [
            'product_id' => $i->product_id, 'unit_price' => (float) $i->unit_price, 'qty' => $i->qty,
        ])->all();
        $subtotal = 0.0;
        foreach ($items as $it) {
            $subtotal += $it['unit_price'] * $it['qty'];
        }
        $subtotal = round($subtotal, 2);
        $list = [];
        foreach ($this->usableCoupons($user) as $uc) {
            $c = $uc->coupon;
            $d = $this->computeDiscount($c, $items, ['subtotal' => $subtotal]);
            $list[] = [
                'user_coupon_id' => $uc->id,
                'coupon_id' => $c->id,
                'title' => $c->title,
                'type' => $c->type,
                'type_label' => $this->couponTypeLabel($c),
                'description' => $c->description,
                'min_order_fmt' => $this->fmt($c->min_order),
                'valid_until' => $c->valid_until?->format('Y-m-d'),
                'eligible' => $d > 0,
                'discount' => $d,
                'discount_fmt' => $this->fmt($d),
            ];
        }
        usort($list, fn ($a, $b) => $b['discount'] <=> $a['discount'] ?: $a['user_coupon_id'] <=> $b['user_coupon_id']);
        return $list;
    }

    public function couponTypeLabel(Coupon $c): string
    {
        return match ($c->type) {
            'fixed' => '满' . $this->fmt($c->min_order) . '减' . $this->fmt($c->value),
            // value=10 表示立减 10%，即 9 折；value=20 表示立减 20%，即 8 折
            'percent' => rtrim(rtrim(number_format(10 - (float) $c->value / 10, 1, '.', ''), '0'), '.') . ' 折券',
            'free_item' => '满' . $this->fmt($c->min_order) . '兑换指定商品',
            default => '优惠券',
        };
    }

    public function cartPayload(User $user, bool $withWallet = false): array
    {
        $cart = $this->ensureCart($user);
        $cart->load(['items.product.category']);
        $pricing = $this->priceCart($cart, $user);
        $lines = $cart->items->map(function (CartItem $i) {
            $sub = round($i->unit_price * $i->qty, 2);
            return [
                'id' => $i->id,
                'product_id' => $i->product_id,
                'name' => $i->product?->name,
                'image' => $i->product?->image,
                'spec_text' => $i->spec_text,
                'options' => $i->options,
                'qty' => $i->qty,
                'unit_price' => (float) $i->unit_price,
                'unit_price_fmt' => $this->fmt($i->unit_price),
                'subtotal' => $sub,
                'subtotal_fmt' => $this->fmt($sub),
                'is_drink' => (bool) ($i->product?->is_drink ?? false),
            ];
        })->values()->all();
        $addons = Product::with('category')->where('is_active', true)->where('is_addon', true)->orderBy('sort')->get()
            ->map(fn (Product $p) => $this->productPayload($p))->values()->all();
        $data = [
            'items' => $lines,
            'item_count' => $pricing['item_count'],
            'subtotal' => $pricing['subtotal'],
            'subtotal_fmt' => $this->fmt($pricing['subtotal']),
            'discount' => $pricing['discount'],
            'discount_fmt' => $this->fmt($pricing['discount']),
            'packing_fee' => $pricing['packing_fee'],
            'packing_fee_fmt' => $this->fmt($pricing['packing_fee']),
            'total' => $pricing['total'],
            'total_fmt' => $this->fmt($pricing['total']),
            'note' => $cart->note ?: '',
            'coupon_mode' => $pricing['coupon_mode'],
            'selected_user_coupon_id' => $pricing['selected_user_coupon_id'],
            'selected_coupon' => $pricing['selected_coupon'],
            'invoice_title' => $cart->invoice_title,
            'addons' => $addons,
            'pickup_slots' => config('shiguang.pickup_slots'),
            'default_pickup_slot' => config('shiguang.default_pickup_slot'),
            'payment_methods' => collect(config('shiguang.payment_methods'))->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all(),
        ];
        if ($withWallet) {
            $data['wallet'] = $this->couponWallet($user, $cart);
        }
        return $data;
    }

    public function addItem(User $user, int $productId, array $selections = [], int $qty = 1): array
    {
        $product = Product::where('is_active', true)->find($productId);
        if (! $product) {
            $this->fail('这款商品已下架，换一款试试吧');
        }
        $qty = max(1, min(99, $qty));
        $spec = $this->normalizeOptions($product, $selections);
        DB::transaction(function () use ($user, $product, $spec, $qty) {
            $cart = $this->ensureCart($user);
            $item = CartItem::where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->where('spec_key', $spec['spec_key'])
                ->lockForUpdate()->first();
            if ($item) {
                $item->qty = min(99, $item->qty + $qty);
                $item->unit_price = $spec['unit_price'];
                $item->spec_text = $spec['spec_text'];
                $item->options = $spec['options'];
                $item->save();
            } else {
                CartItem::create([
                    'cart_id' => $cart->id, 'product_id' => $product->id, 'spec_key' => $spec['spec_key'],
                    'spec_text' => $spec['spec_text'], 'options' => $spec['options'], 'qty' => $qty,
                    'unit_price' => $spec['unit_price'],
                ]);
            }
            $cart->touch();
        });
        return $this->cartPayload($user->fresh());
    }

    private function ownItem(User $user, int $itemId): CartItem
    {
        $cart = $this->ensureCart($user);
        $item = CartItem::where('cart_id', $cart->id)->find($itemId);
        if (! $item) {
            $this->fail('购物车里已经没有这件商品了');
        }
        return $item;
    }

    public function updateItem(User $user, int $itemId, int $qty): array
    {
        $item = $this->ownItem($user, $itemId);
        if ($qty <= 0) {
            $item->delete();
        } else {
            $item->qty = min(99, $qty);
            $item->save();
        }
        return $this->cartPayload($user->fresh());
    }

    public function deleteItem(User $user, int $itemId): array
    {
        $item = $this->ownItem($user, $itemId);
        $item->delete();
        return $this->cartPayload($user->fresh());
    }

    public function setCoupon(User $user, string $mode, ?int $userCouponId): array
    {
        if (! in_array($mode, ['auto', 'manual', 'none'], true)) {
            $this->fail('优惠券选择方式不正确');
        }
        $cart = $this->ensureCart($user);
        if ($mode === 'manual') {
            $uc = UserCoupon::where('user_id', $user->id)->where('status', 'unused')->find($userCouponId);
            if (! $uc || ! $uc->coupon || ! $this->couponUsable($uc->coupon)) {
                $this->fail('这张优惠券暂不可用');
            }
            $cart->user_coupon_id = $uc->id;
        } else {
            $cart->user_coupon_id = null;
        }
        $cart->coupon_mode = $mode;
        $cart->save();
        return $this->cartPayload($user->fresh(), true);
    }

    public function setNote(User $user, ?string $note): array
    {
        $cart = $this->ensureCart($user);
        $note = trim((string) $note);
        $cart->note = $note === '' ? null : mb_substr($note, 0, 60);
        $cart->save();
        return $this->cartPayload($user->fresh());
    }

    public function setInvoice(User $user, ?string $title): array
    {
        $cart = $this->ensureCart($user);
        $title = trim((string) $title);
        $cart->invoice_title = $title === '' ? null : mb_substr($title, 0, 40);
        $cart->save();
        return $this->cartPayload($user->fresh());
    }

    // ---------- 优惠券 ----------
    /** 券本身是否仍在可用状态（启用且未过有效期） */
    private function couponUsable(Coupon $c): bool
    {
        if (! $c->is_active) {
            return false;
        }
        return $c->valid_until === null || $c->valid_until->toDateString() >= now()->toDateString();
    }

    public function claimableCoupon(): ?Coupon
    {
        return Coupon::where('is_active', true)->where('is_claimable', true)
            ->where(function ($w) {
                $w->whereNull('valid_until')->orWhereDate('valid_until', '>=', now()->toDateString());
            })
            ->orderBy('id')->first();
    }

    public function claimCoupon(User $user, ?int $couponId = null): array
    {
        return DB::transaction(function () use ($user, $couponId) {
            // 锁住用户行，串行化同一用户的并发领券/兑换，避免重复领取
            $fresh = User::lockForUpdate()->findOrFail($user->id);
            $coupon = $couponId
                ? Coupon::where('is_active', true)->where('is_claimable', true)->find($couponId)
                : $this->claimableCoupon();
            if (! $coupon || ! $this->couponUsable($coupon)) {
                $this->fail('这张优惠券暂时无法领取');
            }
            $exists = UserCoupon::where('user_id', $fresh->id)->where('coupon_id', $coupon->id)->exists();
            if ($exists) {
                $this->fail('你已经领取过这张优惠券啦');
            }
            $uc = UserCoupon::create([
                'user_id' => $fresh->id, 'coupon_id' => $coupon->id, 'status' => 'unused', 'claimed_at' => now(),
            ]);
            return ['user_coupon_id' => $uc->id, 'title' => $coupon->title, 'message' => '领取成功，已放入卡包'];
        });
    }

    // ---------- 积分兑换 ----------
    public function rewardsPayload(User $user): array
    {
        return Reward::with(['coupon', 'coupon.product'])->where('is_active', true)->orderBy('sort')->orderBy('id')->get()
            ->map(fn (Reward $r) => [
                'id' => $r->id,
                'title' => $r->title,
                'points_cost' => $r->points_cost,
                'coupon_id' => $r->coupon_id,
                'can_redeem' => $user->points >= $r->points_cost,
                'description' => $r->coupon?->description,
            ])->values()->all();
    }

    public function redeemReward(User $user, int $rewardId): array
    {
        return DB::transaction(function () use ($user, $rewardId) {
            $fresh = User::lockForUpdate()->findOrFail($user->id);
            $reward = Reward::with('coupon')->where('is_active', true)->find($rewardId);
            if (! $reward) {
                $this->fail('该兑换项目已下架');
            }
            if (! $reward->coupon || ! $this->couponUsable($reward->coupon)) {
                $this->fail('该兑换券已失效，换一个试试吧');
            }
            if ($fresh->points < $reward->points_cost) {
                $this->fail('积分不足，再多喝几杯吧');
            }
            $fresh->points -= $reward->points_cost;
            $fresh->save();
            UserCoupon::create([
                'user_id' => $fresh->id, 'coupon_id' => $reward->coupon_id, 'status' => 'unused', 'claimed_at' => now(),
            ]);
            return ['points' => $fresh->points, 'points_fmt' => $this->fmt($fresh->points), 'message' => '兑换成功，优惠券已放入卡包'];
        });
    }

    // ---------- 收藏 ----------
    public function toggleFavorite(User $user, Product $product): array
    {
        $fav = Favorite::where('user_id', $user->id)->where('product_id', $product->id)->first();
        if ($fav) {
            $fav->delete();
            $added = false;
            $msg = '已取消收藏';
        } else {
            Favorite::create(['user_id' => $user->id, 'product_id' => $product->id]);
            $added = true;
            $msg = '已加入收藏';
        }
        return ['favorite' => $added, 'message' => $msg, 'favorites_count' => Favorite::where('user_id', $user->id)->count()];
    }

    // ---------- 搜索 ----------
    public function histories(User $user): array
    {
        return $user->searchHistories()->orderByDesc('id')->take(10)->get()
            ->map(fn (SearchHistory $h) => ['id' => $h->id, 'keyword' => $h->keyword])->values()->all();
    }

    public function search(User $user, string $q, bool $save = true): array
    {
        $q = trim($q);
        $q = mb_substr(preg_replace('/\s+/u', ' ', $q), 0, 20);
        if ($q === '') {
            return ['q' => '', 'results' => [], 'history' => $this->histories($user)];
        }
        $needle = mb_strtolower($q);
        $stripped = $needle;
        foreach (['超大杯', '中杯', '大杯', '小杯', '热饮', '冰饮', '标准糖', '半糖', '无糖'] as $w) {
            $stripped = str_replace($w, '', $stripped);
        }
        $stripped = trim($stripped) !== '' ? trim($stripped) : $needle;
        $products = Product::with('category')->where('is_active', true)->orderBy('is_menu', 'desc')->orderBy('sort')->get();
        $scored = [];
        foreach ($products as $p) {
            $hay = mb_strtolower(implode(' ', [$p->name, $p->name_en, $p->series, $p->short_desc, $p->description]));
            $hit = 0;
            if (str_contains($hay, $needle) || str_contains($hay, $stripped)) {
                $hit = 3;
            } else {
                $chars = preg_split('//u', $stripped, -1, PREG_SPLIT_NO_EMPTY);
                $grams = [];
                if (count($chars) >= 2) {
                    for ($i = 0; $i < count($chars) - 1; $i++) {
                        $grams[] = $chars[$i] . $chars[$i + 1];
                    }
                } else {
                    $grams = [$stripped];
                }
                $matched = 0;
                foreach ($grams as $g) {
                    if (str_contains($hay, $g)) {
                        $matched++;
                    }
                }
                $ratio = $matched / max(1, count($grams));
                if ($ratio >= 0.5) {
                    $hit = 2;
                }
            }
            if ($hit) {
                $scored[] = ['hit' => $hit, 'sort' => $p->sort, 'p' => $this->productPayload($p)];
            }
        }
        usort($scored, fn ($a, $b) => $b['hit'] <=> $a['hit'] ?: $a['sort'] <=> $b['sort']);
        $results = array_column($scored, 'p');

        if ($save) {
            $existing = SearchHistory::where('user_id', $user->id)->where('keyword', $q)->get();
            foreach ($existing as $old) {
                $old->delete();
            }
            SearchHistory::create(['user_id' => $user->id, 'keyword' => $q]);
            $ids = SearchHistory::where('user_id', $user->id)->orderByDesc('id')->pluck('id');
            $extra = $ids->slice(10);
            if ($extra->isNotEmpty()) {
                SearchHistory::whereIn('id', $extra->all())->delete();
            }
        }
        return ['q' => $q, 'results' => $results, 'history' => $this->histories($user)];
    }

    public function deleteHistory(User $user, int $id): array
    {
        SearchHistory::where('user_id', $user->id)->where('id', $id)->delete();
        return ['history' => $this->histories($user)];
    }

    public function clearHistories(User $user): array
    {
        SearchHistory::where('user_id', $user->id)->delete();
        return ['history' => []];
    }

    // ---------- 订单 ----------
    public function syncOrders(User $user): void
    {
        $limit = now()->subSeconds((int) config('shiguang.prepare_seconds', 180));
        Order::where('user_id', $user->id)->where('status', 'making')
            ->whereNotNull('paid_at')->where('paid_at', '<=', $limit)
            ->update(['status' => 'ready']);
    }

    public function serializeOrder(Order $order): array
    {
        $order->loadMissing(['items', 'store']);
        $store = $order->store;
        $createdLabel = $order->created_at?->isToday()
            ? '今天 ' . $order->created_at->format('H:i')
            : sprintf('%02d 月 %02d 日', $order->created_at?->month ?? 1, $order->created_at?->day ?? 1);
        $status = $order->status;
        $steps = [
            ['key' => 'paid', 'label' => '已支付', 'state' => 'done'],
            ['key' => 'making', 'label' => '制作中', 'state' => $status === 'making' ? 'current' : ($status === 'ready' || $status === 'completed' ? 'done' : 'pending')],
            ['key' => 'ready', 'label' => '可取餐', 'state' => $status === 'ready' ? 'current' : ($status === 'completed' ? 'done' : 'pending')],
        ];
        if ($status === 'making') {
            $hint = '咖啡师正在为你制作，请稍候';
        } elseif ($status === 'ready') {
            $hint = '饮品已备好，请凭取餐码到店取餐';
        } elseif ($status === 'completed') {
            $hint = '订单已完成，期待再次为你服务';
        } else {
            $hint = '订单状态已更新';
        }
        $code = (string) $order->pickup_code;
        $spaced = implode(' ', preg_split('//u', $code, -1, PREG_SPLIT_NO_EMPTY));
        $items = $order->items->map(fn ($i) => [
            'id' => $i->id,
            'product_id' => $i->product_id,
            'name' => $i->name,
            'image' => $i->image,
            'spec_text' => $i->spec_text,
            'options' => $i->options,
            'unit_price' => (float) $i->unit_price,
            'unit_price_fmt' => $this->fmt($i->unit_price),
            'qty' => $i->qty,
            'subtotal' => (float) $i->subtotal,
            'subtotal_fmt' => $this->fmt($i->subtotal),
        ])->values()->all();

        return [
            'id' => $order->id,
            'order_no' => $order->order_no,
            'status' => $status,
            'status_label' => self::STATUS_LABELS[$status] ?? $status,
            'pickup_code' => $code,
            'pickup_code_spaced' => $spaced,
            'pickup_time' => $order->pickup_time,
            'store_name' => $store?->name ?? '拾光咖啡 · 万象城店',
            'store_short' => $store ? trim(explode('·', $store->name)[1] ?? $store->name) : '万象城店',
            'store_address' => $store?->address,
            'note' => $order->note,
            'invoice_title' => $order->invoice_title,
            'payment_method' => $order->payment_method,
            'payment_label' => config('shiguang.payment_methods.' . $order->payment_method, '在线支付'),
            'subtotal' => (float) $order->subtotal,
            'subtotal_fmt' => $this->fmt($order->subtotal),
            'discount' => (float) $order->discount,
            'discount_fmt' => $this->fmt($order->discount),
            'packing_fee' => (float) $order->packing_fee,
            'packing_fee_fmt' => $this->fmt($order->packing_fee),
            'total' => (float) $order->total,
            'total_fmt' => $this->fmt($order->total),
            'item_count' => $order->items->sum('qty'),
            'items' => $items,
            'created_label' => $createdLabel,
            'created_at' => $order->created_at?->toDateTimeString(),
            'is_reviewed' => (bool) $order->is_reviewed,
            'after_sale_status' => $order->after_sale_status,
            'can_confirm' => $status === 'ready',
            'can_reorder' => in_array($status, ['making', 'ready', 'completed'], true),
            'steps' => $steps,
            'hint' => $hint,
        ];
    }

    public function orders(User $user, string $tab = 'all'): array
    {
        $this->syncOrders($user);
        $q = Order::with(['items', 'store'])->where('user_id', $user->id)
            // 进行中的订单（制作中/待取餐/待付款）永远排在已完成/已取消之前；同组内新订单在上
            ->orderByRaw("CASE WHEN status IN ('making', 'ready', 'pending_payment') THEN 0 ELSE 1 END")
            ->orderByDesc('id');
        if ($tab === 'active') {
            $q->whereIn('status', ['making', 'ready']);
        } elseif ($tab === 'done') {
            $q->where('status', 'completed');
        } elseif ($tab === 'pending') {
            $q->where('status', 'pending_payment');
        } elseif ($tab === 'after') {
            $q->whereNotNull('after_sale_status');
        } elseif ($tab !== 'all') {
            $tab = 'all';
        }
        return ['tab' => $tab, 'orders' => $q->get()->map(fn (Order $o) => $this->serializeOrder($o))->values()->all()];
    }

    public function createOrder(User $user, string $pickupTime, string $paymentMethod): array
    {
        return DB::transaction(function () use ($user, $pickupTime, $paymentMethod) {
            $fresh = User::lockForUpdate()->findOrFail($user->id);
            $cart = Cart::where('user_id', $fresh->id)->lockForUpdate()->first();
            if (! $cart || ! $cart->items()->exists()) {
                $this->fail('购物车还是空的，先去挑选一杯咖啡吧');
            }
            $slots = config('shiguang.pickup_slots');
            if (! in_array($pickupTime, $slots, true)) {
                $this->fail('请选择有效的取餐时间');
            }
            $methods = config('shiguang.payment_methods');
            if (! array_key_exists($paymentMethod, $methods)) {
                $this->fail('请选择支付方式');
            }
            // 安全阀：只有显式配置为 simulated 时才允许「演示支付」；生产改成 gateway 后，未接入真实支付网关前禁止微信/支付宝下单
            if (in_array($paymentMethod, ['wechat', 'alipay'], true)
                && config('shiguang.payment_mode', 'simulated') !== 'simulated') {
                $this->fail('微信/支付宝真实支付网关尚未接入，请选择余额支付或联系门店');
            }
            $cart->load(['items.product']);
            $pricing = $this->priceCart($cart, $fresh);
            $total = $pricing['total'];
            if ($paymentMethod === 'balance' && round($fresh->balance, 2) + 0.00001 < $total) {
                $this->fail('余额不足，请选择其他支付方式');
            }
            $userCoupon = null;
            if ($pricing['selected_user_coupon_id']) {
                $userCoupon = UserCoupon::where('id', $pricing['selected_user_coupon_id'])
                    ->where('user_id', $fresh->id)->where('status', 'unused')->lockForUpdate()->first();
                if (! $userCoupon) {
                    $this->fail('优惠券状态已变化，请返回购物车重试');
                }
            }
            $store = Store::where('is_active', true)->orderBy('id')->first();
            if (! $store) {
                $this->fail('门店暂未营业，请稍后再试');
            }
            $pickupDate = now()->toDateString();
            $order = null;
            // 取餐码按「门店 + 日期」顺序递增；orders 上有 (store_id, pickup_date, pickup_code) 唯一索引，
            // 并发撞码时捕获唯一键冲突并重试，最多 5 次（覆盖 MySQL 与 SQLite 测试环境）。
            for ($attempt = 0; $attempt < 5 && $order === null; $attempt++) {
                $codes = Order::where('store_id', $store->id)->whereDate('pickup_date', $pickupDate)->pluck('pickup_code');
                $max = 27; // 设计稿演示保留 A28 起步：当日首单为 A29
                foreach ($codes as $code) {
                    if (preg_match('/^A(\d+)$/', (string) $code, $m)) {
                        $max = max($max, (int) $m[1]);
                    }
                }
                $pickupCode = 'A' . ($max + 1);
                do {
                    $orderNo = 'SG' . now()->format('YmdHis') . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
                } while (Order::where('order_no', $orderNo)->exists());
                try {
                    $order = Order::create([
                        'order_no' => $orderNo,
                        'user_id' => $fresh->id,
                        'store_id' => $store->id,
                        'pickup_code' => $pickupCode,
                        'pickup_date' => $pickupDate,
                        'pickup_time' => $pickupTime,
                        'note' => $cart->note,
                        'invoice_title' => $cart->invoice_title,
                        'payment_method' => $paymentMethod,
                        'subtotal' => $pricing['subtotal'],
                        'discount' => $pricing['discount'],
                        'packing_fee' => $pricing['packing_fee'],
                        'total' => $total,
                        'status' => 'making',
                        'user_coupon_id' => $userCoupon?->id,
                        'paid_at' => now(),
                    ]);
                } catch (QueryException $e) {
                    $sqlState = (string) ($e->errorInfo[0] ?? '');
                    if ($attempt === 4 || ! in_array($sqlState, ['23000', '23505'], true)) {
                        throw $e;
                    }
                }
            }
            if (! $order) {
                $this->fail('当前下单人数较多，请稍后重试');
            }
            foreach ($cart->items as $item) {
                $sub = round($item->unit_price * $item->qty, 2);
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'name' => $item->product?->name ?? '商品',
                    'image' => $item->product?->image ?? '',
                    'spec_text' => $item->spec_text,
                    'options' => $item->options,
                    'unit_price' => $item->unit_price,
                    'qty' => $item->qty,
                    'subtotal' => $sub,
                ]);
            }
            if ($userCoupon) {
                $userCoupon->status = 'used';
                $userCoupon->used_at = now();
                $userCoupon->order_id = $order->id;
                $userCoupon->save();
            }
            if ($paymentMethod === 'balance') {
                $fresh->balance = round($fresh->balance - $total, 2);
            }
            $fresh->points += (int) floor($total);
            $fresh->growth_value += (int) floor($total);
            $fresh->member_level = $this->tierInfo((int) $fresh->growth_value)['key'];
            $fresh->save();

            CartItem::where('cart_id', $cart->id)->delete();
            $cart->update(['note' => null, 'coupon_mode' => 'auto', 'user_coupon_id' => null, 'invoice_title' => null]);

            return $this->serializeOrder($order->fresh(['items', 'store']));
        });
    }

    public function findOrder(User $user, int $orderId): Order
    {
        $this->syncOrders($user);
        $order = Order::with(['items', 'store'])->where('user_id', $user->id)->find($orderId);
        if (! $order) {
            $this->fail('订单不存在或无权查看');
        }
        return $order;
    }

    public function confirmPickup(User $user, int $orderId): array
    {
        $order = $this->findOrder($user, $orderId);
        if ($order->status !== 'ready') {
            $this->fail('订单还未制作完成，请稍候');
        }
        $order->status = 'completed';
        $order->completed_at = now();
        $order->save();
        return $this->serializeOrder($order->fresh(['items', 'store']));
    }

    public function reorder(User $user, int $orderId): array
    {
        $order = Order::with('items')->where('user_id', $user->id)->find($orderId);
        if (! $order) {
            $this->fail('订单不存在或无权查看');
        }
        $added = 0;
        foreach ($order->items as $item) {
            $product = $item->product_id ? Product::where('is_active', true)->find($item->product_id) : null;
            if (! $product) {
                continue;
            }
            $selections = [];
            foreach (($item->options ?: []) as $group => $key) {
                $selections[$group] = $key;
            }
            try {
                $this->addItem($user, $product->id, $selections, $item->qty);
                $added++;
            } catch (ValidationException) {
                continue;
            }
        }
        if ($added === 0) {
            $this->fail('原订单的商品已下架，换一款试试吧');
        }
        return $this->cartPayload($user->fresh());
    }

    public function requestAfterSale(User $user, int $orderId): array
    {
        $order = Order::where('user_id', $user->id)->find($orderId);
        if (! $order) {
            $this->fail('订单不存在或无权查看');
        }
        if ($order->status !== 'completed') {
            $this->fail('订单完成后才能申请售后');
        }
        if ($order->after_sale_status) {
            $this->fail('售后申请已提交，请等待店员处理');
        }
        $order->after_sale_status = 'requested';
        $order->save();
        return $this->serializeOrder($order->fresh(['items', 'store']));
    }

    // ---------- 用户摘要 ----------
    public function userPayload(User $user): array
    {
        $tier = $this->tierInfo((int) $user->growth_value);
        return [
            'id' => $user->id,
            'nickname' => $user->nickname,
            'phone' => $user->phone,
            'masked_phone' => substr_replace($user->phone, '****', 3, 4),
            'avatar' => $user->avatar ?: config('shiguang.default_avatar'),
            'points' => (int) $user->points,
            'points_fmt' => number_format((int) $user->points),
            'balance' => (float) $user->balance,
            'balance_fmt' => $this->fmt($user->balance),
            'growth_value' => (int) $user->growth_value,
            'member_level' => $tier['key'],
            'tier' => $tier,
            'coupon_count' => $this->usableCoupons($user)->count(),
            'favorites_count' => Favorite::where('user_id', $user->id)->count(),
            'address_count' => Address::where('user_id', $user->id)->count(),
            'is_demo' => (bool) $user->is_demo,
        ];
    }

    public function homePayload(?User $user = null): array
    {
        $banners = Banner::with('product')->where('is_active', true)->orderBy('sort')->orderBy('id')->get()->map(fn (Banner $b) => [
            'id' => $b->id,
            'kicker' => $b->kicker,
            'title' => $b->title,
            'subtitle' => $b->subtitle,
            'image' => $b->image,
            'product_id' => $b->product_id,
        ])->values()->all();
        $categories = Category::orderBy('sort')->orderBy('id')->get()->map(fn (Category $c) => [
            'key' => $c->key, 'name' => $c->name,
        ])->values()->all();
        $featured = Product::with('category')->where('is_active', true)->where('is_featured', true)->orderBy('sort')->get()
            ->map(fn (Product $p) => $this->productPayload($p, $user))->values()->all();

        return [
            'banners' => $banners,
            'categories' => $categories,
            'featured' => $featured,
            // 首页接口同时供未登录的访客浏览；只有登录用户才读取/初始化购物车。
            'cart_count' => $user ? (int) $this->ensureCart($user)->items()->sum('qty') : 0,
            'claimable_coupon' => $this->claimableCoupon(),
        ];
    }
}
