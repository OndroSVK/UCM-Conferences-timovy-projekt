@extends('layouts.public', ['title' => $conference->name, 'landing' => true])

@php
    $isAns = $conference->subdomain === 'ans2027';
    $registrationOpen = $conference->isRegistrationOpen();
@endphp

@section('public-navigation')
    @if ($isAns)
        <a href="#ans-2025">{{ __('ui.ans_archive.title') }}</a>
    @endif
    <a href="#participation">{{ __('ui.conference.categories') }}</a>
    @if ($isAns)
        <a href="#gallery">{{ __('ui.conference.gallery_nav') }}</a>
    @endif
@endsection

@section('public-action')
    @if ($registrationOpen)
        <a class="btn" href="{{ route('register') }}">{{ __('ui.register') }}</a>
    @endif
@endsection

@section('content')
    <section class="landing-hero" aria-labelledby="conference-title">
        <div class="landing-wrap landing-hero-grid">
            <div class="landing-copy">
                <p class="landing-label">
                    @if ($isAns)
                        {{ __('ui.conference.demo') }}
                    @else
                        {{ __('ui.conference.dates', ['start' => $conference->starts_on->format('j M Y'), 'end' => $conference->ends_on->format('j M Y')]) }}
                        @if (filled($conference->venue))
                            · {{ $conference->venue }}
                        @endif
                    @endif
                </p>
                <h1 id="conference-title">{{ $conference->name }}</h1>
                @if ($isAns)
                    <p>{{ __('ui.conference.ans_summary') }}</p>
                @endif
                <div class="actions">
                    <a class="btn lime" href="{{ $isAns ? '#ans-2025' : '#participation' }}">{{ $isAns ? __('ui.ans_archive.title') : __('ui.home.participation') }}</a>
                </div>
            </div>
            @include('public.landing-photo')
        </div>
    </section>

    @if ($isAns)
        <section id="about" class="landing-wrap landing-section landing-about" aria-labelledby="about-title">
            <h2 id="about-title">{{ __('ui.conference.about') }}</h2>
            <p>{{ __('ui.conference.ans_intro') }}</p>
        </section>
        @include('public.ans-archive')
    @endif

    <section id="participation" class="landing-wrap landing-section" aria-labelledby="participation-title">
        <h2 id="participation-title">{{ __('ui.home.participation') }}</h2>
        @if ($isAns)
            <p class="landing-demo-note">{{ __('ui.conference.demo_notice') }}</p>
        @endif
        <div class="two-grid landing-details">
            <section class="card">
                <h3>{{ __('ui.conference.categories') }}</h3>
                <dl class="landing-list">
                    @foreach ($categories as $category)
                        <div>
                            <dt>{{ $category['name'] }}</dt>
                            <dd>{{ $category['price']->format() }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
            <section class="card">
                <h3>{{ __('ui.conference.deadlines') }}</h3>
                <dl class="landing-list">
                    @if ($isAns)
                        <div>
                            <dt>{{ __('ui.conference.event_dates') }}</dt>
                            <dd>{{ __('ui.conference.dates', ['start' => $conference->starts_on->format('j M Y'), 'end' => $conference->ends_on->format('j M Y')]) }}</dd>
                        </div>
                        @if (filled($conference->venue))
                            <div><dt>{{ __('ui.conference.venue') }}</dt><dd>{{ $conference->venue }}</dd></div>
                        @endif
                    @endif
                    <div><dt>{{ __('ui.conference.registration_deadline') }}</dt><dd>{{ $conference->registration_deadline->format('j M Y') }}</dd></div>
                    <div><dt>{{ __('ui.conference.submission_deadline') }}</dt><dd>{{ $conference->submission_deadline->format('j M Y') }}</dd></div>
                    <div><dt>{{ __('ui.conference.payment_deadline') }}</dt><dd>{{ $conference->payment_deadline->format('j M Y') }}</dd></div>
                </dl>
                @if ($conference->accommodation_url)
                    <p><a class="link" href="{{ $conference->accommodation_url }}" rel="noopener noreferrer" target="_blank">{{ __('ui.conference.accommodation') }}</a></p>
                @endif
            </section>
        </div>
        <div class="landing-action">
            @if ($registrationOpen)
                <a class="btn lime" href="{{ route('register') }}">{{ $isAns ? __('ui.conference.demo_registration') : __('ui.conference.register') }}</a>
            @else
                <p>{{ __('ui.conference.registration_closed') }}</p>
            @endif
        </div>
    </section>

    @if ($isAns)
        @include('public.conference-gallery')
    @endif
@endsection
