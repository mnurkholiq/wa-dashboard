<?php

namespace App\Http\Controllers;

use App\Models\MessageTemplate;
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

        $imagePath = null;
        if ($request->hasFile('image')) {
            $uploadDir = public_path('uploads/broadcasts');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $file = $request->file('image');
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $imagePath = 'uploads/broadcasts/' . $filename;
        }

        MessageTemplate::create([
            'user_id'    => Auth::id(),
            'title'      => $request->title,
            'send_mode'  => $mode,
            'message'    => $request->message,
            'image_path' => $imagePath,
        ]);

        return back()->with('success', 'Template pesan berhasil disimpan ke database.');
    }

    public function destroy($id)
    {
        $template = MessageTemplate::where('user_id', Auth::id())->findOrFail($id);

        if ($template->image_path && file_exists(public_path($template->image_path))) {
            @unlink(public_path($template->image_path));
        }

        $template->delete();

        return back()->with('success', 'Template pesan berhasil dihapus.');
    }
}