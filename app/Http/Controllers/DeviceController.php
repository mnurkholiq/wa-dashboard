<?php

namespace App\Http\Controllers;

use App\Jobs\SendBroadcastMessageJob;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Device;
use App\Models\MessageTemplate;
use App\Models\OutboxMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DeviceController extends Controller
{
    private $nodeUrl = 'http://localhost:3000';

    public function index()
    {
        $userId = Auth::id();
        $devices = Device::where('user_id', $userId)->orderBy('id', 'desc')->get();
        // Perangkat yang dibuat sebelum fitur API key per perangkat
        $devices->whereNull('api_key')->each(fn (Device $device) => $device->update(['api_key' => Device::newApiKey()]));

        $groups = ContactGroup::withCount('contacts')
            ->where('user_id', $userId)
            ->orderBy('name')
            ->get();
        $totalContacts = Contact::where('user_id', $userId)->count();
        $templates = MessageTemplate::where('user_id', $userId)
            ->orderBy('id', 'desc')
            ->get();

        return view('devices', compact('devices', 'groups', 'totalContacts', 'templates')
            + OutboxController::historyData($userId));
    }

    public function addDevice(Request $request)
    {
        $userId = Auth::id();
        $sessionName = 'session_usr' . $userId . '_' . Str::random(5);

        $device = Device::create([
            'user_id'      => $userId,
            'session_name' => $sessionName,
            'status'       => 'disconnected'
        ]);

        $response = Http::post("{$this->nodeUrl}/api/session/start", [
            'deviceId'    => $device->id,
            'sessionName' => $sessionName
        ]);

        if ($response->successful()) {
            return response()->json([
                'status'       => true,
                'message'      => 'Sesi berhasil dibuat. Menyiapkan QR Code...',
                'session_name' => $sessionName
            ]);
        }

        return response()->json(['status' => false, 'message' => 'Gagal menghubungi server Node.js'], 500);
    }

    public function getQrCode($sessionName)
    {
        $device = Device::where('user_id', Auth::id())
            ->where('session_name', $sessionName)
            ->firstOrFail();

        $response = Http::get("{$this->nodeUrl}/api/session/qr/{$device->session_name}");

        if ($response->status() === 200) {
            return response()->json([
                'status'  => true,
                'qr_code' => $response->json('qr_code')
            ]);
        } elseif ($response->status() === 202) {
            return response()->json(['status' => 'waiting', 'message' => 'QR belum siap...']);
        }

        return response()->json(['status' => false, 'message' => 'Sesi tidak ditemukan atau sudah login'], 404);
    }

    public function checkStatus($sessionName)
    {
        $device = Device::where('user_id', Auth::id())
            ->where('session_name', $sessionName)
            ->first();

        return response()->json([
            'status'          => $device ? $device->status : 'unknown',
            'whatsapp_number' => $device ? $device->whatsapp_number : null
        ]);
    }

    public function disconnectDevice($id)
    {
        $device = Device::where('user_id', Auth::id())->findOrFail($id);

        try {
            Http::timeout(10)->post("{$this->nodeUrl}/api/session/logout", [
                'sessionName' => $device->session_name
            ]);
        } catch (\Exception $e) {
            // Abaikan jika Node.js tidak merespons
        }

        $device->update([
            'status'          => 'disconnected',
            'whatsapp_number' => null
        ]);

        return back()->with('success', "Perangkat {$device->session_name} berhasil diputuskan.");
    }

    public function regenerateApiKey($id)
    {
        $device = Device::where('user_id', Auth::id())->findOrFail($id);
        $device->update(['api_key' => Device::newApiKey()]);

        return back()->with('success', "API key perangkat {$device->session_name} sudah diganti. Perbarui key di aplikasi yang memakainya.");
    }

    public function reconnectDevice($id)
    {
        $device = Device::where('user_id', Auth::id())->findOrFail($id);
        $device->update(['status' => 'connecting']);

        try {
            $response = Http::timeout(10)->post("{$this->nodeUrl}/api/session/start", [
                'deviceId'    => $device->id,
                'sessionName' => $device->session_name
            ]);

            if ($response->successful()) {
                return response()->json([
                    'status'       => true,
                    'message'      => 'Menyiapkan QR Code...',
                    'session_name' => $device->session_name
                ]);
            }
        } catch (\Exception $e) {
            // Ditangani di bawah
        }

        return response()->json([
            'status'  => false,
            'message' => 'Gagal menghubungi server Node.js.'
        ], 500);
    }

    public function deleteDevice($id)
    {
        $device = Device::where('user_id', Auth::id())->findOrFail($id);
        $sessionName = $device->session_name;

        try {
            Http::timeout(10)->post("{$this->nodeUrl}/api/session/logout", [
                'sessionName' => $sessionName
            ]);
        } catch (\Exception $e) {
            // Abaikan jika Node.js mati
        }

        OutboxMessage::where('device_id', $device->id)->delete();
        $device->delete();

        return back()->with('success', "Perangkat {$sessionName} berhasil dihapus.");
    }

    public function sendMessage(Request $request)
    {
        $request->validate([
            'device_id'      => 'required|integer',
            'target_number'  => 'required|string|max:25',
            'send_mode'      => 'required|in:text_only,image_only,image_caption,image_and_text_separate',
            'message'        => 'nullable|string',
            'template_id'    => 'nullable|integer',
            'image'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'save_template'  => 'nullable|boolean',
            'template_title' => 'nullable|string|max:120',
        ]);

        $userId = Auth::id();
        $device = Device::where('user_id', $userId)->findOrFail($request->device_id);
        $mode = $request->send_mode;
        $imagePath = $this->resolveImagePath($request, $userId);

        if ($mode !== 'text_only' && !$imagePath) {
            return back()->with('error', 'Mode pengiriman gambar wajib mengunggah gambar atau memilih template bergambar.');
        }

        $textMessage = trim((string) $request->message);
        if ($mode !== 'image_only' && $textMessage === '') {
            return back()->with('error', 'Isi pesan teks wajib diisi.');
        }

        if ($request->boolean('save_template') && $request->filled('template_title')) {
            MessageTemplate::create([
                'user_id'    => $userId,
                'title'      => $request->template_title,
                'send_mode'  => $mode,
                'message'    => $textMessage ?: null,
                'image_path' => $imagePath,
            ]);
        }

        $phone = ContactController::normalizePhone($request->target_number);

        $outbox = OutboxMessage::create([
            'user_id'       => $userId,
            'device_id'     => $device->id,
            'target_number' => $phone,
            'message'       => $textMessage,
            'send_mode'     => $mode,
            'image_path'    => $imagePath,
            'status'        => 'pending',
        ]);

        try {
            $response = Http::timeout(30)->post("{$this->nodeUrl}/api/message/send", [
                'sessionName'  => $device->session_name,
                'targetNumber' => $phone,
                'message'      => $textMessage,
                'imagePath'    => $imagePath ? public_path($imagePath) : null,
                'sendMode'     => $mode,
            ]);

            if ($response->successful() && $response->json('status') === true) {
                $outbox->update([
                    'status'  => 'sent',
                    'sent_at' => now(),
                ]);
                return back()->with('success', 'Pesan berhasil dikirim ke ' . $phone);
            }

            $errorMsg = $response->json('message') ?? 'Gagal mengirim dari Node.js';
            $outbox->update([
                'status'    => 'failed',
                'error_log' => $errorMsg,
            ]);
            return back()->with('error', 'Gagal: ' . $errorMsg);

        } catch (\Exception $e) {
            $outbox->update([
                'status'    => 'failed',
                'error_log' => $e->getMessage(),
            ]);
            return back()->with('error', 'Server Node.js tidak merespons.');
        }
    }

    public function broadcast(Request $request)
    {
        $request->validate([
            'device_id'        => 'required|integer',
            'target_source'    => 'required|in:group,manual',
            'contact_group_id' => 'nullable|string',
            'targets'          => 'nullable|string',
            'send_mode'        => 'required|in:text_only,image_only,image_caption,image_and_text_separate',
            'message'          => 'nullable|string',
            'template_id'      => 'nullable|integer',
            'image'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'save_template'    => 'nullable|boolean',
            'template_title'   => 'nullable|string|max:120',
            'min_delay'        => 'required|integer|min:2|max:300',
            'max_delay'        => 'required|integer|gte:min_delay|max:600',
        ]);

        $userId = Auth::id();
        $device = Device::where('user_id', $userId)
            ->where('status', 'connected')
            ->findOrFail($request->device_id);

        $mode = $request->send_mode;
        $imagePath = $this->resolveImagePath($request, $userId);

        if ($mode !== 'text_only' && !$imagePath) {
            return back()->with('error', 'Mode pengiriman gambar wajib mengunggah gambar atau memilih template bergambar.');
        }

        $rawTemplateText = trim((string) $request->message);
        if ($mode !== 'image_only' && $rawTemplateText === '') {
            return back()->with('error', 'Isi pesan teks wajib diisi.');
        }

        if ($request->boolean('save_template') && $request->filled('template_title')) {
            MessageTemplate::create([
                'user_id'    => $userId,
                'title'      => $request->template_title,
                'send_mode'  => $mode,
                'message'    => $rawTemplateText ?: null,
                'image_path' => $imagePath,
            ]);
        }

        $recipients = [];

        if ($request->target_source === 'group') {
            $contactQuery = Contact::where('user_id', $userId);

            if ($request->contact_group_id === 'none') {
                $contactQuery->whereNull('contact_group_id');
            } elseif ($request->filled('contact_group_id') && $request->contact_group_id !== 'all') {
                $contactQuery->where('contact_group_id', $request->contact_group_id);
            }

            foreach ($contactQuery->get() as $c) {
                $recipients[] = [
                    'phone'     => $c->phone,
                    'nama'      => $c->name ?: 'Kak',
                    'no_member' => $c->member_no ?: '-',
                    'nama_fr'   => $c->fr_name ?: '-',
                    'alamat'    => $c->address ?: '-',
                ];
            }
        } else {
            $lines = preg_split('/\r\n|\r|\n/', trim((string) $request->targets));
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $parts = explode('|', $line, 2);
                $phone = ContactController::normalizePhone($parts[0]);
                if (strlen($phone) < 9) {
                    continue;
                }
                $recipients[] = [
                    'phone'     => $phone,
                    'nama'      => isset($parts[1]) && trim($parts[1]) !== '' ? trim($parts[1]) : 'Kak',
                    'no_member' => '-',
                    'nama_fr'   => '-',
                    'alamat'    => '-',
                ];
            }
        }

        // Satu nomor hanya menerima satu pesan per broadcast
        $totalRecipients = count($recipients);
        $recipients = collect($recipients)->unique('phone')->values()->all();
        $duplicateCount = $totalRecipients - count($recipients);

        if (count($recipients) === 0) {
            return back()->with('error', 'Tidak ada kontak tujuan yang valid pada kelompok/daftar tersebut.');
        }

        $cumulativeDelay = 0;
        $queuedCount = 0;

        foreach ($recipients as $item) {
            $finalMessage = '';
            if ($mode !== 'image_only') {
                $personalized = str_replace(
                    ['{nama}', '{no_member}', '{nama_fr}', '{alamat}'],
                    [$item['nama'], $item['no_member'], $item['nama_fr'], $item['alamat']],
                    $rawTemplateText
                );
                $finalMessage = self::parseSpintax($personalized);
            }

            $outbox = OutboxMessage::create([
                'user_id'       => $userId,
                'device_id'     => $device->id,
                'target_number' => $item['phone'],
                'message'       => $finalMessage,
                'send_mode'     => $mode,
                'image_path'    => $imagePath,
                'status'        => 'pending',
            ]);

            if ($queuedCount > 0) {
                $cumulativeDelay += random_int((int) $request->min_delay, (int) $request->max_delay);
            }

            SendBroadcastMessageJob::dispatch($outbox->id)
                ->delay(now()->addSeconds($cumulativeDelay));

            $queuedCount++;
        }

        $successMessage = "{$queuedCount} pesan berhasil masuk antrean broadcast dengan jeda acak {$request->min_delay}–{$request->max_delay} detik.";
        if ($duplicateCount > 0) {
            $successMessage .= " {$duplicateCount} nomor ganda dilewati.";
        }

        return back()->with('success', $successMessage);
    }

    private function resolveImagePath(Request $request, int $userId): ?string
    {
        if ($request->hasFile('image')) {
            $uploadDir = public_path('uploads/broadcasts');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $file = $request->file('image');
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            return 'uploads/broadcasts/' . $filename;
        }

        if ($request->filled('template_id')) {
            $tpl = MessageTemplate::where('user_id', $userId)->find($request->template_id);
            if ($tpl && $tpl->image_path && file_exists(public_path($tpl->image_path))) {
                return $tpl->image_path;
            }
        }

        return null;
    }

    public static function parseSpintax(string $text): string
    {
        return preg_replace_callback('/\{([^{}]+)\}/', function ($matches) {
            $options = explode('|', $matches[1]);
            return $options[array_rand($options)];
        }, $text);
    }
}