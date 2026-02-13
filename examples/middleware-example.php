<?php

/**
 * Laravel Middleware: Auto-encode data to TOON before LLM calls
 *
 * This middleware intercepts requests to your AI endpoints and
 * automatically converts JSON data to TOON format.
 */

namespace App\Http\Middleware;

use App\Services\ToonEncoder;
use Closure;
use Illuminate\Http\Request;

class ToonOptimizeMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Check if request has data to optimize
        if ($request->has('data') && is_array($request->input('data'))) {
            $originalData = $request->input('data');
            $toonData = ToonEncoder::encode($originalData);

            // Store original and TOON versions
            $request->merge([
                'data_original' => $originalData,
                'data_toon' => $toonData,
                'data_format' => 'toon',
            ]);
        }

        return $next($request);
    }
}

// Register in app/Http/Kernel.php:
// 'toon' => \App\Http\Middleware\ToonOptimizeMiddleware::class,

// Usage in routes:
// Route::post('/ai/analyze', [AIController::class, 'analyze'])->middleware('toon');
