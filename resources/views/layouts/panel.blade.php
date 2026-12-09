<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Panel')</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: -apple-system, sans-serif; background: #f8fafc; margin: 0; color: #0f172a; }
        nav { background: #0f172a; padding: 12px 24px; display: flex; gap: 16px; align-items: center; flex-wrap: wrap; }
        nav a { color: #cbd5e1; text-decoration: none; font-size: 13px; }
        nav a:hover { color: white; }
        nav .role-badge { background: #2563eb; color: white; padding: 2px 8px; border-radius: 4px; font-size: 11px; margin-right: 12px; }
        .container { max-width: 1000px; margin: 0 auto; padding: 24px; }
        .card { background: white; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; padding: 8px 4px; border-bottom: 1px solid #e2e8f0; color: #64748b; }
        td { padding: 8px 4px; border-bottom: 1px solid #f1f5f9; }
        input, select { padding: 8px 10px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 13px; margin-bottom: 10px; width: 100%; }
        label { font-size: 12px; color: #64748b; display: block; margin-bottom: 4px; }
        button { background: #2563eb; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 13px; }
        .status { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 10px; border-radius: 6px; margin-bottom: 16px; font-size: 13px; }
        h2 { font-size: 16px; margin-top: 0; }
    </style>
</head>
<body>
<nav>
    <span class="role-badge">{{ auth()->user()->user_type }}</span>
    <a href="{{ route('merchant.dashboard') }}">Merchant Dashboard</a>
    <a href="{{ route('merchant.plans') }}">My Plans</a>
    <a href="{{ route('merchant.customers') }}">My Customers</a>
    <a href="{{ route('plans.index') }}">Browse Plans (Customer)</a>
    <a href="{{ route('admin.plans') }}">Admin: All Plans</a>
    <a href="{{ route('plans.usage') }}">My Usage (Submit)</a>
    <form method="POST" action="{{ route('logout') }}" style="margin-left:auto;">
        @csrf
        <button type="submit" style="background:#64748b;">Logout ({{ auth()->user()->email }})</button>
    </form>
</nav>
<div class="container">
    @if (session('status'))
        <div class="status">{{ session('status') }}</div>
    @endif
    @yield('content')
</div>
</body>
</html>