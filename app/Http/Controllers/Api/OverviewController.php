<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 后端总入口：GET /api
 *
 * /api 是全部 REST 接口的根路径，本身不是一个数据接口。
 * 浏览器访问时返回可视化的服务状态与接口导航；JSON 客户端（Accept: application/json
 * 或 ?format=json）得到同一份目录的机器可读版本，避免直接打开后端地址看到 404。
 */
class OverviewController extends Controller
{
    public function index(Request $request)
    {
        $public = [
            ['method' => 'GET', 'path' => '/api/home', 'desc' => '首页轮播、分类、推荐商品、可领优惠券', 'browser' => true],
            ['method' => 'GET', 'path' => '/api/menu', 'desc' => '在售菜单；支持 ?cat=coffee|tea|dessert 与 ?series=拿铁', 'browser' => true],
            ['method' => 'GET', 'path' => '/api/products/1', 'desc' => '单个商品详情、规格与实时价格', 'browser' => true],
            ['method' => 'GET', 'path' => '/up', 'desc' => '应用健康检查', 'browser' => true],
        ];

        $groups = [
            '认证与会话' => [
                ['POST', '/api/auth/login', '手机号 + 密码登录，写入 Session Cookie'],
                ['POST', '/api/auth/code', '获取验证码（演示模式固定 123456）'],
                ['POST', '/api/auth/register', '注册新用户并自动登录'],
                ['POST', '/api/auth/reset-password', '验证码重置密码'],
                ['POST', '/api/auth/demo-login', '演示模式微信 / Apple 一键登录'],
                ['POST', '/api/auth/logout', '退出登录'],
                ['GET', '/api/auth/me', '当前登录用户'],
            ],
            '购物车与订单' => [
                ['GET', '/api/cart', '购物车明细、优惠、备注与可选优惠券'],
                ['POST', '/api/cart/items', '加入购物车：product_id / qty / options'],
                ['POST|PUT', '/api/cart/items/{item}', '修改数量；数量为 0 自动删除'],
                ['POST', '/api/cart/coupon', '选择优惠券：auto / manual / none'],
                ['POST', '/api/cart/note', '保存订单备注'],
                ['POST', '/api/cart/invoice', '保存发票抬头'],
                ['GET', '/api/orders', '我的订单列表：?tab=all|active|done|after'],
                ['POST', '/api/orders', '提交订单（事务计价、核销券、清购物车）'],
                ['GET', '/api/orders/{order}', '订单详情'],
                ['POST', '/api/orders/{order}/confirm', '确认取餐'],
                ['POST', '/api/orders/{order}/reorder', '再来一单'],
                ['POST', '/api/orders/{order}/after-sale', '提交售后申请'],
            ],
            '会员、搜索与 AI' => [
                ['GET', '/api/me', '个人资料、积分、余额、会员等级与统计'],
                ['GET', '/api/me/favorites', '我的收藏'],
                ['POST', '/api/products/{product}/favorite', '收藏 / 取消收藏'],
                ['GET', '/api/me/coupons', '我的券包'],
                ['POST', '/api/me/coupons/claim', '领取首单券等可领优惠券'],
                ['GET', '/api/me/rewards', '积分兑换商品'],
                ['POST', '/api/me/rewards/{reward}/redeem', '消耗积分兑换优惠券'],
                ['GET', '/api/me/addresses', '收货地址'],
                ['GET', '/api/search?q=桂花拿铁', '商品模糊搜索并记录历史'],
                ['POST', '/api/ai/recommend', 'AI 咖啡顾问：一句话推荐真实在售商品'],
            ],
        ];

        $info = [
            'name' => '拾光咖啡 API',
            'english_name' => 'SHIGUANG COFFEE REST API',
            'status' => 'ok',
            'message' => '后端服务运行中',
            'version' => '1.0',
            'framework' => 'Laravel '.app()->version(),
            'php' => PHP_VERSION,
            'database' => (string) config('database.default'),
            'timezone' => (string) config('app.timezone'),
            'server_time' => now()->toIso8601String(),
            'auth' => 'Laravel Session Cookie + CSRF Token',
            'documentation' => url('/api'),
            'json_index' => url('/api?format=json'),
            'demo_account' => [
                'phone' => (string) config('shiguang.demo_phone'),
                'password' => 'coffee888',
                'otp' => (string) config('shiguang.demo_otp'),
            ],
            'public_endpoints' => $public,
            'endpoint_groups' => $groups,
            'total_endpoints' => 4 + collect($groups)->flatten(1)->count(),
        ];

        if ($request->expectsJson() || $request->query('format') === 'json') {
            return response()->json($info);
        }

        return view('api', ['info' => $info]);
    }
}
