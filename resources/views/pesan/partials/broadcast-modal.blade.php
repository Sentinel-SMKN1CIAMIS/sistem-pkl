{{-- Shared Broadcast Modal --}}
@php
    $isAdminBroadcast = in_array(auth()->user()->activeWorkspace(), ['pokja', 'super_admin'], true);
    $broadcastScopeText = $isAdminBroadcast
        ? 'semua pengguna aktif'
        : 'semua siswa bimbingan Anda';
@endphp
<div id="broadcastModal" class="hidden fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/70 backdrop-blur-sm p-4">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl w-full max-w-md p-6">
        <h3 class="font-bold text-slate-800 dark:text-slate-100 mb-1">Broadcast Pesan</h3>
        <p class="text-xs text-slate-400 mb-4">Pesan akan dikirim ke <strong>{{ $broadcastScopeText }}</strong> sekaligus.</p>
        <form action="{{ route('pesan.broadcast') }}" method="POST"
              onsubmit="const btn = this.querySelector('button[type=submit]'); if (btn.disabled) return false; btn.disabled = true; btn.classList.add('opacity-60', 'cursor-not-allowed'); btn.textContent = 'Mengirim...';">
            @csrf
            <textarea name="isi" rows="4" required
                      class="w-full px-4 py-3 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-blue-500 outline-none resize-none"
                      placeholder="Tulis pesan broadcast di sini..."></textarea>
            <div class="flex gap-3 mt-4 justify-end">
                <button type="button" onclick="document.getElementById('broadcastModal').classList.add('hidden')"
                        class="px-4 py-2 text-sm rounded-xl border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 text-sm rounded-xl bg-blue-600 text-white font-bold hover:bg-blue-700 transition-colors flex items-center gap-2 cursor-pointer">
                    <i data-lucide="send" class="w-4 h-4"></i> Kirim Broadcast
                </button>
            </div>
        </form>
    </div>
</div>
