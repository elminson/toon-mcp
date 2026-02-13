<?php

/**
 * Example: Laravel integration with TOON encoding
 *
 * Copy ToonEncoder.php to app/Services/ and use it before sending data to LLMs
 */

namespace App\Services;

class ToonEncoder
{
    /**
     * Encode array of objects to TOON format
     */
    public static function encode(array $data): string
    {
        if (empty($data) || !self::isUniformArray($data)) {
            return json_encode($data);
        }

        $keys = array_keys($data[0]);
        $header = '[' . implode(',', $keys) . ']';

        $rows = array_map(function ($item) use ($keys) {
            return implode(',', array_map(function ($key) use ($item) {
                $val = $item[$key] ?? '';
                if (is_bool($val)) return $val ? 'true' : 'false';
                if (is_string($val) && str_contains($val, ',')) return '"' . $val . '"';
                return $val;
            }, $keys));
        }, $data);

        return $header . "\n" . implode("\n", $rows);
    }

    private static function isUniformArray(array $data): bool
    {
        if (!isset($data[0]) || !is_array($data[0])) return false;
        $keys = array_keys($data[0]);
        foreach ($data as $item) {
            if (!is_array($item) || array_keys($item) !== $keys) return false;
        }
        return true;
    }

    public static function estimateTokens(string $text): int
    {
        return (int) ceil(strlen($text) / 4);
    }
}

// -----------------------------
// Usage in a Laravel Controller
// -----------------------------

namespace App\Http\Controllers;

use App\Services\ToonEncoder;
use Laravel\Ai\Facades\Ai;

class DataAnalysisController extends Controller
{
    public function analyze()
    {
        // Get data from database
        $products = Product::select('id', 'name', 'price', 'category')
            ->limit(100)
            ->get()
            ->toArray();

        // Convert to TOON (saves 60%+ tokens)
        $toonData = ToonEncoder::encode($products);

        // Send to LLM
        $response = Ai::agent('DataAnalyzer')
            ->prompt("Analyze this data (TOON format - [headers] then CSV rows):\n{$toonData}");

        return response()->json([
            'analysis' => $response->text,
            'tokens_used' => $response->usage->promptTokens,
        ]);
    }
}

// -----------------------------
// Usage with OpenAI directly
// -----------------------------

use OpenAI\Laravel\Facades\OpenAI;

class OpenAIController extends Controller
{
    public function analyzeWithOpenAI()
    {
        $data = Order::with('items')
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn($o) => [
                'id' => $o->id,
                'total' => $o->total,
                'items' => $o->items->count(),
                'status' => $o->status,
            ])
            ->toArray();

        // JSON would be ~2000 tokens, TOON is ~800 tokens
        $toonData = ToonEncoder::encode($data);

        $response = OpenAI::chat()->create([
            'model' => 'gpt-4o-mini',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You analyze order data. Data is in TOON format: [headers] followed by CSV rows.',
                ],
                [
                    'role' => 'user',
                    'content' => "Summarize these orders:\n{$toonData}",
                ],
            ],
        ]);

        return $response->choices[0]->message->content;
    }
}
