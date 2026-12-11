<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rapor Evaluasi PKL - {{ $siswa->nama_lengkap }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 18mm 20mm 18mm;
        }
    </style>
</head>
<body>
    @include('pdf.partials.kop-surat')

    <style>
        /* Formal Monochrome Academic Override */
        body {
            font-family: 'Helvetica', Arial, sans-serif;
            font-size: 9pt;
            color: #111827;
            line-height: 1.45;
        }

        .kop-table {
            border-bottom: 2.5px double #111827 !important;
            margin-bottom: 12px !important;
        }
        .school-name {
            color: #111827 !important;
        }
        .school-addr {
            color: #374151 !important;
        }

        .rapor-title {
            text-align: center;
            margin: 8px 0 14px 0;
        }
        .rapor-title h2 {
            font-size: 11.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #111827;
            margin: 0;
            text-decoration: underline;
        }
        .rapor-title .sub {
            font-size: 8.5pt;
            color: #4b5563;
            margin-top: 3px;
        }

        .identitas-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .identitas-table td {
            padding: 2.5px 2px;
            font-size: 8.5pt;
            vertical-align: top;
            border: none;
            color: #111827;
            word-wrap: break-word;
        }
        .id-label-l {
            width: 16%;
            color: #374151;
            white-space: nowrap;
        }
        .id-label-r {
            width: 19%;
            color: #374151;
            white-space: nowrap;
        }
        .id-sep {
            width: 2%;
            text-align: center;
            color: #374151;
        }
        .id-gap {
            width: 2%;
        }
        .id-val-l {
            width: 28%;
        }
        .id-val-r {
            width: 31%;
        }

        .section-heading {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #111827;
            margin: 10px 0 5px 0;
        }

        table.formal-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.formal-table thead {
            display: table-header-group;
        }
        table.formal-table tr {
            page-break-inside: avoid;
        }
        table.formal-table th {
            background-color: #f3f4f6;
            color: #111827;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 6px 6px;
            border: 1px solid #374151;
            text-align: left;
        }
        table.formal-table td {
            padding: 5px 6px;
            border: 1px solid #374151;
            font-size: 8.3pt;
            vertical-align: top;
            color: #111827;
        }
        table.formal-table tbody tr:nth-child(even) {
            background-color: #ffffff;
        }

        .summary-label {
            width: 28%;
            background-color: #f9fafb;
            font-weight: bold;
            color: #1f2937;
        }
        .summary-val {
            width: 22%;
        }

        .text-center { text-align: center !important; }
        .text-left { text-align: left !important; }
        .font-bold { font-weight: bold; }
        .text-muted { color: #4b5563; font-size: 7.8pt; }

        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            page-break-inside: avoid;
        }
        .ttd-table td {
            width: 50%;
            border: none;
            vertical-align: top;
            text-align: center;
            font-size: 8.5pt;
            color: #111827;
            padding: 0 12px;
        }
        .ttd-space {
            height: 52px;
        }
        .ttd-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .ttd-nip {
            font-size: 8pt;
            color: #374151;
            margin-top: 2px;
        }

        .doc-footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -11mm;
            padding-top: 5px;
            border-top: 1px solid #d1d5db;
            font-size: 7.5pt;
            color: #6b7280;
            text-align: right;
        }
    </style>

    <div class="doc-footer">
        Dicetak melalui Sistem Informasi MAS-PKL pada {{ now()->translatedFormat('d F Y, H:i') }} WIB
    </div>

    <div class="rapor-title">
        <h2>Laporan Evaluasi Praktik Kerja Lapangan (PKL)</h2>
        <div class="sub">Tahun Pelajaran {{ $siswa->tahun_ajaran ?? '-' }}</div>
    </div>

    <table class="identitas-table">
        <tr>
            <td class="id-label-l">Nama Siswa</td>
            <td class="id-sep">:</td>
            <td class="id-val-l font-bold">{{ $siswa->nama_lengkap }}</td>
            <td class="id-gap"></td>
            <td class="id-label-r">Tempat PKL (DU/DI)</td>
            <td class="id-sep">:</td>
            <td class="id-val-r font-bold">{{ $siswa->dudi?->nama ?? 'Belum Penempatan' }}</td>
        </tr>
        <tr>
            <td class="id-label-l">NIS</td>
            <td class="id-sep">:</td>
            <td class="id-val-l">{{ $siswa->nis }}</td>
            <td class="id-gap"></td>
            <td class="id-label-r">Alamat DU/DI</td>
            <td class="id-sep">:</td>
            <td class="id-val-r">{{ $siswa->dudi?->alamat ?? '-' }}</td>
        </tr>
        <tr>
            <td class="id-label-l">Kelas</td>
            <td class="id-sep">:</td>
            <td class="id-val-l">{{ $siswa->kelas }}</td>
            <td class="id-gap"></td>
            <td class="id-label-r">Pembimbing Sekolah</td>
            <td class="id-sep">:</td>
            <td class="id-val-r">{{ $siswa->pembimbingSekolah?->nama_lengkap ?? '-' }}</td>
        </tr>
        <tr>
            <td class="id-label-l">Konsentrasi</td>
            <td class="id-sep">:</td>
            <td class="id-val-l">{{ $siswa->konsentrasiKeahlian?->nama ?? '-' }}</td>
            <td class="id-gap"></td>
            <td class="id-label-r">Pembimbing Industri</td>
            <td class="id-sep">:</td>
            <td class="id-val-r">{{ $siswa->pembimbingDudi?->nama_lengkap ?? $siswa->pembimbing_dudi_nama ?? '-' }}</td>
        </tr>
    </table>

    <div class="section-heading">I. Rekapitulasi Kehadiran</div>
    <table class="formal-table">
        <thead>
            <tr>
                <th class="text-center">Hadir</th>
                <th class="text-center">Sakit</th>
                <th class="text-center">Izin</th>
                <th class="text-center">Alpa</th>
                <th class="text-center">Libur</th>
                <th class="text-center">Total Tercatat</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center font-bold">{{ $absensiStats['hadir'] }} hari</td>
                <td class="text-center">{{ $absensiStats['sakit'] }} hari</td>
                <td class="text-center">{{ $absensiStats['izin'] }} hari</td>
                <td class="text-center">{{ $absensiStats['alpha'] }} hari</td>
                <td class="text-center">{{ $absensiStats['libur'] }} hari</td>
                <td class="text-center font-bold">{{ $absensiStats['total'] }} hari</td>
            </tr>
        </tbody>
    </table>

    <div class="section-heading">II. Rekapitulasi Jurnal &amp; Laporan Akhir</div>
    <table class="formal-table">
        <tbody>
            <tr>
                <td class="summary-label">Total Jurnal Diisi</td>
                <td class="summary-val">{{ $jurnalStats['total'] }} catatan</td>
                <td class="summary-label">Jurnal Tervalidasi</td>
                <td class="summary-val font-bold">{{ $jurnalStats['valid'] }} catatan</td>
            </tr>
            <tr>
                <td class="summary-label">Menunggu Verifikasi</td>
                <td class="summary-val">{{ $jurnalStats['pending'] }} catatan</td>
                <td class="summary-label">Perlu Revisi / Ditolak</td>
                <td class="summary-val">{{ $jurnalStats['rejected'] }} catatan</td>
            </tr>
            <tr>
                <td class="summary-label">Laporan Akhir PKL</td>
                <td class="summary-val font-bold">
                    {{ $siswa->laporan ? 'Sudah Diunggah' : 'Belum Diunggah' }}
                    @if($siswa->laporan?->submitted_at)
                        <div class="text-muted" style="font-weight:normal;">{{ \Carbon\Carbon::parse($siswa->laporan->submitted_at)->translatedFormat('d F Y') }}</div>
                    @endif
                </td>
                <td class="summary-label">Status Evaluasi</td>
                <td class="summary-val font-bold">
                    {{ ($jurnalStats['valid'] >= 10 && $siswa->laporan) ? 'Siap Selesai' : ucfirst(str_replace('_', ' ', $siswa->status_pkl ?? 'sedang_pkl')) }}
                </td>
            </tr>
            @if($siswa->laporan)
            <tr>
                <td class="summary-label">Judul Laporan Akhir</td>
                <td colspan="3">{{ $siswa->laporan->judul ?? '-' }}</td>
            </tr>
            @endif
        </tbody>
    </table>

    <div class="section-heading">III. Ringkasan Jurnal Kegiatan Terbaru (Maks. 25 Catatan)</div>
    <table class="formal-table">
        <thead>
            <tr>
                <th width="26" class="text-center">No</th>
                <th width="82">Tanggal</th>
                <th>Uraian Pekerjaan</th>
                <th width="135">Elemen Kompetensi</th>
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
                            Valid
                        @elseif($isRejected)
                            Ditolak
                        @else
                            Menunggu
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-muted" style="padding: 14px;">
                        Belum ada catatan jurnal kegiatan PKL.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd-table">
        <tr>
            <td>
                <div>Mengetahui,</div>
                <div class="font-bold">Pembimbing Sekolah</div>
                <div class="ttd-space"></div>
                <div class="ttd-name">{{ $siswa->pembimbingSekolah?->nama_lengkap ?? '........................................' }}</div>
                <div class="ttd-nip">NIP. {{ $siswa->pembimbingSekolah?->nip ?? '........................' }}</div>
            </td>
            <td>
                <div>Ciamis, {{ now()->translatedFormat('d F Y') }}</div>
                <div class="font-bold">Ketua Pokja PKL</div>
                <div class="ttd-space"></div>
                <div class="ttd-name">{{ auth()->user()->name }}</div>
                <div class="ttd-nip">SMK Negeri 1 Ciamis</div>
            </td>
        </tr>
    </table>
</body>
</html>
