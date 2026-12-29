<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Banner;
use App\Models\Cart;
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
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * 拾光咖啡 · 模拟测试数据（与 UI 设计稿逐屏对应）。
 * 可重复执行：php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    private const IMG = [
        'oat' => '9c48604b4cf8af5fc69976962f053297',
        'americano' => 'e1ab71a86be061afd2f4a43aae404b46',
        'coldbrew' => 'c22ae75622546b10a0fe3e960a0eeff7',
        'croissant' => 'bebcdd36e5d1b5b776be2c924a3a50ff',
        'tiramisu' => '1db67a23b3f83429609da8a78d38436e',
        'cheesecake' => '040b451aae2727c6f4bf27cc270b1510',
        'store' => '27ba7119a84fa15097afeaada0eb3fef',
        'avatar' => 'ca507d31d7a6bef27f3b52056fc55cfc',
        'pour' => '8c7450ef55548ae4eade8bdef3c9a49e',
        'portafilter' => 'cd88f67a8d115704e0e8a7ba5a6d884d',
        'cheers' => 'b0d6f7e1371aaedaecf84e33039860e6',
    ];

    private function img(string $key): string
    {
        return '/assets/xd/' . self::IMG[$key] . '.jpg';
    }

    private function options(string $plan): array
    {
        if ($plan === 'latte') {
            return [
                'cup' => [['key' => 'mid', 'label' => '中杯', 'delta' => 0], ['key' => 'big', 'label' => '大杯', 'delta' => 4], ['key' => 'xl', 'label' => '超大杯', 'delta' => 8]],
                'temp' => [['key' => 'hot', 'label' => '热饮', 'delta' => 0], ['key' => 'ice', 'label' => '冰饮', 'delta' => 0]],
                'sugar' => [['key' => 'norm', 'label' => '标准糖', 'delta' => 0], ['key' => 'half', 'label' => '半糖', 'delta' => 0], ['key' => 'none', 'label' => '无糖', 'delta' => 0]],
            ];
        }
        if ($plan === 'americano') {
            return [
                'cup' => [['key' => 'mid', 'label' => '中杯', 'delta' => 0], ['key' => 'big', 'label' => '大杯', 'delta' => 2], ['key' => 'xl', 'label' => '超大杯', 'delta' => 4]],
                'temp' => [['key' => 'hot', 'label' => '热饮', 'delta' => 0], ['key' => 'ice', 'label' => '冰饮', 'delta' => 0]],
                'sugar' => [['key' => 'norm', 'label' => '标准糖', 'delta' => 0], ['key' => 'half', 'label' => '半糖', 'delta' => 0], ['key' => 'none', 'label' => '无糖', 'delta' => 0]],
            ];
        }
        return [
            'cup' => [['key' => 'mid', 'label' => '中杯', 'delta' => 0], ['key' => 'big', 'label' => '大杯', 'delta' => 3], ['key' => 'xl', 'label' => '超大杯', 'delta' => 6]],
            'temp' => [['key' => 'hot', 'label' => '热饮', 'delta' => 0], ['key' => 'ice', 'label' => '冰饮', 'delta' => 0]],
            'sugar' => [['key' => 'norm', 'label' => '标准糖', 'delta' => 0], ['key' => 'half', 'label' => '半糖', 'delta' => 0], ['key' => 'none', 'label' => '无糖', 'delta' => 0]],
        ];
    }

    public function run(): void
    {
        // ---------- 门店 ----------
        $store = Store::create([
            'name' => '拾光咖啡 · 万象城店',
            'address' => '湖滨路 88 号 L1-12',
            'distance_text' => '距你 320m',
            'hours_text' => '营业至 22:00',
            'image' => $this->img('store'),
            'is_active' => true,
        ]);

        // ---------- 分类 ----------
        $cats = [];
        foreach ([['coffee', '咖啡', 1], ['tea', '茶饮', 2], ['dessert', '甜点', 3]] as [$key, $name, $sort]) {
            $cats[$key] = Category::create(['key' => $key, 'name' => $name, 'sort' => $sort]);
        }

        // ---------- 商品（14 款，菜单 8 款 + 加购/推荐 6 款） ----------
        $rows = [
            // name, en, cat, series, price, img, tag, short, desc, rating, count, is_drink, plan/fixed, is_menu, is_addon, is_featured, sort, defaults
            ['燕麦拿铁', 'OAT LATTE', 'coffee', '拿铁', 32, 'oat', '招牌', '丝滑燕麦奶 · 双份浓缩', '双份浓缩与丝绒燕麦奶交融，表层撒入现磨肉桂，入口绵密，回甘悠长。', 4.8, 268, true, 'latte', true, false, true, 1, ['cup' => 'mid', 'temp' => 'hot', 'sugar' => 'half']],
            ['冰美式', 'ICED AMERICANO', 'coffee', '美式', 22, 'americano', null, '埃塞俄比亚豆 · 柑橘尾韵', '埃塞俄比亚耶加雪菲冷萃基底，柑橘与莓果尾韵，清爽不苦涩。', 4.7, 186, true, 'americano', true, false, false, 2, ['cup' => 'mid', 'temp' => 'ice', 'sugar' => 'none']],
            ['桂花冷萃', 'OSMANTHUS COLD BREW', 'coffee', '特调', 30, 'coldbrew', '限定', '12 小时冷萃 · 桂花蜜', '12 小时慢冷萃，融入手熬桂花蜜，花香清雅，冰爽顺滑。', 4.9, 152, true, 'latte', true, false, false, 3, ['cup' => 'mid', 'temp' => 'ice', 'sugar' => 'half']],
['黄油可颂', 'BUTTER CROISSANT', 'dessert', '甜点', 18, 'croissant', null, '每日现烤 · 三十二层', '每日现烤，三十二层起酥，黄油香气与酥脆口感层层递进。', 4.8, 203, false, '现烤 · 加热', true, true, true, 4, null],
            ['提拉米苏', 'TIRAMISU', 'dessert', '甜点', 26, 'tiramisu', null, '马斯卡彭 · 酒香手指饼', '马斯卡彭芝士与酒香手指饼层层叠叠，撒上可可粉，绵密不腻。', 4.9, 141, false, '冷藏 · 即食', true, false, false, 5, null],
            ['桂花燕麦拿铁', 'OSMANTHUS OAT LATTE', 'coffee', '拿铁', 34, 'pour', '限定', '金桂飘香 · 燕麦柔滑', '当季金桂与燕麦奶相遇，一杯喝到整个秋天的温柔。', 4.9, 97, true, 'latte', true, false, false, 6, ['cup' => 'mid', 'temp' => 'hot', 'sugar' => 'half']],
            ['茉莉初雪', 'JASMINE SNOW', 'tea', '茶饮', 24, 'coldbrew', '新品', '茉莉雪芽 · 清爽回甘', '茉莉雪芽冷萃茶底，清透花香，尾韵回甘。', 4.6, 74, true, 'tea', true, false, false, 7, ['cup' => 'mid', 'temp' => 'ice', 'sugar' => 'half']],
            ['蜜桃乌龙', 'PEACH OOLONG', 'tea', '茶饮', 26, 'cheers', null, '白桃果香 · 乌龙茶底', '白桃果香与炭焙乌龙交织，甜美不腻。', 4.7, 88, true, 'tea', true, false, false, 8, ['cup' => 'mid', 'temp' => 'ice', 'sugar' => 'half']],
            ['芝士蛋糕', 'CHEESECAKE', 'dessert', '甜点', 22, 'cheesecake', '新品', '蓝莓果酱 · 绵密奶香', '绵密奶香芝士搭配自制蓝莓果酱，酸甜平衡。', 4.8, 112, false, '冷藏 · 即食', false, true, false, 9, null],
            ['黑巧燕麦摩卡', 'DARK MOCHA', 'coffee', '拿铁', 36, 'portafilter', '新品', '黑巧挂壁 · 浓郁可可', '70% 黑巧与浓缩咖啡、燕麦奶融合，浓郁可可香。', 4.9, 66, true, 'latte', false, false, false, 10, ['cup' => 'mid', 'temp' => 'hot', 'sugar' => 'half']],
            ['日晒花魁手冲', 'ETHIOPIA HAMBELLA', 'coffee', '美式', 38, 'cheers', '限定', '花香与莓果 · 单一产地', '日晒花魁单一产地手冲，花香与莓果调性明亮。', 4.9, 58, true, 'latte', false, false, false, 11, ['cup' => 'mid', 'temp' => 'hot', 'sugar' => 'none']],
            ['生椰拿铁', 'COCONUT LATTE', 'coffee', '拿铁', 30, 'coldbrew', null, '生椰乳 · 丝滑清甜', '生椰乳与浓缩咖啡碰撞，清甜丝滑，夏日人气之选。', 4.7, 131, true, 'latte', false, false, false, 12, ['cup' => 'mid', 'temp' => 'ice', 'sugar' => 'half']],
            ['焦糖玛奇朵', 'CARAMEL MACCHIATO', 'coffee', '拿铁', 32, 'oat', null, '焦糖香气 · 绵密奶泡', '手熬焦糖与绵密奶泡，香甜醇厚。', 4.8, 120, true, 'latte', false, false, false, 13, ['cup' => 'mid', 'temp' => 'hot', 'sugar' => 'half']],
            ['抹茶拿铁', 'MATCHA LATTE', 'tea', '茶饮', 28, 'coldbrew', null, '宇治抹茶 · 微苦回甘', '宇治抹茶与鲜奶调制，茶香馥郁，微苦回甘。', 4.7, 45, true, 'tea', false, false, false, 14, ['cup' => 'mid', 'temp' => 'hot', 'sugar' => 'half']],
        ];
        $products = [];
        foreach ($rows as $r) {
            [$name, $en, $cat, $series, $price, $imgKey, $tag, $short, $desc, $rating, $count, $isDrink, $plan, $isMenu, $isAddon, $isFeatured, $sort, $defaults] = $r;
            $products[$name] = Product::create([
                'category_id' => $cats[$cat]->id,
                'name' => $name,
                'name_en' => $en,
                'series' => $series,
                'short_desc' => $short,
                'description' => $desc,
                'price' => $price,
                'image' => $this->img($imgKey),
                'rating' => $rating,
                'rating_count' => $count,
                'tag' => $tag,
                'fixed_spec' => $isDrink ? null : $plan,
                'options' => $isDrink ? $this->options($plan) : null,
                'defaults' => $defaults,
                'is_drink' => $isDrink,
                'is_menu' => $isMenu,
                'is_addon' => $isAddon,
                'is_featured' => $isFeatured,
                'is_active' => true,
                'sort' => $sort,
            ]);
        }

        // ---------- 首页轮播 ----------
        Banner::create(['product_id' => $products['桂花燕麦拿铁']->id, 'kicker' => '秋 日 限 定', 'title' => '桂花燕麦拿铁', 'subtitle' => '第二杯半价 · 仅限本周', 'image' => $this->img('pour'), 'sort' => 1, 'is_active' => true]);
        Banner::create(['product_id' => $products['黑巧燕麦摩卡']->id, 'kicker' => '本 周 新 品', 'title' => '黑巧燕麦摩卡', 'subtitle' => '浓郁可可 · 暖冬上线', 'image' => $this->img('portafilter'), 'sort' => 2, 'is_active' => true]);
        Banner::create(['product_id' => $products['日晒花魁手冲']->id, 'kicker' => '店 长 推 荐', 'title' => '日晒花魁手冲', 'subtitle' => '花香与莓果 · 单一产地', 'image' => $this->img('cheers'), 'sort' => 3, 'is_active' => true]);

        // ---------- 优惠券 ----------
        $cup = fn (string $code, string $title, string $type, float $value, float $min, string $desc, ?float $max = null, ?int $pid = null, bool $claimable = false) => Coupon::create([
            'code' => $code, 'title' => $title, 'type' => $type, 'value' => $value, 'min_order' => $min,
            'max_discount' => $max, 'product_id' => $pid, 'description' => $desc,
            'valid_until' => '2027-12-31', 'is_claimable' => $claimable, 'is_active' => true,
        ]);
        $c1 = $cup('COFFEE6', '咖啡时光券', 'fixed', 6, 50, '满 50 元减 6 元，全场饮品甜品通用');
        $c2 = $cup('SHARE12', '双杯分享券', 'fixed', 12, 80, '满 80 元减 12 元，和同事分享更划算');
        $c3 = $cup('WEEKEND20', '周末悠享券', 'fixed', 20, 100, '满 100 元减 20 元，周末慢下来喝一杯');
        $c4 = $cup('DESSERT4', '甜品抵扣券', 'fixed', 4, 20, '满 20 元减 4 元，搭配咖啡一起点更配');
        $c5 = $cup('DRINK90', '饮品9折券', 'percent', 10, 40, '满 40 元享 9 折，最高减 5 元', 5);
        $c6 = $cup('NEW88', '新客尝鲜券', 'fixed', 8, 88, '满 88 元减 8 元');
        $c7 = $cup('FIRST8', '首单立减券', 'fixed', 8, 0, '首单立减 8 元，任意饮品可用', null, null, true);
        $c8 = $cup('REDEEM_OAT', '燕麦拿铁兑换券', 'free_item', 0, 0, '凭券兑换一杯燕麦拿铁（抵扣该商品最低单价）', null, $products['燕麦拿铁']->id);
        $c9 = $cup('REDEEM_CROISSANT', '黄油可颂兑换券', 'free_item', 0, 0, '凭券兑换一只黄油可颂（抵扣该商品最低单价）', null, $products['黄油可颂']->id);

        // ---------- 演示用户 晚风 ----------
        $user = User::create([
            'nickname' => '晚风',
            'phone' => config('shiguang.demo_phone'),
            'password' => Hash::make('coffee888'),
            'avatar' => $this->img('avatar'),
            'points' => 1280,
            'balance' => 188.00,
            'growth_value' => 560,
            'member_level' => 'gold',
            'is_demo' => true,
        ]);

        // 6 张未使用券
        foreach ([$c1, $c2, $c3, $c4, $c5, $c6] as $i => $coupon) {
            UserCoupon::create([
                'user_id' => $user->id, 'coupon_id' => $coupon->id, 'status' => 'unused',
                'claimed_at' => now()->subDays(10 - $i),
            ]);
        }

        // ---------- 积分兑换 ----------
        $r1 = Reward::create(['title' => '燕麦拿铁兑换券', 'points_cost' => 800, 'coupon_id' => $c8->id, 'sort' => 1, 'is_active' => true]);
        $r2 = Reward::create(['title' => '黄油可颂兑换券', 'points_cost' => 500, 'coupon_id' => $c9->id, 'sort' => 2, 'is_active' => true]);

        // ---------- 收藏 12 款 ----------
        $favNames = ['燕麦拿铁', '冰美式', '桂花冷萃', '黄油可颂', '提拉米苏', '桂花燕麦拿铁', '蜜桃乌龙', '芝士蛋糕', '黑巧燕麦摩卡', '日晒花魁手冲', '生椰拿铁', '抹茶拿铁'];
        foreach ($favNames as $n) {
            Favorite::create(['user_id' => $user->id, 'product_id' => $products[$n]->id]);
        }

        // ---------- 收货地址 2 个 ----------
        Address::create(['user_id' => $user->id, 'label' => '公司', 'contact' => '晚风', 'phone' => '13800138000', 'detail' => '滨江互联网产业园 3 号楼 12 层', 'is_default' => true]);
        Address::create(['user_id' => $user->id, 'label' => '家', 'contact' => '晚风', 'phone' => '13800138000', 'detail' => '湖滨路 88 号 万象城 A 座 1203', 'is_default' => false]);

        // ---------- 搜索历史（最新在最前：燕麦拿铁 / 大杯冰美式 / 可颂） ----------
        SearchHistory::create(['user_id' => $user->id, 'keyword' => '可颂']);
        SearchHistory::create(['user_id' => $user->id, 'keyword' => '大杯冰美式']);
        SearchHistory::create(['user_id' => $user->id, 'keyword' => '燕麦拿铁']);

        // ---------- 购物车（与购物车/确认订单设计稿一致：¥72） ----------
        $cart = Cart::create(['user_id' => $user->id, 'note' => '少冰 · 需要餐具', 'coupon_mode' => 'auto', 'invoice_title' => null]);
        \App\Models\CartItem::create(['cart_id' => $cart->id, 'product_id' => $products['燕麦拿铁']->id, 'spec_key' => 'big-hot-half', 'spec_text' => '大杯 · 热饮 · 半糖', 'options' => ['cup' => 'big', 'temp' => 'hot', 'sugar' => 'half'], 'qty' => 1, 'unit_price' => 36]);
        \App\Models\CartItem::create(['cart_id' => $cart->id, 'product_id' => $products['黄油可颂']->id, 'spec_key' => 'fixed', 'spec_text' => '现烤 · 加热', 'options' => null, 'qty' => 1, 'unit_price' => 18]);
        \App\Models\CartItem::create(['cart_id' => $cart->id, 'product_id' => $products['冰美式']->id, 'spec_key' => 'big-ice-none', 'spec_text' => '大杯 · 冰饮 · 无糖', 'options' => ['cup' => 'big', 'temp' => 'ice', 'sugar' => 'none'], 'qty' => 1, 'unit_price' => 24]);

        // ---------- 历史订单 ----------
        $now = now();
        $o1 = Order::create([
            'order_no' => 'SG202612050001', 'user_id' => $user->id, 'store_id' => $store->id,
            'pickup_code' => 'A28', 'pickup_date' => $now->toDateString(), 'pickup_time' => '10:45', 'note' => '少冰，谢谢', 'invoice_title' => null,
            'payment_method' => 'wechat', 'subtotal' => 54, 'discount' => 0, 'packing_fee' => 0, 'total' => 54,
            'status' => 'making', 'paid_at' => $now,
        ]);
        $o1->timestamps = false;
        $o1->forceFill(['created_at' => $now->copy()->setTime(10, 32), 'updated_at' => $now])->save();
        \App\Models\OrderItem::create(['order_id' => $o1->id, 'product_id' => $products['燕麦拿铁']->id, 'name' => '燕麦拿铁', 'image' => $this->img('oat'), 'spec_text' => '大杯 · 热饮 · 半糖', 'options' => ['cup' => 'big', 'temp' => 'hot', 'sugar' => 'half'], 'unit_price' => 36, 'qty' => 1, 'subtotal' => 36]);
        \App\Models\OrderItem::create(['order_id' => $o1->id, 'product_id' => $products['黄油可颂']->id, 'name' => '黄油可颂', 'image' => $this->img('croissant'), 'spec_text' => '现烤 · 加热', 'options' => null, 'unit_price' => 18, 'qty' => 1, 'subtotal' => 18]);

        $past = \Carbon\Carbon::create(2026, 12, 8, 15, 20, 0);
        $o2 = Order::create([
            'order_no' => 'SG202612080002', 'user_id' => $user->id, 'store_id' => $store->id,
            'pickup_code' => 'B16', 'pickup_date' => '2026-12-08', 'pickup_time' => '14:15', 'note' => null, 'invoice_title' => null,
            'payment_method' => 'wechat', 'subtotal' => 46, 'discount' => 0, 'packing_fee' => 2, 'total' => 48,
            'status' => 'completed', 'paid_at' => $past, 'completed_at' => $past->copy()->addMinutes(25), 'is_reviewed' => true,
        ]);
        $o2->timestamps = false;
        $o2->forceFill(['created_at' => $past, 'updated_at' => $past])->save();
        \App\Models\OrderItem::create(['order_id' => $o2->id, 'product_id' => $products['冰美式']->id, 'name' => '冰美式', 'image' => $this->img('americano'), 'spec_text' => '大杯 · 冰饮 · 无糖', 'options' => ['cup' => 'big', 'temp' => 'ice', 'sugar' => 'none'], 'unit_price' => 24, 'qty' => 1, 'subtotal' => 24]);
        \App\Models\OrderItem::create(['order_id' => $o2->id, 'product_id' => $products['芝士蛋糕']->id, 'name' => '芝士蛋糕', 'image' => $this->img('cheesecake'), 'spec_text' => '冷藏 · 即食', 'options' => null, 'unit_price' => 22, 'qty' => 1, 'subtotal' => 22]);
    }
}
