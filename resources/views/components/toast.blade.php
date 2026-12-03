@php
    $initialToast = null;
    if (session('error')) {
        $initialToast = ['type' => 'error', 'message' => session('error')];
    } elseif (session('success')) {
        $initialToast = ['type' => 'success', 'message' => session('success')];
    } elseif (session('info')) {
        $initialToast = ['type' => 'info', 'message' => session('info')];
    } elseif (session('status')) {
        $initialToast = ['type' => 'success', 'message' => session('status')];
    }
@endphp

<div
    x-data="{
        toast: @js($initialToast),
        timer: null,
        show(type, message) {
            this.toast = { type, message };
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.toast = null; }, 4500);
        },
        init() {
            if (this.toast) {
                this.timer = setTimeout(() => { this.toast = null; }, 4500);
            }
            window.addEventListener('notify', (e) => {
                if (e.detail && e.detail.message) {
                    this.show(e.detail.type || 'info', e.detail.message);
                }
            });
        }
    }"
    x-show="toast !== null"
    x-cloak
    role="status"
    class="fixed bottom-5 right-5 z-50 max-w-sm rounded-xl border px-4 py-3 shadow-lg flex items-start gap-3 no-print"
    :class="{
        'bg-rose-50 border-rose-200 text-rose-900': toast && toast.type === 'error',
        'bg-emerald-50 border-emerald-200 text-emerald-900': toast && toast.type === 'success',
        'bg-white border-slate-200 text-slate-900': !toast || toast.type === 'info'
    }"
>
    <p class="text-xs font-semibold leading-relaxed flex-1" x-text="toast ? toast.message : ''"></p>
    <button
        type="button"
        @click="toast = null"
        aria-label="Tutup notifikasi"
        class="text-slate-500 hover:text-slate-900 shrink-0 cursor-pointer"
    >
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 6 6 18" />
            <path d="m6 6 12 12" />
        </svg>
    </button>
</div>
