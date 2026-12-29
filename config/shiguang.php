<?php

return [
    // 课程演示环境：不发送真实短信，固定演示验证码
    'demo_otp' => env('SHIGUANG_DEMO_OTP', '123456'),
    // 制作时长（秒）。demo 演示 3 分钟，「制作中」自动变为「可取餐」
    'prepare_seconds' => (int) env('SHIGUANG_PREPARE_SECONDS', 180),
    'pickup_slots' => ['10:30', '10:45', '11:00'],
    'default_pickup_slot' => '10:45',
    'packing_fee' => 0,
    // 会员等级：成长值 = 累计消费金额（向下取整）
    'tiers' => [
        ['key' => 'silver', 'name' => '银卡', 'threshold' => 0],
        ['key' => 'gold', 'name' => '金卡', 'threshold' => 300],
        ['key' => 'black', 'name' => '黑卡', 'threshold' => 880],
    ],
    'demo_phone' => '13800138000',
    'default_avatar' => '/assets/xd/ca507d31d7a6bef27f3b52056fc55cfc.jpg',
    // 演示模式：本地/课程环境允许固定验证码、回显验证码、第三方一键登录演示账号。
    // 生产环境（APP_ENV=production）默认关闭，需接入真实短信网关后才能启用验证码登录/重置密码。
    'demo_mode' => filter_var(env('SHIGUANG_DEMO_MODE', env('APP_ENV', 'local') !== 'production'), FILTER_VALIDATE_BOOLEAN),
    // 支付模式：simulated = 课程演示支付（微信/支付宝不接真实网关，下单即模拟支付成功）。
    // 生产环境必须改为 gateway 并接入真实支付回调后，才能放开微信/支付宝下单。
    'payment_mode' => env('SHIGUANG_PAYMENT_MODE', 'simulated'),
    // AI 咖啡顾问：可选 OpenAI 兼容大模型（如 DeepSeek）。留空则使用内置离线规则引擎。
    'ai' => [
        'api_url' => env('SHIGUANG_AI_API_URL', ''),
        'api_key' => env('SHIGUANG_AI_API_KEY', ''),
        'model' => env('SHIGUANG_AI_MODEL', 'deepseek-chat'),
        'timeout' => (int) env('SHIGUANG_AI_TIMEOUT', 15),
    ],
    'payment_methods' => [
        'wechat' => '微信支付',
        'alipay' => '支付宝',
        'balance' => '余额支付',
    ],
];
