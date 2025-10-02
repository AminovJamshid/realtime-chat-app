<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Events\UserStatusChanged;
use App\Models\ChatMessage;
use App\Models\SystemLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function index(): View
    {
        // Foydalanuvchini online qilish
        $user = Auth::user();
        $user->setOnline();
        event(new UserStatusChanged($user, 'online'));

        $messages = ChatMessage::recent(50)->get()->reverse()->values();
        $onlineUsers = User::where('status', 'online')
            ->where('id', '!=', Auth::id())
            ->get();

        return view('chat.index', compact('messages', 'onlineUsers'));
    }

    public function sendMessage(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        try {
            $message = ChatMessage::create([
                'user_id' => Auth::id(),
                'message' => $request->message,
            ]);

            $message->load('user:id,name,email');

            // WebSocket orqali broadcast
            broadcast(new MessageSent($message))->toOthers();

            // System log
            SystemLog::create([
                'level' => 'info',
                'event' => 'message_sent',
                'message' => 'Foydalanuvchi xabar yubordi',
                'context' => ['message_id' => $message->id],
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => [
                    'id' => $message->id,
                    'message' => $message->message,
                    'user' => [
                        'id' => $message->user->id,
                        'name' => $message->user->name,
                    ],
                    'created_at' => $message->created_at->toISOString(),
                    'time_ago' => $message->time_ago,
                ]
            ]);
        } catch (\Exception $e) {
            SystemLog::create([
                'level' => 'error',
                'event' => 'message_send_error',
                'message' => 'Xabar yuborishda xatolik: ' . $e->getMessage(),
                'context' => ['error' => $e->getTraceAsString()],
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Xabar yuborishda xatolik yuz berdi'
            ], 500);
        }
    }

    public function getMessages(): JsonResponse
    {
        $messages = ChatMessage::recent(50)->get()->reverse()->values();
        return response()->json($messages);
    }

    public function getOnlineUsers(): JsonResponse
    {
        $users = User::where('status', 'online')
            ->where('id', '!=', Auth::id())
            ->select('id', 'name', 'status', 'last_seen')
            ->get()
            ->map(function($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'status' => $user->status,
                    'is_online' => $user->is_online,
                    'last_seen_human' => $user->last_seen_human,
                ];
            });

        return response()->json($users);
    }

    public function setOffline(): JsonResponse
    {
        $user = Auth::user();
        $user->setOffline();
        event(new UserStatusChanged($user, 'offline'));
        
        return response()->json(['success' => true]);
    }

    public function heartbeat(): JsonResponse
    {
        $user = Auth::user();
        $user->updateLastSeen();
        return response()->json(['success' => true]);
    }
}