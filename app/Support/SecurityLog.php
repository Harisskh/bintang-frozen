<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/** Penulis log keamanan (security-*.log) dan log akses (access-*.log) harian di storage/logs; isi form tidak pernah dicatat. */
class SecurityLog
{
    public const CHANNEL_KEAMANAN = 'security';

    public const CHANNEL_AKSES = 'akses';

    /** Urutan field dalam satu baris log. */
    private const URUTAN = [
        'ip', 'metode', 'path', 'query', 'status', 'ms', 'user_id', 'username', 'role',
        'akun', 'ingat_saya', 'ket', 'xff', 'agen',
    ];

    /** Batas panjang per field (selain yang tercantum: 120). */
    private const BATAS = ['agen' => 200, 'ket' => 200, 'xff' => 100, 'path' => 200, 'query' => 300];

    /** Nama parameter query yang nilainya disamarkan. */
    private const KUNCI_RAHASIA = '/pass|pwd|token|secret|kunci|api_?key|otp/i';

    /** Catat satu kejadian keamanan (tidak pernah melempar error). */
    public static function catat(string $kejadian, array $data = [], ?Request $request = null): void
    {
        self::tulis(self::CHANNEL_KEAMANAN, $kejadian, $data, $request ?? request());
    }

    /** Catat satu permintaan HTTP ke access log (dipanggil dari middleware CatatAkses). */
    public static function catatAkses(Request $request, int $status, ?int $durasiMs = null): void
    {
        self::tulis(self::CHANNEL_AKSES, 'REQUEST', ['status' => $status, 'ms' => $durasiMs], $request);
    }

    /** Tulis satu baris ke channel; error ditelan agar login atau halaman lain tidak ikut gagal. */
    private static function tulis(string $channel, string $kejadian, array $data, Request $request): void
    {
        try {
            if (self::batasHarianTercapai($channel)) {
                return;
            }

            Log::channel($channel)->info(self::susunBaris($kejadian, array_merge(self::dataDasar($request), $data)));
        } catch (\Throwable $e) {
            $pesan = '[SecurityLog] Gagal menulis log: '.$e->getMessage();

            try {
                Log::error($pesan);
            } catch (\Throwable) {
                error_log($pesan);
            }
        }
    }

    /** Pengaman kuota disk: bila file hari ini mencapai maks_mb, pencatatan berhenti dan satu baris LOG_DIBATASI ditulis. */
    private static function batasHarianTercapai(string $channel): bool
    {
        $maksMb = (float) config("logging.channels.{$channel}.maks_mb", 0);
        $path = (string) config("logging.channels.{$channel}.path", '');
        if ($maksMb <= 0 || $path === '') {
            return false;
        }

        $hari = date('Y-m-d');
        if (! self::melebihiBatas(preg_replace('/\.log$/', "-{$hari}.log", $path), $maksMb)) {
            return false;
        }

        try {
            if (Cache::add("log-batas-{$channel}-{$hari}", 1, 86400)) { // penanda hanya ditulis sekali per hari
                Log::channel($channel)->warning(self::susunBaris('LOG_DIBATASI', [
                    'ket' => "ukuran file harian mencapai {$maksMb} MB, pencatatan hari ini dihentikan",
                ]));
            }
        } catch (\Throwable) {
            // penanda gagal ditulis, pencatatan tetap dihentikan
        }

        return true;
    }

    /** Apakah ukuran file sudah mencapai $maksMb megabyte. */
    public static function melebihiBatas(string $path, float $maksMb): bool
    {
        clearstatcache(true, $path);

        return is_file($path) && filesize($path) >= $maksMb * 1048576;
    }

    /** Susun satu baris log "KEJADIAN | ip=... | path=..." (timestamp ditambah Monolog); field mengikuti URUTAN. */
    public static function susunBaris(string $kejadian, array $data): string
    {
        $urut = [];
        foreach (self::URUTAN as $kunci) {
            if (array_key_exists($kunci, $data)) {
                $urut[$kunci] = $data[$kunci];
            }
        }
        $urut += $data; // field di luar URUTAN ditaruh paling belakang

        $bagian = [];
        foreach ($urut as $kunci => $nilai) {
            if ($nilai === null || $nilai === '' || is_array($nilai) || is_object($nilai)) {
                continue;
            }
            $kunci = preg_replace('/[^a-z_]/', '', strtolower((string) $kunci));
            if ($kunci === '') {
                continue;
            }
            $teks = is_bool($nilai) ? ($nilai ? 'ya' : 'tidak') : (string) $nilai;
            $bagian[] = $kunci.'='.self::bersihkan($teks, self::BATAS[$kunci] ?? 120);
        }

        return $kejadian.($bagian ? ' | '.implode(' | ', $bagian) : '');
    }

    /** Netralkan input tidak tepercaya: buang karakter kontrol/baris baru, ganti "|" dengan "/", batasi panjang. */
    public static function bersihkan(string $nilai, int $maks = 120): string
    {
        $nilai = mb_scrub($nilai, 'UTF-8');
        $nilai = preg_replace('/[\x00-\x1F\x7F\x{0085}\x{2028}\x{2029}]+/u', ' ', $nilai) ?? '';
        $nilai = str_replace('|', '/', $nilai);
        $nilai = trim(preg_replace('/\s+/u', ' ', $nilai) ?? '');

        return mb_substr($nilai, 0, $maks);
    }

    /** Ubah query string jadi teks dengan nilai parameter sensitif (password, token, dll.) disamarkan. */
    public static function samarkanQuery(array $query): string
    {
        return http_build_query(self::samarkan($query));
    }

    /** Ganti nilai parameter yang namanya cocok KUNCI_RAHASIA (termasuk di array bersarang). */
    private static function samarkan(array $data): array
    {
        foreach ($data as $kunci => $nilai) {
            if (preg_match(self::KUNCI_RAHASIA, (string) $kunci)) {
                $data[$kunci] = 'disamarkan';
            } elseif (is_array($nilai)) {
                $data[$kunci] = self::samarkan($nilai);
            }
        }

        return $data;
    }

    /** Data yang ikut dicatat di setiap baris (ip, metode, path, pengguna, dll.). */
    private static function dataDasar(Request $request): array
    {
        $user = null;
        try {
            $user = Auth::hasUser() ? Auth::user() : null;
        } catch (\Throwable) {
            // tidak ada sesi (mis. dijalankan dari artisan): lanjut tanpa data pengguna
        }

        $query = $request->query();

        return [
            'ip'       => $request->ip(),
            'metode'   => $request->method(),
            'path'     => '/'.ltrim($request->path(), '/'),
            'query'    => $query ? self::samarkanQuery($query) : null,
            'user_id'  => $user?->getAuthIdentifier(),
            'username' => $user?->username ?? null,
            'role'     => $user?->role ?? null,
            'xff'      => $request->headers->get('X-Forwarded-For'),
            'agen'     => $request->userAgent(),
        ];
    }
}