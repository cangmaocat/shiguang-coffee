<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\Reward;
use App\Models\User;
use App\Models\UserCoupon;
use App\Services\ShopService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * 拾光咖啡 · AI 咖啡顾问 + 交叉审查安全加固回归测试
 */
class SecurityAndAiTest extends TestCase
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

    // ---------- AI 咖啡顾问 ----------

    public function test_ai_advisor_requires_login_and_valid_message(): void
    {
        $this->postJson('/api/ai/recommend', ['message' => '想喝点提神的'])->assertUnauthorized();

        $this->actingAs($this->demo());
        $this->postJson('/api/ai/recommend', ['message' => ''])->assertStatus(422)->assertJsonValidationErrors('message');
        $this->postJson('/api/ai/recommend', ['message' => str_repeat('咖', 201)])->assertStatus(422)->assertJsonValidationErrors('message');
    }

    public function test_ai_local_rules_recommend_real_menu_products(): void
    {
        $this->actingAs($this->demo());
        $menuIds = Product::where('is_active', true)->where('is_menu', true)->pluck('id')->all();

        $res = $this->postJson('/api/ai/recommend', ['message' => '想喝点提神的'])->assertOk();
        $res->assertJsonPath('source', 'local')->assertJsonPath('ok', true);
        $names = array_column($res->json('recommendations'), 'name');
        $this->assertContains('冰美式', $names);
        foreach ($res->json('recommendations') as $rec) {
            $this->assertContains($rec['id'], $menuIds, '只能推荐在售菜单商品');
            $this->assertNotEmpty($rec['reason']);
        }
        $this->assertCount(5, $res->json('quick_questions'));

        $guihua = $this->postJson('/api/ai/recommend', ['message' => '想要桂花的'])->assertOk();
        $this->assertContains('桂花燕麦拿铁', array_column($guihua->json('recommendations'), 'name'));

        $dessert = $this->postJson('/api/ai/recommend', ['message' => '搭配什么甜点'])->assertOk();
        $dessertNames = array_column($dessert->json('recommendations'), 'name');
        $this->assertContains('黄油可颂', $dessertNames);
        $this->assertContains('提拉米苏', $dessertNames);

        $light = $this->postJson('/api/ai/recommend', ['message' => '不甜的有什么推荐'])->assertOk();
        $lightNames = array_column($light->json('recommendations'), 'name');
        $this->assertContains('冰美式', $lightNames);
        $this->assertNotContains('提拉米苏', $lightNames);
        $this->assertNotContains('黄油可颂', $lightNames);

        $budget = $this->postJson('/api/ai/recommend', ['message' => '预算 30 以内'])->assertOk();
        foreach ($budget->json('recommendations') as $rec) {
            $this->assertLessThanOrEqual(30, (float) $rec['price']);
        }
    }

    public function test_ai_remote_reply_is_whitelisted_and_falls_back_on_failure(): void
    {
        config(['shiguang.ai.api_url' => 'https://api.example.test/chat/completions', 'shiguang.ai.api_key' => 'test-key', 'shiguang.ai.model' => 'deepseek-chat']);
        $latte = Product::where('name', '燕麦拿铁')->firstOrFail();
        $inactive = Product::where('is_active', false)->first();
        $picked = [$latte->id, 999999];
        if ($inactive) {
            $picked[] = $inactive->id;
        }
        $this->actingAs($this->demo());

        Http::fakeSequence()
            ->push([
                'choices' => [['message' => ['content' => json_encode(['reply' => '今天来杯燕麦拿铁吧', 'product_ids' => $picked], JSON_UNESCAPED_UNICODE)]]],
            ], 200)
            ->push('gateway error', 500);

        $res = $this->postJson('/api/ai/recommend', ['message' => '随便推荐一款'])->assertOk();
        $res->assertJsonPath('source', 'llm')->assertJsonPath('reply', '今天来杯燕麦拿铁吧');
        $ids = array_column($res->json('recommendations'), 'id');
        $this->assertSame([$latte->id], $ids, '大模型返回的商品必须经过在售菜单白名单过滤');

        $fallback = $this->postJson('/api/ai/recommend', ['message' => '想喝点提神的'])->assertOk();
        $fallback->assertJsonPath('source', 'local');
        $this->assertContains('冰美式', array_column($fallback->json('recommendations'), 'name'));
    }

    // ---------- 账号与验证码安全 ----------

    public function test_demo_login_is_disabled_outside_demo_mode(): void
    {
        config(['shiguang.demo_mode' => false]);
        $this->postJson('/api/auth/demo-login')->assertNotFound();

        $res = $this->postJson('/api/auth/code', ['phone' => '13912345678'])->assertOk();
        $this->assertNull($res->json('debug_code'), '非演示模式不能回显验证码');
        $this->assertStringNotContainsString('固定为', (string) $res->json('message'));
        $sessionCode = session('sg_otp_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $sessionCode);
    }

    public function test_otp_is_bound_to_phone_and_locks_after_five_wrong_attempts(): void
    {
        $this->postJson('/api/auth/code', ['phone' => '13912345678'])->assertOk();

        $payload = [
            'nickname' => '测试用户', 'phone' => '13912345679', 'code' => '123456',
            'password' => 'coffee888', 'password_confirmation' => 'coffee888', 'agree' => true,
        ];
        // 用 A 手机号拿的验证码不能给 B 手机号注册
        $this->postJson('/api/auth/register', $payload)->assertStatus(422)->assertJsonValidationErrors('code');
        $this->assertArrayNotHasKey('13912345679', User::pluck('phone', 'phone')->all());

        $code = (string) session('sg_otp_code');
        $bad = ['nickname' => '测试用户', 'phone' => '13912345678', 'code' => $code === '000000' ? '111111' : '000000',
            'password' => 'coffee888', 'password_confirmation' => 'coffee888', 'agree' => true];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/register', $bad)->assertStatus(422)->assertJsonValidationErrors('code');
        }
        // 第 6 次即使验证码正确也被锁定
        $good = array_merge($bad, ['code' => $code]);
        $res = $this->postJson('/api/auth/register', $good)->assertStatus(422)->assertJsonValidationErrors('code');
        $this->assertStringContainsString('次数过多', implode(' ', $res->json('errors.code')));
    }

    // ---------- 优惠券生命周期 ----------

    public function test_percent_coupon_label_is_correct(): void
    {
        $service = app(ShopService::class);
        $percent = Coupon::where('type', 'percent')->firstOrFail();
        $this->assertStringContainsString('9 折券', $service->couponTypeLabel($percent));
    }

    public function test_expired_or_disabled_coupons_cannot_be_claimed_or_redeemed(): void
    {
        $this->actingAs($this->demo());
        $service = app(ShopService::class);

        // 过期可领券：不可领取
        Coupon::where('is_claimable', true)->update(['is_active' => false]);
        $expired = Coupon::create([
            'code' => 'EXPIRED', 'title' => '过期券', 'type' => 'fixed', 'value' => 5, 'min_order' => 0,
            'description' => '已过期', 'valid_until' => now()->subDay()->toDateString(), 'is_claimable' => true, 'is_active' => true,
        ]);
        $this->assertNull($service->claimableCoupon());
        $this->postJson('/api/me/coupons/claim')->assertStatus(422);
        $this->postJson('/api/me/coupons/claim', ['coupon_id' => $expired->id])->assertStatus(422);
        $this->assertSame(0, UserCoupon::where('coupon_id', $expired->id)->count());

        // 停用兑换券：不可兑换、不扣积分
        $reward = Reward::with('coupon')->where('is_active', true)->firstOrFail();
        $reward->coupon->update(['is_active' => false]);
        $pointsBefore = $this->demo()->points;
        $this->postJson('/api/me/rewards/' . $reward->id . '/redeem')->assertStatus(422);
        $this->assertSame($pointsBefore, $this->demo()->fresh()->points);
    }

    public function test_manual_coupon_selection_rejects_expired_coupon(): void
    {
        $user = $this->demo();
        $this->actingAs($user);
        $uc = UserCoupon::with('coupon')->where('user_id', $user->id)->where('status', 'unused')->firstOrFail();
        $uc->coupon->update(['valid_until' => now()->subDay()->toDateString()]);

        $this->postJson('/api/cart/coupon', ['mode' => 'manual', 'user_coupon_id' => $uc->id])
            ->assertStatus(422)->assertJsonValidationErrors('error');
        $this->assertSame('auto', $user->cart()->first()->coupon_mode);
    }
}
