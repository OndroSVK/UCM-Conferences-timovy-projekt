<section id="ans-2025" class="landing-archive" aria-labelledby="archive-title">
    <div class="landing-wrap landing-section">
        <div class="landing-about">
            <header>
                <h2 id="archive-title">{{ __('ui.ans_archive.title') }}</h2>
                <p class="archive-edition">{{ __('ui.ans_archive.edition') }}</p>
            </header>
            <div>
                <p><strong>{{ __('ui.ans_archive.venue') }}</strong></p>
                <p>{{ __('ui.ans_archive.organisers') }}</p>
                <h3 class="archive-subheading">{{ __('ui.ans_archive.tracks_heading') }}</h3>
                <ul class="archive-tracks">
                    @foreach (__('ui.ans_archive.tracks') as $track)
                        <li>{{ $track }}</li>
                    @endforeach
                </ul>
            </div>
        </div>

        <h3 class="archive-subheading">{{ __('ui.ans_archive.keynotes') }}</h3>
        <div class="archive-speakers">
            <article class="card">
                <h4>Svetlana Hrouzková</h4>
                <p>Slovak University of Technology in Bratislava</p>
                <p>{{ __('ui.ans_archive.talk_hrouzkova') }}</p>
            </article>
            <article class="card">
                <h4>Marcin Bernas</h4>
                <p>University of Bielsko-Biala</p>
                <p>{{ __('ui.ans_archive.talk_bernas') }}</p>
            </article>
            <article class="card">
                <h4>Jacob Lorenzo Morales</h4>
                <p>Universidad de La Laguna</p>
                <p>{{ __('ui.ans_archive.talk_lorenzo') }}</p>
            </article>
        </div>

        <h3 class="archive-subheading">{{ __('ui.ans_archive.materials') }}</h3>
        <ul class="archive-links">
            <li><a class="link" href="https://ans2025.ucm.sk/2025_ANS_conference_program_finalny%20%281%29.pdf">{{ __('ui.ans_archive.programme') }}</a></li>
            <li><a class="link" href="https://fpv.ucm.sk/files/sk/veda-vyskum/konferencie-podujatia/ans/ans-2025-book-abstracts-final.pdf">{{ __('ui.ans_archive.abstracts') }}</a></li>
            <li><a class="link" href="https://fpv.ucm.sk/sk/aktuality/9-medzinarodna-konferencia-ans-2025.html">{{ __('ui.ans_archive.photos') }}</a></li>
            <li><a class="link" href="https://ans2025.ucm.sk/">{{ __('ui.ans_archive.website') }}</a></li>
        </ul>
    </div>
</section>
