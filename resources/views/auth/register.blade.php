<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | LinkSupply</title>
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 24px; background: #f7f8f2; color: #26362a; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        main { width: min(100%, 420px); padding: 36px; border: 1px solid #d7e0d3; border-radius: 20px; background: #fff; box-shadow: 0 18px 50px #173d2412; }
        .brand { margin: 0 0 8px; color: #00750c; font-size: 14px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
        h1 { margin: 0; font-size: 28px; letter-spacing: -.03em; }
        .intro { margin: 8px 0 26px; color: #526357; font-size: 14px; line-height: 1.6; }
        label { display: block; margin: 18px 0 7px; font-size: 13px; font-weight: 650; }
        input { width: 100%; padding: 12px 13px; border: 1px solid #d7e0d3; border-radius: 10px; font: inherit; outline: none; }
        input:focus { border-color: #00750c; box-shadow: 0 0 0 3px #00750c20; }
        button { width: 100%; margin-top: 20px; padding: 12px; border: 0; border-radius: 10px; background: #00750c; color: white; font: inherit; font-weight: 700; cursor: pointer; transition: background-color 160ms ease; }
        button:hover { background: #155402; }
        button:focus-visible, a:focus-visible { outline: 2px solid #00750c; outline-offset: 3px; }
        .error { margin-top: 6px; color: #b42318; font-size: 13px; }
        .alert { margin: 0 0 16px; padding: 11px 13px; border-radius: 9px; background: #fff1f0; color: #a1261d; font-size: 13px; }
        .back { display: block; margin-top: 20px; color: #526357; font-size: 13px; text-align: center; text-decoration: none; }
        .back:hover { color: #00750c; }
    </style>
</head>
<body>
    <main>
        <p class="brand">LinkSupply</p>
        <h1>Buat akun</h1>
        <p class="intro">Pilih buyer untuk berbelanja atau seller untuk menawarkan produk.</p>

        @if ($errors->any())
            <div class="alert" role="alert">Periksa kembali data yang dimasukkan.</div>
        @endif

        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <label for="name">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus>
            @error('name')<p class="error">{{ $message }}</p>@enderror

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
            @error('email')<p class="error">{{ $message }}</p>@enderror

            <label for="role">Daftar sebagai</label>
            <select id="role" name="role" style="width:100%;padding:12px 13px;border:1px solid #d7e0d3;border-radius:10px;font:inherit;background:#fff;">
                <option value="buyer" @selected(old('role', 'buyer') === 'buyer')>Buyer (Pembeli / Restoran / Distributor)</option>
                <option value="seller" @selected(old('role') === 'seller')>Supplier / Seller (Petani, Nelayan, Peternak)</option>
            </select>
            @error('role')<p class="error">{{ $message }}</p>@enderror

            <label for="location">Kota / Kabupaten (opsional)</label>
            <input id="location" name="location" type="text" value="{{ old('location') }}" placeholder="Contoh: Sidoarjo" maxlength="150">

            <label for="province">Provinsi (opsional)</label>
            <input id="province" name="province" type="text" value="{{ old('province') }}" placeholder="Contoh: Jawa Timur" maxlength="100">

            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            @error('password')<p class="error">{{ $message }}</p>@enderror

            <label for="password_confirmation">Ulangi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            <button type="submit">Daftar</button>
        </form>
        <a class="back" href="{{ route('login') }}">Sudah punya akun? Masuk</a>
        <a class="back" href="{{ route('catalog.index') }}">Kembali ke katalog</a>
    </main>
</body>
</html>
