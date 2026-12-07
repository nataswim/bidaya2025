<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\AppMessage;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espace membre → Messages (cloche) : messages envoyés par Nataswim
 */
class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $lastRead = $user->messages_read_at;

        $messages = AppMessage::visibleTo($user)->latest()->paginate(15);

        // Ouvrir la page marque tous les messages comme lus
        $user->forceFill(['messages_read_at' => now()])->saveQuietly();

        return view('user.messages.index', compact('messages', 'lastRead'));
    }
}
