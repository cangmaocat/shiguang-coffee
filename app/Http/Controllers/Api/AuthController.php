<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ShopService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(private ShopService $shop) {}

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function phoneOk(string $phone): bool
    {
        return (bool) preg_match('/^1[3-9]\d{9}$/', $phone);
    }

    public function sendCode(Request $request)
    {
        $data = $request->validate(['phone' => 'required|string']);
        if (! $this->phoneOk($data['phone'])) {
            $this->fail('phone', '请输入正确的 11 位手机号');
        }
        $demoMode = (bool) config('shiguang.demo_mode', false);
        // 演示模式使用固定验证码并允许回显；生产环境必须使用随机验证码（需自行接入真实短信网关下发）
        $code = $demoMode
            ? (string) config('shiguang.demo_otp', '123456')
            : str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $request->session()->put('sg_otp_code', $code);
        $request->session()->put('sg_otp_phone', $data['phone']);
        $request->session()->put('sg_otp_at', time());
        $request->session()->put('sg_otp_tries', 0);
        $debug = $demoMode && config('app.debug');
        return response()->json([
            'ok' => true,
            'message' => '验证码已发送' . ($demoMode ? '（演示环境固定为 ' . $code . '）' : ''),
            'debug_code' => $debug ? $code : null,
        ]);
    }

    private function checkOtp(Request $request, string $phone, string $code, string $field = 'code'): void
    {
        $saved = $request->session()->get('sg_otp_code');
        $savedPhone = $request->session()->get('sg_otp_phone');
        $at = (int) $request->session()->get('sg_otp_at', 0);
        if (! $saved || ! $savedPhone || $savedPhone !== $phone) {
            $this->fail($field, '请先获取手机验证码');
        }
        if (time() - $at > 600) {
            $request->session()->forget(['sg_otp_code', 'sg_otp_phone', 'sg_otp_at', 'sg_otp_tries']);
            $this->fail($field, '验证码已过期，请重新获取');
        }
        if ((int) $request->session()->get('sg_otp_tries', 0) >= 5) {
            $this->fail($field, '验证码错误次数过多，请重新获取');
        }
        if (! hash_equals((string) $saved, trim($code))) {
            $request->session()->put('sg_otp_tries', (int) $request->session()->get('sg_otp_tries', 0) + 1);
            $this->fail($field, '验证码不正确，请重新输入');
        }
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'nickname' => 'required|string|min:2|max:12',
            'phone' => 'required|string',
            'code' => 'required|string',
            'password' => 'required|string|min:8|max:16',
            'agree' => 'accepted',
        ], [
            'nickname.required' => '给自己起个昵称吧',
            'nickname.min' => '昵称至少 2 个字',
            'nickname.max' => '昵称最多 12 个字',
            'phone.required' => '请输入手机号',
            'code.required' => '请输入验证码',
            'password.required' => '请设置登录密码',
            'password.min' => '密码长度需为 8-16 位',
            'password.max' => '密码长度需为 8-16 位',
            'agree.accepted' => '请先阅读并同意用户协议与隐私政策',
        ]);
        if (! $this->phoneOk($data['phone'])) {
            $this->fail('phone', '请输入正确的 11 位手机号');
        }
        if (User::where('phone', $data['phone'])->exists()) {
            $this->fail('phone', '该手机号已注册，请直接登录');
        }
        $this->checkOtp($request, $data['phone'], $data['code']);

        $user = User::create([
            'nickname' => $data['nickname'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'avatar' => config('shiguang.default_avatar'),
            'points' => 100,
            'balance' => 0,
            'growth_value' => 0,
            'member_level' => 'silver',
            'is_demo' => false,
        ]);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget(['sg_otp_code', 'sg_otp_phone', 'sg_otp_at', 'sg_otp_tries']);
        return response()->json(['ok' => true, 'user' => $this->shop->userPayload($user), 'redirect' => '/home']);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['phone' => 'required|string', 'password' => 'required|string'], [
            'phone.required' => '请输入手机号',
            'password.required' => '请输入密码',
        ]);
        if (! $this->phoneOk($data['phone'])) {
            $this->fail('phone', '请输入正确的 11 位手机号');
        }
        $user = User::where('phone', $data['phone'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            $this->fail('password', '手机号或密码不正确');
        }
        Auth::login($user);
        $request->session()->regenerate();
        return response()->json(['ok' => true, 'user' => $this->shop->userPayload($user), 'redirect' => '/home']);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate(['phone' => 'required|string', 'code' => 'required|string', 'password' => 'required|string|min:8|max:16'], [
            'password.min' => '密码长度需为 8-16 位',
            'password.max' => '密码长度需为 8-16 位',
        ]);
        if (! $this->phoneOk($data['phone'])) {
            $this->fail('phone', '请输入正确的 11 位手机号');
        }
        $user = User::where('phone', $data['phone'])->first();
        if (! $user) {
            $this->fail('phone', '该手机号尚未注册');
        }
        $this->checkOtp($request, $data['phone'], $data['code']);
        $user->password = Hash::make($data['password']);
        $user->remember_token = Str::random(60);
        $user->save();
        // 改密后使其他设备上的登录会话失效（保留当前会话，避免把正在操作的用户直接踢出）
        $currentId = $request->session()->getId();
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $currentId)->delete();
        $request->session()->forget(['sg_otp_code', 'sg_otp_phone', 'sg_otp_at', 'sg_otp_tries']);
        return response()->json(['ok' => true, 'message' => '密码已重置，请使用新密码登录']);
    }

    /** 第三方登录为演示占位：直接以演示账号登录 */
    public function demoLogin(Request $request)
    {
        if (! config('shiguang.demo_mode', false)) {
            abort(404);
        }
        $user = User::where('phone', config('shiguang.demo_phone'))->first();
        if (! $user) {
            $this->fail('phone', '演示账号尚未初始化，请先执行数据填充');
        }
        Auth::login($user);
        $request->session()->regenerate();
        return response()->json(['ok' => true, 'user' => $this->shop->userPayload($user), 'redirect' => '/home']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->shop->userPayload($request->user())]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->json(['ok' => true, 'redirect' => '/login']);
    }
}
