<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 拾光咖啡 · AI 咖啡顾问
 *
 * 两层实现：
 * 1. 内置「意图规则引擎」——离线可用，按口味/场景/预算关键词从在售菜单中打分推荐；
 * 2. 可选的 OpenAI 兼容大模型（DeepSeek 等）——配置 SHIGUANG_AI_API_URL / KEY 后启用，
 *    模型只负责生成推荐语并从真实商品 ID 中选择，结果会被白名单校验，失败自动回退本地引擎。
 */
class CoffeeAdvisor
{
    /** 规则：kind=drink/food/generic，words 命中任意一个即触发，names 为推荐候选 */
    private const RULES = [
        ['label' => '提神醒脑', 'kind' => 'drink', 'words' => ['提神', '醒', '困', '熬夜', '加班', '美式', '浓', '咖啡因', '运动', '精神'], 'names' => ['冰美式', '桂花冷萃']],
        ['label' => '丝滑奶咖', 'kind' => 'drink', 'words' => ['奶', '拿铁', '顺滑', '丝滑', '温柔', '燕麦', '香醇', '经典'], 'names' => ['燕麦拿铁', '桂花燕麦拿铁']],
        ['label' => '清爽低负担', 'kind' => 'drink', 'words' => ['不甜', '无糖', '低糖', '低卡', '清爽', '轻负担', '减肥', '清淡', '解腻'], 'names' => ['冰美式', '茉莉初雪', '蜜桃乌龙']],
        ['label' => '清茶果香', 'kind' => 'drink', 'words' => ['茶', '不喝咖啡', '无咖啡因', '果香', '花香', '乌龙', '茉莉', '晚上'], 'names' => ['茉莉初雪', '蜜桃乌龙']],
        ['label' => '桂花风味', 'kind' => 'drink', 'words' => ['桂花'], 'names' => ['桂花燕麦拿铁', '桂花冷萃']],
        ['label' => '冰爽', 'kind' => 'drink', 'words' => ['冰', '冷', '夏', '凉'], 'names' => ['冰美式', '桂花冷萃']],
        ['label' => '温暖热饮', 'kind' => 'drink', 'words' => ['热', '暖', '冬', '温'], 'names' => ['燕麦拿铁', '桂花燕麦拿铁']],
        ['label' => '下午茶甜点', 'kind' => 'food', 'words' => ['甜品', '甜点', '蛋糕', '下午茶', '可颂', '面包', '想吃', '饿', '小吃', '点心', '提拉米苏', '搭', '配'], 'names' => ['黄油可颂', '提拉米苏']],
        ['label' => '招牌热销', 'kind' => 'generic', 'words' => ['招牌', '推荐', '第一次', '不知道', '随便', '选择困难', '热销', '必点'], 'names' => ['燕麦拿铁', '桂花冷萃']],
        ['label' => '新品限定', 'kind' => 'generic', 'words' => ['新品', '限定', '尝鲜', '秋天', '秋季'], 'names' => ['桂花燕麦拿铁', '茉莉初雪']],
        ['label' => '实惠性价比', 'kind' => 'generic', 'words' => ['便宜', '实惠', '省', '预算', '学生', '性价比', '平价'], 'names' => ['冰美式', '黄油可颂', '茉莉初雪']],
    ];

    public function __construct(private ShopService $shop) {}

    public function quickQuestions(): array
    {
        return ['想喝点提神的', '来杯奶咖', '不甜的有什么推荐', '搭配什么甜点', '预算 30 以内'];
    }

    public function advise(User $user, string $message): array
    {
        $menu = $this->shop->menuProducts();             // 在售且在菜单中的 8 款
        $byName = collect($menu)->keyBy('name');

        $remote = $this->remoteAdvice($message, $menu);
        if ($remote !== null) {
            $picked = collect($remote['product_ids'])
                ->map(fn ($id) => collect($menu)->firstWhere('id', (int) $id))
                ->filter()->unique('id')->values();
            if ($picked->isNotEmpty()) {
                $picked = $picked->map(function ($p) {
                    $p['reason'] = 'AI 顾问根据你的口味挑选';
                    return $p;
                });
                return [
                    'source' => 'llm',
                    'reply' => $remote['reply'],
                    'recommendations' => $picked->all(),
                    'quick_questions' => $this->quickQuestions(),
                ];
            }
        }

        $local = $this->localAdvice($message, $byName);
        $picked = collect($local['ids'])
            ->map(fn ($name) => $byName->get($name))
            ->filter()->values()
            ->map(function ($p) use ($local) {
                $p['reason'] = $local['reasons'][$p['id']] ?? '今天值得一试';
                return $p;
            });

        $name = $user->nickname ?: '朋友';
        $labels = collect($local['labels'])->unique()->values()->all();
        $reasonText = $labels
            ? '听起来你想要' . implode('、', $labels) . '。'
            : '如果暂时没有头绪，不如从店里的招牌组合开始。';
        $reply = $name . '，' . $reasonText . '我为你挑了「' . $picked->pluck('name')->implode('」和「') . '」。点卡片可直达详情页调整规格，也可以继续问我。';

        return [
            'source' => 'local',
            'reply' => $reply,
            'recommendations' => $picked->all(),
            'quick_questions' => $this->quickQuestions(),
        ];
    }

    /**
     * 离线规则引擎：按关键词打分，饮品 + 食物同时出现时各取一款。
     */
    private function localAdvice(string $message, $byName): array
    {
        $text = mb_strtolower($message);
        $drinkScores = [];
        $foodScores = [];
        $genericScores = [];
        $reasons = [];
        $labels = [];

        foreach (self::RULES as $idx => $rule) {
            $hit = false;
            foreach ($rule['words'] as $w) {
                if (mb_strpos($text, mb_strtolower($w)) !== false) { $hit = true; break; }
            }
            if (! $hit) continue;
            $labels[] = $rule['label'];
            $weight = 10 - $idx;
            foreach ($rule['names'] as $pos => $name) {
                if (! $byName->has($name)) continue;
                $id = $byName->get($name)['id'];
                $s = $weight + count($rule['names']) - $pos;
                if ($rule['kind'] === 'drink') $drinkScores[$name] = ($drinkScores[$name] ?? 0) + $s;
                elseif ($rule['kind'] === 'food') $foodScores[$name] = ($foodScores[$name] ?? 0) + $s;
                else $genericScores[$name] = ($genericScores[$name] ?? 0) + $s;
                if (! isset($reasons[$id])) $reasons[$id] = $rule['label'];
            }
        }

        $sort = function (array $scores): array {
            $menuOrder = array_flip(array_keys($scores));
            arsort($scores);
            return array_keys($scores);
        };
        $sortWithin = function (array $scores) {
            arsort($scores);
            return array_keys($scores);
        };

        $drink = $sortWithin($drinkScores);
        $food = $sortWithin($foodScores);
        $generic = $sortWithin($genericScores);

        // 只有食物意图（如「搭配什么甜点」）
        if ($food && ! $drink && ! $generic) {
            $ids = array_slice($food, 0, 2);
        } elseif ($food && ($drink || $generic)) {
            // 饮品 + 甜点组合：各取最佳一款
            $first = $drink ?: $generic;
            $ids = [$first[0], $food[0]];
        } else {
            $all = $drinkScores + $foodScores + $genericScores;
            arsort($all);
            $ids = array_slice(array_keys($all), 0, 2);
        }

        if (! $ids) {
            $ids = ['燕麦拿铁', '黄油可颂'];
        }
        // 只保留在售菜单中真实存在的商品
        $ids = array_values(array_filter($ids, fn ($n) => $byName->has($n)));

        return ['ids' => $ids, 'reasons' => $reasons, 'labels' => $labels];
    }

    /**
     * 可选的 OpenAI 兼容大模型调用（如 DeepSeek）。未配置或调用失败返回 null。
     */
    private function remoteAdvice(string $message, array $menu): ?array
    {
        $url = trim((string) config('shiguang.ai.api_url', ''));
        $key = trim((string) config('shiguang.ai.api_key', ''));
        if ($url === '' || $key === '') return null;

        $catalog = collect($menu)->map(fn ($p) => [
            'id' => $p['id'], 'name' => $p['name'], 'category' => $p['category_name'],
            'series' => $p['series'], 'price' => $p['price_fmt'], 'desc' => $p['short_desc'],
        ])->values()->all();

        $system = '你是「拾光咖啡」到店自提点单的 AI 咖啡顾问，只推荐下面菜单里真实存在的商品，'
            . '语气温暖简洁（不超过 90 字），用中文回答。'
            . '只输出一个 JSON 对象，格式：{"reply":"给用户的推荐语","product_ids":[商品id,...]}，product_ids 选 1-2 个。'
            . '菜单：' . json_encode($catalog, JSON_UNESCAPED_UNICODE);

        try {
            $res = Http::timeout((int) config('shiguang.ai.timeout', 15))
                ->withToken($key)->acceptJson()
                ->post($url, [
                    'model' => config('shiguang.ai.model', 'deepseek-chat'),
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $message],
                    ],
                    'temperature' => 0.4,
                    'max_tokens' => 300,
                ]);
            if (! $res->successful()) return null;
            $content = (string) data_get($res->json(), 'choices.0.message.content', '');
            $start = strpos($content, '{');
            $end = strrpos($content, '}');
            if ($start === false || $end === false || $end <= $start) return null;
            $data = json_decode(substr($content, $start, $end - $start + 1), true);
            if (! is_array($data) || empty($data['product_ids']) || empty($data['reply'])) return null;
            $validIds = array_column($menu, 'id');
            $ids = array_values(array_intersect(array_map('intval', (array) $data['product_ids']), $validIds));
            if (! $ids) return null;
            return ['reply' => mb_substr(trim((string) $data['reply']), 0, 240), 'product_ids' => array_slice($ids, 0, 2)];
        } catch (\Throwable $e) {
            Log::warning('AI advisor remote call failed, fallback to local: ' . $e->getMessage());
            return null;
        }
    }
}
