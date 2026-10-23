<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Kwitansi Pembayaran {{ $payment->salesOrder->nomor_so }} - Bintang Frozen</title>
    <style>
        @page { margin: 8mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #000; margin: 0; padding: 0; }
        .kwitansi-box { border: 2px solid #000; padding: 14px 18px; }
        .center { text-align: center; }
        .company-name { font-size: 16px; font-weight: bold; text-decoration: underline; }
        .company-address { font-size: 10px; }
        .doc-title { font-size: 13px; font-weight: bold; text-decoration: underline; margin-top: 6px; }
        .double-line { border-top: 2px solid #000; border-bottom: 1px solid #000; height: 4px; margin: 8px 0; }
        .info-table { width: 100%; margin-bottom: 8px; }
        .info-table td { padding: 2px 0; }
        .info-label { width: 130px; }
        .jumlah-box { border: 1px solid #000; background: #f0f0f0; margin: 12px 0; }
        .jumlah-box table { width: 100%; border-collapse: collapse; }
        .jumlah-box td { padding: 10px 14px; font-size: 16px; font-weight: bold; }
        .jumlah-box .angka { text-align: right; }
        .ttd-table { width: 220px; margin-top: 16px; margin-left: auto; }
        .ttd-table td { text-align: center; }
        .ttd-space { height: 36px; }
    </style>
</head>
<body>
<div class="kwitansi-box">
    {{-- kop: nama dan alamat usaha --}}
    <div class="center">
        <div class="company-name">BINTANG FROZEN</div>
        <div class="company-address">Pasar, Kec. Gading Rejo, Kabupaten Pringsewu, Lampung 35372</div>
    </div>

    <div class="double-line"></div>

    <div class="center"><div class="doc-title">KWITANSI PEMBAYARAN</div></div>

    {{-- rincian pembayaran --}}
    <table class="info-table">
        <tr><td class="info-label">Nomor Pembayaran</td><td>: PAY-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</td></tr>
        <tr><td class="info-label">Untuk Sales Order</td><td>: {{ $payment->salesOrder->nomor_so }}</td></tr>
        <tr><td class="info-label">Sudah Terima Dari</td><td>: {{ $payment->salesOrder->customer->nama_toko }}</td></tr>
        <tr><td class="info-label">Metode Pembayaran</td><td>: {{ ucfirst($payment->metode_pembayaran) }}</td></tr>
        <tr><td class="info-label">Total Sales Order</td><td>: Rp{{ number_format($payment->salesOrder->total_harga, 0, ',', '.') }}</td></tr>
    </table>

    {{-- nominal yang dibayarkan --}}
    <div class="jumlah-box">
        <table>
            <tr><td>Rp</td><td class="angka">{{ number_format($payment->jumlah_bayar, 0, ',', '.') }}</td></tr>
        </table>
    </div>

    {{-- tanda tangan penerima pembayaran --}}
    <table class="ttd-table">
        <tr><td>Pringsewu, {{ \Carbon\Carbon::parse($payment->created_at)->locale('id')->translatedFormat('d F Y') }}</td></tr>
        <tr><td style="padding-top:12px;">Penerima Pembayaran,</td></tr>
        <tr><td class="ttd-space"></td></tr>
        <tr><td>{{ $payment->pengaju->name }}</td></tr>
    </table>
</div>
</body>
</html>