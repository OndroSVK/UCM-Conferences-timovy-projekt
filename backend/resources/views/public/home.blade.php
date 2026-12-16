@extends('layouts.public', ['title' => __('ui.home.title'), 'landing' => true])

@section('content')
    <section class="landing-hero" aria-labelledby="home-title">
        <div class="landing-wrap landing-hero-grid">
            <div class="landing-copy">
                <p class="landing-label">{{ __('ui.home.university') }}</p>
                <h1 id="home-title">{{ __('ui.home.heading') }} <em>{{ __('ui.home.heading_highlight') }}</em></h1>
                <p>{{ __('ui.home.intro') }}</p>
                <div class="actions">
                    <a class="btn lime" href="#participation">{{ __('ui.home.participation') }}</a>
                </div>
            </div>
            @include('public.landing-photo')
        </div>
    </section>

    <section id="participation" class="landing-wrap landing-section landing-about" aria-labelledby="participation-title">
        <h2 id="participation-title">{{ __('ui.home.participation') }}</h2>
        <div>
            <p>{{ __('ui.home.registration') }}</p>
            @guest
                <p>{{ __('ui.home.account') }}</p>
                <div class="landing-action">
                    <a class="btn primary" href="{{ route('login') }}">{{ __('ui.login') }}</a>
                </div>
            @endguest
        </div>
    </section>
@endsection
