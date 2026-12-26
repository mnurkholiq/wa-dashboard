<?php

namespace App\Http\Controllers;

use App\Models\MessageTemplate;
use App\Models\OutboxMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TemplateController extends Controller
{
    public function index()
    {
        $templates = MessageTemplate::where('user_id', Auth::id())
            ->orderBy('id', 'desc')
            ->get();

        return view('templates', compact('templates'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'     => 'required|string|max:120',
            'send_mode' => 'required|in:text_only,image_only,image_caption,image_and_text_separate',
            'message'   => 'nullable|string',
            'image'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $mode = $request->send_mode;
        if ($mode !== 'text_only' && !$request->hasFile('image')) {
            return back()->with('error', 'Mode pengiriman dengan gambar wajib mengunggah file gambar.');
        }

        if ($mode !== 'image_only' && empty(trim((string) $request->message))) {
            return back()->with('error', 'Isi teks pesan wajib diisi untuk mode ini.');
        }

        $imagePath = $request->hasFile('image') ? $this->storeImage($request) : null;

        MessageTemplate::create([
            'user_id'    => Auth::id(),
            'title'      => $request->title,
            'send_mode'  => $mode,
            'message'    => $request->message,
            'image_path' => $imagePath,
        ]);

        return back()->with('success', 'Template pesan berhasil disimpan ke database.');
    }

    public function update(Request $request, $id)
    {
        $template = MessageTemplate::where('user_id', Auth::id())->findOrFail($id);

        $request->validate([
            'title'     => 'required|string|max:120',
            'send_mode' => 'required|in:text_only,image_only,image_caption,image_and_text_separate',
            'message'   => 'nullable|string',
            'image'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $mode = $request->send_mode;
        if ($mode !== 'text_only' && !$request->hasFile('image') && !$template->image_path) {
            return back()->with('error', 'Mode pengiriman dengan gambar wajib mengunggah file gambar.');
        }

        if ($mode !== 'image_only' && empty(trim((string) $request->message))) {
            return back()->with('error', 'Isi teks pesan wajib diisi untuk mode ini.');
        }

        // Gambar lama tetap dipakai jika tidak ada unggahan baru
        $oldImage = $template->image_path;
        $newImage = $oldImage;
        if ($mode === 'text_only') {
            $newImage = null;
        } elseif ($request->hasFile('image')) {
            $newImage = $this->storeImage($request);
        }

        $template->update([
            'title'      => $request->title,
            'send_mode'  => $mode,
            'message'    => $request->message,
            'image_path' => $newImage,
        ]);

        if ($oldImage !== $newImage) {
            $this->deleteUnusedImage($oldImage);
        }

        return back()->with('success', 'Template pesan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $template = MessageTemplate::where('user_id', Auth::id())->findOrFail($id);

        $imagePath = $template->image_path;
        $template->delete();
        $this->deleteUnusedImage($imagePath);

        return back()->with('success', 'Template pesan berhasil dihapus.');
    }

    private function storeImage(Request $request): string
    {
        $uploadDir = public_path('uploads/broadcasts');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $file = $request->file('image');
        $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($uploadDir, $filename);

        return 'uploads/broadcasts/' . $filename;
    }

    // File gambar dipakai bersama oleh template lain, antrean, dan kirim ulang pesan gagal
    private function deleteUnusedImage(?string $imagePath): void
    {
        if (!$imagePath) {
            return;
        }

        $stillUsed = MessageTemplate::where('image_path', $imagePath)->exists()
            || OutboxMessage::where('image_path', $imagePath)->where('status', '!=', 'sent')->exists();

        if (!$stillUsed && file_exists(public_path($imagePath))) {
            @unlink(public_path($imagePath));
        }
    }
}