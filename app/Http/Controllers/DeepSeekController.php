<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DeepSeekController extends Controller
{
    public function complete(Request $request)
    {
        $validated = $request->validate([
            'api_key' => 'nullable|string|max:512',
            'messages' => 'required|array|min:1',
            'messages.*.role' => 'required|string|in:system,user,assistant',
            'messages.*.content' => 'required|string|max:300000',
            'temperature' => 'nullable|numeric|between:0,2',
            'max_tokens' => 'nullable|integer|min:1|max:32768',
            'json_mode' => 'nullable|boolean',
        ]);

        $apiKey = ($validated['api_key'] ?? null) ?: config('services.deepseek.api_key');
        if (! $apiKey) {
            return response()->json([
                'message' => 'Masukkan DeepSeek API Key atau atur DEEPSEEK_API_KEY di server.',
            ], 422);
        }

        $payload = [
            'model' => 'deepseek-flash',
            'messages' => $validated['messages'],
            'temperature' => $validated['temperature'] ?? 0.7,
            'max_tokens' => $validated['max_tokens'] ?? 8192,
            'thinking' => ['type' => 'disabled'],
        ];

        if ($request->boolean('json_mode')) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(120)
                ->post('https://api.deepseek.com/chat/completions', $payload);
        } catch (ConnectionException) {
            return response()->json([
                'message' => 'Tidak dapat terhubung ke DeepSeek. Periksa koneksi lalu coba lagi.',
            ], 502);
        }

        if ($response->failed()) {
            return response()->json([
                'message' => data_get($response->json(), 'error.message')
                    ?? 'DeepSeek gagal memproses permintaan.',
            ], $response->status());
        }

        $content = data_get($response->json(), 'choices.0.message.content');
        if (! is_string($content) || trim($content) === '') {
            return response()->json([
                'message' => 'DeepSeek tidak mengembalikan isi jawaban.',
            ], 502);
        }

        return response()->json([
            'content' => $content,
            'finish_reason' => data_get($response->json(), 'choices.0.finish_reason'),
        ]);
    }
}
