<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Bintang Frozen</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(160deg, #1f638b 0%, #3d9ec7 100%);
            padding: 20px;
            margin: 0;
        }
        .login-brand-title {
            color: #fff;
            font-weight: 700;
            font-size: 22px;
            letter-spacing: .5px;
        }
        .login-brand-subtitle {
            color: rgba(255,255,255,.8);
            font-size: 13px;
            margin-bottom: 24px;
            text-align: center;
        }
        .login-card {
            background: #fff;
            border-radius: 16px;
            padding: 32px 30px;
            width: 100%;
            max-width: 380px;
            box-shadow: 0 20px 50px rgba(13, 61, 94, .25);
        }
        .login-logo-card {
            width: 100px;
            height: auto;
            max-width: 100%;
            object-fit: contain;
            display: block;
            margin: 0 auto 18px;
        }
        .login-card h5 {
            color: #0D3D5E;
            font-weight: 700;
            text-align: center;
            margin-bottom: 20px;
        }
        .btn-login {
            background: #1f638b;
            border: none;
            font-weight: 600;
        }
        .btn-login:hover { background: #184f70; color: #fff; }
        .login-footer-note {
            text-align: center;
            color: rgba(255,255,255,.85);
            font-size: 12.5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="d-flex flex-column align-items-center">
        <div class="login-card">
            <img src="{{ asset('images/logo-bintang-frozen.png') }}" alt="Bintang Frozen" width="170" height="154" class="login-logo-card">

            <h5>Masuk ke Akun Anda</h5>

            @if ($errors->any())
                <div class="alert alert-danger py-2 small">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">Username</label>
                    <input type="text" name="username" value="{{ old('username') }}" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" name="remember" class="form-check-input" id="remember">
                    <label class="form-check-label small" for="remember">Ingat saya</label>
                </div>
                <button type="submit" class="btn btn-login w-100 text-white">Login</button>
            </form>
        </div>

        <div class="login-footer-note">Lupa password? Hubungi Owner Bintang Frozen.</div>
    </div>
</body>
</html>