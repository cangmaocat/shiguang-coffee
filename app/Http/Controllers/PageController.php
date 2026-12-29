<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use App\Models\UserCoupon;
use App\Services\ShopService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * 页面控制器：把 XD 导出的 1:1 静态片段（resources/xd/*.html）与后端真实数据一起渲染，
 * 再由 public/assets/js/pages/<page>.js 接管交互。
 */
class PageController extends Controller
{
    public function __construct(private ShopService $shop) {}

    private function base(): array
    {
        $user = Auth::user();
        return ['auth' => (bool) $user, 'me' => $user ? $this->shop->userPayload($user) : null];
    }

    private function render(string $page, string $fragment, array $data = [], array $templates = [])
    {
        $xd = trim((string) file_get_contents(resource_path("xd/{$fragment}.html")));
        // 每个页面默认都带「规格弹层」「收藏提示」两个 XD 叠层模板，便于首页/菜单/搜索直接加购
        $templates = $templates + [
            'spec' => $this->inner('spec-modal'),
            'fav' => $this->inner('favorite-toast'),
        ];
        $bootstrap = array_merge(['page' => $page], $this->base(), $data);
        return response()->view('app', [
            'xd' => $xd, 'bootstrap' => $bootstrap, 'page' => $page, 'templates' => $templates,
        ]);
    }

    private function inner(string $fragment): string
    {
        $html = trim((string) file_get_contents(resource_path("xd/{$fragment}.html")));
        $startTag = strpos($html, '<div class="xd-root"');
        if ($startTag === false) {
            return $html;
        }
        $start = strpos($html, '>', $startTag) + 1;
        $end = strrpos($html, '</div></div>');
        return substr($html, $start, $end - $start);
    }

    private function mustLogin(): void
    {
        // 页面统一挂在 auth 中间件下，这里仅作为开发期的双保险
        if (! Auth::check()) {
            abort(401);
        }
    }

    // ---------- 启动 / 登录 / 注册 ----------
    public function splash()
    {
        return $this->render('splash', 'splash');
    }

    public function login()
    {
        if (Auth::check()) {
            return redirect('/home');
        }
        return $this->render('login', 'login');
    }

    public function register()
    {
        if (Auth::check()) {
            return redirect('/home');
        }
        return $this->render('register', 'register');
    }

    public function launchIcon()
    {
        return $this->render('launch-icon', 'launch-icon');
    }

    // ---------- 首页（三张主视觉） ----------
    private function homeWithSlide(Request $request, int $slide)
    {
        $user = $request->user();
        $data = $this->shop->homePayload($user);
        $count = max(1, count($data['banners']));
        $slide = max(0, min($count - 1, $slide));
        $fragments = ['home-a', 'home-b', 'home-c'];
        $fragment = $fragments[$slide % 3] ?? 'home-a';
        return $this->render('home', $fragment, $data + ['initial_slide' => $slide]);
    }

    public function home(Request $request)
    {
        return $this->homeWithSlide($request, (int) $request->query('slide', 0));
    }

    public function homeA(Request $request)
    {
        return $this->homeWithSlide($request, 0);
    }

    public function homeB(Request $request)
    {
        return $this->homeWithSlide($request, 1);
    }

    public function homeC(Request $request)
    {
        return $this->homeWithSlide($request, 2);
    }

    // ---------- 菜单 ----------
    public function menu(Request $request)
    {
        $cat = (string) $request->query('cat', 'all');
        $series = trim((string) $request->query('series', ''));
        $validCats = ['all', 'coffee', 'tea', 'dessert'];
        if (! in_array($cat, $validCats, true)) {
            $cat = 'all';
        }
        $products = $this->shop->menuProducts($cat, $series ?: null, true, $request->user());
        $cartCount = (int) $this->shop->ensureCart($request->user())->items()->sum('qty');
        return $this->render('menu', 'menu', [
            'products' => $products,
            'cat' => $cat,
            'series' => $series,
            'cart_count' => $cartCount,
            'missing' => $request->query('missing') ? '这款商品已下架，换一款试试吧' : null,
        ]);
    }

    // ---------- 商品详情 ----------
    private function productWith(Request $request, int $id, ?string $variant)
    {
        $product = Product::with('category')->where('is_active', true)->find($id);
        if (! $product) {
            return redirect('/menu?missing=1');
        }
        $payload = $this->shop->productPayload($product, $request->user());
        $defaults = $payload['defaults'] ?: [];
        $init = [];
        foreach (['cup', 'temp', 'sugar'] as $group) {
            $allowed = collect($payload['options'][$group] ?? [])->pluck('key')->all();
            if ($allowed === []) {
                continue;
            }
            $wanted = (string) $request->query($group, '');
            if ($variant === 'product-large' && $group === 'cup') {
                $wanted = $wanted !== '' ? $wanted : 'big';
            }
            if ($wanted === '' || ! in_array($wanted, $allowed, true)) {
                $wanted = (string) ($defaults[$group] ?? $allowed[0]);
            }
            $init[$group] = $wanted;
        }
        $fragment = $variant === 'product-large' ? 'product-large' : 'product';
        $overlay = (string) $request->query('overlay', '');
        if (! in_array($overlay, ['spec', 'fav'], true)) {
            $overlay = '';
        }
        return $this->render('product', $fragment, [
            'product' => $payload,
            'init' => $init,
            'variant' => $fragment,
            'overlay' => $overlay,
        ], [
            'spec' => $this->inner('spec-modal'),
            'fav' => $this->inner('favorite-toast'),
        ]);
    }

    public function product(Request $request, ?int $id = null)
    {
        return $this->productWith($request, $id ?? 1, null);
    }

    public function productLarge(Request $request)
    {
        return $this->productWith($request, 1, 'product-large');
    }

    public function specModal()
    {
        return redirect('/product/1?overlay=spec');
    }

    public function favoriteToast()
    {
        return redirect('/product/1?overlay=fav');
    }

    // ---------- 购物车 / 结算 ----------
    public function cart(Request $request)
    {
        return $this->render('cart', 'cart', ['cart' => $this->shop->cartPayload($request->user(), true)]);
    }

    public function checkout(Request $request)
    {
        $user = $request->user();
        $store = Store::where('is_active', true)->orderBy('id')->first();
        return $this->render('checkout', 'checkout', [
            'cart' => $this->shop->cartPayload($user, true),
            'store' => $store ? [
                'name' => $store->name,
                'address' => $store->address,
                'distance_text' => $store->distance_text,
                'hours_text' => $store->hours_text,
                'image' => '/assets/xd/27ba7119a84fa15097afeaada0eb3fef.jpg',
            ] : [
                'name' => '拾光咖啡 · 万象城店', 'address' => '湖滨路 88 号 L1-12',
                'distance_text' => '距你 320m', 'hours_text' => '营业至 22:00',
            ],
        ]);
    }

    public function paymentSuccess(Request $request, int $order)
    {
        $user = $request->user();
        try {
            $data = $this->shop->serializeOrder($this->shop->findOrder($user, $order));
        } catch (ValidationException) {
            return redirect('/orders');
        }
        return $this->render('payment-success', 'payment-success', ['order' => $data]);
    }

    // ---------- 我的 / 订单 / 会员 ----------
    public function profile(Request $request)
    {
        return $this->render('profile', 'profile');
    }

    public function orders(Request $request)
    {
        $tab = (string) $request->query('tab', 'all');
        $res = $this->shop->orders($request->user(), $tab);
        return $this->render('orders', 'orders', ['tab' => $res['tab'], 'orders' => $res['orders']]);
    }

    public function member(Request $request)
    {
        $user = $request->user();
        return $this->render('member', 'member', [
            'rewards' => $this->shop->rewardsPayload($user),
        ]);
    }

    // ---------- 搜索 ----------
    public function search(Request $request)
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $guess = Product::with('category')->where('is_active', true)
            ->whereIn('name', ['燕麦拿铁', '桂花冷萃'])->orderBy('sort')->get()
            ->map(fn (Product $p) => $this->shop->productPayload($p, $user))->values()->all();
        if (count($guess) < 2) {
            $guess = $this->shop->menuProducts(null, null, true);
            $guess = array_slice($guess, 0, 2);
        }
        $coupon = $this->shop->claimableCoupon();
        $claimed = $coupon ? UserCoupon::where('user_id', $user->id)->where('coupon_id', $coupon->id)->exists() : false;
        return $this->render('search', 'search', [
            'history' => $this->shop->histories($user),
            'guess' => $guess,
            'q' => $q,
            'claimable' => $coupon ? ['id' => $coupon->id, 'title' => $coupon->title, 'claimed' => $claimed] : null,
        ]);
    }
}
