<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatLog;
use App\Models\WaChatSession;
use App\Services\WhatsAppBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminChatController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'all');

        $query = WaChatSession::with('activeOrder')
            ->orderByDesc('last_message_at');

        if ($filter === 'handoff') {
            $query->activeHandoff();
        }

        $sessions = $query->limit(40)->get();

        $selectedPhone = $request->query('phone') ?: ($sessions->first()?->phone);
        $logs = collect();
        $selectedSession = null;

        if ($selectedPhone) {
            $selectedSession = $sessions->firstWhere('phone', $selectedPhone)
                ?? WaChatSession::with('activeOrder')->where('phone', $selectedPhone)->first();
            $logs = ChatLog::where('phone', $selectedPhone)
                ->latest('id')
                ->limit(60)
                ->get()
                ->reverse();
        }

        return view('admin.chats', [
            'sessions' => $sessions,
            'selectedSession' => $selectedSession,
            'logs' => $logs,
            'filter' => $filter,
        ]);
    }

    public function messages(WaChatSession $session): JsonResponse
    {
        $logs = ChatLog::where('phone', $session->phone)
            ->latest('id')
            ->limit(60)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (ChatLog $log) => [
                'id' => $log->id,
                'direction' => $log->direction,
                'sender_name' => $log->direction === 'IN'
                    ? ($log->sender_name ?: 'Pelanggan')
                    : ($log->direction === 'ADMIN' ? 'Admin' : 'Bot'),
                'message' => $log->message,
                'time' => $log->created_at?->format('H:i') ?? '',
            ]);

        return response()->json([
            'ok' => true,
            'state' => $session->state,
            'handoff_active' => $session->isHumanHandoffActive(),
            'messages' => $logs,
        ]);
    }

    public function sendReply(Request $request, WaChatSession $session, WhatsAppBotService $waBot): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'resume_bot' => ['nullable', 'boolean'],
        ]);

        $res = $waBot->sendTextMessage($session->phone, $validated['message']);
        if (empty($res['ok'])) {
            return back()->with('error', $res['message'] ?? 'Gagal mengirim pesan WhatsApp.');
        }

        if ($request->boolean('resume_bot')) {
            $waBot->endHumanHandoff($session);
        } else {
            $waBot->startHumanHandoff($session);
        }

        return back()->with('success', "Pesan terkirim ke +{$session->phone}.");
    }

    public function resumeBot(WaChatSession $session, WhatsAppBotService $waBot): RedirectResponse
    {
        $waBot->endHumanHandoff($session);

        return back()->with('success', "Bot otomatis diaktifkan kembali untuk +{$session->phone}.");
    }
}
