{{--
    Admin chrome.

    Deliberately self-contained styling for now: the Cuba template is still a
    363 MB zip and wiring its SCSS needs a second Vite entry in vite.config.js,
    which belongs to the storefront session. This renders and works today
    without a build step; the Cuba skin replaces the <style> block, not the
    markup.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'FLOREX admin' }}</title>
    <style>
        :root { --ink:#1f2430; --muted:#6b7280; --line:#e5e7eb; --bg:#f7f7f9; --brand:#b4245c; --ok:#0f7b3f; --bad:#b42318; }
        * { box-sizing:border-box; }
        body { margin:0; font:15px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif; color:var(--ink); background:var(--bg); }
        header { background:#fff; border-bottom:1px solid var(--line); padding:14px 22px; display:flex; align-items:center; gap:18px; }
        header strong { color:var(--brand); letter-spacing:.04em; }
        nav a { color:var(--ink); text-decoration:none; margin-right:16px; }
        nav a[aria-current="page"] { font-weight:600; border-bottom:2px solid var(--brand); }
        .badge { background:var(--brand); color:#fff; border-radius:999px; padding:1px 8px; font-size:12px; margin-left:6px; }
        main { padding:22px; max-width:1100px; }
        h1 { font-size:21px; margin:0 0 4px; }
        .sub { color:var(--muted); margin:0 0 18px; }
        table { width:100%; border-collapse:collapse; background:#fff; border:1px solid var(--line); }
        th { text-align:left; background:#eef0f4; border-bottom:1px solid var(--line); padding:10px 12px; font-size:13px; }
        td { border-bottom:1px solid var(--line); padding:10px 12px; vertical-align:top; }
        .flash { background:#e7f6ec; border:1px solid var(--ok); color:var(--ok); padding:10px 12px; margin-bottom:16px; }
        .errors { background:#fdeceb; border:1px solid var(--bad); color:var(--bad); padding:10px 12px; margin-bottom:16px; }
        .req { color:var(--bad); }
        button { font:inherit; padding:6px 12px; border:1px solid var(--line); background:#fff; cursor:pointer; }
        button.go { background:var(--ok); border-color:var(--ok); color:#fff; }
        button.no { background:#fff; border-color:var(--bad); color:var(--bad); }
        input, textarea { font:inherit; padding:7px 9px; border:1px solid var(--line); width:100%; }
        form.inline { display:inline; }
        .right { float:right; }
    </style>
</head>
<body>
@auth('admin')
    <header>
        <strong>FLOREX</strong>
        <nav>
            <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
            <a href="{{ route('admin.orders.queue') }}" @if(request()->routeIs('admin.orders.queue')) aria-current="page" @endif>
                Confirmation queue
                @if(($queueCount ?? 0) > 0)<span class="badge">{{ $queueCount }}</span>@endif
            </a>
        </nav>
        <form method="POST" action="{{ route('admin.logout') }}" class="right">
            @csrf
            <button type="submit">Sign out {{ auth('admin')->user()->name }}</button>
        </form>
    </header>
@endauth

<main>
    @if (session('status'))
        <p class="flash">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="errors">
            @foreach ($errors->all() as $message)
                <div>{{ $message }}</div>
            @endforeach
        </div>
    @endif

    {{ $slot }}
</main>
</body>
</html>
