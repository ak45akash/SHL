<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin · {{ $title ?? 'Shri Harbans Lal' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ivory font-sans text-ink">
    <div class="min-h-screen md:grid md:grid-cols-[240px_1fr]">
        <aside class="bg-ink text-ivory">
            <a href="{{ route('admin.dashboard') }}" class="block px-5 py-5">
                <span class="display text-2xl">SHL</span>
                <span class="block text-xs tracking-[0.16em] uppercase text-gold-bright">Admin</span>
            </a>
            <nav class="space-y-1 px-3 pb-8 text-sm">
                @foreach ([
                    'admin.dashboard' => 'Dashboard',
                    'admin.products.index' => 'Products',
                    'admin.categories' => 'Categories',
                    'admin.collections' => 'Collections',
                    'admin.rates' => 'Rates',
                    'admin.pricing' => 'Pricing rules',
                    'admin.orders.index' => 'Orders',
                    'admin.customers.index' => 'Customers',
                    'admin.coupons' => 'Coupons',
                    'admin.kitty' => 'Kitty plans',
                    'admin.kitty.memberships' => 'Kitty members',
                    'admin.wallet' => 'Wallet',
                    'admin.inventory' => 'Inventory',
                    'admin.homepage' => 'Homepage',
                    'admin.pages' => 'Pages',
                    'admin.messages' => 'Messages',
                    'admin.reports' => 'Reports',
                    'admin.users' => 'Staff',
                    'admin.settings' => 'Settings',
                ] as $routeName => $label)
                    <a class="block rounded px-3 py-2 hover:bg-white/10 {{ request()->routeIs($routeName) ? 'bg-white/10' : '' }}" href="{{ route($routeName) }}">{{ $label }}</a>
                @endforeach
                <a class="block px-3 py-2 text-gold-bright" href="{{ route('home') }}">View store</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="px-3 py-2 text-left" type="submit">Sign out</button></form>
            </nav>
        </aside>
        <div>
            <main class="px-5 py-8 md:px-10">
                @if (session('status'))<p class="mb-4 border border-gold/40 bg-paper px-4 py-3 text-sm" role="status">{{ session('status') }}</p>@endif
                @if ($errors->any())
                    <ul class="mb-4 border border-maroon/30 bg-paper px-4 py-3 text-sm text-maroon" role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
