<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
</head>
<body>
<a class="skip" href="#main">{{ __('ui.skip') }}</a>
<div id="app">
    <header class="public-header">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ __('ui.brand') }}">
            <span class="brand-mark">u</span>
            <span>UCM <small>CONFERENCES</small></span>
        </a>
        <nav class="public-nav" aria-label="Main">
            @hasSection('public-navigation')
                <div class="public-nav-sections">@yield('public-navigation')</div>
            @endif
            <div class="public-nav-controls">
                @yield('public-action')
                @auth
                    <a href="{{ route(\App\Http\Controllers\HomeController::routeFor(app(\App\Modules\Auth\Actions\ResolvePostLoginDestination::class)->handle(auth()->user()))) }}">{{ auth()->user()->name }}</a>
                    <form class="inline-form" method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn flat">{{ __('ui.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">{{ __('ui.login') }}</a>
                @endauth
            </div>
        </nav>
    </header>
    <main id="main" tabindex="-1" @class(['public-main', 'public-landing' => $landing ?? false])>
        <div class="public-content stack">
            @include('partials.flash')
            @yield('content')
        </div>
    </main>
    <footer class="public-footer">
        <span>{{ __('ui.brand') }} · {{ __('ui.home.university') }}</span>
        @unless ($landing ?? false)
            <span>{{ __('ui.test_invoice_notice') }}</span>
        @endunless
    </footer>
</div>
</body>
</html>
