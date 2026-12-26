<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ContactGroup;
use App\Services\SpreadsheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::id();

        $groups = ContactGroup::withCount('contacts')
            ->where('user_id', $userId)
            ->orderBy('name')
            ->get();

        $totalAllContacts = Contact::where('user_id', $userId)->count();
        $totalUngrouped   = Contact::where('user_id', $userId)->whereNull('contact_group_id')->count();

        // Jumlah kontak berlebih, yaitu kontak yang nomornya sudah dipakai kontak lain
        $duplicateCount = $totalAllContacts
            - Contact::where('user_id', $userId)->distinct()->count('phone');

        $query = Contact::with('group')->where('user_id', $userId);

        if ($request->boolean('duplicates')) {
            $query->whereIn('phone', $this->duplicatePhones($userId))->orderBy('phone');
        }

        if ($request->filled('group_id')) {
            if ($request->group_id === 'none') {
                $query->whereNull('contact_group_id');
            } else {
                $query->where('contact_group_id', $request->group_id);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('member_no', 'like', "%{$search}%")
                  ->orWhere('fr_name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $contacts = $query->orderBy('id', 'desc')->paginate(25)->withQueryString();

        return view('contacts', compact('groups', 'contacts', 'totalAllContacts', 'totalUngrouped', 'duplicateCount'));
    }

    public function storeGroup(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
        ]);

        ContactGroup::create([
            'user_id'     => Auth::id(),
            'name'        => $request->name,
            'description' => $request->description,
        ]);

        return back()->with('success', 'Kelompok kontak baru berhasil dibuat.');
    }

    public function destroyGroup($id)
    {
        $userId = Auth::id();
        $group  = ContactGroup::where('user_id', $userId)->findOrFail($id);

        Contact::where('user_id', $userId)
            ->where('contact_group_id', $group->id)
            ->update(['contact_group_id' => null]);

        $group->delete();

        return back()->with('success', 'Kelompok kontak dihapus (data kontak tetap tersimpan).');
    }

    public function storeContact(Request $request)
    {
        $data = $this->validateContact($request);
        if ($data === null) {
            return back()->with('error', 'Nomor HP tidak valid.');
        }

        if ($existing = $this->findByPhone($data['phone'])) {
            return back()->with('error', "Nomor +{$data['phone']} sudah terdaftar atas nama {$existing->name}.");
        }

        Contact::create($data + ['user_id' => Auth::id()]);

        return back()->with('success', 'Kontak baru berhasil disimpan.');
    }

    public function updateContact(Request $request, $id)
    {
        $contact = Contact::where('user_id', Auth::id())->findOrFail($id);

        $data = $this->validateContact($request);
        if ($data === null) {
            return back()->with('error', 'Nomor HP tidak valid.');
        }

        if ($existing = $this->findByPhone($data['phone'], $contact->id)) {
            return back()->with('error', "Nomor +{$data['phone']} sudah terdaftar atas nama {$existing->name}.");
        }

        $contact->update($data);

        return back()->with('success', 'Kontak berhasil diperbarui.');
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'contact_ids'   => 'required|array|min:1',
            'contact_ids.*' => 'integer',
            'action'        => 'required|in:move_group,delete',
            'target_group'  => 'nullable|string',
        ]);

        $userId = Auth::id();
        $query  = Contact::where('user_id', $userId)->whereIn('id', $request->contact_ids);

        if ($request->action === 'delete') {
            $deleted = $query->delete();
            return back()->with('success', "{$deleted} kontak terpilih berhasil dihapus.");
        }

        $groupId = null;
        if ($request->filled('target_group') && $request->target_group !== 'none') {
            $group   = ContactGroup::where('user_id', $userId)->find($request->target_group);
            $groupId = $group?->id;
        }

        $updated = $query->update(['contact_group_id' => $groupId]);

        return back()->with('success', "{$updated} kontak terpilih berhasil dimasukkan/diperbarui kelompoknya.");
    }

    public function import(Request $request)
    {
        $request->validate([
            'file'             => 'required|file|mimes:xlsx,csv,txt|max:5120',
            'contact_group_id' => 'nullable|integer',
            'group_by_fr'      => 'nullable|boolean',
        ]);

        $userId = Auth::id();
        $file   = $request->file('file');
        $rows   = SpreadsheetReader::readRows($file->getRealPath(), $file->getClientOriginalExtension());

        if (count($rows) < 2) {
            return back()->with('error', 'File kosong atau tidak memiliki baris data.');
        }

        // Pindai 15 baris pertama untuk menemukan baris header yang memuat kolom Hp / Phone / WA
        $headerRowIndex = null;
        $idxMember      = null;
        $idxName        = null;
        $idxFr          = null;
        $idxAddress     = null;
        $idxPhone       = null;

        $scanLimit = min(15, count($rows));
        for ($r = 0; $r < $scanLimit; $r++) {
            $candidateHeaders = array_map(fn($h) => strtolower(trim((string) $h)), $rows[$r]);
            $foundPhone = $this->findColumnIndex($candidateHeaders, ['hp', 'no hp', 'telepon', 'wa', 'whatsapp', 'phone']);

            if ($foundPhone !== null) {
                $headerRowIndex = $r;
                $idxPhone       = $foundPhone;
                $idxMember      = $this->findColumnIndex($candidateHeaders, ['no member', 'member', 'no_member']);
                $idxName        = $this->findColumnIndex($candidateHeaders, ['nama donatur', 'nama', 'name', 'pelanggan']);
                $idxFr          = $this->findColumnIndex($candidateHeaders, ['nama fr', 'fr', 'kategori', 'grup']);
                $idxAddress     = $this->findColumnIndex($candidateHeaders, ['alamat pengambilan', 'alamat', 'address']);
                break;
            }
        }

        if ($headerRowIndex === null || $idxPhone === null) {
            return back()->with('error', 'Kolom nomor HP ("Hp" / "Phone" / "WA") tidak ditemukan pada 15 baris pertama file.');
        }

        $defaultGroupId = null;
        if ($request->filled('contact_group_id')) {
            $grp            = ContactGroup::where('user_id', $userId)->find($request->contact_group_id);
            $defaultGroupId = $grp?->id;
        }

        $groupByFr  = $request->boolean('group_by_fr');
        $groupCache = [];
        $created    = 0;
        $updated    = 0;
        $repeated   = 0;
        $seenPhones = [];

        // Kontak lama per nomor HP. Jika nomornya sudah ganda, kontak tertua yang dipakai.
        $existingContacts = Contact::where('user_id', $userId)->orderBy('id', 'desc')->get()->keyBy('phone');

        // Mulai baca data dari baris tepat di bawah header
        for ($i = $headerRowIndex + 1; $i < count($rows); $i++) {
            $row      = $rows[$i];
            $rawPhone = $row[$idxPhone] ?? '';
            $phone    = self::normalizePhone((string) $rawPhone);

            // Otomatis melewati baris kosong atau baris total di bagian bawah Excel
            if (strlen($phone) < 9) {
                continue;
            }

            // Nomor yang muncul lagi di file yang sama: baris pertama yang dipakai
            if (isset($seenPhones[$phone])) {
                $repeated++;
                continue;
            }
            $seenPhones[$phone] = true;

            $name = ($idxName !== null && !empty(trim((string) ($row[$idxName] ?? ''))))
                ? trim((string) $row[$idxName])
                : 'Tanpa Nama';

            $memberNo = ($idxMember !== null) ? trim((string) ($row[$idxMember] ?? '')) : null;
            $frName   = ($idxFr !== null) ? trim((string) ($row[$idxFr] ?? '')) : null;
            $address  = ($idxAddress !== null) ? trim((string) ($row[$idxAddress] ?? '')) : null;

            $assignedGroupId = $defaultGroupId;

            if ($groupByFr && !empty($frName)) {
                $key = strtolower($frName);
                if (!isset($groupCache[$key])) {
                    $existingGroup = ContactGroup::firstOrCreate(
                        ['user_id' => $userId, 'name' => $frName],
                        ['description' => 'Kelompok otomatis dari kolom Nama Fr']
                    );
                    $groupCache[$key] = $existingGroup->id;
                }
                $assignedGroupId = $groupCache[$key];
            }

            $data = [
                'contact_group_id' => $assignedGroupId,
                'member_no'        => $memberNo ?: null,
                'name'             => $name,
                'fr_name'          => $frName ?: null,
                'address'          => $address ?: null,
            ];

            if ($existing = $existingContacts->get($phone)) {
                // Kolom yang kosong di file tidak menghapus data lama
                if ($name === 'Tanpa Nama') {
                    unset($data['name']);
                }
                $existing->update(array_filter($data, fn ($value) => $value !== null));
                $updated++;
                continue;
            }

            Contact::create($data + ['user_id' => $userId, 'phone' => $phone]);
            $created++;
        }

        $message = "Impor selesai: {$created} kontak baru, {$updated} kontak lama diperbarui.";
        if ($repeated > 0) {
            $message .= " {$repeated} baris dilewati karena nomornya berulang di dalam file.";
        }

        return back()->with('success', $message);
    }

    // Gabungkan kontak bernomor sama: kontak tertua dipertahankan, kolom kosongnya diisi dari duplikatnya
    public function mergeDuplicates()
    {
        $userId = Auth::id();

        $removed = DB::transaction(function () use ($userId) {
            $removed = 0;
            $groups = Contact::where('user_id', $userId)
                ->whereIn('phone', $this->duplicatePhones($userId))
                ->orderBy('id')
                ->get()
                ->groupBy('phone');

            foreach ($groups as $contacts) {
                $keep = $contacts->shift();

                foreach (['contact_group_id', 'member_no', 'fr_name', 'address'] as $field) {
                    $keep->$field = $keep->$field ?: $contacts->pluck($field)->filter()->first();
                }
                if ($keep->name === 'Tanpa Nama') {
                    $keep->name = $contacts->pluck('name')->first(fn ($name) => $name !== 'Tanpa Nama', $keep->name);
                }
                $keep->save();

                $removed += Contact::whereIn('id', $contacts->pluck('id'))->delete();
            }

            return $removed;
        });

        return redirect('/contacts')->with('success', "{$removed} kontak ganda berhasil digabungkan.");
    }

    public function destroyContact($id)
    {
        $contact = Contact::where('user_id', Auth::id())->findOrFail($id);
        $contact->delete();

        return back()->with('success', 'Kontak berhasil dihapus.');
    }

    private function findByPhone(string $phone, ?int $exceptId = null): ?Contact
    {
        return Contact::where('user_id', Auth::id())
            ->where('phone', $phone)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->first();
    }

    private function duplicatePhones(int $userId)
    {
        return Contact::where('user_id', $userId)
            ->groupBy('phone')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('phone');
    }

    // Mengembalikan data siap simpan, atau null jika nomor HP tidak valid
    private function validateContact(Request $request): ?array
    {
        $request->validate([
            'contact_group_id' => 'nullable|integer',
            'member_no'        => 'nullable|string|max:50',
            'name'             => 'required|string|max:150',
            'fr_name'          => 'nullable|string|max:100',
            'address'          => 'nullable|string',
            'phone'            => 'required|string|max:25',
        ]);

        $phone = self::normalizePhone($request->phone);
        if (strlen($phone) < 9) {
            return null;
        }

        $groupId = null;
        if ($request->filled('contact_group_id')) {
            $group   = ContactGroup::where('user_id', Auth::id())->find($request->contact_group_id);
            $groupId = $group?->id;
        }

        return [
            'contact_group_id' => $groupId,
            'member_no'        => $request->member_no,
            'name'             => $request->name,
            'fr_name'          => $request->fr_name,
            'address'          => $request->address,
            'phone'            => $phone,
        ];
    }

    private function findColumnIndex(array $headers, array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            $pos = array_search($candidate, $headers, true);
            if ($pos !== false) {
                return $pos;
            }
        }
        return null;
    }

    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', trim($raw));
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }
        return $digits;
    }
}