<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->conversations()->orderBy('updated_at', 'desc')->get();
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $conversation = $request->user()->conversations()->create([
            'title' => $request->title,
        ]);

        return response()->json($conversation, 201);
    }

    public function show(Request $request, Conversation $conversation)
    {
        if ($conversation->user_id !== $request->user()->id) {
            abort(403, 'Accès refusé');
        }

        return $conversation->load('messages');
    }

    public function update(Request $request, Conversation $conversation)
    {
        if ($conversation->user_id !== $request->user()->id) {
            abort(403, 'Accès refusé');
        }

        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $conversation->update([
            'title' => $request->title,
        ]);

        return response()->json($conversation);
    }

    public function destroy(Request $request, Conversation $conversation)
    {
        if ($conversation->user_id !== $request->user()->id) {
            abort(403, 'Accès refusé');
        }

        $conversation->delete();

        return response()->json(null, 204);
    }
}
