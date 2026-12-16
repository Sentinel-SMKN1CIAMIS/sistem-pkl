<x-app-layout>
    <x-slot name="header">Pesan</x-slot>

    <style>
        .pesan-shell {
            height: calc(100vh - 14.5rem);
            height: calc(100dvh - 14.5rem);
        }
        @media (min-width: 768px) {
            .pesan-shell {
                height: calc(100vh - 12rem);
            }
        }
    </style>

    <div class="pesan-shell flex flex-col md:flex-row gap-0 rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 shadow-sm">

        {{-- Panel Kiri: Daftar Kontak + Pencarian WhatsApp-style --}}
        @include('pesan.partials.sidebar', ['kontakWithMeta' => $kontakWithMeta, 'activeUserId' => null, 'mobileHidden' => false])

        {{-- Panel Kanan: Placeholder saat tidak ada chat aktif --}}
        <div class="flex-1 flex flex-col items-center justify-center bg-slate-50 dark:bg-slate-800/50">
            <div class="text-center text-slate-400 dark:text-slate-500">
                <i data-lucide="message-circle" class="w-16 h-16 mx-auto mb-4 opacity-30"></i>
                <p class="font-semibold text-lg">Pilih percakapan</p>
                <p class="text-sm mt-1">Klik salah satu kontak di sebelah kiri untuk mulai mengobrol.</p>
            </div>
        </div>

    </div>

    @include('pesan.partials.broadcast-modal')

    @if(session('success'))
        <div class="fixed bottom-6 right-6 z-50 bg-emerald-500 text-white px-5 py-3 rounded-xl shadow-lg text-sm font-medium flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4"></i> {{ session('success') }}
        </div>
    @endif

</x-app-layout>
