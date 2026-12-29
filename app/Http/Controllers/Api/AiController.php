<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CoffeeAdvisor;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function __construct(private CoffeeAdvisor $advisor) {}

    /** AI 咖啡顾问：POST /api/ai/recommend {message} */
    public function recommend(Request $request)
    {
        $data = $request->validate(
            ['message' => 'required|string|max:200'],
            ['message.required' => '先告诉我你今天想喝点什么吧', 'message.max' => '一次最多输入 200 个字']
        );
        $result = $this->advisor->advise($request->user(), trim($data['message']));
        return response()->json([
            'ok' => true,
            'reply' => $result['reply'],
            'source' => $result['source'],           // local = 内置规则引擎；llm = 已配置的大模型
            'recommendations' => $result['recommendations'],
            'quick_questions' => $result['quick_questions'],
        ]);
    }
}
