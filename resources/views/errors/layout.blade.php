@php
    $logoUrl = '/images/Logo_SMPN2SungaiApit.png';
    $faviconUrl = '/favicon.ico';
    $dashboardUrl = '/dashboard';
    $loginUrl = '/login';
    try {
        $logoUrl = asset('images/Logo_SMPN2SungaiApit.png');
        $faviconUrl = asset('favicon.ico');
        $dashboardUrl = url('/dashboard');
        $loginUrl = url('/login');
    } catch (\Throwable) {
    }

    $tone = $tone ?? 'blue';
    $badgeStyles = [
        'blue'  => 'background:#eff6ff;border-color:#dbeafe;color:#1e40af;',
        'red'   => 'background:#fef2f2;border-color:#fecaca;color:#991b1b;',
        'amber' => 'background:#fffbeb;border-color:#fde68a;color:#92400e;',
    ];
    $badgeStyle = $badgeStyles[$tone] ?? $badgeStyles['blue'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Informasi Sistem') &mdash; Disiplinku</title>
    <link rel="icon" type="image/x-icon" href="{{ $faviconUrl }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background-color: #f8fafc;
            background-image:
                radial-gradient(circle at 12% 18%, rgba(11, 37, 77, 0.08) 0%, transparent 42%),
                radial-gradient(circle at 88% 82%, rgba(212, 160, 57, 0.12) 0%, transparent 42%);
            font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, -apple-system, sans-serif;
            color: #1e293b;
        }
        .card {
            width: 100%;
            max-width: 500px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 20px 44px -20px rgba(11, 37, 77, 0.18);
            text-align: center;
        }
        .accent-bar {
            height: 5px;
            background: linear-gradient(90deg, #0B254D 0%, #29569B 65%, #D4A039 100%);
        }
        .header-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 20px 24px 16px;
            border-bottom: 1px solid #f1f5f9;
        }
        .header-brand img { width: 34px; height: 34px; object-fit: contain; }
        .brand-meta { text-align: left; }
        .brand-title { font-size: 14px; font-weight: 800; color: #0B254D; letter-spacing: -0.01em; }
        .brand-sub { font-size: 11px; font-weight: 600; color: #64748b; margin-top: 1px; }
        .inner { padding: 28px 30px 30px; }
        .illustration {
            width: 120px;
            height: 92px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .float-subtle { animation: floatSubtle 4.2s ease-in-out infinite; }
        .spin-gentle { animation: spinGentle 12s linear infinite; transform-origin: 84px 34px; }
        @keyframes floatSubtle {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-4px); }
        }
        @keyframes spinGentle {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .code-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            border: 1px solid transparent;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            margin-bottom: 12px;
        }
        h1 {
            font-size: 21px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.01em;
            margin-bottom: 10px;
        }
        p {
            font-size: 14px;
            line-height: 1.7;
            color: #475569;
            max-width: 400px;
            margin: 0 auto 22px;
        }
        .info-strip {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 24px;
        }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 20px;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: transform 0.16s ease, box-shadow 0.16s ease, background 0.16s ease;
        }
        .btn:hover { transform: translateY(-1px); }
        .btn-primary {
            background: #0B254D;
            color: #ffffff;
            box-shadow: 0 8px 18px -10px rgba(11, 37, 77, 0.7);
        }
        .btn-primary:hover { background: #193c73; }
        .btn-secondary {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-secondary:hover { background: #f8fafc; border-color: #94a3b8; }
        .footer {
            padding: 13px 20px;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            font-size: 11.5px;
            color: #64748b;
        }
        @media (prefers-reduced-motion: reduce) {
            .float-subtle, .spin-gentle { animation: none; }
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="accent-bar"></div>
        <div class="header-brand">
            <img src="{{ $logoUrl }}" alt="Logo SMP Negeri 2 Sungai Apit" onerror="this.style.display='none'">
            <div class="brand-meta">
                <div class="brand-title">Disiplinku</div>
                <div class="brand-sub">SMP Negeri 2 Sungai Apit</div>
            </div>
        </div>
        <div class="inner">
            @hasSection('illustration')
                <div class="illustration" aria-hidden="true">@yield('illustration')</div>
            @endif

            <div class="code-badge" style="{{ $badgeStyle }}">@yield('badge', 'INFORMASI SISTEM')</div>
            <h1>@yield('heading')</h1>
            <p>@yield('message')</p>

            @hasSection('note')
                <div class="info-strip">@yield('note')</div>
            @endif

            <div class="actions">
                @hasSection('actions')
                    @yield('actions')
                @else
                    <a href="{{ $dashboardUrl }}" class="btn btn-primary">Kembali ke Dashboard</a>
                    <button type="button" onclick="window.history.back()" class="btn btn-secondary">Halaman Sebelumnya</button>
                @endif
            </div>
        </div>
        <div class="footer">SMP Negeri 2 Sungai Apit &bull; NPSN 10403473</div>
    </main>
</body>
</html>