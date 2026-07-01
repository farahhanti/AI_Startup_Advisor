<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MessageController extends Controller
{
    public function store(Request $request, Conversation $conversation)
    {
        ini_set('max_execution_time', 300);
        set_time_limit(300);

        try {
            if ((string) $conversation->user_id !== (string) $request->user()->id) {
                abort(403, 'Accès refusé');
            }

            $request->validate([
                'role' => 'required|in:user',
                'content' => 'required|string',
            ]);

            $userMessage = $conversation->messages()->create([
                'role' => 'user',
                'content' => $request->content,
            ]);

            $qwenResponse = Http::timeout(300)->post('http://127.0.0.1:8001/generate', [
                'message' => $request->content,
            ]);

            if (!$qwenResponse->successful()) {
                return response()->json([
                    'message' => 'Erreur Qwen',
                    'status' => $qwenResponse->status(),
                    'body' => $qwenResponse->body(),
                ], 500);
            }

            $assistantContent = $qwenResponse->json('response');

            $assistantMessage = $conversation->messages()->create([
                'role' => 'assistant',
                'content' => $assistantContent,
            ]);

            $conversation->touch();

            return response()->json([
                'user_message' => $userMessage,
                'assistant_message' => $assistantMessage,
            ], 201);

        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Erreur Laravel',
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ], 500);
        }
    }
}