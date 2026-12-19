<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? \App\Support\Settings::get('seo_title', 'Shri Harbans Lal Saraf Jewellers') }}</title>
    <meta name="description" content="{{ $description ?? \App\Support\Settings::get('seo_description', 'Gold and silver jewellery from Shri Harbans Lal Saraf Jewellers, Kathua.') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:bg-paper focus:px-3 focus:py-2">Skip to content</a>
    <div class="bg-ink text-ivory text-center text-[0.68rem] tracking-[0.22em] uppercase py-2">{{ \App\Support\Settings::get('address', 'Kathua, Jammu & Kashmir') }}</div>
    <header class="sticky top-0 z-40 border-b border-line bg-ivory/95 backdrop-blur" x-data="{ open: false, search: false }">
        <div class="container-page py-3">
            <div class="flex items-center justify-between gap-4">
                <button class="md:hidden btn btn-gold px-3" type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="site-nav">Menu</button>
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <img src="{{ asset('brand/logo.png') }}" alt="" class="h-14 w-14 rounded-full bg-paper object-cover">
                    <span class="leading-tight">
                        <span class="display block whitespace-nowrap text-lg text-maroon sm:text-xl">Shri Harbans Lal</span>
                        <span class="text-[0.68rem] tracking-[0.18em] uppercase text-gold-deep">Saraf Jewellers</span>
                    </span>
                </a>
                <div class="flex items-center gap-3 text-sm">
                    <button class="btn btn-gold px-3" type="button" @click="search = !search" :aria-expanded="search.toString()">Search</button>
                    <a href="{{ route('wishlist') }}" aria-label="Wishlist, {{ $wishlistCount ?? 0 }} saved"><span class="hidden sm:inline">Wishlist </span><span class="text-gold-deep">{{ $wishlistCount ?? 0 }}</span></a>
                    <a href="{{ auth()->check() ? route('account') : route('login') }}" aria-label="Account"><span class="hidden sm:inline">Account</span><span class="sm:hidden">You</span></a>
                    <a href="{{ route('cart') }}" aria-label="Cart, {{ $cartCount ?? 0 }} items"><span class="hidden sm:inline">Cart </span><span class="text-gold-deep">{{ $cartCount ?? 0 }}</span></a>
                </div>
            </div>
            <nav id="site-nav" class="mt-3 border-t border-line pt-3 md:block" :class="open ? 'block' : 'hidden md:block'">
                <ul class="flex flex-col gap-2 md:flex-row md:flex-wrap md:justify-center md:gap-x-6">
                    @foreach (['home' => 'Home', 'catalogue' => 'Jewellery', 'rates' => 'Gold & Silver Rates', 'calculator' => 'Jewellery Calculator', 'kitty' => 'Kitty Plans'] as $routeName => $label)
                        <li><a class="text-sm hover:text-maroon {{ request()->routeIs($routeName) ? 'text-maroon' : '' }}" href="{{ route($routeName) }}">{{ $label }}</a></li>
                    @endforeach
                    <li><a class="text-sm hover:text-maroon" href="{{ route('page', 'about') }}">About Us</a></li>
                    <li><a class="text-sm hover:text-maroon" href="{{ route('contact') }}">Contact</a></li>
                </ul>
            </nav>
        </div>
        <form x-show="search" x-cloak method="get" action="{{ route('catalogue') }}" class="container-page pb-4" role="search">
            <label class="sr-only" for="q">Search jewellery</label>
            <input id="q" class="field" type="search" name="q" value="{{ request('q') }}" placeholder="Search by name or SKU">
        </form>
    </header>
    <main id="content">
        @if (session('status'))
            <div class="container-page pt-6" role="status">
                <p class="border border-gold/40 bg-paper px-4 py-3 text-sm">{{ session('status') }}</p>
            </div>
        @endif
        @if ($errors->any())
            <div class="container-page pt-6" role="alert">
                <ul class="border border-maroon/30 bg-paper px-4 py-3 text-sm text-maroon">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
    <footer class="mt-20 border-t border-line bg-ink text-ivory">
        <div class="container-page grid gap-10 py-14 md:grid-cols-4">
            <div>
                <img src="{{ asset('brand/logo.png') }}" alt="" class="mb-4 h-16 w-16 rounded-full bg-paper">
                <p class="display text-2xl">{{ \App\Support\Settings::get('business_name', 'Shri Harbans Lal Saraf Jewellers') }}</p>
                <p class="mt-3 text-sm text-ivory/80">{{ \App\Support\Settings::get('address', 'Kathua, Jammu & Kashmir') }}</p>
                @if (\App\Support\Settings::get('phone'))
                    <p class="mt-2 text-sm"><a href="tel:{{ \App\Support\Settings::get('phone') }}">{{ \App\Support\Settings::get('phone') }}</a></p>
                @endif
                @if (\App\Support\Settings::get('email'))
                    <p class="text-sm"><a href="mailto:{{ \App\Support\Settings::get('email') }}">{{ \App\Support\Settings::get('email') }}</a></p>
                @endif
                <p class="mt-2 text-sm text-ivory/70">{{ \App\Support\Settings::get('hours') }}</p>
            </div>
            <div>
                <p class="eyebrow text-gold-bright">Visit</p>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="{{ route('catalogue') }}">Jewellery</a></li>
                    <li><a href="{{ route('rates') }}">Today's rates</a></li>
                    <li><a href="{{ route('calculator') }}">Calculator</a></li>
                    <li><a href="{{ route('kitty') }}">Kitty plans</a></li>
                </ul>
            </div>
            <div>
                <p class="eyebrow text-gold-bright">Policies</p>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="{{ route('page', 'privacy') }}">Privacy policy</a></li>
                    <li><a href="{{ route('page', 'terms') }}">Terms & conditions</a></li>
                    <li><a href="{{ route('page', 'refunds') }}">Refund & cancellation</a></li>
                    <li><a href="{{ route('page', 'shipping') }}">Shipping & delivery</a></li>
                </ul>
            </div>
            <div>
                <p class="eyebrow text-gold-bright">Account</p>
                <ul class="mt-3 space-y-2 text-sm">
                    @auth
                        <li><a href="{{ route('account') }}">Your account</a></li>
                        <li>
                            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
                        </li>
                    @else
                        <li><a href="{{ route('login') }}">Sign in</a></li>
                        <li><a href="{{ route('register') }}">Create account</a></li>
                    @endauth
                    <li><a href="{{ route('contact') }}">Contact the store</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10 py-4 text-center text-xs tracking-wide text-ivory/60">Prices on this website are estimates until confirmed at the counter. © {{ date('Y') }} {{ \App\Support\Settings::get('business_name', 'Shri Harbans Lal Saraf Jewellers') }}</div>
    </footer>
    <style>[x-cloak]{display:none !important}</style>
</body>
</html>
