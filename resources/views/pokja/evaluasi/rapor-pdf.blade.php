<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rapor Evaluasi PKL - {{ $siswa->nama_lengkap }}</title>
    <style>
        @page { size: A4 portrait; margin: 22px 28px; }
    </style>
</head>
<body>
    @include('pdf.partials.kop-surat')

    <div class="doc-header">
        <h2>Rapor Evaluasi Praktik Kerja Lapangan (PKL)</h2>
        <div class="doc-sub">Laporan Progres Kehadiran, Jurnal Kegiatan, dan Laporan Akhir Siswa</div>
    </div>

    <table class="meta-box">
        <tr>
            <td class="meta-label">Nama Lengkap</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><strong>{{ $siswa->nama_lengkap }}</strong></td>
            <td class="meta-label">Tempat PKL (DUDI)</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><strong>{{ $siswa->dudi?->nama ?? 'Belum Penempatan' }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">NIS</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $siswa->nis }}</td>
            <td class="meta-label">Alamat DUDI</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $siswa->dudi?->alamat ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Kelas / Jurusan</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $siswa->kelas }} ({{ $siswa->konsentrasiKeahlian?->nama ?? '-' }})</td>
            <td class="meta-label">Pembimbing Sekolah</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $siswa->pembimbingSekolah?->nama_lengkap ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Tahun Ajaran</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $siswa->tahun_ajaran ?? '-' }}</td>
            <td class="meta-label">Pembimbing DUDI</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $siswa->pembimbingDudi?->nama_lengkap ?? $siswa->pembimbing_dudi_nama ?? '-' }}</td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">Total Kehadiran (Hadir)</div>
                <div class="kpi-value">{{ $absensiStats['hadir'] }} Hari</div>
                <div class="muted">Sakit: {{ $absensiStats['sakit'] }} &bull; Izin: {{ $absensiStats['izin'] }} &bull; Alpa: {{ $absensiStats['alpha'] }} &bull; Libur: {{ $absensiStats['libur'] }}</div>
            </td>
            <td class="kpi-card green">
                <div class="kpi-label">Jurnal Tervalidasi</div>
                <div class="kpi-value" style="color:#059669;">{{ $jurnalStats['valid'] }} / {{ $jurnalStats['total'] }}</div>
                <div class="muted">Menunggu: {{ $jurnalStats['pending'] }} &bull; Revisi/Ditolak: {{ $jurnalStats['rejected'] }}</div>
            </td>
            <td class="kpi-card {{ $siswa->laporan ? 'green' : 'amber' }}">
                <div class="kpi-label">Laporan Akhir PKL</div>
                <div class="kpi-value" style="color: {{ $siswa->laporan ? '#059669' : '#d97706' }};">
                    {{ $siswa->laporan ? 'Sudah Unggah' : 'Belum Ada' }}
                </div>
                <div class="muted">
                    {{ $siswa->laporan?->submitted_at ? \Carbon\Carbon::parse($siswa->laporan->submitted_at)->translatedFormat('d M Y') : 'Status: ' . ucfirst(str_replace('_', ' ', $siswa->status_pkl ?? 'sedang_pkl')) }}
                </div>
            </td>
        </tr>
    </table>

    @if($siswa->laporan)
        <table class="meta-box" style="margin-bottom: 10px; border-left-color: #059669;">
            <tr>
                <td class="meta-label">Judul Laporan Akhir</td>
                <td class="meta-sep">:</td>
                <td class="meta-val"><strong>{{ $siswa->laporan->judul ?? '-' }}</strong></td>
            </tr>
            @if(!empty($siswa->laporan->deskripsi))
            <tr>
                <td class="meta-label">Ringkasan Laporan</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ \Illuminate\Support\Str::limit($siswa->laporan->deskripsi, 220) }}</td>
            </tr>
            @endif
        </table>
    @endif

    <div style="font-size: 9px; font-weight: bold; color: #0f172a; margin: 8px 0 4px 0; text-transform: uppercase;">
        Riwayat Jurnal Kegiatan Terbaru (Maks. 25 Catatan Terakhir)
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th width="24" class="text-center">No</th>
                <th width="78">Tanggal</th>
                <th>Deskripsi Pekerjaan</th>
                <th width="130">Kompetensi</th>
                <th width="72" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($jurnals->take(25) as $idx => $jurnal)
                @php
                    $isApproved = $jurnal->approval_status === 'approved' || $jurnal->status === 'valid';
                    $isRejected = $jurnal->isRejected();
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($jurnal->tanggal)->translatedFormat('d M Y') }}</td>
                    <td>{{ $jurnal->deskripsi_pekerjaan }}</td>
                    <td>{{ $jurnal->kompetensi?->nama ?? '-' }}</td>
                    <td class="text-center">
                        @if($isApproved)
                            <span class="badge badge-green">Valid</span>
                        @elseif($isRejected)
                            <span class="badge badge-red">Ditolak</span>
                        @else
                            <span class="badge badge-amber">Menunggu</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="padding: 14px; color: #64748b;">
                        Belum ada catatan jurnal kegiatan PKL.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="footer-sig">
        <tr>
            <td class="sig-box">
                <div>Mengetahui,</div>
                <div class="font-bold" style="margin-top:2px;">Pembimbing Sekolah</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $siswa->pembimbingSekolah?->nama_lengkap ?? '...........................' }}</div>
                <div class="muted">NIP. {{ $siswa->pembimbingSekolah?->nip ?? '-' }}</div>
            </td>
            <td class="footer-note text-center">
                Dicetak melalui Sistem MAS-PKL<br>{{ now()->translatedFormat('d F Y, H:i') }} WIB
            </td>
            <td class="sig-box">
                <div>Ciamis, {{ now()->translatedFormat('d F Y') }}</div>
                <div class="font-bold" style="margin-top:2px;">Ketua Pokja PKL</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ auth()->user()->name }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
