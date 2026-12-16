<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#122a36">
<title>{{ $title ?? __('ui.brand') }} · {{ __('ui.brand') }}</title>
<link rel="icon" href="{{ asset('favicon.ico') }}">
<link rel="stylesheet" href="{{ asset('styles.css') }}">
<link rel="stylesheet" href="{{ asset('backend.css') }}">
<link rel="stylesheet" href="{{ asset('conference-theme.css') }}">

<script src="{{ asset('frontend.js') }}" defer></script>
@stack('scripts')
