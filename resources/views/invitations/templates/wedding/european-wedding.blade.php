{{--
  European Wedding — a French château at dusk (prefix `eu`). Built on WeddingData + <x-invite-kit>; every wedding
  field, each section hiding itself when its field is empty / locked.

  The garden (both scenes): one fixed stage behind everything, sized like object-fit:cover, showing the wisteria
    conservatory assets/background/image/bg-09-{tall,wide}.webp (from background/bg-09.png: its baked-in names removed,
    denoised, upscaled; wide = the scene with soft mirrored wings). Pieces of the same picture sit on top of it — the
    wisteria strands (hanging from the top) and the flower clumps (rooted at the bottom) — and sway on a spring
    (JS `garden()`); butterflies fly from flower to flower and their wing beats push the flowers they touch.
  Cover: `headline`, the names (or `title_image`) in the misty arch window where the picture's own lettering was, the
    date; at the bottom a cream plaque with the guest's name and «open». A tap is a gust of wind.
    Opening «into the garden»: the words float away, a gust bends every flower, butterflies scatter, the stage moves
    into the arch under a bloom of light, and the page appears with a cream veil over the same garden.
  Page: over the garden veil, champagne gold flourishes that draw themselves, an arched
    window hero (`cover_image`), a letterpress invitation card with a wine wax seal that presses itself on, oval cameos
    (`groom_photo` / `bride_photo`), `message` in guillemets, calendar + split-flap countdown, `story_chapters` as
    vintage postcards (stamp, postmark «Place | when», addressed to the guest; a tap flips one to a gallery photo),
    «Le Programme» menu card (or `schedule_image`), a photo album with gold corners (FLIP preview), venue card + map,
    dress code as ribbon spools, guest notes as tags, an R.S.V.P. reply card that gets sealed, a gift envelope that
    opens to the QR, calling cards, letters, a finale arch (`background_image`) with `closing_line` and «throw petals».
  CSS public/css/invitations/european-wedding.css · JS public/js/invitations/european-wedding.js ·
  demo /demo/wedding/european-wedding (?open=1 skips the cover).
--}}
@php
    use App\Models\InvitationTemplate;
    use App\Support\Invitations\WeddingData as W;

    $w = W::from($fields, $invitation, $recipient ?? null, ['accent' => '#4a6491', 'closing_line' => 'Pour toujours · Forever']);
    $kh = fn (?string $s) => W::isKhmer($s) ? ' eu-kh' : '';
    $guest = ! empty($recipientName) ? $recipientName : 'លោក លោកស្រី អ្នកនាង កញ្ញា';
    $skipCover = request()->boolean('open');
    $euAsset = fn (string $f) => asset($f).'?v='.@filemtime(public_path($f));

    // Latin names under Khmer ones (the editor's «Latin names» switch), only when they add something
    $latin = collect([$w->field('groom_name_latin'), $w->field('bride_name_latin')])
        ->map(fn ($n) => $n !== '' ? W::pretty($n) : '')->filter()->implode(' & ');
    $showLatin = $latin !== '' && InvitationTemplate::showsLatinNames($fields) && $latin !== $w->coupleTitle;

    $eventYear = $w->eventDate?->year;

    // the garden picture: portrait for phones, landscape (with soft mirrored wings) for wide screens
    $gardenTall = $euAsset('images/invitations/assets/background/image/bg-09-tall.webp');
    $gardenWide = $euAsset('images/invitations/assets/background/image/bg-09-wide.webp');
    $ovalFrame = $euAsset('images/invitations/assets/img-frame/european-frame-olive.webp');
    $topFrame = $euAsset('images/invitations/assets/head-flowers/eu-top-frame.webp');

    // the cover film (from background/video/bg-p09.mp4): the intro (0–6 s: the fountain garden → through the doors → the
    // wisteria conservatory), then a seamless loop of the conservatory (6–14.5 s) that plays until «open».
    // Not with ?open=1; ?intro=0 starts straight on the loop (for review).
    $showFilm = ! $skipCover;
    $playIntro = $showFilm && request('intro') !== '0';
    $film = fn (string $v) => $euAsset('images/invitations/assets/background/video/bg-p09-'.$v);

    // a little château engraving (the stamp on the postcards and the venue card), 1000 × 400
    $chateau = '<g id="eu-chateau">'
        .'<path d="M95 400V240l60-36 60 36v160zM785 400V240l60-36 60 36v160z"/>'
        .'<path d="M200 400V170h70v230zM730 400V170h70v230z"/><path d="M190 172l45-92 45 92zM720 172l45-92 45 92z"/>'
        .'<path d="M235 80V58M765 80V58" stroke="currentColor" stroke-width="3" fill="none"/>'
        .'<path d="M260 400V200h480v200z"/><path d="M250 202l40-52h420l40 52z"/>'
        .'<path d="M440 400V120h120v280z"/><path d="M430 122l70-72 70 72z"/><path d="M500 50V18" stroke="currentColor" stroke-width="3" fill="none"/>'
        .'<path d="M330 150v-22h14v22zM650 150v-22h14v22z"/>'
        .'</g>';

    // gold flourish divider; draws itself when revealed
    $flourishHalf = '<path class="eu-ln" pathLength="1" d="M118 15C104 15 96 6 82 8c-10 2-11 14-2 14 7 0 8-7 2-9"/>'
        .'<path class="eu-ln" pathLength="1" d="M76 15H14"/><path class="eu-ln" pathLength="1" d="M60 15c-6-8-16-9-20-3"/>'
        .'<circle cx="9" cy="15" r="2" fill="currentColor" stroke="none"/>';
    $flourish = '<svg class="eu-flourish" viewBox="0 0 260 30" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round">'
        .$flourishHalf.'<g transform="matrix(-1 0 0 1 260 0)">'.$flourishHalf.'</g>'
        .'<path d="M130 6l7 9-7 9-7-9z" fill="currentColor" stroke="none"/></g></svg>';

    // a wine-red wax seal with an irregular edge; the initials sit on it in HTML
    $sealEdge = [];
    for ($i = 0; $i <= 72; $i++) {
        $t = $i / 72 * 2 * M_PI;
        $r = 54 + 2.6 * sin(7 * $t) + 1.8 * sin(13 * $t + 1) + 1.2 * cos(5 * $t);
        $sealEdge[] = round(60 + $r * cos($t), 1).' '.round(60 + $r * sin($t), 1);
    }
    $seal = function (string $class = '') use ($sealEdge, $w) {
        return '<span class="eu-seal '.$class.'" aria-hidden="true"><svg viewBox="0 0 120 120">'
            .'<path class="eu-seal-wax" d="M'.implode('L', $sealEdge).'Z"/>'
            .'<circle cx="60" cy="60" r="41" fill="none" class="eu-seal-ring"/>'
            .'<circle cx="60" cy="60" r="36" fill="none" class="eu-seal-ring thin"/>'
            .'<ellipse cx="44" cy="40" rx="16" ry="9" class="eu-seal-shine" transform="rotate(-30 44 40)"/>'
            .'</svg><b'.(W::isKhmer($w->initials) ? ' class="eu-kh"' : '').'>'.e($w->initials).'</b></span>';
    };

    $hasStory = $w->story->isNotEmpty();
    $galleryCount = $w->gallery->count();
@endphp
<title>{{ $w->coupleTitle ?: 'សិរីមង្គលអាពាហ៍ពិពាហ៍' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Pinyon+Script&family=Moulpali&family=Noto+Serif+Khmer:wght@400;600&family=Kantumruy+Pro:wght@300;400;500;600&display=swap">
<link rel="stylesheet" href="{{ $euAsset('css/invitations/european-wedding.css') }}">

<link rel="preload" as="image" href="{{ $gardenTall }}" media="(max-aspect-ratio: 1/1)">
<link rel="preload" as="image" href="{{ $gardenWide }}" media="(min-aspect-ratio: 1/1)">

<div class="eu{{ $skipCover ? ' is-open' : '' }}{{ $showFilm ? ' eu-intro-on' : '' }}" style="--eu-accent:{{ $w->accent }}; --ik-accent:{{ $w->accent }};"
  data-rsvp-url="{{ $w->rsvpUrl }}">
  <script>document.currentScript.parentNode.classList.add('js');</script>

  {{-- shared drawings: the château engraving, a gold gradient --}}
  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
      <linearGradient id="eu-gold" x1="0" y1="0" x2="1" y2="1">
        <stop offset="0" stop-color="#f6e3b0"/><stop offset=".45" stop-color="#c9a25a"/><stop offset=".7" stop-color="#f1d79a"/><stop offset="1" stop-color="#9c7a3c"/>
      </linearGradient>
      {!! $chateau !!}
    </defs>
  </svg>

  {{-- ===================== THE GARDEN (behind both scenes) =====================
       .eu-stage keeps the picture's shape and covers the screen; the JS adds the swaying flower pieces (.eu-fl) cut
       from the same picture and the butterflies. --}}
  <div class="eu-garden" id="eu-garden" aria-hidden="true">
    <div class="eu-stage" id="eu-stage">
      <picture>
        <source media="(min-aspect-ratio: 1/1)" srcset="{{ $gardenWide }}">
        <img class="eu-stage-img" id="eu-stage-img" src="{{ $gardenTall }}" alt="" decoding="async" fetchpriority="high">
      </picture>
      <div class="eu-flowers" id="eu-flowers"></div>
    </div>
    <div class="eu-flies" id="eu-flies"></div>
    <div class="eu-veil"></div>
    <div class="eu-bloom" id="eu-bloom"></div>
  </div>

  {{-- ===================== THE COVER FILM =====================
       Behind the cover words (z 70, under the cover): the intro plays once (fountain → doors → conservatory), its last
       frame = the first frame of the loop, then the loop plays on until «open». Muted + playsinline so phones autoplay
       it; the JS picks the portrait / landscape files and falls back to the still garden if video can't play. --}}
  @if ($showFilm)
    <div class="eu-film{{ $playIntro ? ' is-intro' : '' }}" id="eu-film" aria-hidden="true"
      data-intro-tall="{{ $film('intro-tall.mp4') }}" data-intro-wide="{{ $film('intro-wide.mp4') }}"
      data-loop-tall="{{ $film('loop-tall.mp4') }}" data-loop-wide="{{ $film('loop-wide.mp4') }}"
      data-poster-tall="{{ $film(($playIntro ? 'intro' : 'loop').'-tall.webp') }}" data-poster-wide="{{ $film(($playIntro ? 'intro' : 'loop').'-wide.webp') }}">
      @if ($playIntro)<video class="eu-film-v intro" id="eu-film-intro" muted playsinline webkit-playsinline preload="auto" disablepictureinpicture disableremoteplayback></video>@endif
      <video class="eu-film-v loop" id="eu-film-loop" muted playsinline webkit-playsinline loop preload="auto" disablepictureinpicture disableremoteplayback></video>
      @if ($playIntro)<div class="eu-intro-bar"><i id="eu-intro-bar"></i></div>@endif
    </div>
  @endif

  {{-- ===================== COVER ===================== --}}
  @unless ($skipCover)
    <div class="eu-cover" id="eu-cover" role="dialog" aria-modal="true" aria-label="{{ trim('លិខិតអញ្ជើញ '.$w->coupleTitle) }}">
      <div class="eu-cover-text" id="eu-cover-text">
        <p class="eu-eyebrow"><span class="eu-kh">សិរីមង្គលអាពាហ៍ពិពាហ៍</span></p>
        @if ($w->headline !== '')<p class="eu-cover-head{{ $kh($w->headline) }}">{{ $w->headline }}</p>@endif
        {{-- the bride & groom in the gilded Rococo oval (assets/img-frame/european-frame-olive.webp, recoloured from
             green, trimmed): the photo is clipped to the frame's inner oval; light sweeps across the frame, sparkles
             twinkle on the crests, a soft halo breathes behind it. No photo = their initials on cream glass. --}}
        <div class="eu-oval" id="eu-oval" style="--eu-frame:url('{{ $ovalFrame }}')">
          <span class="eu-oval-halo" aria-hidden="true"></span>
          <div class="eu-oval-photo{{ $w->cover ? '' : ' is-empty' }}">
            @if ($w->cover)
              <img src="{{ $w->cover }}" alt="{{ $w->coupleTitle }}" decoding="async">
            @else
              <span class="{{ trim($kh($w->initials)) }}">{{ $w->initials }}</span>
            @endif
            <i class="eu-oval-glass" aria-hidden="true"></i>
          </div>
          <img class="eu-oval-frame" src="{{ $ovalFrame }}" alt="" aria-hidden="true" decoding="async">
          <span class="eu-oval-shine" aria-hidden="true"></span>
          {{-- two comets of light running round the frame, one behind the other --}}
          <span class="eu-oval-orbit" aria-hidden="true"></span><span class="eu-oval-orbit two" aria-hidden="true"></span>
          @foreach ([[50, 3.5, 0], [50, 96.5, 1.6], [3, 50, .8], [97, 50, 2.4], [22, 14, 3.1], [78, 86, 3.9]] as [$sx, $sy, $sd])
            <i class="eu-oval-spark" style="left:{{ $sx }}%;top:{{ $sy }}%;--d:{{ $sd }}s" aria-hidden="true"></i>
          @endforeach
        </div>
        @if ($w->titleImage)
          <img class="eu-title-img" src="{{ $w->titleImage }}" alt="{{ $w->coupleTitle }}">
        @else
          <h1 class="eu-cover-names{{ $kh($w->coupleTitle) }}">{{ $w->coupleTitle }}</h1>
        @endif
        @if ($showLatin)<p class="eu-latin">{{ $latin }}</p>@endif
        @if ($w->dateNumeric)<p class="eu-cover-date">{{ $w->dateNumeric }}</p>@endif
      </div>

      {{-- the guest: «សូមគោរពអញ្ជើញ», then the name in a modern-classic frame — a frosted ivory panel with a fine
           double rule in antique olive, gold corner brackets and a small diamond on each side — then the «open» button --}}
      <div class="eu-plaque" id="eu-plaque">
        <p class="eu-plaque-to">សូមគោរពអញ្ជើញ</p>
        <div class="eu-nameplate">
          <i class="eu-np-c tl" aria-hidden="true"></i><i class="eu-np-c tr" aria-hidden="true"></i>
          <i class="eu-np-c bl" aria-hidden="true"></i><i class="eu-np-c br" aria-hidden="true"></i>
          <i class="eu-np-d l" aria-hidden="true"></i><i class="eu-np-d r" aria-hidden="true"></i>
          <p class="eu-plaque-guest{{ $kh($guest) }}">{{ $guest }}</p>
        </div>
        <button type="button" class="eu-open-btn" id="eu-open">
          <span class="eu-ob-spark l" aria-hidden="true">✦</span>
          <svg class="eu-ob-heart" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5s-7.2-4.4-9.4-9A5.3 5.3 0 0 1 12 6.4a5.3 5.3 0 0 1 9.4 5.1c-2.2 4.6-9.4 9-9.4 9z"/></svg>
          <span class="eu-ob-text">បើកសំបុត្រ · Open</span>
          <span class="eu-ob-spark r" aria-hidden="true">✦</span>
        </button>
      </div>
    </div>
  @endunless

  {{-- ===================== TOP FRAME (second scene) =====================
       The wisteria picture (assets/head-flowers/eu-top-frame.webp, background removed) hangs over the top of the screen
       once the invitation is open, in portrait and landscape. It is two corner pieces (the picture's left and right
       halves); a still copy sits underneath and the JS lays wide, soft-edged strands over it that lean in the breeze like the first scene's flowers. --}}
  <div class="eu-top" id="eu-top" aria-hidden="true" style="--eu-top:url('{{ $topFrame }}')">
    <div class="eu-top-half l" data-half="0"><span class="eu-top-base"></span></div>
    <div class="eu-top-half r" data-half="1"><span class="eu-top-base"></span></div>
  </div>

  {{-- ===================== PAGE ===================== --}}
  <main class="eu-page" id="eu-page">
    {{-- hero: the couple in an arched window --}}
    <section class="eu-sec eu-hero" id="eu-hero">
      <p class="eu-eyebrow ik-r" data-ik="up">{{ $eventYear ? 'Le mariage · '.$eventYear : 'Le mariage' }}</p>
      @if ($w->cover)
        <div class="eu-window ik-r" data-ik="zoom">
          <div class="eu-window-in"><img src="{{ $w->cover }}" alt="{{ $w->coupleTitle }}" id="eu-hero-img"></div>
        </div>
      @endif
      @if ($w->headline !== '')<p class="eu-hero-head ik-r{{ $kh($w->headline) }}" data-ik="up">{{ $w->headline }}</p>@endif
      @if ($w->titleImage)
        <img class="eu-title-img ik-r" data-ik="blur" src="{{ $w->titleImage }}" alt="{{ $w->coupleTitle }}">
      @else
        <h2 class="eu-names ik-r{{ $kh($w->coupleTitle) }}" data-ik="blur" id="eu-hero-names">{{ $w->coupleTitle }}</h2>
      @endif
      @if ($showLatin)<p class="eu-latin ik-r" data-ik="up">{{ $latin }}</p>@endif
      <div class="ik-r eu-flour-wrap" data-ik="up">{!! $flourish !!}</div>
      @if ($w->dateKhmer)<p class="eu-hero-date ik-r" data-ik="up">{{ $w->dateKhmer }}</p>@endif
    </section>

    {{-- the invitation: letterpress card + wax seal --}}
    <section class="eu-sec">
      <div class="eu-card eu-invite ik-r" data-ik="fold" data-eu-seal>
        {!! $seal('eu-seal--top') !!}
        @if ($w->groomParents || $w->brideParents)
          <div class="eu-parents">
            @if ($w->groomParents)<div><span class="eu-small">ខាងកូនប្រុស</span>@foreach ($w->groomParents as $p)<p>{{ $p }}</p>@endforeach</div>@endif
            @if ($w->brideParents)<div><span class="eu-small">ខាងកូនស្រី</span>@foreach ($w->brideParents as $p)<p>{{ $p }}</p>@endforeach</div>@endif
          </div>
        @endif
        <p class="eu-eyebrow">Vous êtes invités</p>
        <h3 class="eu-h">សូមគោរពអញ្ជើញ</h3>
        <p class="eu-guest{{ $kh($guest) }}">{{ $guest }}</p>
        <p class="eu-reception ik-r" data-ik="words">{{ $w->receptionText }}</p>
        @if ($w->groom || $w->bride)
          <div class="eu-couple-line">
            @if ($w->groom)<span class="{{ trim($kh($w->groom)) }}"><small>កូនប្រុសនាម</small>{{ $w->groom }}</span>@endif
            @if ($w->groom && $w->bride)<i>&amp;</i>@endif
            @if ($w->bride)<span class="{{ trim($kh($w->bride)) }}"><small>កូនស្រីនាម</small>{{ $w->bride }}</span>@endif
          </div>
        @endif
        {!! $flourish !!}
        @if ($w->dateKhmer)<p class="eu-date">{{ $w->dateKhmer }}</p>@endif
        @if ($w->khmerDate)<p class="eu-soft">{{ $w->khmerDate }}</p>@endif
        @if ($w->timeKhmer)<p class="eu-time">{{ $w->timeKhmer }}</p>@endif
        @if ($w->venueName)<p class="eu-soft">{{ $w->venueName }}</p>@endif
      </div>
    </section>

    {{-- the bride & groom: oval cameos --}}
    @if ($w->groomPhoto || $w->bridePhoto)
      <section class="eu-sec">
        <p class="eu-eyebrow ik-r" data-ik="up">Les mariés</p>
        <h3 class="eu-h ik-r" data-ik="up">កូនកំលោះ &amp; កូនក្រមុំ</h3>
        <div class="eu-cameos">
          @foreach ([[$w->groomPhoto, $w->groom, 'កូនកំលោះ', 'left'], [$w->bridePhoto, $w->bride, 'កូនក្រមុំ', 'right']] as [$photo, $name, $role, $dir])
            @if ($photo)
              <figure class="eu-cameo ik-r" data-ik="{{ $dir }}">
                <button type="button" class="eu-cameo-frame" data-ik-photo data-group="couple" data-full="{{ $photo }}" data-cap="{{ $name }}" aria-label="{{ $name }}">
                  <img src="{{ $photo }}" alt="" loading="lazy">
                </button>
                <figcaption><small>{{ $role }}</small><span class="{{ trim($kh($name)) }}">{{ $name }}</span></figcaption>
              </figure>
            @endif
            @if ($loop->first && $w->groomPhoto && $w->bridePhoto)<span class="eu-amp ik-r" data-ik="pop" aria-hidden="true">&amp;</span>@endif
          @endforeach
        </div>
      </section>
    @endif

    {{-- a note from the couple --}}
    @if ($w->message !== '')
      <section class="eu-sec">
        <blockquote class="eu-quote">
          <span class="eu-guil" aria-hidden="true">«</span>
          <p class="ik-r{{ $kh($w->message) }}" data-ik="words">{{ $w->message }}</p>
          <span class="eu-guil end" aria-hidden="true">»</span>
          @if ($w->coupleTitle)<footer class="ik-r{{ $kh($w->coupleTitle) }}" data-ik="up">— {{ $w->coupleTitle }}</footer>@endif
        </blockquote>
      </section>
    @endif

    {{-- save the date --}}
    @if ($w->calendar)
      <section class="eu-sec">
        <p class="eu-eyebrow ik-r" data-ik="up">Réservez la date</p>
        <h3 class="eu-h ik-r" data-ik="up">សូមចំណាំថ្ងៃ</h3>
        <div class="eu-card eu-cal-card ik-r" data-ik="zoom">
          <p class="eu-cal-title">{{ $w->calendar['title'] }}</p>
          <div class="eu-cal">
            @foreach (W::KH_DAYS_SHORT as $d)<span class="eu-cal-dn">{{ $d }}</span>@endforeach
            @foreach ($w->calendar['cells'] as $c)
              <span class="{{ $c === $w->calendar['day'] ? 'on' : '' }}">@if ($c === $w->calendar['day'])<svg class="eu-cal-ring" viewBox="0 0 50 50" aria-hidden="true"><path class="eu-ln" pathLength="1" d="M25 4C38 3 47 13 46 26 45 39 34 47 22 46 10 45 3 35 4 23 6 12 16 5 30 6"/></svg>@endif{{ $c ? W::khDigits($c) : '' }}</span>
            @endforeach
          </div>
          @if ($w->timeKhmer)<p class="eu-time">{{ $w->timeKhmer }}</p>@endif
          @if ($w->showCountdown)
            <div class="eu-count" id="eu-count" data-target="{{ $w->isoDate }}">
              @foreach (['d' => 'ថ្ងៃ', 'h' => 'ម៉ោង', 'm' => 'នាទី', 's' => 'វិនាទី'] as $u => $l)
                <div class="eu-tile"><b data-u="{{ $u }}">០០</b><span>{{ $l }}</span></div>
              @endforeach
            </div>
          @endif
        </div>
      </section>
    @endif

    {{-- our story: vintage postcards --}}
    @if ($hasStory)
      <section class="eu-sec eu-sec--wide">
        <p class="eu-eyebrow ik-r" data-ik="up">Notre histoire</p>
        <h3 class="eu-h ik-r" data-ik="up">ដំណើររឿងស្នេហារបស់យើង</h3>
        @if ($galleryCount)<p class="eu-hint ik-r" data-ik="up">ចុចលើកាតប៉ុស្តាល់ ដើម្បីត្រឡប់មើលរូបភាព</p>@endif
        <div class="eu-postcards">
          @foreach ($w->story as $i => $c)
            @php $photo = $galleryCount ? $w->gallery[$i % $galleryCount] : null; @endphp
            <div class="eu-pc-wrap ik-r" data-ik="{{ $loop->odd ? 'left' : 'right' }}" style="--tilt:{{ $loop->odd ? -1.6 : 1.4 }}deg" data-eu-postmark>
              <div class="eu-pc{{ $photo ? ' can-flip' : '' }}" @if ($photo) role="button" tabindex="0" aria-pressed="false" aria-label="{{ $c['place'] ?: 'កាតប៉ុស្តាល់' }} — ត្រឡប់មើលរូបភាព" @endif>
                <div class="eu-pc-face eu-pc-back">
                  <div class="eu-pc-msg">
                    <p class="eu-pc-n">№ {{ W::khDigits($i + 1) }}</p>
                    @if ($c['place'])<p class="eu-pc-place{{ $kh($c['place']) }}">{{ $c['place'] }}</p>@endif
                    <p class="eu-pc-text">{{ $c['text'] }}</p>
                  </div>
                  <div class="eu-pc-side">
                    <span class="eu-stamp"><svg viewBox="0 0 1000 400" aria-hidden="true"><use href="#eu-chateau"/></svg><em>៛ {{ W::khDigits(($i + 1) * 500) }}</em></span>
                    <span class="eu-postmark"><span>{{ $c['when'] ?: ($eventYear ? W::khDigits($eventYear) : '♥') }}</span><svg viewBox="0 0 90 30" aria-hidden="true"><path d="M0 6q7-5 15 0t15 0 15 0 15 0 15 0 15 0M0 15q7-5 15 0t15 0 15 0 15 0 15 0 15 0M0 24q7-5 15 0t15 0 15 0 15 0 15 0 15 0" fill="none" stroke="currentColor" stroke-width="1.4"/></svg></span>
                    <div class="eu-pc-addr">
                      <small>ជូនចំពោះ</small>
                      <p class="{{ trim($kh($guest)) }}">{{ $guest }}</p>
                      <small>ពី</small>
                      <p class="{{ trim($kh($w->coupleTitle)) }}">{{ $w->coupleTitle }}</p>
                    </div>
                  </div>
                </div>
                @if ($photo)
                  <div class="eu-pc-face eu-pc-front">
                    <img src="{{ $photo }}" alt="" loading="lazy">
                    <span class="eu-pc-greet{{ $kh($c['place']) }}">{{ $c['place'] ? 'Greetings from · '.$c['place'] : 'Greetings' }}</span>
                  </div>
                @endif
              </div>
            </div>
          @endforeach
        </div>
      </section>
    @endif

    {{-- programme: a menu card --}}
    @if ($w->scheduleImage || $w->schedule->isNotEmpty())
      <section class="eu-sec">
        <div class="eu-card eu-menu ik-r" data-ik="fold">
          <p class="eu-eyebrow">Le programme</p>
          <h3 class="eu-h">កម្មវិធីមង្គលការ</h3>
          {!! $flourish !!}
          @if ($w->scheduleImage)
            <button type="button" class="eu-sched-img" data-ik-photo data-group="sched" data-full="{{ $w->scheduleImage }}" aria-label="កម្មវិធី"><img src="{{ $w->scheduleImage }}" alt="កម្មវិធី" loading="lazy"></button>
          @else
            <ol class="eu-menu-list">
              @foreach ($w->schedule as $row)
                <li class="ik-r" data-ik="up"><b>{{ $row['time'] }}</b><i aria-hidden="true"></i><span class="{{ trim($kh($row['label'])) }}">{{ $row['label'] }}</span></li>
              @endforeach
            </ol>
          @endif
        </div>
      </section>
    @endif

    {{-- gallery: a photo album with gold corners --}}
    @if ($galleryCount)
      <section class="eu-sec eu-sec--wide">
        <p class="eu-eyebrow ik-r" data-ik="up">L'album</p>
        <h3 class="eu-h ik-r" data-ik="up">អនុស្សាវរីយ៍</h3>
        <div class="eu-album">
          @foreach ($w->gallery as $i => $url)
            <figure class="eu-ph ik-r{{ $i % 5 === 0 ? ' big' : '' }}" data-ik="mask" style="--r:{{ [-1.2, .8, -.6, 1.1, -.9][$i % 5] }}deg">
              <button type="button" data-ik-photo data-group="gallery" data-g="{{ $i }}" data-full="{{ $url }}" data-cap="{{ $w->captions[$i] ?? '' }}" aria-label="{{ ($w->captions[$i] ?? '') ?: 'រូបភាពទី '.W::khDigits($i + 1) }}">
                <img src="{{ $url }}" alt="" loading="lazy">
              </button>
              <i class="eu-corner tl"></i><i class="eu-corner tr"></i><i class="eu-corner bl"></i><i class="eu-corner br"></i>
              @if (($w->captions[$i] ?? '') !== '')<figcaption class="{{ trim($kh($w->captions[$i])) }}">{{ $w->captions[$i] }}</figcaption>@endif
            </figure>
          @endforeach
        </div>
      </section>
    @endif

    {{-- venue --}}
    @if ($w->showVenue)
      <section class="eu-sec">
        <div class="eu-card eu-venue ik-r" data-ik="up">
          <svg class="eu-venue-art" viewBox="0 0 1000 400" aria-hidden="true"><use href="#eu-chateau"/></svg>
          <p class="eu-eyebrow">Le lieu</p>
          <h3 class="eu-h">ទីតាំងកម្មវិធី</h3>
          @if ($w->venueName)<p class="eu-venue-name{{ $kh($w->venueName) }}">{{ $w->venueName }}</p>@endif
          @if ($w->venueAddress)<p class="eu-soft">{{ $w->venueAddress }}</p>@endif
          @if ($w->mapEmbed)<iframe class="eu-map" src="{{ $w->mapEmbed }}" loading="lazy" title="ផែនទី" referrerpolicy="no-referrer-when-downgrade"></iframe>@endif
          @if ($w->mapUrl)<a class="eu-btn" href="{{ $w->mapUrl }}" target="_blank" rel="noopener noreferrer" data-sfx="tap">មើលផែនទី · Directions</a>@endif
        </div>
      </section>
    @endif

    {{-- guest notes: dress code as ribbon spools --}}
    @if ($w->dressCode !== '' || $w->whatToBring !== '' || $w->rsvpBy)
      <section class="eu-sec">
        <p class="eu-eyebrow ik-r" data-ik="up">Pour nos invités</p>
        <h3 class="eu-h ik-r" data-ik="up">ព័ត៌មានសម្រាប់ភ្ញៀវ</h3>
        @if ($w->dressCode !== '')
          <div class="eu-card ik-r" data-ik="up">
            <p class="eu-label">ពណ៌សម្លៀកបំពាក់ · Dress code</p>
            @if ($w->dressColours)
              <ul class="eu-spools">
                @foreach ($w->dressColours as $c)
                  <li style="--c:{{ $c['hex'] }}"><button type="button" class="eu-spool" aria-label="{{ $c['name'] }}"><i></i></button><span class="{{ trim($kh($c['name'])) }}">{{ $c['name'] }}</span></li>
                @endforeach
              </ul>
            @endif
            <p class="eu-soft">{{ $w->dressCode }}</p>
          </div>
        @endif
        <div class="eu-tags">
          @if ($w->whatToBring !== '')<div class="eu-tag ik-r" data-ik="left"><small>សូមយកមកជាមួយ</small><p>{{ $w->whatToBring }}</p></div>@endif
          @if ($w->rsvpBy)<div class="eu-tag ik-r" data-ik="right"><small>សូមឆ្លើយតបមុន</small><p>{{ $w->rsvpBy }}</p></div>@endif
        </div>
      </section>
    @endif

    {{-- R.S.V.P. reply card --}}
    @if ($w->showRsvp)
      <section class="eu-sec">
        <div class="eu-card eu-rsvp ik-r" data-ik="fold" id="eu-rsvp">
          <p class="eu-eyebrow">Répondez s'il vous plaît</p>
          <h3 class="eu-h">R.S.V.P.</h3>
          <p class="eu-rsvp-name{{ $kh($guest) }}">{{ $guest }}</p>
          <p class="eu-soft">{{ $w->rsvpQuestion }}</p>
          <div class="eu-opts" id="eu-rsvp-opts" role="radiogroup" aria-label="ការឆ្លើយតប">
            <button type="button" role="radio" aria-checked="false" data-status="yes"><span class="eu-box"></span>ខ្ញុំនឹងចូលរួមដោយរីករាយ</button>
            <button type="button" role="radio" aria-checked="false" data-status="no"><span class="eu-box"></span>សោកស្ដាយ មិនអាចចូលរួមបាន</button>
          </div>
          <form class="eu-form" id="eu-rsvp-form">
            <textarea id="eu-rsvp-note" rows="2" maxlength="500" placeholder="សរសេរពាក្យជូនពរ (មិនចាំបាច់)"></textarea>
            <button type="submit" class="eu-btn">ផ្ញើការឆ្លើយតប</button>
          </form>
          <p class="eu-thanks" id="eu-rsvp-thanks" role="status"></p>
          {!! $seal('eu-seal--rsvp') !!}
        </div>
      </section>
    @endif

    {{-- gift: an envelope that opens to the QR --}}
    @if ($w->giftQr)
      <section class="eu-sec">
        <p class="eu-eyebrow ik-r" data-ik="up">Avec gratitude</p>
        <h3 class="eu-h ik-r" data-ik="up">ចំណងដៃ</h3>
        <p class="eu-soft ik-r" data-ik="up">{{ $w->giftMessage }}</p>
        <div class="eu-env ik-r" data-ik="zoom" id="eu-env">
          <div class="eu-env-letter">
            <img src="{{ $w->giftQr }}" alt="QR code សម្រាប់ផ្ញើចំណងដៃ" loading="lazy">
            @if ($w->giftAccount)<p class="eu-acct">{{ $w->giftAccount }}</p>@endif
          </div>
          <div class="eu-env-body"></div>
          <div class="eu-env-flap"></div>
          <button type="button" class="eu-env-seal" id="eu-env-open" aria-expanded="false" aria-controls="eu-env">{!! $seal() !!}<span class="eu-sr">បើកស្រោមសំបុត្រ</span></button>
        </div>
        <p class="eu-hint" id="eu-env-hint">ចុចលើត្រា ដើម្បីបើកស្រោមសំបុត្រ</p>
        <div class="eu-actions">
          @if ($w->giftNumber)<button type="button" class="eu-btn" data-copy="{{ $w->giftNumber }}">ចម្លងលេខគណនី</button>@endif
          <a class="eu-btn ghost" href="{{ $w->giftQr }}" download target="_blank" rel="noopener noreferrer" data-sfx="tap">រក្សាទុក QR</a>
        </div>
      </section>
    @endif

    {{-- contacts: calling cards --}}
    @if ($w->contacts->isNotEmpty() || $w->ctaLabel)
      <section class="eu-sec">
        <p class="eu-eyebrow ik-r" data-ik="up">Contact</p>
        <h3 class="eu-h ik-r" data-ik="up">ទំនាក់ទំនង</h3>
        <div class="eu-calling">
          @foreach ($w->contacts as $c)
            <a class="eu-call ik-r" data-ik="up" href="tel:{{ $c['tel'] }}" data-sfx="tap">
              <small>{{ $c['role'] }}</small>
              @if ($c['name'])<span class="{{ trim($kh($c['name'])) }}">{{ $c['name'] }}</span>@endif
              <b>{{ $c['phone'] }}</b>
            </a>
          @endforeach
        </div>
        @if ($w->ctaLabel)<a class="eu-btn ik-r" data-ik="up" href="{{ $w->ctaUrl }}" target="_blank" rel="noopener noreferrer" data-sfx="tap">{{ $w->ctaLabel }}</a>@endif
      </section>
    @endif

    {{-- thank-you / apology letters --}}
    @foreach ($w->letters as [$khHead, $en, $text])
      <section class="eu-sec">
        <div class="eu-card eu-letter ik-r" data-ik="up">
          <p class="eu-eyebrow">{{ $en }}</p>
          <h3 class="eu-h">{{ $khHead }}</h3>
          <p class="eu-letter-text">{{ $text }}</p>
          @if ($w->coupleTitle)<p class="eu-sign{{ $kh($w->coupleTitle) }}">{{ $w->coupleTitle }}</p>@endif
        </div>
      </section>
    @endforeach

    {{-- finale --}}
    <section class="eu-sec eu-finale">
      @if ($w->background)
        <div class="eu-window eu-window--end ik-r" data-ik="zoom"><div class="eu-window-in"><img src="{{ $w->background }}" alt="" loading="lazy"></div></div>
      @endif
      <div class="ik-r eu-flour-wrap" data-ik="up">{!! $flourish !!}</div>
      <p class="eu-closing ik-r{{ $kh($w->closingLine) }}" data-ik="blur">{{ $w->closingLine }}</p>
      @if ($w->coupleTitle)<p class="eu-finale-names ik-r{{ $kh($w->coupleTitle) }}" data-ik="up">{{ $w->coupleTitle }}</p>@endif
      <button type="button" class="eu-btn ik-r" data-ik="pop" id="eu-petals">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-4.4-9.3-9A5.2 5.2 0 0 1 12 6.6 5.2 5.2 0 0 1 21.3 12C19 16.6 12 21 12 21z" fill="currentColor"/></svg>
        បាចផ្កាជូនពរ · Throw petals
      </button>
    </section>

    <x-invitation-footer :names="$w->coupleTitle" :names-class="W::isKhmer($w->coupleTitle) ? 'eu-kh' : ''" :date="$w->dateNumeric"
      style="--inv-footer-bg:#1f2638; --inv-footer-text:#f4eee2; --inv-footer-muted:#b9b3a6; --inv-footer-accent:#d8b878; --inv-footer-ring:rgba(216,184,120,.45); --inv-footer-names-font:'Pinyon Script','Moulpali',cursive; --inv-footer-caps-font:'Cinzel','Noto Serif Khmer',serif; --inv-footer-kh-font:'Noto Serif Khmer',serif;">
      <x-slot:ornament>
        <svg viewBox="0 0 260 30" aria-hidden="true" style="width:160px;height:auto;color:#d8b878"><g fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round">{!! str_replace(' class="eu-ln" pathLength="1"', '', $flourishHalf) !!}<g transform="matrix(-1 0 0 1 260 0)">{!! str_replace(' class="eu-ln" pathLength="1"', '', $flourishHalf) !!}</g><path d="M130 6l7 9-7 9-7-9z" fill="currentColor" stroke="none"/></g></svg>
      </x-slot:ornament>
    </x-invitation-footer>
  </main>

  <x-flower-drop color="#e9c4bd" shape="rose" leaf-color="#9fb38a" density=".55" />
  <x-invite-kit :w="$w" :sfx="['whoosh' => 'whoosh.wav', 'rustle' => 'rustle.wav']" wait />
</div>
<script src="{{ $euAsset('js/invitations/european-wedding.js') }}"></script>
