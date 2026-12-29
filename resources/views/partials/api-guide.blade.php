@php($apiUrl = url('/api/v1/send-message'))
<details class="mt-5 rounded-lg border border-gray-200 p-4">
    <summary class="cursor-pointer text-sm font-semibold text-gray-800">Cara mengirim pesan dari aplikasi lain</summary>
    <div class="mt-3 space-y-3 text-sm text-gray-600">
        <p>Kirim request <strong>POST</strong> ke alamat di bawah dengan API key perangkat. Pesan terkirim dari nomor pemilik key itu dan tercatat di Riwayat.</p>
        <pre class="overflow-x-auto rounded-md bg-gray-900 text-gray-100 p-3 text-xs">{{ $apiUrl }}</pre>

        <p class="font-semibold text-gray-700">Contoh cURL</p>
        <pre class="overflow-x-auto rounded-md bg-gray-900 text-gray-100 p-3 text-xs">curl -X POST "{{ $apiUrl }}" \
  -H "X-API-KEY: API_KEY_PERANGKAT" \
  -H "Content-Type: application/json" \
  -d '{"target_number":"08123456789","message":"Halo dari aplikasi"}'</pre>

        <p class="font-semibold text-gray-700">Contoh Google Apps Script</p>
        <pre class="overflow-x-auto rounded-md bg-gray-900 text-gray-100 p-3 text-xs">function kirimWhatsApp(nomor, pesan) {
  const respons = UrlFetchApp.fetch('{{ $apiUrl }}', {
    method: 'post',
    contentType: 'application/json',
    headers: { 'X-API-KEY': 'API_KEY_PERANGKAT' },
    payload: JSON.stringify({ target_number: nomor, message: pesan }),
    muteHttpExceptions: true
  });
  return JSON.parse(respons.getContentText());
}</pre>

        <p>Simpan key di server aplikasi, bukan di halaman web yang bisa dilihat pengunjung. Siapa pun yang memegang key bisa mengirim pesan dari nomor Anda.</p>
        @if(str_ends_with(request()->getHost(), '.trycloudflare.com'))
            <p class="text-amber-700">Alamat <strong>trycloudflare.com</strong> berubah setiap kali tunnel dimulai ulang. Perbarui alamat di aplikasi Anda saat itu terjadi.</p>
        @endif
    </div>
</details>
