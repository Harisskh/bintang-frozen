<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Nota {{ $salesOrder->nomor_so }} - Bintang Frozen</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #000; }
        .center { text-align: center; }
        .company-name { font-size: 18px; font-weight: bold; text-decoration: underline; }
        .company-address { font-size: 11px; }
        .doc-title { font-size: 14px; font-weight: bold; text-decoration: underline; margin-top: 8px; }
        .double-line { border-top: 2px solid #000; border-bottom: 1px solid #000; height: 4px; margin: 10px 0; }
        .info-table { width: 100%; margin-bottom: 10px; }
        .info-table td { padding: 2px 0; }
        .info-label { width: 140px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th, table.items td { border: 1px solid #000; padding: 5px 8px; }
        table.items th { background: #f0f0f0; text-align: left; }
        .text-right { text-align: right; }
        .total-row td { font-weight: bold; }
        .ttd-table { width: 100%; margin-top: 50px; }
        .ttd-table td { text-align: center; width: 50%; }
        .ttd-space { height: 60px; }
    </style>
</head>
<body>
    <div class="center">
        <div class="company-name">BINTANG FROZEN</div>
        <div class="company-address">Pasar, Kec. Gading Rejo, Kabupaten Pringsewu, Lampung 35372</div>
    </div>

    <div class="double-line"></div>

    <div class="center">
        <div class="doc-title">NOTA TITIPAN BARANG</div>
    </div>

    <table class="info-table">
        <tr>
            <td class="info-label">Nomor Nota</td>
            <td>: {{ $salesOrder->nomor_so }}</td>
        </tr>
        <tr>
            <td class="info-label">Tanggal Penjualan</td>
            <td>: {{ $salesOrder->tanggal_so->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="info-label">Nama Pelanggan</td>
            <td>: {{ $salesOrder->customer->nama_toko }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Barang</th>
                <th class="text-right">Harga Barang</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Jumlah Bayar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($salesOrder->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $item->product->nama_produk }}</td>
                <td class="text-right">Rp{{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                <td class="text-right">{{ $item->jumlah }} {{ $item->product->satuan }}</td>
                <td class="text-right">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="4" class="text-right">TOTAL JUMLAH BAYAR</td>
                <td class="text-right">Rp{{ number_format($salesOrder->total_harga, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <table class="ttd-table">
        <tr>
            <td colspan="2" class="text-right" style="padding-right: 60px;">Hormat Kami,</td>
        </tr>
        <tr>
            <td class="ttd-space"></td>
            <td class="ttd-space"></td>
        </tr>
        <tr>
            <td>Agen</td>
            <td>Bintang Frozen</td>
        </tr>
    </table>
</body>
</html>