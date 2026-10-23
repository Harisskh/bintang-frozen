<?php

namespace App\Support;

/** Merangkum log keamanan dan log akses harian menjadi teks email (dipakai KirimLogHarian). */
class RingkasanLog
{
    /** Kejadian keamanan yang dianggap bermasalah (dihitung per IP). */
    public const KEJADIAN_BERMASALAH = [
        'LOGIN_GAGAL', 'LOGIN_DIKUNCI', 'LOGIN_AKUN_NONAKTIF',
        'AKSES_DITOLAK', 'AKSES_TANPA_LOGIN', 'TERLALU_BANYAK_REQUEST',
    ];

    /** Batas jumlah IP berbeda yang dilacak, supaya serangan dari banyak IP tidak menghabiskan memori. */
    private const MAKS_IP_DILACAK = 20000;

    /** Jumlah IP teratas yang ditampilkan di email. */
    private const TOP = 5;

    /** Ringkas log keamanan: jumlah per jenis kejadian dan IP dengan kejadian bermasalah terbanyak. */
    public static function keamanan(string $path): array
    {
        $awal = ['ada' => false, 'ukuran' => 0, 'baris' => 0, 'kejadian' => [], 'ip_bermasalah' => [], 'dibatasi' => false];

        $hasil = self::bacaLog($path, $awal, function (array &$data, string $kejadian, string $baris) {
            $data['baris']++;
            self::hitung($data['kejadian'], $kejadian);
            $data['dibatasi'] = $data['dibatasi'] || $kejadian === 'LOG_DIBATASI';

            $ip = in_array($kejadian, self::KEJADIAN_BERMASALAH, true) ? self::nilai($baris, 'ip') : null;
            if ($ip !== null) {
                self::hitung($data['ip_bermasalah'], $ip, self::MAKS_IP_DILACAK);
            }
        });

        arsort($hasil['kejadian']);

        return $hasil;
    }

    /** Ringkas log akses: jumlah per kode status, IP terbanyak, dan IP dengan permintaan 404 terbanyak. */
    public static function akses(string $path): array
    {
        $awal = ['ada' => false, 'ukuran' => 0, 'total' => 0, 'status' => [], 'ip_404' => [], 'ip_teratas' => [], 'dibatasi' => false];

        $hasil = self::bacaLog($path, $awal, function (array &$data, string $kejadian, string $baris) {
            $data['dibatasi'] = $data['dibatasi'] || $kejadian === 'LOG_DIBATASI';
            if ($kejadian !== 'REQUEST') {
                return;
            }

            $data['total']++;
            $ip = self::nilai($baris, 'ip');
            $status = self::nilai($baris, 'status', '\d{3}');

            if ($status !== null) {
                self::hitung($data['status'], $status);
            }
            if ($ip !== null) {
                self::hitung($data['ip_teratas'], $ip, self::MAKS_IP_DILACAK);
                if ($status === '404') {
                    self::hitung($data['ip_404'], $ip, self::MAKS_IP_DILACAK);
                }
            }
        });

        ksort($hasil['status']);

        return $hasil;
    }

    /** Apakah ada yang perlu diperiksa Developer (memicu penanda [PERIKSA] di subjek email). */
    public static function perluDiperiksa(array $keamanan, array $akses): bool
    {
        return (! $keamanan['ada'] && ! $akses['ada']) // tidak ada file sama sekali: pencatatan mungkin mati
            || $keamanan['dibatasi'] || $akses['dibatasi']
            || ($keamanan['kejadian']['LOGIN_DIKUNCI'] ?? 0) > 0;
    }

    /** Susun isi email (teks biasa): peringatan, bagian log keamanan, lalu bagian log akses. */
    public static function teks(string $tanggal, array $keamanan, array $akses, bool $dilampirkan): string
    {
        $t = ["Ringkasan log sistem Bintang Frozen untuk tanggal {$tanggal}.", ''];

        if (! $keamanan['ada'] && ! $akses['ada']) {
            array_push($t,
                'PERHATIAN: tidak ada file log sama sekali untuk tanggal ini. Padahal access log',
                'biasanya terisi setiap hari. Periksa apakah pencatatan masih berjalan (folder storage/logs).', '');
        }
        if ($keamanan['dibatasi'] || $akses['dibatasi']) {
            array_push($t,
                'PERHATIAN: batas ukuran file harian tercapai, pencatatan dihentikan sebelum hari berakhir.',
                'Kemungkinan ada lonjakan permintaan yang tidak wajar. Periksa isi log.', '');
        }

        return implode("\n", [...$t, ...self::bagianKeamanan($tanggal, $keamanan, $dilampirkan), '', ...self::bagianAkses($akses)])."\n";
    }

    /** Baca file log per baris (format "[waktu] KEJADIAN | ip=... | status=..."), lalu panggil $proses untuk tiap baris. */
    private static function bacaLog(string $path, array $data, callable $proses): array
    {
        if (! is_file($path) || ($file = @fopen($path, 'rb')) === false) {
            return $data;
        }

        $data['ada'] = true;
        $data['ukuran'] = (int) filesize($path);

        while (($baris = fgets($file)) !== false) {
            if (preg_match('/^\[[^\]]*\] (\S+)/', $baris, $m)) {
                $proses($data, $m[1], $baris);
            }
        }
        fclose($file);

        return $data;
    }

    /** Bagian "LOG KEAMANAN" pada email. */
    private static function bagianKeamanan(string $tanggal, array $keamanan, bool $dilampirkan): array
    {
        if (! $keamanan['ada']) {
            return ['== LOG KEAMANAN ==', 'Tidak ada file (tidak ada kejadian keamanan yang tercatat pada tanggal ini).'];
        }

        $t = ['== LOG KEAMANAN ==', "Jumlah baris: {$keamanan['baris']}"];
        foreach ($keamanan['kejadian'] as $nama => $jumlah) {
            $t[] = sprintf('  %-26s %d', $nama, $jumlah);
        }

        return [
            ...$t,
            ...self::daftarIp('Alamat IP dengan kejadian bermasalah terbanyak:', $keamanan['ip_bermasalah'], 'kejadian'),
            '',
            $dilampirkan
                ? "File lengkap dilampirkan: log-keamanan-{$tanggal}.txt"
                : 'File terlalu besar untuk dilampirkan. Ambil langsung dari storage/logs di server.',
        ];
    }

    /** Bagian "LOG AKSES" pada email. */
    private static function bagianAkses(array $akses): array
    {
        if (! $akses['ada']) {
            return ['== LOG AKSES ==', 'Tidak ada file.'];
        }

        $t = ['== LOG AKSES ==', "Total permintaan: {$akses['total']}"];
        if ($akses['status']) {
            $t[] = 'Menurut kode hasil:';
            foreach ($akses['status'] as $kode => $jumlah) {
                $t[] = sprintf('  %s  %d', $kode, $jumlah);
            }
        }

        return [
            ...$t,
            ...self::daftarIp('Alamat IP dengan permintaan 404 terbanyak (ciri pemindaian):', $akses['ip_404'], 'permintaan'),
            ...self::daftarIp('Alamat IP dengan permintaan terbanyak:', $akses['ip_teratas'], 'permintaan'),
            '',
            'Log akses tidak dilampirkan karena ukurannya besar. Lihat di storage/logs di server.',
        ];
    }

    /** Baris email untuk daftar IP teratas (kosong bila daftarnya kosong). */
    private static function daftarIp(string $judul, array $daftar, string $satuan): array
    {
        if (! $daftar) {
            return [];
        }

        $t = ['', $judul];
        foreach (self::teratas($daftar) as $ip => $jumlah) {
            $t[] = sprintf('  %-40s %d %s', $ip, $jumlah, $satuan);
        }

        return $t;
    }

    /** Ambil nilai field "| kunci=nilai" dari satu baris log; null bila tidak ada. */
    private static function nilai(string $baris, string $kunci, string $pola = '[^ |]+'): ?string
    {
        return preg_match("/ \| {$kunci}=({$pola})/", $baris, $m) ? $m[1] : null;
    }

    /** Tambah hitungan $kunci di $daftar; kunci baru diabaikan bila daftar sudah berisi $maks kunci. */
    private static function hitung(array &$daftar, string $kunci, int $maks = PHP_INT_MAX): void
    {
        if (isset($daftar[$kunci]) || count($daftar) < $maks) {
            $daftar[$kunci] = ($daftar[$kunci] ?? 0) + 1;
        }
    }

    /** Ambil TOP entri dengan hitungan terbesar. */
    private static function teratas(array $daftar): array
    {
        arsort($daftar);

        return array_slice($daftar, 0, self::TOP, true);
    }
}