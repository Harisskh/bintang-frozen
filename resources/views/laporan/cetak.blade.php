<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan {{ \Carbon\Carbon::parse($dari)->format('d-m-Y') }} sd {{ \Carbon\Carbon::parse($sampai)->format('d-m-Y') }} - Bintang Frozen</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #000; }
        .center { text-align: center; }
        .company-name { font-size: 16px; font-weight: bold; }
        .report-title { font-size: 13px; font-weight: bold; margin-top: 6px; letter-spacing: 1px; }
        .period { font-size: 11px; margin-top: 4px; }
        .meta { font-size: 9.5px; color: #444; margin-top: 2px; }
        .double-line { border-top: 2px solid #000; border-bottom: 1px solid #000; height: 4px; margin: 10px 0 16px; }

        table.ringkasan { width: 65%; margin-bottom: 6px; }
        table.ringkasan td { padding: 3px 0; border: none; }
        table.ringkasan .label { width: 260px; }
        table.ringkasan .value { font-weight: bold; }
        .catatan-piutang { font-size: 9px; color: #666; font-style: italic; margin-bottom: 10px; }

        .section-title { font-weight: bold; font-size: 12px; margin-top: 22px; margin-bottom: 6px; border-bottom: 1px solid #999; padding-bottom: 3px; }

        table.items { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.items th, table.items td { border: 1px solid #000; padding: 5px 8px; }
        table.items th { background: #f0f0f0; text-align: left; font-size: 10.5px; }
        table.pembatalan th, table.pembatalan td { padding: 4px; font-size: 8.5px; }
        table.pembatalan tr { page-break-inside: avoid; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }

        .pengesahan { margin-top: 60px; width: 260px; float: right; text-align: center; }
        .pengesahan .tanggal { margin-bottom: 60px; }
        .pengesahan .nama { font-weight: bold; text-decoration: underline; }
        .pengesahan .jabatan { font-size: 10px; }

        .footer-cetak { clear: both; margin-top: 90px; font-size: 8.5px; color: #888; text-align: center; border-top: 1px solid #ccc; padding-top: 6px; }
    </style>
</head>
<body>
    {{-- kop laporan: nama usaha, judul, periode, pencetak --}}
    <div class="center">
        <div class="company-name">BINTANG FROZEN</div>
        <div class="report-title">LAPORAN PENJUALAN</div>
        <div class="period">Periode: {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}</div>
        <div class="meta">Dicetak oleh {{ auth()->user()->name }} &middot; {{ now()->format('d/m/Y H:i') }}</div>
    </div>
    <div class="double-line"></div>

    {{-- ringkasan angka utama --}}
    <table class="ringkasan">
        <tr><td class="label">Total Penjualan</td><td class="value">Rp{{ number_format($totalPenjualan, 0, ',', '.') }}</td></tr>
        <tr><td class="label">Jumlah Transaksi (Sales Order)</td><td class="value">{{ $jumlahSo }}</td></tr>
        <tr><td class="label">Pelanggan Aktif</td><td class="value">{{ $jumlahCustomerAktif }}</td></tr>
        <tr><td class="label">Piutang Aktif</td><td class="value">Rp{{ number_format($totalPiutangAktif, 0, ',', '.') }}</td></tr>
    </table>
    <div class="catatan-piutang">*Piutang aktif adalah posisi saat laporan ini dicetak, bukan akumulasi khusus periode di atas.</div>

    {{-- rincian transaksi pada periode --}}
    <div class="section-title">Rincian Transaksi Penjualan</div>
    <table class="items">
        <thead>
            <tr><th>No.</th><th>Nomor SO</th><th>Tanggal</th><th>Pelanggan</th><th>Metode</th><th class="text-right">Total</th></tr>
        </thead>
        <tbody>
            @forelse($transaksi as $i => $t)
            <tr><td>{{ $i + 1 }}</td><td>{{ $t->nomor_so }}</td><td>{{ $t->tanggal_so->format('d/m/Y') }}</td><td>{{ $t->customer->nama_toko }}</td><td>{{ ucfirst($t->metode_pembayaran) }}</td><td class="text-right">Rp{{ number_format($t->total_harga, 0, ',', '.') }}</td></tr>
            @empty
            <tr><td colspan="6" class="text-center">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- riwayat pembayaran yang dibatalkan dalam periode laporan --}}
    <div class="section-title">Riwayat Pembatalan Pembayaran</div>
    <div class="catatan-piutang">*Berdasarkan tanggal pembatalan dalam periode laporan. Tanggal pengajuan dan konfirmasi dicantumkan sebagai riwayat.</div>
    <table class="items pembatalan">
        <thead>
            <tr>
                <th>Nomor SO / Pelanggan</th>
                <th>Diajukan</th>
                <th>Dikonfirmasi</th>
                <th class="text-right">Nominal / Metode</th>
                <th>Alasan Pembatalan</th>
                <th>Dibatalkan Oleh / Tanggal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($riwayatPembatalan as $p)
            <tr>
                <td>{{ $p->salesOrder->nomor_so }}<br>{{ $p->salesOrder->customer->nama_toko }}</td>
                <td>{{ $p->created_at->format('d/m/Y H:i') }}<br>{{ $p->pengaju->name }}</td>
                <td>{{ $p->tanggal_konfirmasi?->format('d/m/Y H:i') ?? '-' }}<br>{{ $p->pengonfirmasi->name ?? '-' }}</td>
                <td class="text-right">Rp{{ number_format($p->jumlah_bayar, 0, ',', '.') }}<br>{{ ucfirst($p->metode_pembayaran) }}</td>
                <td>{{ $p->alasan_pembatalan }}</td>
                <td>{{ $p->pembatalOleh->name ?? '-' }}<br>{{ $p->tanggal_dibatalkan?->format('d/m/Y H:i') ?? '-' }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center">Tidak ada pembatalan pembayaran pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- produk terlaris pada periode --}}
    <div class="section-title">Produk Terlaris</div>
    <table class="items">
        <thead>
            <tr><th>No.</th><th>Produk</th><th class="text-right">Jumlah Terjual</th><th class="text-right">Omzet</th></tr>
        </thead>
        <tbody>
            @forelse($produkTerlaris as $i => $p)
            <tr><td>{{ $i + 1 }}</td><td>{{ $p->nama_produk }}</td><td class="text-right">{{ $p->total_terjual }} {{ $p->satuan }}</td><td class="text-right">Rp{{ number_format($p->total_omzet, 0, ',', '.') }}</td></tr>
            @empty
            <tr><td colspan="4" class="text-center">Tidak ada data produk terlaris.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- blok pengesahan pemilik --}}
    <div class="pengesahan">
        <div class="tanggal">Mengetahui,<br>Pringsewu, {{ now()->format('d/m/Y') }}</div>
        <div class="nama">{{ auth()->user()->name }}</div>
        <div class="jabatan">Pemilik Usaha</div>
    </div>

    <div class="footer-cetak">Dicetak otomatis oleh Sistem Bintang Frozen</div>
</body>
</html>