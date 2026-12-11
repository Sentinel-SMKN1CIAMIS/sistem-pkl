<?php

namespace App\Services;

use App\Models\KonfigurasiSistem;
use Barryvdh\DomPDF\Facade\Pdf;

class PdfKopService
{
    /**
     * Prepare PHP runtime limits for heavy batch PDF generation without touching php.ini.
     */
    public static function preparePdfRuntime(): void
    {
        @set_time_limit(120);

        $current = ini_get('memory_limit');
        if ($current !== false && $current !== '-1') {
            $bytes = self::parseMemoryBytes($current);
            if ($bytes > 0 && $bytes < 512 * 1024 * 1024) {
                @ini_set('memory_limit', '512M');
            }
        }
    }

    /**
     * Render a Blade view to HTML, release view payload arrays from RAM, then compile via DomPDF.
     */
    public static function renderPdf(string $view, array &$data, string $paper = 'a4', string $orientation = 'portrait')
    {
        self::preparePdfRuntime();

        $html = view($view, $data)->render();
        $data = [];

        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }

        return Pdf::loadHTML($html)
            ->setPaper($paper, $orientation)
            ->setOption([
                'isRemoteEnabled' => false,
                'dpi' => 96,
            ]);
    }

    private static function parseMemoryBytes(string $val): int
    {
        $trimmed = trim($val);
        if ($trimmed === '' || !preg_match('/^(\d+)\s*([KMG])?$/i', $trimmed, $m)) {
            return 0;
        }

        $num = (int) $m[1];
        $unit = strtoupper($m[2] ?? '');

        return match ($unit) {
            'G' => $num * 1024 * 1024 * 1024,
            'M' => $num * 1024 * 1024,
            'K' => $num * 1024,
            default => $num,
        };
    }
    public static function getKopData(): array
    {
        $defaults = [
            'report_kop_baris_1' => 'PEMERINTAH DAERAH PROVINSI JAWA BARAT',
            'report_kop_baris_2' => 'DINAS PENDIDIKAN',
            'report_kop_baris_3' => 'CABANG DINAS PENDIDIKAN WILAYAH XIII',
            'report_kop_baris_4' => 'SMK NEGERI 1 CIAMIS',
            'report_kop_baris_5' => 'Jl. Jenderal Sudirman Nomor : 269 Telepon : (0265) 771204',
            'report_kop_baris_6' => 'Faksimile : (0265) 771204/777719 Website : www.smkn1ciamis.sch.id E-mail : surat@smkn1cms.net',
            'report_kop_baris_7' => 'Ciamis – 46215',
        ];

        $configs = collect();
        try {
            $configs = KonfigurasiSistem::whereIn('key', array_keys($defaults))
                ->pluck('value', 'key');
        } catch (\Throwable $e) {
            // Fallback to defaults if table is unavailable
        }

        $data = [];
        foreach ($defaults as $key => $fallback) {
            $val = $configs->get($key);
            $data[$key] = ($val !== null && trim((string) $val) !== '') ? $val : $fallback;
        }

        $jabarPath = public_path('jabar.png');
        $smeaPath = public_path('smea.png');
        $data['logo_left_path'] = file_exists($jabarPath) ? $jabarPath : null;
        $data['logo_right_path'] = file_exists($smeaPath) ? $smeaPath : null;

        return $data;
    }
}
