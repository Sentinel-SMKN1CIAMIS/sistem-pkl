<x-app-layout>
    <x-slot name="header">Jurnal Kegiatan PKL</x-slot>

    <style>
        .jurnal-header-container {
            display: flex !important;
            flex-direction: column !important;
            gap: 1rem !important;
        }
        .jurnal-photo-container {
            width: 100% !important;
            height: 192px !important;
            border-radius: 0.75rem !important;
            overflow: hidden !important;
            flex-shrink: 0 !important;
        }
        @media (min-width: 768px) {
            .jurnal-header-container {
                flex-direction: row !important;
                justify-content: space-between !important;
                align-items: center !important;
            }
            .jurnal-photo-container {
                width: 192px !important;
                height: 128px !important;
            }
        }
        .jurnal-cal-grid {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 1px;
        }
        .jurnal-cal-cell {
            min-height: 54px;
        }
        @media (min-width: 640px) {
            .jurnal-cal-cell {
                min-height: 78px;
            }
        }
        .jurnal-cal-status-text {
            font-size: 10.5px;
            line-height: 1.2;
        }
    </style>

    <div x-data="{ 
            selectedDate: '{{ \Carbon\Carbon::today()->format('Y-m-d') }}',
            imageModalOpen: false, 
            modalImageUrl: '' 
        }">
        
        <!-- Header & Top Actions -->
        <div class="mb-6 jurnal-header-container">
            <p class="text-slate-600 dark:text-slate-400 max-w-xl">Catat setiap aktivitas pengerjaan atau pembelajaran di industri sesuai format resmi.</p>
            <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto shrink-0 mt-4 sm:mt-0">
                <a href="{{ route('siswa.jurnal.export-preview') }}" target="_blank" class="w-full md:w-auto shrink-0 px-4 py-2 text-sm whitespace-nowrap bg-white dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-medium rounded-xl border border-slate-200 dark:border-slate-700 transition-all flex items-center justify-center gap-2 shadow-sm">
                    <i data-lucide="printer" class="w-4 h-4"></i>
                    Cetak Jurnal
                </a>
                <a href="{{ route('siswa.jurnal.portofolio') }}" target="_blank" class="w-full md:w-auto shrink-0 px-4 py-2 text-sm whitespace-nowrap bg-indigo-600 hover:bg-indigo-500 text-white font-medium rounded-xl shadow-lg shadow-indigo-500/25 transition-all flex items-center justify-center gap-2">
                    <i data-lucide="book" class="w-4 h-4"></i>
                    Cetak Portofolio
                </a>
                @if(auth()->user()->siswa?->status_pkl === 'selesai')
                <a href="{{ route('siswa.jurnal.sertifikat') }}" class="w-full md:w-auto shrink-0 px-4 py-2 text-sm whitespace-nowrap bg-amber-500 hover:bg-amber-400 text-white font-medium rounded-xl shadow-lg shadow-amber-500/25 transition-all flex items-center justify-center gap-2">
                    <i data-lucide="award" class="w-4 h-4"></i>
                    Cetak Sertifikat
                </a>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm flex items-center gap-3">
                <i data-lucide="check-circle" class="w-4 h-4"></i>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-sm flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-4 h-4"></i>
                {{ session('error') }}
            </div>
        @endif

        @if(!$hasAbsenToday && empty($isTodayRoutineOff))
            <div class="mb-6 p-4 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-500 dark:text-amber-400 text-sm flex items-center gap-3">
                <i data-lucide="info" class="w-4 h-4"></i>
                <div>
                    <span class="font-bold">Perhatian:</span> Anda belum melakukan absensi hari ini. Silakan melakukan 
                    <a href="{{ route('siswa.absensi.index') }}" class="underline font-semibold hover:text-amber-400 dark:hover:text-amber-300">absensi terlebih dahulu</a> 
                    agar tombol tambah jurnal untuk hari ini diaktifkan.
                </div>
            </div>
        @endif

        <!-- Calendar UI -->
        @php
            $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
            $currentMonthName = $months[$currentDate->month];
            $currentYear = $currentDate->year;
            
            $prevMonth = $currentDate->copy()->subMonth();
            $nextMonth = $currentDate->copy()->addMonth();
        @endphp

        <div class="glass-card p-4 sm:p-6 mb-6">
            <!-- Calendar Header -->
            <div class="flex items-center justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-slate-100 tracking-tight">
                        {{ $currentMonthName }} {{ $currentYear }}
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Pilih tanggal untuk melihat atau mengisi jurnal PKL</p>
                </div>
                <div class="inline-flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-900 p-1 shadow-xs shrink-0">
                    <a href="{{ route('siswa.jurnal.index', ['month' => $prevMonth->format('m'), 'year' => $prevMonth->format('Y')]) }}"
                       title="Bulan Sebelumnya"
                       class="p-1.5 text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition-colors">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ route('siswa.jurnal.index') }}"
                       class="px-3 py-1 text-xs font-semibold text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition-colors whitespace-nowrap">
                        Bulan Ini
                    </a>
                    <a href="{{ route('siswa.jurnal.index', ['month' => $nextMonth->format('m'), 'year' => $nextMonth->format('Y')]) }}"
                       title="Bulan Berikutnya"
                       class="p-1.5 text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition-colors">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>

            <!-- Minimalist Calendar Grid -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden bg-slate-200/70 dark:bg-slate-800/80">
                <!-- Weekday Header -->
                <div class="jurnal-cal-grid border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/90">
                    @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $idx => $day)
                        <div class="py-2.5 text-center text-[11px] font-semibold uppercase tracking-wider {{ $idx === 6 ? 'text-rose-500 dark:text-rose-400' : 'text-slate-500 dark:text-slate-400' }}">
                            {{ $day }}
                        </div>
                    @endforeach
                </div>

                <!-- Calendar Days -->
                <div class="jurnal-cal-grid">
                    @foreach($calendar as $dayData)
                        @if(!$dayData['is_current_month'])
                            <div class="jurnal-cal-cell bg-slate-50/70 dark:bg-slate-950/60"></div>
                        @else
                            @php
                                $statusMeta = [
                                    'approved' => ['dot' => 'bg-emerald-500', 'text' => 'text-emerald-700 dark:text-emerald-400', 'label' => 'Valid'],
                                    'pending' => ['dot' => 'bg-amber-500', 'text' => 'text-amber-700 dark:text-amber-400', 'label' => 'Menunggu'],
                                    'rejected' => ['dot' => 'bg-rose-500', 'text' => 'text-rose-700 dark:text-rose-400', 'label' => 'Revisi'],
                                    'belum_diisi' => ['dot' => 'bg-orange-500', 'text' => 'text-orange-700 dark:text-orange-400', 'label' => 'Belum Isi'],
                                    'akan_datang' => ['dot' => 'bg-slate-300 dark:bg-slate-600', 'text' => 'text-slate-400 dark:text-slate-500', 'label' => ''],
                                    'libur' => ['dot' => 'bg-blue-500', 'text' => 'text-blue-700 dark:text-blue-400', 'label' => 'Izin/Libur'],
                                    'libur_rutin' => ['dot' => 'bg-sky-500', 'text' => 'text-sky-700 dark:text-sky-400', 'label' => 'Libur Rutin'],
                                    'libur_nasional' => ['dot' => 'bg-rose-500', 'text' => 'text-rose-600 dark:text-rose-400', 'label' => 'Tgl Merah'],
                                    'terlewat' => ['dot' => 'bg-slate-400 dark:bg-slate-500', 'text' => 'text-slate-500 dark:text-slate-400', 'label' => 'Terlewat'],
                                ];
                                $meta = $statusMeta[$dayData['status']] ?? $statusMeta['belum_diisi'];
                                $isSunday = \Carbon\Carbon::parse($dayData['date'])->dayOfWeekIso === 7;
                                $isHolidayText = $isSunday || $dayData['status'] === 'libur_nasional';
                            @endphp

                            <button type="button"
                                @click="selectedDate = '{{ $dayData['date'] }}'; $nextTick(() => { document.getElementById('jurnal-detail-area')?.scrollIntoView({ behavior: 'smooth', block: 'start' }) })"
                                title="{{ \Carbon\Carbon::parse($dayData['date'])->isoFormat('dddd, D MMMM YYYY') }}{{ !empty($dayData['national_holiday']) ? ' — ' . $dayData['national_holiday']->nama : '' }}"
                                :class="selectedDate === '{{ $dayData['date'] }}' ? 'bg-blue-50/70 dark:bg-blue-950/40 ring-2 ring-inset ring-blue-600 dark:ring-blue-500 z-10' : 'bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800/70'"
                                class="jurnal-cal-cell relative p-1.5 sm:p-2.5 flex flex-col justify-between items-center sm:items-start text-left transition-colors cursor-pointer focus:outline-none">

                                <div class="w-full flex items-center justify-center sm:justify-between">
                                    @if($dayData['is_today'])
                                        <span class="w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-blue-600 text-white text-xs sm:text-sm font-bold inline-flex items-center justify-center tabular-nums shadow-xs">
                                            {{ $dayData['day'] }}
                                        </span>
                                    @else
                                        <span class="text-xs sm:text-sm font-semibold tabular-nums leading-6 sm:leading-7 {{ $dayData['status'] === 'akan_datang' ? 'text-slate-400 dark:text-slate-500' : ($isHolidayText ? 'text-rose-600 dark:text-rose-400' : 'text-slate-800 dark:text-slate-200') }}">
                                            {{ $dayData['day'] }}
                                        </span>
                                    @endif

                                    @if($dayData['is_today'])
                                        <span class="hidden md:inline-block text-[9px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Hari Ini</span>
                                    @endif
                                </div>

                                @if($meta['label'])
                                    <div class="w-full flex items-center justify-center sm:justify-start gap-1.5 mt-1">
                                        <span class="w-2 h-2 rounded-full shrink-0 {{ $meta['dot'] }}"></span>
                                        <span class="hidden sm:inline truncate jurnal-cal-status-text font-medium {{ $meta['text'] }}">
                                            {{ $meta['label'] }}
                                        </span>
                                    </div>
                                @else
                                    <span class="h-2"></span>
                                @endif
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>

            <!-- Minimalist Legend -->
            <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-2 mt-4 pt-4 border-t border-slate-200/70 dark:border-slate-800 text-[11px] text-slate-600 dark:text-slate-400">
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-blue-600"></span>Hari Ini</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Valid</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Menunggu</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Revisi / Tgl Merah</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-orange-500"></span>Belum Isi</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-400"></span>Terlewat</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-blue-500"></span>Izin/Sakit/Libur</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-sky-500"></span>Libur Rutin</span>
            </div>
        </div>

        <!-- Jurnal Details Area -->
        <div id="jurnal-detail-area" class="mt-6 min-h-[300px]">
            @foreach($calendar as $dayData)
                @if($dayData['is_current_month'])
                    <div x-show="selectedDate === '{{ $dayData['date'] }}'" 
                         style="display: none;" 
                         x-transition:enter="transition ease-out duration-300" 
                         x-transition:enter-start="opacity-0 translate-y-4" 
                         x-transition:enter-end="opacity-100 translate-y-0">
                        
                        @if($dayData['jurnal'])
                            @php $item = $dayData['jurnal']; @endphp
                            <!-- Render Jurnal Card -->
                            <div class="glass-card overflow-hidden group">
                                <div class="p-6 border-b border-slate-100 dark:border-slate-800/50 bg-slate-50/50 dark:bg-slate-800/20">
                                    <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider flex items-center gap-2">
                                        <i data-lucide="file-text" class="w-4 h-4 text-blue-500"></i> Detail Jurnal
                                    </h3>
                                </div>
                                <div class="p-6">
                                    <div class="flex flex-col md:flex-row justify-between gap-6">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-3 mb-3">
                                                <span class="text-sm font-bold text-blue-500 dark:text-blue-400">{{ \Carbon\Carbon::parse($item->tanggal)->isoFormat('dddd, D MMMM YYYY') }}</span>
                                                @php
                                                    $statusClasses = [
                                                        'pending' => 'bg-amber-500/10 text-amber-500 border-amber-500/20',
                                                        'approved' => 'bg-emerald-500/10 text-emerald-500 dark:text-emerald-400 border-emerald-500/20',
                                                        'rejected' => 'bg-red-500/10 text-red-500 dark:text-red-400 border-red-500/20'
                                                    ];
                                                    $statusLabels = [
                                                        'pending' => 'Menunggu Verifikasi',
                                                        'approved' => 'Valid',
                                                        'rejected' => 'Ditolak'
                                                    ];
                                                    $statusKey = $item->isRejected()
                                                        ? 'rejected'
                                                        : (($item->approval_status === 'approved' || $item->status === 'valid') ? 'approved' : ($item->approval_status ?? 'pending'));
                                                @endphp
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] uppercase font-bold border {{ $statusClasses[$statusKey] }}">
                                                    {{ $statusLabels[$statusKey] }}
                                                </span>
                                            </div>
                                             <h3 class="text-xl font-black text-slate-900 dark:text-slate-100 mb-2 uppercase tracking-wide decoration-blue-500 underline underline-offset-8 decoration-2">
                                                {{ $item->deskripsi_pekerjaan }}
                                             </h3>
                                            <div class="flex items-center gap-2 mb-4 mt-4 flex-wrap">
                                                <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-400 font-medium shadow-sm">
                                                    {{ $item->kompetensi?->nama ?? 'Tidak Ada Kompetensi' }}
                                                </span>
                                                @if($item->tujuanPembelajaran)
                                                    <span class="px-2 py-0.5 rounded bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700 text-xs text-blue-600 dark:text-blue-300 font-medium shadow-sm">
                                                        TP: {{ $item->tujuanPembelajaran->tp ?? $item->tujuanPembelajaran->nama }}
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="prose prose-sm dark:prose-invert max-w-none mt-4 text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl border border-slate-100 dark:border-slate-700/50">
                                                {!! nl2br(e($item->catatan)) !!}
                                            </div>
                                        </div>
                                        
                                        @if($item->foto_path)
                                            <button type="button" 
                                                    @click="modalImageUrl = '{{ asset('storage/' . $item->foto_path) }}'; imageModalOpen = true" 
                                                    class="jurnal-photo-container border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden group/photo cursor-zoom-in relative bg-slate-100 dark:bg-slate-800">
                                                <img src="{{ asset('storage/' . $item->foto_path) }}" alt="Foto Kegiatan" class="w-full h-full object-cover transition-transform duration-300 group-hover/photo:scale-105">
                                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover/photo:opacity-100 transition-opacity flex items-center justify-center">
                                                    <i data-lucide="zoom-in" class="w-6 h-6 text-white"></i>
                                                </div>
                                            </button>
                                        @endif
                                    </div>
                                    
                                    <div class="flex flex-row justify-end gap-3 mt-6 pt-4 border-t border-slate-100 dark:border-slate-700/50">
                                        @if($statusKey === 'rejected')
                                            <a href="{{ route('siswa.jurnal.edit', $item) }}" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-xl transition-colors flex items-center gap-2 text-sm shadow-sm">
                                                <i data-lucide="edit-3" class="w-4 h-4"></i> Revisi Jurnal
                                            </a>
                                        @elseif($statusKey === 'pending')
                                            <a href="{{ route('siswa.jurnal.edit', $item) }}" class="px-4 py-2 bg-slate-100 hover:bg-blue-50 dark:bg-slate-800 dark:hover:bg-blue-900/20 text-slate-600 hover:text-blue-600 dark:text-slate-300 dark:hover:text-blue-400 font-medium rounded-xl transition-colors flex items-center gap-2 text-sm border border-slate-200 dark:border-slate-700 hover:border-blue-200 dark:hover:border-blue-800">
                                                <i data-lucide="edit-3" class="w-4 h-4"></i> Edit
                                            </a>
                                            <form action="{{ route('siswa.jurnal.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus jurnal ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-4 py-2 bg-slate-100 hover:bg-red-50 dark:bg-slate-800 dark:hover:bg-red-900/20 text-slate-600 hover:text-red-600 dark:text-slate-300 dark:hover:text-red-400 font-medium rounded-xl transition-colors flex items-center gap-2 text-sm border border-slate-200 dark:border-slate-700 hover:border-red-200 dark:hover:border-red-800">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i> Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                    
                                    @if($item->approval_notes)
                                        <div class="mt-4 space-y-3">
                                            <div class="p-4 rounded-xl bg-slate-100 dark:bg-slate-900/50 border border-slate-200/50 dark:border-slate-700/50 text-sm text-slate-700 dark:text-slate-300">
                                                <div class="flex items-center gap-2 font-bold mb-2 text-slate-800 dark:text-slate-200">
                                                    <i data-lucide="message-square" class="w-4 h-4 text-blue-500"></i> Catatan Evaluasi:
                                                </div>
                                                <p class="italic leading-relaxed">"{{ $item->approval_notes }}"</p>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @else
                            <!-- Empty State -->
                            <div class="glass-card p-8 md:p-12 text-center border-dashed border-2 border-slate-300 dark:border-slate-700">
                                <div class="w-20 h-20 bg-slate-100 dark:bg-slate-800 rounded-full flex items-center justify-center mx-auto mb-6 shadow-sm border border-slate-200 dark:border-slate-700/50">
                                    @if($dayData['status'] === 'akan_datang')
                                        <i data-lucide="calendar" class="w-10 h-10 text-slate-400"></i>
                                    @elseif($dayData['status'] === 'libur_rutin')
                                        <i data-lucide="calendar-off" class="w-10 h-10 text-sky-500"></i>
                                    @elseif($dayData['status'] === 'libur')
                                        <i data-lucide="user-x" class="w-10 h-10 text-blue-400"></i>
                                    @else
                                        <i data-lucide="edit-3" class="w-10 h-10 text-orange-400"></i>
                                    @endif
                                </div>
                                
                                <h3 class="text-xl font-bold text-slate-800 dark:text-slate-200 mb-2">
                                    {{ \Carbon\Carbon::parse($dayData['date'])->isoFormat('dddd, D MMMM YYYY') }}
                                </h3>
                                
                                @if($dayData['status'] === 'akan_datang')
                                    <p class="text-slate-500 dark:text-slate-400 mb-0">Tanggal ini belum tiba. Anda belum bisa mengisi jurnal.</p>
                                @elseif($dayData['status'] === 'libur_nasional')
                                    <p class="text-slate-500 dark:text-slate-400 mb-2">
                                        Tanggal Merah Nasional: <span class="font-bold text-rose-600 dark:text-rose-400">{{ $dayData['national_holiday']->nama ?? 'Libur Nasional' }}</span>. Jurnal tidak wajib diisi.
                                    </p>
                                    <p class="text-xs text-slate-400">Jika DUDI Anda tetap beroperasi pada tanggal merah ini, Anda tetap dapat absen masuk dan mengisi jurnal seperti biasa.</p>
                                @elseif($dayData['status'] === 'libur_rutin')
                                    <p class="text-slate-500 dark:text-slate-400 mb-2">Tanggal ini adalah jadwal <span class="font-bold text-sky-500">Libur Rutin DUDI</span> Anda. Jurnal tidak wajib diisi.</p>
                                    <p class="text-xs text-slate-400">Jika tetap masuk kerja / lembur pada tanggal ini, silakan lakukan absensi masuk terlebih dahulu.</p>
                                @elseif($dayData['status'] === 'libur')
                                    <p class="text-slate-500 dark:text-slate-400 mb-0">Anda sedang <span class="font-bold uppercase text-blue-500">{{ $dayData['absensi']->status ?? '' }}</span> pada tanggal ini. Jurnal tidak wajib diisi.</p>
                                @else
                                    <p class="text-slate-500 dark:text-slate-400 mb-6 max-w-md mx-auto">Anda belum mengisi catatan aktivitas jurnal PKL pada tanggal ini.</p>
                                    
                                    @php
                                        $diffInDays = \Carbon\Carbon::parse($dayData['date'])->diffInDays(\Carbon\Carbon::today(), false);
                                        $isAllowedBackdate = $diffInDays >= 0 && $diffInDays <= $maxBackdateDays;
                                        $isTodayStr = $dayData['date'] === \Carbon\Carbon::today()->format('Y-m-d');
                                    @endphp
                                    
                                    @if($isTodayStr)
                                        @if($hasAbsenToday)
                                            <a href="{{ route('siswa.jurnal.create', ['date' => $dayData['date']]) }}" class="inline-flex px-6 py-3 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl shadow-lg shadow-blue-500/25 transition-all items-center gap-2 hover:-translate-y-0.5">
                                                <i data-lucide="plus" class="w-4 h-4"></i>
                                                Isi Jurnal Sekarang
                                            </a>
                                        @else
                                            <div class="flex flex-col items-center gap-4">
                                                <div class="inline-flex items-center gap-2 p-3 bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400 rounded-xl border border-amber-200 dark:border-amber-800/50 text-sm font-medium">
                                                    <i data-lucide="info" class="w-4 h-4"></i>
                                                    <span>Silakan absensi hari ini terlebih dahulu untuk mengisi jurnal.</span>
                                                </div>
                                                <a href="{{ route('siswa.absensi.index') }}" class="inline-flex px-6 py-2.5 bg-amber-500 hover:bg-amber-400 text-white font-bold rounded-xl shadow-lg shadow-amber-500/25 transition-all items-center gap-2 hover:-translate-y-0.5">
                                                    <i data-lucide="calendar-check" class="w-4 h-4"></i>
                                                    Absensi
                                                </a>
                                            </div>
                                        @endif
                                    @elseif($isAllowedBackdate)
                                        <div x-data="{ showLiburForm: false }" class="flex flex-col items-center gap-3">
                                            <div class="flex flex-wrap items-center justify-center gap-3">
                                                <a href="{{ route('siswa.jurnal.create', ['date' => $dayData['date']]) }}" class="inline-flex px-6 py-3 bg-orange-500 hover:bg-orange-400 text-white font-bold rounded-xl shadow-lg shadow-orange-500/25 transition-all items-center gap-2 hover:-translate-y-0.5">
                                                    <i data-lucide="plus" class="w-4 h-4"></i>
                                                    Isi Jurnal Susulan
                                                </a>
                                                @if(!$dayData['absensi'])
                                                    <button type="button" @click="showLiburForm = !showLiburForm"
                                                            class="inline-flex px-5 py-3 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl shadow-sm transition-colors items-center gap-2 cursor-pointer">
                                                        <i data-lucide="calendar-off" class="w-4 h-4"></i>
                                                        Tandai Libur DUDI
                                                    </button>
                                                @endif
                                            </div>
                                            <p class="text-xs text-slate-400">Sisa waktu susulan: {{ $maxBackdateDays - $diffInDays }} hari lagi</p>

                                            @if(!$dayData['absensi'])
                                                <form x-show="showLiburForm" x-cloak action="{{ route('siswa.absensi.submit-absence-request') }}" method="POST"
                                                      class="w-full max-w-md mt-2 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-left space-y-3">
                                                    @csrf
                                                    <input type="hidden" name="tanggal" value="{{ $dayData['date'] }}">
                                                    <input type="hidden" name="status" value="libur">
                                                    <div>
                                                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Alasan Libur (min. 10 karakter)</label>
                                                        <input type="text" name="alasan" required minlength="10"
                                                               placeholder="Contoh: Libur DUDI / Off shift mingguan"
                                                               class="w-full px-3 py-2 text-xs bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-200">
                                                    </div>
                                                    <button type="submit" class="w-full py-2 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition-colors cursor-pointer">
                                                        Simpan Keterangan Libur
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        <div class="inline-flex items-center gap-2 p-3 bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 rounded-xl border border-red-200 dark:border-red-800/50 text-sm font-medium">
                                            <i data-lucide="x-circle" class="w-4 h-4"></i>
                                            <span>Batas waktu pengisian jurnal ({{ $maxBackdateDays }} hari) sudah lewat.</span>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        @endif
                        
                    </div>
                @endif
            @endforeach
        </div>

        <!-- Image Modal -->
        <template x-teleport="body">
            <div x-show="imageModalOpen" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 style="display: none;" 
                 class="fixed inset-0 z-[100] flex flex-col items-center justify-center bg-slate-900/60 backdrop-blur-md p-4 sm:p-6 md:p-8 cursor-zoom-out"
                 @click="imageModalOpen = false"
                 @keydown.escape.window="imageModalOpen = false">
                
                <div @click.stop
                     class="relative max-w-5xl w-full max-h-[90vh] flex flex-col items-center justify-center cursor-default">
                     
                    <button @click="imageModalOpen = false" 
                            class="absolute -top-12 right-0 md:-top-4 md:-right-12 z-50 p-2.5 text-white bg-slate-800/80 hover:bg-red-600 border border-slate-700/50 rounded-full shadow-xl transition-all duration-200 hover:scale-110 focus:outline-none focus:ring-2 focus:ring-red-500"
                            title="Tutup (Esc)">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                    
                    <div class="w-full h-full flex items-center justify-center bg-slate-900/20 border border-white/5 rounded-3xl p-2 shadow-2xl overflow-hidden">
                        <img :src="modalImageUrl" 
                             class="max-w-full max-h-[75vh] md:max-h-[80vh] rounded-2xl object-contain shadow-inner selection:bg-transparent"
                             alt="Foto Bukti Kegiatan">
                    </div>

                    <div class="mt-4 flex gap-3">
                        <a :href="modalImageUrl" 
                           target="_blank" 
                           class="px-4 py-2 bg-slate-800/80 hover:bg-slate-700 text-slate-200 hover:text-white text-xs font-semibold rounded-xl border border-slate-700/50 transition-all flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                            Buka di Tab Baru
                        </a>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-app-layout>
