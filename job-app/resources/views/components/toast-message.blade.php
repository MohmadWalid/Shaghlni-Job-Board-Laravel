{{--
    Flash message banner (success / error / first validation error).

    The type and text are resolved in PHP, never interpolated into JavaScript:
    a message containing a quote (e.g. "don't") would otherwise break the Alpine
    expression or allow script injection. Errors stay until dismissed so the
    user has time to read them; success messages hide after a few seconds.
--}}
@php
    $message = session('success') ?? session('error') ?? $errors->first();
    $isSuccess = session()->has('success');
@endphp

@if (filled($message))
    <div x-data="{ show: true }"
        @if ($isSuccess) x-init="setTimeout(() => show = false, 5000)" @endif
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        role="{{ $isSuccess ? 'status' : 'alert' }}"
        @class([
            'mb-6 flex items-start gap-3 rounded-xl border px-5 py-4 shadow-lg backdrop-blur-sm',
            'border-emerald-500/40 bg-emerald-950/60 text-emerald-100' => $isSuccess,
            'border-red-500/40 bg-red-950/60 text-red-100' => ! $isSuccess,
        ])>

        @if ($isSuccess)
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-emerald-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
        @else
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-red-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
            </svg>
        @endif

        <p class="flex-1 text-sm font-medium leading-relaxed">{{ $message }}</p>

        <button type="button" @click="show = false" aria-label="Dismiss message"
            class="-m-1 rounded-md p-1 opacity-70 transition hover:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40">
            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path d="M14.348 14.849a1.2 1.2 0 01-1.697 0L10 11.897l-2.651 2.952a1.2 1.2 0 11-1.697-1.697L8.303 10l-2.951-2.651a1.2 1.2 0 011.697-1.697L10 8.303l2.651-2.951a1.2 1.2 0 011.697 1.697L11.697 10l2.951 2.651a1.2 1.2 0 010 1.698z" />
            </svg>
        </button>
    </div>
@endif
