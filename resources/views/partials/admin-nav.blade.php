@if(Auth::user()->isAdmin())
    @php($pendingUsers = \App\Models\User::where('status', \App\Models\User::STATUS_PENDING)->count())
    <a href="/users" class="px-4 py-2 text-sm font-semibold rounded-lg {{ request()->is('users') ? 'bg-green-600 text-white' : 'text-gray-600 hover:bg-gray-100 transition' }}">
        Pengguna
        @if($pendingUsers > 0)
            <span class="ml-1 px-1.5 py-0.5 text-[11px] font-bold rounded-full bg-red-600 text-white" title="Menunggu persetujuan">{{ $pendingUsers }}</span>
        @endif
    </a>
@endif
