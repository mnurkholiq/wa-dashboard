<?php

namespace App\Http\Controllers;

use App\Models\AutoReply;
use App\Models\Device;
use App\Models\InboxMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class AutoReplyController extends Controller
{
    private $nodeUrl = 'http://localhost:3000';

    public function index()
    {
        $userId = Auth::id();
        $devices = Device::where('user_id', $userId)->orderBy('id', 'desc')->get();
        $rules = AutoReply::with('device')
            ->where('user_id', $userId)
            ->orderByRaw("FIELD(match_type, 'exact', 'contains', 'default')")
            ->orderBy('id', 'desc')
            ->get();
        $inbox = $this->latestInbox();

        return view('autoreplies', compact('devices', 'rules', 'inbox'));
    }

    // Potongan HTML tabel kotak masuk, dipanggil berkala oleh halaman /autoreplies
    public function inbox()
    {
        return view('partials.inbox', ['inbox' => $this->latestInbox()]);
    }

    public function store(Request $request)
    {
        AutoReply::create($this->validateRule($request) + ['user_id' => Auth::id()]);

        return back()->with('success', 'Aturan auto-reply berhasil disimpan.');
    }

    public function update(Request $request, $id)
    {
        $rule = AutoReply::where('user_id', Auth::id())->findOrFail($id);
        $rule->update($this->validateRule($request));

        return back()->with('success', 'Aturan auto-reply berhasil diperbarui.');
    }

    public function toggle($id)
    {
        $rule = AutoReply::where('user_id', Auth::id())->findOrFail($id);
        $rule->update(['is_active' => !$rule->is_active]);

        return back()->with('success', $rule->is_active ? 'Aturan diaktifkan.' : 'Aturan dinonaktifkan.');
    }

    public function destroy($id)
    {
        AutoReply::where('user_id', Auth::id())->findOrFail($id)->delete();

        return back()->with('success', 'Aturan auto-reply berhasil dihapus.');
    }

    public function updateWebhook(Request $request)
    {
        $data = $request->validate([
            'webhook_url' => 'nullable|url:http,https|max:500',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->update(['webhook_url' => $data['webhook_url'] ?? null]);

        return back()->with('success', $user->webhook_url ? 'Webhook URL berhasil disimpan.' : 'Webhook dinonaktifkan.');
    }

    public function clearInbox()
    {
        $deleted = InboxMessage::where('user_id', Auth::id())->delete();

        return back()->with('success', "{$deleted} pesan masuk berhasil dihapus.");
    }

    public function replyInbox(Request $request, $id)
    {
        $data = $request->validate(['reply_message' => 'required|string|max:10000']);

        $inbox = InboxMessage::with('device')->where('user_id', Auth::id())->findOrFail($id);

        try {
            $response = Http::timeout(30)->post("{$this->nodeUrl}/api/message/send", [
                'sessionName'  => $inbox->device->session_name,
                'targetNumber' => $inbox->sender_number,
                'targetJid'    => $inbox->sender_jid,
                'message'      => $data['reply_message'],
                'sendMode'     => 'text_only',
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Server Node.js tidak merespons.');
        }

        if (!$response->successful() || $response->json('status') !== true) {
            return back()->with('error', 'Gagal: ' . ($response->json('message') ?? 'Gagal mengirim dari Node.js'));
        }

        $inbox->update([
            'reply_type'    => 'manual',
            'reply_message' => $data['reply_message'],
            'reply_error'   => null,
            'replied_at'    => now(),
        ]);

        return back()->with('success', 'Balasan berhasil dikirim ke ' . ($inbox->sender_name ?: $inbox->sender_number));
    }

    private function latestInbox()
    {
        return InboxMessage::with('device')
            ->where('user_id', Auth::id())
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();
    }

    private function validateRule(Request $request): array
    {
        $data = $request->validate([
            'device_id'     => ['nullable', 'integer', Rule::exists('devices', 'id')->where('user_id', Auth::id())],
            'match_type'    => 'required|in:exact,contains,default',
            'keyword'       => 'nullable|required_unless:match_type,default|string|max:255',
            'reply_message' => 'required|string|max:10000',
        ]);

        return [
            'device_id'     => $data['device_id'] ?? null,
            'match_type'    => $data['match_type'],
            'keyword'       => $data['match_type'] === 'default' ? null : trim($data['keyword']),
            'reply_message' => $data['reply_message'],
        ];
    }
}
