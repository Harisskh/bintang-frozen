<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"> <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Bintang Frozen</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bintang-frozen.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com"> <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F0F8FF; }
        .login-card { max-width: 400px; margin: 80px auto; border: 1px solid #E2EBF3; border-radius: 12px; }
        .btn-primary-brand { background: #1f638b; border-color: #1f638b; }
        .btn-primary-brand:hover { background: #17506f; border-color: #17506f; }
    </style>
</head>
<body>
    {{-- kartu login di tengah; isi form masuk lewat $slot --}}
    <div class="login-card card shadow-sm p-4">
        <h4 class="text-center mb-1" style="color:#0D3D5E; font-weight:700;">Bintang Frozen</h4>
        <p class="text-center text-muted mb-4" style="font-size:14px;">Sistem Pencatatan Penjualan, Stok & Piutang</p>
        {{ $slot }}
    </div>
</body>
</html>