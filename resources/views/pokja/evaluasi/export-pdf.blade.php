<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Evaluasi Progres Siswa PKL</title>
    <style>
        @page { size: A4 landscape; margin: 22px 28px; }
    </style>
</head>
<body>
    @include('pdf.partials.kop-surat')

    <style>
        /* Lightweight table layout to keep DomPDF memory footprint low on 600+ rows */
        table.data-table { table-layout: fixed; width: 100%; }
        table.data-table td { word-wrap: break-word; padding: 4px 5px; }
        .sub-muted { font-size: 7.2pt; color: #64748b; }
        .st-ok { color: #065f46; font-weight: bold; }
        .st-no { color: #991b1b; }
    </style>

    <div class="doc-header">
        <h2>Rekapitulasi Evaluasi Progres Siswa PKL</h2>
        <div class="doc-sub">Ringkasan Progres Jurnal, Kehadiran, dan Laporan Akhir Siswa</div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">Total Siswa</div>
                <div class="kpi-value">{{ $totalSiswa }}</div>
            </td>
            <td class="kpi-card green">
                <div class="kpi-label">Laporan Akhir Masuk</div>
                <div class="kpi-value" style="color:#059669;">{{ $laporanMasuk }}</div>
            </td>
            <td class="kpi-card amber">
                <div class="kpi-label">Rata-rata Jurnal Valid</div>
                <div class="kpi-value" style="color:#d97706;">{{ $rataJurnal }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th width="4%" class="text-center">No</th>
                <th width="23%">Nama Siswa &amp; NIS</th>
                <th width="10%">Kelas</th>
                <th width="22%">Tempat PKL (DUDI)</th>
                <th width="19%">Pembimbing Sekolah</th>
                <th width="8%" class="text-center">Jurnal</th>
                <th width="7%" class="text-center">Hadir</th>
                <th width="7%" class="text-center">Laporan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($siswas as $idx => $siswa)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $siswa->nama_lengkap }}</strong><br><span class="sub-muted">NIS: {{ $siswa->nis }}</span></td>
                    <td><strong>{{ $siswa->kelas }}</strong><br><span class="sub-muted">{{ $siswa->konsentrasiKeahlian?->kode ?? '-' }}</span></td>
                    <td>{{ $siswa->dudi?->nama ?? '-' }}</td>
                    <td>{{ $siswa->pembimbingSekolah?->nama_lengkap ?? '-' }}</td>
                    <td class="text-center font-bold">{{ $siswa->valid_jurnal }} / {{ $siswa->total_jurnal }}</td>
                    <td class="text-center font-bold">{{ $siswa->absensi_count }} hr</td>
                    <td class="text-center {{ $siswa->laporan ? 'st-ok' : 'st-no' }}">{{ $siswa->laporan ? 'Ada' : 'Belum' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding:16px; color:#64748b;">Tidak ada data evaluasi siswa.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="footer-sig">
        <tr>
            <td class="footer-note">Dicetak otomatis melalui Sistem MAS-PKL pada {{ now()->translatedFormat('d F Y, H:i') }} WIB.</td>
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
