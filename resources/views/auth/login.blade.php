<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · TokoKu POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/tokoku.css') }}">
</head>
<body>
<div class="login">
    <div class="card">
        <div class="lh">
            <div class="logo">T</div>
            <h2>Sistem POS TokoKu</h2>
            <p>Masuk ke sistem kasir &amp; manajemen penjualan</p>
        </div>
        <div class="lb">
            @if($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('login') }}" id="loginForm">
                @csrf
                <div class="field"><label for="username">Username Akun</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" placeholder="Masukkan username" required autofocus autocomplete="username"></div>
                <div class="field"><label for="password">Kata Sandi (Password)</label>
                    <input id="password" type="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password"></div>
                <button class="btn btn-pri btn-blk" type="submit">Masuk ke Sistem</button>
            </form>
        </div>

        @if(isset($demoUsers) && $demoUsers->isNotEmpty())
        <div class="demo">
            <p>Akun Pengujian Demo (1-Klik Masuk):</p>
            <div class="g">
                @foreach($demoUsers as $u)
                    <button type="button" class="demo-btn" data-username="{{ $u->username }}" data-password="{{ $demoPassword }}">
                        <b>{{ $u->name }}</b>
                        <small>user: {{ $u->username }} · {{ $u->role }}{{ $u->status === 'aktif' ? '' : ' (Nonaktif)' }}</small>
                    </button>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>
@if(isset($demoUsers) && $demoUsers->isNotEmpty())
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('.demo-btn');
  if (!b) return;
  document.getElementById('username').value = b.dataset.username;
  document.getElementById('password').value = b.dataset.password || '';
  document.querySelector('#loginForm button[type=submit]').focus();
});
</script>
@endif
</body>
</html>