<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tools Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        body{font-family:'Hind Siliguri',sans-serif;background:#f3f4ff;color:#17163a;min-height:100vh;display:flex;flex-direction:column}
        .wrap{width:100%;max-width:1080px;margin:0 auto;padding:0 20px}
        .top{background:#17163a;color:#fff}
        .top nav{display:flex;flex-wrap:wrap;gap:20px;align-items:center;padding-top:16px;padding-bottom:16px}
        .brand{font-size:1.5rem;font-weight:700;margin-right:auto}
        input,select,textarea{width:100%;border:1px solid #cfd0ee;border-radius:10px;padding:.7rem .9rem;background:#fff;color:#17163a}
        input[type=checkbox]{width:auto}
        button,.btn{background:#4f46e5;color:#fff;border-radius:10px;padding:.6rem 1.3rem;font-weight:600;cursor:pointer;display:inline-block}
        button:hover,.btn:hover{background:#3730a3}
        .btn.sun{background:#ffd23f;color:#17163a}
        .hero{background:#17163a;color:#fff;padding:56px 0 80px}
        .hero h1{font-size:clamp(2rem,5vw,3.4rem);font-weight:700;line-height:1.25;max-width:16ch;margin-bottom:16px}
        .hero p{color:#c7c8f0;font-size:1.15rem;max-width:52ch;margin-bottom:28px}
        .steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-top:-40px}
        .steps div{background:#fff;border-radius:14px;padding:18px 20px;box-shadow:0 8px 24px #17163a1a}
        .shop{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px;margin:20px 0 48px}
        .pass{background:#fff;border-radius:18px;overflow:hidden;display:flex;flex-direction:column;border:1px solid #dddef5}
        .pass-head{background:#4f46e5;color:#fff;padding:22px;font-size:1.4rem;font-weight:700}
        .pass-body{padding:18px 22px;flex:1}
        .pass-foot{border-top:2px dashed #cfd0ee;padding:16px 22px;display:flex;justify-content:space-between;align-items:center}
        footer{margin-top:auto;background:#17163a;color:#c7c8f0;text-align:center;padding:20px}
    </style>
</head>
<body>
<header class="top">
    <nav class="wrap">
        <a href="/" class="brand">Tools Store</a>
        @auth
            <a href="/orders">আমার অর্ডার</a>
            @if(auth()->user()->is_admin)<a href="/admin">অ্যাডমিন</a>@endif
            <form method="post" action="/logout">@csrf<button>লগআউট</button></form>
        @else
            <a href="/login">লগইন</a>
            <a href="/register" class="btn sun">রেজিস্ট্রেশন</a>
        @endauth
    </nav>
</header>
@yield('hero')
<main class="wrap" style="padding-bottom:32px">
    @if(session('ok'))<p class="my-4 p-3 rounded-lg bg-emerald-100">{{ session('ok') }}</p>@endif
    @if($errors->any())<p class="my-4 p-3 rounded-lg bg-red-100">{{ $errors->first() }}</p>@endif
    <div style="padding-top:{{ request()->is('/') ? '0' : '32px' }}">@yield('content')</div>
</main>
<footer>© {{ date('Y') }} Tools Store</footer>
</body>
</html>
