<label for="{{ $name }}" class="block text-sm font-medium text-gray-700 mb-1">{{ $label }}</label>
<div class="relative">
    <input type="password" id="{{ $name }}" name="{{ $name }}" required placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}"
        class="w-full rounded-lg border border-gray-300 pl-3.5 pr-12 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
    <button type="button" data-toggle-password="{{ $name }}" aria-label="Lihat kata sandi" title="Lihat kata sandi" aria-controls="{{ $name }}"
        class="absolute inset-y-0 right-0 w-11 flex items-center justify-center rounded-r-lg text-gray-400 hover:text-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500">
        <svg data-icon-show class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
        </svg>
        <svg data-icon-hide class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/>
        </svg>
    </button>
</div>
