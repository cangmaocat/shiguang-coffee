<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reward;
use App\Models\User;
use App\Models\UserCoupon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * 拾光咖啡 · 后端核心流程测试
 *
 * 每个用例都在内存 SQLite 中重新执行迁移并插入演示种子数据；
 * 固定时间到 2026-12-28 10:45:00，确保「今天 10:32 下单、正在制作」的种子订单与取餐码 A28/A29 可复现。
 */
class ShopFlowTest extends TestCase
{
    use RefreshDatabase;

    private const NOW = '2026-12-28 10:45:00';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse(self::NOW));
        $this->seed();
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function demo(): User
    {
        return User::where('phone', '13800138000')->firstOrFail();
    }

    private function loginDemo(): User
    {
        $user = $this->demo();
        $this->actingAs($user);

        return $user;
    }

    // ---------- 认证与访问控制 ----------

    public function test_guests_are_redirected_from_protected_pages(): void
    {
        $this->get('/home')->assertRedirect('/login');
        $this->get('/cart')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
        $this->getJson('/api/cart')->assertUnauthorized();
        $this->getJson('/api/orders')->assertUnauthorized();
    }

    public function test_login_page_and_wrong_password(): void
    {
        $this->get('/login')->assertOk()->assertSee('欢迎回来');

        $this->postJson('/api/auth/login', ['phone' => '13800138000', 'password' => 'wrong-pass'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->assertGuest();
    }

    public function test_demo_user_can_login_and_logout(): void
    {
        $this->postJson('/api/auth/login', ['phone' => '13800138000', 'password' => 'coffee888'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('redirect', '/home')
            ->assertJsonPath('user.nickname', '晚风')
            ->assertJsonPath('user.points', 1280)
            ->assertJsonPath('user.coupon_count', 6);

        $this->assertAuthenticatedAs($this->demo());
        $this->get('/home')->assertOk();
        // 已登录用户访问登录/注册页会被送回首页
        $this->get('/login')->assertRedirect('/home');
        $this->get('/register')->assertRedirect('/home');

        $this->postJson('/api/auth/logout')->assertOk()->assertJsonPath('redirect', '/login');
        $this->assertGuest();
        $this->get('/home')->assertRedirect('/login');
    }

    public function test_register_requires_otp_and_agreement_then_creates_user(): void
    {
        $phone = '13900000001';
        $payload = ['nickname' => '测试小光', 'phone' => $phone, 'password' => 'coffee1234', 'code' => ''];

        // 1. 不填验证码
        $this->postJson('/api/auth/register', $payload + ['agree' => true])
            ->assertStatus(422)->assertJsonValidationErrors(['code']);

        // 2. 获取验证码（演示环境固定 123456）
        $this->postJson('/api/auth/code', ['phone' => $phone])
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('debug_code', '123456');

        // 3. 验证码错误
        $this->postJson('/api/auth/register', array_merge($payload, ['code' => '000000', 'agree' => true]))
            ->assertStatus(422)->assertJsonValidationErrors(['code']);

        // 4. 未勾选协议
        $this->postJson('/api/auth/register', array_merge($payload, ['code' => '123456', 'agree' => false]))
            ->assertStatus(422)->assertJsonValidationErrors(['agree']);

        // 5. 正常注册：赠送 100 新人积分，默认银卡，自动登录
        $this->postJson('/api/auth/register', array_merge($payload, ['code' => '123456', 'agree' => true]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('redirect', '/home')
            ->assertJsonPath('user.nickname', '测试小光')
            ->assertJsonPath('user.points', 100)
            ->assertJsonPath('user.member_level', 'silver');

        $user = User::where('phone', $phone)->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(password_verify('coffee1234', $user->password));

        // 6. 退出后同手机号重复注册被拒
        $this->postJson('/api/auth/logout');
        $this->postJson('/api/auth/code', ['phone' => $phone])->assertOk();
        $this->postJson('/api/auth/register', array_merge($payload, ['code' => '123456', 'agree' => true]))
            ->assertStatus(422)->assertJsonValidationErrors(['phone']);
    }

    public function test_register_rejects_weak_password_and_invalid_phone(): void
    {
        $this->postJson('/api/auth/code', ['phone' => '12345'])->assertStatus(422);
        $this->postJson('/api/auth/code', ['phone' => '13900000002'])->assertOk();

        $this->postJson('/api/auth/register', [
            'nickname' => '小光', 'phone' => '13900000002', 'code' => '123456', 'password' => 'short', 'agree' => true,
        ])->assertStatus(422)->assertJsonValidationErrors(['password']);
    }

    public function test_forgot_password_resets_password(): void
    {
        $this->postJson('/api/auth/code', ['phone' => '13800138000'])->assertOk();
        $this->postJson('/api/auth/reset-password', [
            'phone' => '13800138000', 'code' => '000000', 'password' => 'newpass888',
        ])->assertStatus(422);

        $this->postJson('/api/auth/reset-password', [
            'phone' => '13800138000', 'code' => '123456', 'password' => 'newpass888',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->postJson('/api/auth/login', ['phone' => '13800138000', 'password' => 'coffee888'])
            ->assertStatus(422);
        $this->postJson('/api/auth/login', ['phone' => '13800138000', 'password' => 'newpass888'])
            ->assertOk()->assertJsonPath('redirect', '/home');
    }

    public function test_third_party_demo_login_uses_demo_account(): void
    {
        $this->postJson('/api/auth/demo-login')->assertOk()->assertJsonPath('user.phone', '13800138000');
        $this->assertAuthenticatedAs($this->demo());
    }

    // ---------- 页面与目录 ----------

    public function test_all_pages_render_for_authenticated_user(): void
    {
        $this->loginDemo();
        $order = Order::where('pickup_code', 'A28')->firstOrFail();

        $pages = [
            '/home', '/home-a', '/home-b', '/home-c', '/menu', '/product/1', '/product/4', '/product-large',
            '/cart', '/checkout', '/payment-success/' . $order->id, '/profile', '/orders', '/orders?tab=active',
            '/member', '/search', '/launch-icon',
        ];
        foreach ($pages as $url) {
            $this->get($url)->assertOk();
        }

        // overlay 快捷地址与公开页
        $this->get('/spec-modal')->assertRedirect('/product/1?overlay=spec');
        $this->get('/favorite-toast')->assertRedirect('/product/1?overlay=fav');
        $this->get('/product/1?overlay=spec')->assertOk();
        $this->get('/product/1?overlay=fav')->assertOk();

        $this->postJson('/api/auth/logout');
        $this->get('/')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_catalog_endpoints_return_seeded_menu(): void
    {
        $this->loginDemo();

        $home = $this->getJson('/api/home')->assertOk()
            ->assertJsonCount(3, 'banners')
            ->assertJsonPath('cart_count', 3)
            ->assertJsonPath('claimable_coupon.title', '首单立减券');
        $this->assertCount(2, $home->json('featured'));

        $menu = $this->getJson('/api/menu')->assertOk()->assertJsonCount(8, 'products');
        $names = collect($menu->json('products'))->pluck('name')->all();
        $this->assertContains('燕麦拿铁', $names);
        $this->assertContains('提拉米苏', $names);
        $this->assertNotContains('芝士蛋糕', $names); // 加购推荐，不在主菜单

        $dessert = $this->getJson('/api/menu?cat=dessert')->assertOk();
        $this->assertEqualsCanonicalizing(
            ['黄油可颂', '提拉米苏'],
            collect($dessert->json('products'))->pluck('name')->all()
        );

        $latte = $this->getJson('/api/menu?series=拿铁')->assertOk();
        $this->assertContains('燕麦拿铁', collect($latte->json('products'))->pluck('name')->all());

        $oat = Product::where('name', '燕麦拿铁')->firstOrFail();
        $this->getJson('/api/products/' . $oat->id)->assertOk()
            ->assertJsonPath('product.name', '燕麦拿铁')
            ->assertJsonPath('product.price', 32)
            ->assertJsonPath('product.defaults.cup', 'mid')
            ->assertJsonPath('product.is_favorite', true);

        $this->getJson('/api/products/999999')->assertNotFound();
    }

    public function test_public_catalog_endpoints_work_for_guests_without_side_effects(): void
    {
        // 回归：/api/home 曾在访客访问时把 null 传给 homePayload(User)，导致 500；
        // /api/menu 的购物车数量也应在未登录时安全返回 0，而不是报错或创建购物车。
        $cartCountBefore = Cart::count();

        $home = $this->getJson('/api/home')->assertOk()
            ->assertJsonCount(3, 'banners')
            ->assertJsonCount(2, 'featured')
            ->assertJsonPath('cart_count', 0)
            ->assertJsonPath('featured.0.is_favorite', false);
        $this->assertStringStartsWith('{', $home->getContent(), 'JSON 响应不得带 BOM 或其他前置输出');
        $this->assertStringContainsString('application/json', (string) $home->headers->get('content-type'));

        $menu = $this->getJson('/api/menu')->assertOk()->assertJsonCount(8, 'products')->assertJsonPath('cart_count', 0);
        $this->assertSame($cartCountBefore, Cart::count(), '访客浏览目录不应创建购物车');
        $this->assertFalse((bool) collect($menu->json('products'))->firstWhere('name', '燕麦拿铁')['is_favorite']);

        $product = $this->getJson('/api/products/1')->assertOk()
            ->assertJsonPath('product.name', '燕麦拿铁')
            ->assertJsonPath('product.is_favorite', false);
        $this->assertStringStartsWith('{', $product->getContent());

        // 后端总入口不再是 404：浏览器得到可视化导航页，JSON 客户端得到服务与接口目录。
        $this->get('/api')->assertOk()->assertSee('拾光咖啡 API')->assertSee('/api/ai/recommend');
        $this->get('/api/')->assertOk()->assertSee('演示账号');
        $index = $this->getJson('/api')->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('framework', 'Laravel '.app()->version())
            ->assertJsonPath('demo_account.phone', '13800138000')
            ->assertJsonCount(3, 'endpoint_groups');
        $this->assertStringStartsWith('{', $index->getContent(), 'API 总入口 JSON 也不得带 BOM');
        $this->assertGreaterThanOrEqual(30, $index->json('total_endpoints'));

        // 登录后同一目录接口应返回真实的收藏状态
        $this->loginDemo();
        $authedMenu = $this->getJson('/api/menu')->assertOk()->assertJsonPath('cart_count', 3);
        $this->assertTrue((bool) collect($authedMenu->json('products'))->firstWhere('name', '燕麦拿铁')['is_favorite']);
    }

    // ---------- 搜索 ----------

    public function test_search_matches_fuzzy_queries_and_records_history(): void
    {
        $this->loginDemo();

        // 初始历史：燕麦拿铁 / 大杯冰美式 / 可颂
        $meta = $this->getJson('/api/search?q=')->assertOk();
        $this->assertSame('', $meta->json('q'));
        $this->assertCount(3, $meta->json('history'));

        // 「燕麦」命中 燕麦拿铁 / 桂花燕麦拿铁 / 黑巧燕麦摩卡
        $res = $this->getJson('/api/search?q=' . rawurlencode('燕麦') . '&save=0')->assertOk();
        $names = collect($res->json('results'))->pluck('name')->all();
        $this->assertSame('燕麦拿铁', $names[0]);
        $this->assertContains('桂花燕麦拿铁', $names);
        $this->assertContains('黑巧燕麦摩卡', $names);
        // save=0 不写入历史
        $this->assertNotContains('燕麦', collect($res->json('history'))->pluck('keyword')->all());

        // 模糊匹配：「桂花拿铁」→ 桂花燕麦拿铁（中文二元组覆盖率 >= 50%）
        $fuzzy = $this->getJson('/api/search?q=' . rawurlencode('桂花拿铁'))->assertOk();
        $this->assertSame('桂花燕麦拿铁', collect($fuzzy->json('results'))->pluck('name')->first());
        $this->assertContains('桂花拿铁', collect($fuzzy->json('history'))->pluck('keyword')->all());

        // 「大杯冰美式」去掉规格词后命中 冰美式
        $spec = $this->getJson('/api/search?q=' . rawurlencode('大杯冰美式') . '&save=0')->assertOk();
        $this->assertContains('冰美式', collect($spec->json('results'))->pluck('name')->all());

        // 无结果
        $this->getJson('/api/search?q=' . rawurlencode('不存在的饮料') . '&save=0')
            ->assertOk()->assertJsonCount(0, 'results');

        // 删除单条历史
        $hist = $this->getJson('/api/search?q=')->json('history');
        $target = collect($hist)->firstWhere('keyword', '桂花拿铁');
        $this->assertNotNull($target);
        $this->deleteJson('/api/me/search-history/' . $target['id'])->assertOk();
        $this->assertNotContains('桂花拿铁', collect($this->getJson('/api/search?q=')->json('history'))->pluck('keyword')->all());

        // 清空历史
        $this->deleteJson('/api/me/search-history')->assertOk()->assertJsonPath('history', []);
    }

    // ---------- 收藏 ----------

    public function test_favorite_toggle_updates_count(): void
    {
        $this->loginDemo();
        $this->getJson('/api/me')->assertOk()->assertJsonPath('me.favorites_count', 12);

        $product = Product::where('name', '茉莉初雪')->firstOrFail();
        $this->assertDatabaseMissing('favorites', ['user_id' => $this->demo()->id, 'product_id' => $product->id]);

        $this->postJson('/api/products/' . $product->id . '/favorite')->assertOk()
            ->assertJsonPath('favorite', true)
            ->assertJsonPath('message', '已加入收藏')
            ->assertJsonPath('favorites_count', 13);

        $this->getJson('/api/me')->assertJsonPath('me.favorites_count', 13);
        $favs = $this->getJson('/api/me/favorites')->assertOk();
        $this->assertContains('茉莉初雪', collect($favs->json('products'))->pluck('name')->all());

        $this->postJson('/api/products/' . $product->id . '/favorite')->assertOk()
            ->assertJsonPath('favorite', false)
            ->assertJsonPath('message', '已取消收藏')
            ->assertJsonPath('favorites_count', 12);
    }

    // ---------- 购物车、优惠券 ----------

    public function test_seeded_cart_and_auto_coupon_amounts(): void
    {
        $this->loginDemo();
        $cart = $this->getJson('/api/cart')->assertOk();

        $cart->assertJsonPath('item_count', 3)
            ->assertJsonPath('subtotal', 78)
            ->assertJsonPath('discount', 6)
            ->assertJsonPath('packing_fee', 0)
            ->assertJsonPath('total', 72)
            ->assertJsonPath('note', '少冰 · 需要餐具')
            ->assertJsonPath('coupon_mode', 'auto')
            ->assertJsonPath('selected_coupon.title', '咖啡时光券');

        $this->assertEqualsCanonicalizing(
            ['燕麦拿铁', '黄油可颂', '冰美式'],
            collect($cart->json('items'))->pluck('name')->all()
        );
        $this->assertCount(2, $cart->json('addons'));
        $this->assertCount(6, $cart->json('wallet'));
    }

    public function test_cart_add_merges_same_spec_and_updates_or_deletes_item(): void
    {
        $this->loginDemo();
        $oat = Product::where('name', '燕麦拿铁')->firstOrFail();
        $croissant = Product::where('name', '黄油可颂')->firstOrFail();

        // 同规格加购 → 合并数量
        $res = $this->postJson('/api/cart/items', [
            'product_id' => $oat->id, 'qty' => 1,
            'options' => ['cup' => 'big', 'temp' => 'hot', 'sugar' => 'half'],
        ])->assertOk()->assertJsonPath('ok', true);
        $oatItem = collect($res->json('cart.items'))->firstWhere('product_id', $oat->id);
        $this->assertSame(2, $oatItem['qty']);
        $this->assertSame(36.0, (float) $oatItem['unit_price']);

        // 不同规格 → 新增一行（中杯为 32）
        $res = $this->postJson('/api/cart/items', [
            'product_id' => $oat->id, 'qty' => 1,
            'options' => ['cup' => 'mid', 'temp' => 'ice', 'sugar' => 'none'],
        ])->assertOk();
        $this->assertCount(4, $res->json('cart.items'));
        $midItem = collect($res->json('cart.items'))->firstWhere('spec_text', '中杯 · 冰饮 · 无糖');
        $this->assertNotNull($midItem);
        $this->assertSame(32.0, (float) $midItem['unit_price']);

        // 修改数量为 0 → 删除该行
        $this->postJson('/api/cart/items/' . $midItem['id'], ['qty' => 0])->assertOk();
        $this->assertCount(3, $this->getJson('/api/cart')->json('items'));

        // 删除黄油可颂
        $croissantItem = collect($this->getJson('/api/cart')->json('items'))->firstWhere('product_id', $croissant->id);
        $this->deleteJson('/api/cart/items/' . $croissantItem['id'])->assertOk();
        $this->assertCount(2, $this->getJson('/api/cart')->json('items'));

        // 甜点固定规格直接加购（不传 options）
        $this->postJson('/api/cart/items', ['product_id' => $croissant->id, 'qty' => 1])->assertOk();
        $after = $this->getJson('/api/cart');
        $this->assertContains('黄油可颂', collect($after->json('items'))->pluck('name')->all());

        // 非法规格被拒绝
        $this->postJson('/api/cart/items', [
            'product_id' => $oat->id, 'qty' => 1, 'options' => ['cup' => 'huge'],
        ])->assertStatus(422);
    }

    public function test_cart_coupon_modes_and_invalid_coupon(): void
    {
        $this->loginDemo();

        // 不使用优惠券
        $this->postJson('/api/cart/coupon', ['mode' => 'none'])->assertOk()
            ->assertJsonPath('cart.coupon_mode', 'none')
            ->assertJsonPath('cart.discount', 0)
            ->assertJsonPath('cart.total', 78);

        // 自动选择最优：咖啡时光券 满 50 减 6
        $this->postJson('/api/cart/coupon', ['mode' => 'auto'])->assertOk()
            ->assertJsonPath('cart.discount', 6)
            ->assertJsonPath('cart.total', 72);

        // 手动选择「双杯分享券 满 80 减 12」：本单 78 不可用，因此不产生优惠
        $wallet = $this->getJson('/api/cart')->json('wallet');
        $cafe = collect($wallet)->firstWhere('title', '咖啡时光券');
        $share = collect($wallet)->firstWhere('title', '双杯分享券');
        $this->assertNotNull($cafe);
        $this->assertNotNull($share);
        $this->assertTrue($cafe['eligible']);
        $this->assertFalse($share['eligible']);

        $this->postJson('/api/cart/coupon', ['mode' => 'manual', 'user_coupon_id' => $cafe['user_coupon_id']])
            ->assertOk()
            ->assertJsonPath('cart.coupon_mode', 'manual')
            ->assertJsonPath('cart.discount', 6)
            ->assertJsonPath('cart.total', 72);

        $this->postJson('/api/cart/coupon', ['mode' => 'manual', 'user_coupon_id' => 999999])
            ->assertStatus(422);
        $this->postJson('/api/cart/coupon', ['mode' => 'bogus'])->assertStatus(422);
    }

    public function test_cart_note_and_invoice_are_saved_and_trimmed(): void
    {
        $this->loginDemo();

        $this->postJson('/api/cart/note', ['note' => '  少冰，谢谢  '])->assertOk()
            ->assertJsonPath('cart.note', '少冰，谢谢');
        $this->postJson('/api/cart/invoice', ['invoice_title' => ' 杭州拾光科技有限公司 '])->assertOk()
            ->assertJsonPath('cart.invoice_title', '杭州拾光科技有限公司');

        // 清空
        $this->postJson('/api/cart/note', ['note' => ''])->assertOk()->assertJsonPath('cart.note', '');
        $this->postJson('/api/cart/invoice', ['invoice_title' => ''])->assertOk()->assertJsonPath('cart.invoice_title', null);

        $this->postJson('/api/cart/note', ['note' => str_repeat('长', 61)])->assertStatus(422);
    }

    // ---------- 下单、支付、订单状态机 ----------

    public function test_wechat_order_creation_persists_order_and_clears_cart(): void
    {
        $user = $this->loginDemo();

        $res = $this->postJson('/api/orders', ['pickup_time' => '11:00', 'payment_method' => 'wechat'])->assertOk();
        $res->assertJsonPath('ok', true)
            ->assertJsonPath('order.status', 'making')
            ->assertJsonPath('order.pickup_code', 'A29')
            ->assertJsonPath('order.pickup_time', '11:00')
            ->assertJsonPath('order.subtotal', 78)
            ->assertJsonPath('order.discount', 6)
            ->assertJsonPath('order.total', 72)
            ->assertJsonPath('me.points', 1352)
            ->assertJsonPath('me.growth_value', 632);

        $orderId = $res->json('order.id');
        $this->assertStringStartsWith('/payment-success/', $res->json('redirect'));

        // 订单与明细落库
        $this->assertDatabaseHas('orders', [
            'id' => $orderId, 'user_id' => $user->id, 'pickup_code' => 'A29', 'total' => 72, 'status' => 'making',
        ]);
        $order = Order::with('items')->findOrFail($orderId);
        $this->assertCount(3, $order->items);
        $this->assertNotNull($order->paid_at);
        $this->assertNull($order->completed_at);
    }

    public function test_order_consumes_coupon_clears_cart_and_counts_points(): void
    {
        $user = $this->loginDemo();
        $coupon = Coupon::where('title', '咖啡时光券')->firstOrFail();
        $uc = UserCoupon::where('user_id', $user->id)->where('coupon_id', $coupon->id)->firstOrFail();

        $res = $this->postJson('/api/orders', ['pickup_time' => '10:45', 'payment_method' => 'wechat'])->assertOk();
        $orderId = $res->json('order.id');

        $this->assertDatabaseHas('user_coupons', [
            'id' => $uc->id, 'status' => 'used', 'order_id' => $orderId,
        ]);
        $this->assertNotNull($uc->fresh()->used_at);

        // 购物车被清空并重置
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(0, (int) \App\Models\CartItem::count());
        $cart = $this->getJson('/api/cart')->assertOk()
            ->assertJsonPath('item_count', 0)
            ->assertJsonPath('total', 0)
            ->assertJsonPath('note', '')
            ->assertJsonPath('coupon_mode', 'auto');
        $this->assertSame([], $cart->json('items'));

        // 微信支付不扣余额；积分与成长值按实付金额累加，仍为金卡
        $fresh = $user->fresh();
        $this->assertEquals(188.0, (float) $fresh->balance);
        $this->assertSame(1352, (int) $fresh->points);
        $this->assertSame(632, (int) $fresh->growth_value);
        $this->assertSame('gold', $fresh->member_level);

        // 新订单排第一且处于进行中
        $orders = $this->getJson('/api/orders')->assertOk();
        $this->assertSame($orderId, $orders->json('orders.0.id'));
        $this->assertSame('making', $orders->json('orders.0.status'));
        $active = $this->getJson('/api/orders?tab=active')->assertOk();
        $this->assertContains($orderId, collect($active->json('orders'))->pluck('id')->all());

        // 未到制作时间时不能确认取餐
        $this->postJson('/api/orders/' . $orderId . '/confirm')->assertStatus(422);
    }

    public function test_empty_cart_and_invalid_pickup_slot_cannot_create_order(): void
    {
        $this->loginDemo();

        $this->postJson('/api/orders', ['pickup_time' => '09:00', 'payment_method' => 'wechat'])
            ->assertStatus(422)->assertJsonValidationErrors(['pickup_time']);
        $this->postJson('/api/orders', ['pickup_time' => '10:45', 'payment_method' => 'cash'])
            ->assertStatus(422)->assertJsonValidationErrors(['payment_method']);

        // 清空购物车后下单
        foreach ($this->getJson('/api/cart')->json('items') as $item) {
            $this->deleteJson('/api/cart/items/' . $item['id'])->assertOk();
        }
        $this->postJson('/api/orders', ['pickup_time' => '10:45', 'payment_method' => 'wechat'])->assertStatus(422);
        $this->assertDatabaseCount('orders', 2);
    }

    public function test_balance_payment_deducts_balance(): void
    {
        $user = $this->loginDemo();
        $before = (float) $user->balance; // 188.00

        $res = $this->postJson('/api/orders', ['pickup_time' => '11:00', 'payment_method' => 'balance'])->assertOk();
        $res->assertJsonPath('order.payment_method', 'balance')->assertJsonPath('order.total', 72);

        $this->assertEquals(round($before - 72, 2), (float) $user->fresh()->balance);
    }

    public function test_balance_payment_fails_when_insufficient(): void
    {
        $user = $this->loginDemo();
        $user->forceFill(['balance' => 10])->save();

        $this->postJson('/api/orders', ['pickup_time' => '11:00', 'payment_method' => 'balance'])
            ->assertStatus(422);

        // 下单失败不产生订单、不清空购物车、不扣券
        $this->assertDatabaseCount('orders', 2);
        $this->assertSame(3, $this->getJson('/api/cart')->json('item_count'));
        $this->assertEquals(10.0, (float) $user->fresh()->balance);
        $this->assertDatabaseMissing('user_coupons', ['status' => 'used']);
    }

    public function test_order_lifecycle_ready_confirm_pickup_and_after_sale(): void
    {
        $this->loginDemo();
        $orderId = $this->postJson('/api/orders', ['pickup_time' => '11:00', 'payment_method' => 'wechat'])
            ->assertOk()->json('order.id');

        // 制作需要 3 分钟：+2 分钟仍为制作中
        $this->travel(120)->seconds();
        $this->postJson('/api/orders/' . $orderId . '/confirm')->assertStatus(422);

        // +4 分钟自动推进到待取餐
        $this->travel(240)->seconds();
        $show = $this->getJson('/api/orders/' . $orderId)->assertOk();
        $show->assertJsonPath('order.status', 'ready');
        $this->assertSame('待取餐', $show->json('order.status_label'));

        // 确认取餐
        $confirm = $this->postJson('/api/orders/' . $orderId . '/confirm')->assertOk();
        $confirm->assertJsonPath('order.status', 'completed');
        $this->assertNotNull(Order::findOrFail($orderId)->completed_at);

        // 重复确认被拒
        $this->postJson('/api/orders/' . $orderId . '/confirm')->assertStatus(422);

        // 售后申请 + 重复申请被拒 + 可按售后筛选
        $this->postJson('/api/orders/' . $orderId . '/after-sale')->assertOk()
            ->assertJsonPath('order.after_sale_status', 'requested');
        $this->postJson('/api/orders/' . $orderId . '/after-sale')->assertStatus(422);

        $after = $this->getJson('/api/orders?tab=after')->assertOk();
        $this->assertContains($orderId, collect($after->json('orders'))->pluck('id')->all());

        // 各 tab 状态筛选
        $this->assertContains($orderId, collect($this->getJson('/api/orders?tab=done')->json('orders'))->pluck('id')->all());
        $this->assertNotContains($orderId, collect($this->getJson('/api/orders?tab=active')->json('orders'))->pluck('id')->all());
    }

    public function test_reorder_adds_previous_items_back_to_cart(): void
    {
        $this->loginDemo();

        // 已完成的历史订单：冰美式 + 芝士蛋糕（含打包费），再来一单
        $old = Order::where('pickup_code', 'B16')->firstOrFail();
        $this->deleteJson('/api/cart/items/' . $this->getJson('/api/cart')->json('items.0.id')); // 清掉一件便于观察

        $countBefore = $this->getJson('/api/cart')->json('item_count');
        $res = $this->postJson('/api/orders/' . $old->id . '/reorder')->assertOk();
        $res->assertJsonPath('ok', true)->assertJsonPath('redirect', '/cart');

        $names = collect($res->json('cart.items'))->pluck('name')->all();
        $this->assertContains('冰美式', $names);
        $this->assertContains('芝士蛋糕', $names);
        $this->assertGreaterThan($countBefore, $res->json('cart.item_count'));
    }

    public function test_user_cannot_view_or_modify_another_users_order(): void
    {
        $demo = $this->demo();
        $order = Order::where('pickup_code', 'A28')->firstOrFail();

        $other = User::create([
            'nickname' => '路人甲', 'phone' => '13900000009', 'password' => bcrypt('whatever123'),
            'points' => 0, 'balance' => 0, 'growth_value' => 0, 'member_level' => 'silver', 'is_demo' => false,
        ]);
        $this->actingAs($other);

        $this->getJson('/api/orders/' . $order->id)->assertStatus(422);
        $this->postJson('/api/orders/' . $order->id . '/confirm')->assertStatus(422);
        $this->postJson('/api/orders/' . $order->id . '/after-sale')->assertStatus(422);

        // 越权不会改变原订单
        $this->assertSame('making', $order->fresh()->status);
        $this->assertNull($order->fresh()->after_sale_status);

        // 页面访问别人的支付成功页会被送回订单列表
        $this->get('/payment-success/' . $order->id)->assertRedirect('/orders');
        $this->assertSame($demo->id, $order->fresh()->user_id);
    }

    // ---------- 会员与积分 ----------

    public function test_member_payload_tier_and_redeem(): void
    {
        $user = $this->loginDemo();

        $me = $this->getJson('/api/me')->assertOk();
        $me->assertJsonPath('me.points', 1280)
            ->assertJsonPath('me.growth_value', 560)
            ->assertJsonPath('me.member_level', 'gold')
            ->assertJsonPath('me.tier.name', '金卡')
            ->assertJsonPath('me.tier.next_name', '黑卡')
            ->assertJsonPath('me.tier.remaining', 320)
            ->assertJsonPath('me.tier.progress_width', 188)
            ->assertJsonPath('me.coupon_count', 6)
            ->assertJsonPath('me.favorites_count', 12)
            ->assertJsonPath('me.address_count', 2);

        $rewards = $this->getJson('/api/me/rewards')->assertOk();
        $this->assertCount(2, $rewards->json('rewards'));
        $brown = Reward::where('points_cost', 500)->firstOrFail();

        $before = UserCoupon::where('user_id', $user->id)->count();
        $redeem = $this->postJson('/api/me/rewards/' . $brown->id . '/redeem')->assertOk();
        $redeem->assertJsonPath('ok', true)->assertJsonPath('me.points', 780)
            ->assertJsonPath('me.coupon_count', 7);
        $this->assertSame($before + 1, UserCoupon::where('user_id', $user->id)->count());
        $this->assertSame('unused', UserCoupon::where('user_id', $user->id)->latest('id')->first()->status);

        // 积分不足
        $user->forceFill(['points' => 100])->save();
        $expensive = Reward::where('points_cost', 800)->firstOrFail();
        $this->postJson('/api/me/rewards/' . $expensive->id . '/redeem')->assertStatus(422);
        $this->assertSame(100, (int) $user->fresh()->points);
    }

    public function test_claim_coupon_adds_wallet_coupon_and_prevents_duplicate_claim(): void
    {
        $this->loginDemo();
        $this->getJson('/api/me')->assertJsonPath('me.coupon_count', 6);

        $claim = $this->postJson('/api/me/coupons/claim')->assertOk();
        $claim->assertJsonPath('ok', true)->assertJsonPath('title', '首单立减券')
            ->assertJsonPath('me.coupon_count', 7);
        $this->assertSame(7, UserCoupon::where('user_id', $this->demo()->id)->count());

        // 重复领取被拒
        $this->postJson('/api/me/coupons/claim')->assertStatus(422);

        // 领取后自动选券最优：78 - 8 = 70（比满 50 减 6 更优）
        $this->getJson('/api/cart')->assertOk()
            ->assertJsonPath('discount', 8)
            ->assertJsonPath('total', 70)
            ->assertJsonPath('selected_coupon.title', '首单立减券');
    }

    public function test_addresses_and_profile_meta(): void
    {
        $this->loginDemo();
        $res = $this->getJson('/api/me/addresses')->assertOk()->assertJsonCount(2, 'addresses');
        $labels = collect($res->json('addresses'))->pluck('label')->all();
        $this->assertEqualsCanonicalizing(['公司', '家'], $labels);
        $default = collect($res->json('addresses'))->firstWhere('is_default', true);
        $this->assertSame('公司', $default['label']);
    }

    public function test_order_list_places_active_orders_before_history(): void
    {
        $this->loginDemo();
        $orders = $this->getJson('/api/orders')->assertOk()->json('orders');
        // 种子数据：A28 制作中（今天 10:32）应排在 B16 已完成（历史日期）之前
        $this->assertSame(['A28', 'B16'], array_column($orders, 'pickup_code'));
        $this->assertSame(['making', 'completed'], array_column($orders, 'status'));
    }
}
