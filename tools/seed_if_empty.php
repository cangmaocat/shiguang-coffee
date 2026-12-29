<?php

/**
 * 拾光咖啡 · 首次启动辅助脚本
 * 仅供「启动拾光咖啡.bat」调用：数据库里还没有任何用户时写入演示数据（数据库已有数据则原样保留）。
 * 重新灌入干净演示数据请手动执行：php artisan migrate:fresh --seed --force
 */

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (User::count() === 0) {
    Artisan::call('db:seed', ['--force' => true]);
    echo "首次运行：模拟测试数据已写入 shiguang_coffee 数据库。\n";
} else {
    echo "数据库已有数据，跳过写入演示数据。\n";
}
