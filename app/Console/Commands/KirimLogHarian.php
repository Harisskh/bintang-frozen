<?php

namespace App\Console\Commands;

use App\Support\RingkasanLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** Kirim ringkasan log harian ke email Developer; dijalankan cron: php artisan log:kirim-harian [YYYY-MM-DD]. */
class KirimLogHarian extends Command
{
    protected $signature = 'log:kirim-harian {tanggal? : Tanggal log (YYYY-MM-DD). Bawaan: kemarin}';

    protected $description = 'Kirim ringkasan log keamanan dan log akses harian ke email';

    /** Lampiran di atas 15 MB tidak disertakan (batas lampiran email umumnya 25 MB). */
    private const MAKS_LAMPIRAN_BYTE = 15 * 1024 * 1024;

    public function handle(): int
    {
        $tujuan = config('logging.laporan_harian.kirim_ke');
        if (! $tujuan) {
            return $this->gagal('LOG_LAPORAN_KE belum diisi di .env, email tidak dikirim.');
        }

        // "kemarin" dihitung menurut zona waktu aplikasi (Asia/Jakarta), bukan jam server cron
        $tanggal = (string) ($this->argument('tanggal') ?: now()->subDay()->toDateString());
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $p) || ! checkdate((int) $p[2], (int) $p[3], (int) $p[1])) {
            return $this->gagal('Format tanggal harus YYYY-MM-DD, contoh: 2026-10-14');
        }

        $fileKeamanan = storage_path("logs/security-{$tanggal}.log"); // nama file dari tanggal yang sudah divalidasi
        $keamanan = RingkasanLog::keamanan($fileKeamanan);
        $akses = RingkasanLog::akses(storage_path("logs/access-{$tanggal}.log"));

        $dilampirkan = $keamanan['ada'] && $keamanan['ukuran'] <= self::MAKS_LAMPIRAN_BYTE;
        $subjek = (RingkasanLog::perluDiperiksa($keamanan, $akses) ? '[PERIKSA] ' : '')."[Bintang Frozen] Ringkasan log {$tanggal}";

        try {
            Mail::raw(RingkasanLog::teks($tanggal, $keamanan, $akses, $dilampirkan), function ($pesan) use ($tujuan, $subjek, $dilampirkan, $fileKeamanan, $tanggal) {
                $pesan->to($tujuan)->subject($subjek);

                if ($dilampirkan) {
                    $pesan->attach($fileKeamanan, ['as' => "log-keamanan-{$tanggal}.txt", 'mime' => 'text/plain']);
                }
            });
        } catch (\Throwable $e) {
            report($e);

            return $this->gagal('Gagal mengirim email: '.$e->getMessage());
        }

        $this->info("Ringkasan log {$tanggal} terkirim ke {$tujuan}.");

        return self::SUCCESS;
    }

    /** Tampilkan pesan error lalu kembalikan kode gagal. */
    private function gagal(string $pesan): int
    {
        $this->error($pesan);

        return self::FAILURE;
    }
}