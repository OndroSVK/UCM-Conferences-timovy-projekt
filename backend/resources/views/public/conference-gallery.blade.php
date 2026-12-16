<section id="gallery" class="landing-gallery" aria-labelledby="gallery-title">
    <div class="landing-wrap landing-section">
        <header class="landing-section-heading">
            <h2 id="gallery-title">{{ __('ui.conference.gallery') }}</h2>
            <p>{{ __('ui.conference.illustrative_photos') }}</p>
        </header>
        <div class="landing-gallery-grid">
            @foreach (['photo_lectures', 'photo_posters', 'photo_discussions'] as $label)
                @php($caption = __('ui.conference.' . $label))
                @php($photo = asset('assets/conference/gallery-' . $loop->iteration . '.webp'))
                <figure>
                    <a href="{{ $photo }}" data-gallery-photo data-caption="{{ $caption }}" aria-label="{{ __('ui.conference.open_photo', ['caption' => $caption]) }}">
                        <img src="{{ $photo }}" width="724" height="724" alt="" loading="lazy" decoding="async">
                    </a>
                    <figcaption>{{ $caption }}</figcaption>
                </figure>
            @endforeach
        </div>
    </div>

    <dialog id="conference-photo" aria-labelledby="conference-photo-caption">
        <form method="dialog">
            <button type="submit" class="btn">{{ __('ui.conference.close_photo') }}</button>
        </form>
        <figure>
            <img class="gallery-enlarged" alt="">
            <figcaption id="conference-photo-caption"></figcaption>
        </figure>
    </dialog>
</section>

@push('scripts')
    <script src="{{ asset('conference-gallery.js') }}" defer></script>
@endpush
