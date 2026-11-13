<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Priangan Kilat Express</title>
    <!-- Gunakan Bootstrap Lokal jika Offline, fallback CDN jika Online -->
    <link rel="stylesheet" href="{{ asset('bootstrap/css/bootstrap.min.css') }}" onerror="this.href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css'">
    <style>
        :root {
            --bg-page: #F4F7F4;
            --sidebar-bg: #143023;
            --primary-green: #1E6B45;
            --gold-accent: #F5B800;
        }
        body { background-color: var(--bg-page); font-family: 'Segoe UI', Roboto, sans-serif; color: #1D2621; }
        .bg-forest { background-color: var(--sidebar-bg) !important; color: #fff; }
        .bg-emerald { background-color: var(--primary-green) !important; color: #fff; }
        .bg-gold { background-color: var(--gold-accent) !important; color: #143023; font-weight: 800; }
        .btn-emerald { background-color: var(--primary-green); color: #fff; font-weight: 700; border: none; }
        .btn-emerald:hover { background-color: #165234; color: #fff; }
        .btn-gold { background-color: var(--gold-accent); color: #143023; font-weight: 700; border: none; }
        .sidebar { min-height: 100vh; width: 230px; background-color: var(--sidebar-bg); position: fixed; top: 0; left: 0; padding: 20px 14px; display: flex; flex-direction: column; }
        .sidebar .nav-link { color: #B5CBBF; font-weight: 500; border-radius: 6px; padding: 10px 14px; margin-bottom: 6px; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { background-color: var(--primary-green); color: #fff; font-weight: 700; }
        .main-content { margin-left: 230px; padding: 28px; }
        .card { border: 1px solid #DCE4DE; border-radius: 8px; box-shadow: none; }
        .table thead th { background-color: #D5E5DB; color: #143023; font-size: 12px; font-weight: 700; text-transform: uppercase; border-bottom: none; }
    </style>
</head>
<body>
    @yield('content')
    <script src="{{ asset('bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
