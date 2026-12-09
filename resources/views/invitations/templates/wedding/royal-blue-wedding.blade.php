{{--
  Royal Blue Wedding — a grand blue-and-white floral stage (prefix `rb`). Built on WeddingData + <x-invite-kit>; every
  wedding field, each section hiding itself when its field is empty / locked.

  Scene 1 (cover): the stage photo assets/background/image/bg-royal-blue.webp (from bg-royal-blue.jpg, 1584 × 672).
    · landscape (min-aspect-ratio 13/10): the whole picture fills the screen, anchored to the floor.
    · portrait: the stage is rebuilt from pieces of the same picture ($piece): both floral pillar corners on top, the
      moulding crest between them and the flower bed with both urns along the bottom, feathered into a wall gradient
      sampled from the photo — so a phone sees the whole stage, not a slice of empty wall.
    Light beams sway, sparkles twinkle, hydrangea florets drift; the layers shift with the pointer (depth).
    Opening «walk onto the stage»: the words float up, the stage zooms in while its lights dim to royal blue (the
    overlay is the page's own gradient, so the hand-over is seamless) and florets fly towards the camera.
  Scene 2 (page): a royal-blue gradient made from the photo's colours (hydrangea blue + delphinium violet glows, the
    warm moulding light from above, the lit floor below), laid out separately for portrait and landscape, with a faint
    floret damask, drifting bokeh and falling blue petals (<x-flower-drop>).
  CSS public/css/invitations/royal-blue-wedding.css · JS public/js/invitations/royal-blue-wedding.js ·
  demo /demo/wedding/royal-blue-wedding (?open=1 skips the cover).
--}}
@php
    use App\Support\Invitations\WeddingData as W;

    $w = W::from($fields, $invitation, $recipient ?? null, ['accent' => '#3a64d8', 'closing_line' => 'Forever & always']);
    $kh = fn (?string $s) => W::isKhmer($s) ? ' ik-kh' : '';
    $guest = ! empty($recipientName) ? $recipientName : 'លោក លោកស្រី អ្នកនាង កញ្ញា';
    $skipCover = request()->boolean('open');
    $rbAsset = fn (string $f) => asset($f).'?v='.@filemtime(public_path($f));

    $stage = $rbAsset('images/invitations/assets/background/image/bg-royal-blue.webp');

    // one piece of the stage picture (1584 × 672): [x, y, width, height] in picture pixels. The box keeps the piece's
    // shape and the picture inside it is moved/sized so exactly that piece shows (one image file for every piece).
    $piece = function (string $cls, array $box) use ($stage) {
        [$x, $y, $cw, $ch] = $box;
        $style = 'aspect-ratio:'.$cw.'/'.$ch.';--iw:'.round(1584 / $cw * 100, 3).'%;--ix:'.round(-$x / $cw * 100, 3).'%;--iy:'.round(-$y / $ch * 100, 3).'%';

        return '<div class="rb-pc '.$cls.'" style="'.$style.'"><img src="'.$stage.'" alt="" draggable="false" decoding="async"></div>';
    };

    // the baroque scroll divider (echoes the white moulding of the stage); draws itself in
    $scroll = '<svg class="rb-scroll" viewBox="0 0 240 26" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-linecap="round">'
        .'<g class="rb-scroll-half"><path class="rb-ln" pathLength="1" d="M110 13C96 13 86 5 72 8c-9 2-9 13-1 13 6 0 7-6 2-8"/><path class="rb-ln" pathLength="1" d="M66 13H10"/><circle cx="6" cy="13" r="1.6" fill="currentColor" stroke="none"/></g>'
        .'<g class="rb-scroll-half" transform="matrix(-1 0 0 1 240 0)"><path class="rb-ln" pathLength="1" d="M110 13C96 13 86 5 72 8c-9 2-9 13-1 13 6 0 7-6 2-8"/><path class="rb-ln" pathLength="1" d="M66 13H10"/><circle cx="6" cy="13" r="1.6" fill="currentColor" stroke="none"/></g>'
        .'<path d="M120 6l6 7-6 7-6-7z" fill="currentColor" stroke="none"/></g></svg>';

    // the royal crest: a double oval cartouche with the moulding's shell on top, scrolls at the sides and a ribbon
    // below, drawn in silver; every 7 s the warm light of the stage sweeps across it. The initials sit inside (HTML).
    $crest = function (string $id) use ($w, $kh) {
        $g = 'rb-crest-'.$id;
        $lines = [
            ['M30 122a70 86 0 1 0 140 0a70 86 0 1 0 -140 0', 1.6],
            ['M38 122a62 78 0 1 0 124 0a62 78 0 1 0 -124 0', .8],
            ['M100 14c-9 10-9 21 0 28c9-7 9-18 0-28z', 1.2],
            ['M100 40c-13-13-33-11-36 3c-2 10 10 15 16 6', 1.1],
            ['M100 40c13-13 33-11 36 3c2 10-10 15-16 6', 1.1],
            ['M31 112c-14-6-24 4-17 14c5 7 14 2 11-5', 1.1],
            ['M169 112c14-6 24 4 17 14c-5 7-14 2-11-5', 1.1],
            ['M72 210c10 9 46 9 56 0', 1.1],
            ['M84 214c-8 8-20 6-20-2', 1],
            ['M116 214c8 8 20 6 20-2', 1],
        ];
        $paths = '';
        $sheen = '';
        foreach ($lines as [$d, $sw]) {
            $paths .= '<path class="rb-crest-line" d="'.$d.'" pathLength="1" stroke="url(#'.$g.')" stroke-width="'.$sw.'"/>';
            $sheen .= '<path d="'.$d.'" stroke="url(#'.$g.'-sheen)" stroke-width="'.($sw + 1.2).'"/>';
        }

        return '<div class="rb-crest" id="'.$id.'">'
            .'<svg viewBox="0 0 200 228" aria-hidden="true"><defs>'
            .'<linearGradient id="'.$g.'" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".4" stop-color="#bccbf2"/><stop offset=".6" stop-color="#ffffff"/><stop offset="1" stop-color="#9fb3ea"/></linearGradient>'
            .'<linearGradient id="'.$g.'-sheen" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="200" y2="228">'
            .'<stop offset=".38" stop-color="#ffe6b0" stop-opacity="0"/><stop offset=".5" stop-color="#fff4da" stop-opacity="1"/><stop offset=".62" stop-color="#ffe6b0" stop-opacity="0"/>'
            .'<animateTransform attributeName="gradientTransform" type="translate" values="-300 -300;300 300;300 300" keyTimes="0;.5;1" dur="7s" repeatCount="indefinite"/>'
            .'</linearGradient></defs>'
            .'<g fill="none" stroke-linecap="round">'.$paths.'<g class="rb-crest-sheen">'.$sheen.'</g></g>'
            .'<path class="rb-crest-gem" d="M100 218l5 6-5 6-5-6z" fill="url(#'.$g.')"/></svg>'
            .'<span class="rb-crest-in'.$kh($w->initials).'">'.e($w->initials).'</span></div>';
    };

    $eyebrow = trim((string) $w->headline);
    if (preg_replace('/\s+/u', '', $eyebrow) === 'សិរីមង្គលអាពាហ៍ពិពាហ៍') {
        $eyebrow = '';
    }
    $khTitle = '<p class="rb-kh-title"><span data-text="សិរីមង្គលអាពាហ៍ពិពាហ៍">សិរីមង្គលអាពាហ៍ពិពាហ៍</span></p>';

    // a new scatter on every load: cover sparkles + drifting florets, page bokeh
    $sparkles = collect(range(1, 22))->map(fn () => [mt_rand(4, 96), mt_rand(4, 70), mt_rand(16, 34) / 10, mt_rand(26, 60) / 10, -mt_rand(0, 60) / 10]);
    $florets = collect(range(1, 12))->map(fn () => [mt_rand(2, 98), mt_rand(8, 16), mt_rand(140, 260) / 10, -mt_rand(0, 260) / 10, ['#ffffff', '#c9d6ff', '#7f9ff0', '#4f73d9'][mt_rand(0, 3)], mt_rand(-40, 40)]);
    $bokeh = collect(range(1, 16))->map(fn () => [mt_rand(0, 100), mt_rand(0, 100), mt_rand(30, 120), mt_rand(160, 320) / 10, -mt_rand(0, 300) / 10, mt_rand(8, 22) / 100]);
@endphp
<title>{{ $w->coupleTitle ?: 'សិរីមង្គលអាពាហ៍ពិពាហ៍' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Great+Vibes&family=Moul&family=Moulpali&family=Noto+Serif+Khmer:wght@400;600&family=Kantumruy+Pro:wght@300;400;500;600&display=swap">
@php($curtainSrc = $rbAsset("images/invitations/assets/intro-slide/royal-curtain.webp"))
@unless ($skipCover)<link rel="preload" as="image" href="{{ $curtainSrc }}">@endunless
<link rel="preload" as="image" href="{{ $stage }}">
<link rel="stylesheet" href="{{ $rbAsset('css/invitations/royal-blue-wedding.css') }}">

<div class="rb{{ $skipCover ? ' is-open' : ' rb-intro-on' }}" style="--ik-accent:{{ $w->accent }}; --rb-accent:{{ $w->accent }};" data-rsvp-url="{{ $w->rsvpUrl }}">
  <script>document.currentScript.parentNode.classList.add('js');</script>

  {{-- intro: the royal curtain (assets/intro-slide/royal-curtain.webp, from royal-slide.webp) closed over the stage. The
       JS cuts it into vertical strips; it opens by itself (or on a tap), half to the left and half to the right,
       gathering into folds at the sides like real fabric, and reveals the stage cover (scene 1), whose animations wait
       for it (.rb-intro-on). Not shown with ?open=1. --}}
  @unless ($skipCover)
    <div class="rb-intro" id="rb-intro" style="--rb-curtain:url('{{ $curtainSrc }}')" data-src="{{ $curtainSrc }}" aria-hidden="true">
      <i class="rb-intro-light"></i>
    </div>
  @endunless

  {{-- ===== scene 2 background: the royal-blue gradient (fixed, behind everything) ===== --}}
  {{-- the page frame: a classic double silver line round the screen with royal corner ornaments (drawn by the JS to the
       exact screen size; it traces itself in once the invitation opens) --}}
  <div class="rb-pframe" id="rb-pframe" aria-hidden="true"></div>

  <div class="rb-sky" aria-hidden="true">
    <i class="rb-glow g1"></i><i class="rb-glow g2"></i><i class="rb-glow g3"></i><i class="rb-glow g4"></i>
    <i class="rb-damask"></i>
    @foreach ($bokeh as [$x, $y, $s, $d, $dl, $o])<b class="rb-bokeh" style="left:{{ $x }}%;top:{{ $y }}%;--s:{{ $s }}px;--d:{{ $d }}s;--dl:{{ $dl }}s;--o:{{ $o }}"></b>@endforeach
  </div>

  {{-- ===== scene 1: the stage ===== --}}
  @unless ($skipCover)
    <div class="rb-cover" id="rb-cover" role="dialog" aria-modal="true" aria-label="{{ trim('លិខិតអញ្ជើញ '.$w->coupleTitle) }}">
      <div class="rb-stage" id="rb-stage" aria-hidden="true">
        {{-- the stage picture cropped to the screen: portrait = its centre, landscape = the whole stage --}}
        <div class="rb-stage-full rb-depth" style="--z:.4"><img src="{{ $stage }}" alt="" draggable="false" decoding="async"></div>
        {{-- portrait only: the stage's floral garland, flowers only (assets/head-flowers/royal-blue-corner-{left,right}.webp,
             cut out of the stage photo: wall keyed out, pillar + moulding removed, trimmed), flush in both top corners --}}
        {{-- three styles while choosing (?corner=a|b|c): a = hanging garland, b = corner cluster, c = the stage garland --}}
        @php($corner = in_array(request('corner'), ['a', 'b', 'c'], true) ? request('corner') : 'a')
        <div class="rb-corners rb-corners--{{ $corner }}">
          <img class="rb-corner l" src="{{ $rbAsset("images/invitations/assets/head-flowers/royal-blue-corner-{$corner}-left.webp") }}" alt="" draggable="false" decoding="async">
          <img class="rb-corner r" src="{{ $rbAsset("images/invitations/assets/head-flowers/royal-blue-corner-{$corner}-right.webp") }}" alt="" draggable="false" decoding="async">
        </div>
        <i class="rb-beam b1"></i><i class="rb-beam b2"></i>
        @foreach ($sparkles as [$x, $y, $s, $d, $dl])<b class="rb-spark" style="left:{{ $x }}%;top:{{ $y }}%;--s:{{ $s }}px;--d:{{ $d }}s;--dl:{{ $dl }}s"></b>@endforeach
        @foreach ($florets as [$x, $s, $d, $dl, $c, $r])<b class="rb-floret rb-drift" style="left:{{ $x }}%;--s:{{ $s }}px;--d:{{ $d }}s;--dl:{{ $dl }}s;--c:{{ $c }};--r:{{ $r }}deg"></b>@endforeach
      </div>
      {{-- the lights dim to royal blue when the guest walks in (same gradient as the page) --}}
      <div class="rb-dusk" aria-hidden="true"><i class="rb-glow g1"></i><i class="rb-glow g2"></i><i class="rb-glow g3"></i><i class="rb-glow g4"></i></div>

      <div class="rb-cover-body" id="rb-cover-body">
        {!! $khTitle !!}
        @if ($eyebrow)<p class="rb-eyebrow{{ $kh($eyebrow) }}">{{ $eyebrow }}</p>@endif
        {{-- the engraved royal-blue frame (assets/img-frame/royal-blue-frame.webp, made transparent + recoloured from
             royal-blue.webp) with the couple's names inside its oval; a warm light sweeps across the engraving --}}
        @php($frameSrc = $rbAsset('images/invitations/assets/img-frame/royal-blue-frame.webp'))
        <div class="rb-frame" style="--rb-frame:url('{{ $frameSrc }}')">
          <img class="rb-frame-art" src="{{ $frameSrc }}" alt="" draggable="false" decoding="async">
          <i class="rb-frame-shine" aria-hidden="true"></i>
          <div class="rb-frame-in">
            @if ($w->titleImage)
              <img class="rb-title-img" src="{{ $w->titleImage }}" alt="{{ $w->coupleTitle }}">
            @else
              <h1 class="rb-names">
                <span class="{{ trim($kh($w->groom)) }}">{{ $w->groom }}</span>
                <i class="rb-amp">&amp;</i>
                <span class="{{ trim($kh($w->bride)) }}">{{ $w->bride }}</span>
              </h1>
            @endif
          </div>
        </div>
        @if ($w->dateKhmer)<p class="rb-cover-date">{{ $w->dateKhmer }}</p>@endif
        <div class="rb-guest">
          <small>សូមគោរពអញ្ជើញ</small>
          <b class="{{ trim($kh($guest)) }}">{{ $guest }}</b>
        </div>
        <button type="button" class="rb-btn rb-open" id="rb-open">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.3 3 4.5 6.7 4.5c2.1 0 3.6 1.2 5.3 3.2 1.7-2 3.2-3.2 5.3-3.2 3.7 0 5.8 3.8 4.3 7.3C19.5 16.4 12 21 12 21z"/></svg>
          បើកសំបុត្រ
        </button>
      </div>
    </div>
  @endunless

  <main class="rb-page">
    {{-- ===== first section: the invitation itself; its lines rise in one by one once the guest is on stage ===== --}}
    <section class="rb-sec rb-first">
      <div class="rb-first-grid">
        <div class="rb-first-a">
          <div class="rb-rise" style="--d:0">{!! $crest('rb-crest-top') !!}</div>
          <div class="rb-rise" style="--d:1">{!! $khTitle !!}</div>
          @if ($eyebrow)<p class="rb-eyebrow rb-rise{{ $kh($eyebrow) }}" style="--d:2">{{ $eyebrow }}</p>@endif
          @if ($w->cover)
            <div class="rb-rise" style="--d:2">
              <button type="button" class="rb-arch rb-hero-photo" data-ik-photo data-group="cover" data-full="{{ $w->cover }}" data-cap="{{ $w->coupleTitle }}"><img src="{{ $w->cover }}" alt="{{ $w->coupleTitle }}"></button>
            </div>
          @endif
          <p class="rb-invite-couple rb-rise" style="--d:3">
            <span class="{{ trim($kh($w->groom)) }}">{{ $w->groom }}</span>
            <i class="rb-amp">&amp;</i>
            <span class="{{ trim($kh($w->bride)) }}">{{ $w->bride }}</span>
          </p>
        </div>
        <div class="rb-first-b">
          @if ($w->groomParents || $w->brideParents)
            <div class="rb-parents rb-rise" style="--d:4">
              <div><small>ខាងកូនប្រុស</small>@foreach ($w->groomParents as $p)<p>{{ $p }}</p>@endforeach</div>
              <div><small>ខាងកូនស្រី</small>@foreach ($w->brideParents as $p)<p>{{ $p }}</p>@endforeach</div>
            </div>
          @endif
          <h2 class="rb-h rb-rise" style="--d:5"><span class="en">You are invited</span>សូមគោរពអញ្ជើញ</h2>
          <p class="rb-guest-name rb-rise{{ $kh($guest) }}" id="rb-guest-name" style="--d:6">{{ $guest }}</p>
          <p class="rb-reception rb-rise" style="--d:7">{{ $w->receptionText }}</p>
          <div class="rb-when rb-rise" style="--d:8">
            {!! $scroll !!}
            @if ($w->dateKhmer)<p class="rb-when-date">{{ $w->dateKhmer }}</p>@endif
            @if ($w->khmerDate)<p class="rb-soft">{{ $w->khmerDate }}</p>@endif
            @if ($w->timeKhmer)<p class="rb-hi">{{ $w->timeKhmer }}</p>@endif
          </div>
        </div>
      </div>
    </section>

    @if ($w->groomPhoto || $w->bridePhoto)
      <section class="rb-sec">
        <h3 class="rb-h ik-r" data-ik="up"><span class="en">The bride &amp; groom</span>កូនកំលោះ និង កូនក្រមុំ</h3>
        <div class="rb-couple">
          @foreach ([[$w->groomPhoto, $w->groom, 'កូនកំលោះ'], [$w->bridePhoto, $w->bride, 'កូនក្រមុំ']] as [$photo, $name, $role])
            @if ($photo)
              <figure class="ik-r" data-ik="{{ $loop->first ? 'left' : 'right' }}">
                <button type="button" class="rb-arch" data-ik-photo data-group="couple" data-full="{{ $photo }}" data-cap="{{ $name }}"><img src="{{ $photo }}" alt="{{ $name }}" loading="lazy"></button>
                <figcaption><small>{{ $role }}</small><b class="{{ trim($kh($name)) }}">{{ $name }}</b></figcaption>
              </figure>
            @endif
          @endforeach
        </div>
      </section>
    @endif

    @if ($w->message !== '')
      <section class="rb-sec rb-sec--tight">
        <blockquote class="rb-card rb-glass rb-note ik-r" data-ik="up">
          <span class="rb-note-mark" aria-hidden="true">“</span>
          <p class="{{ trim($kh($w->message)) }}" data-ik-words>{{ $w->message }}</p>
        </blockquote>
      </section>
    @endif

    {{-- ===== save the date ===== --}}
    @if ($w->calendar)
      <section class="rb-sec">
        <h3 class="rb-h ik-r" data-ik="up"><span class="en">Save the date</span>ថ្ងៃមង្គល</h3>
        <div class="rb-card rb-glass rb-date ik-r" data-ik="zoom">
          <div class="rb-date-cal">
            <p class="rb-cal-title">{{ $w->calendar['title'] }}</p>
            <div class="rb-cal">
              @foreach (W::KH_DAYS_SHORT as $d)<span class="rb-soft">{{ $d }}</span>@endforeach
              @foreach ($w->calendar['cells'] as $c)<span class="{{ $c === $w->calendar['day'] ? 'on' : '' }}">{{ $c ? W::khDigits($c) : '' }}</span>@endforeach
            </div>
          </div>
          @if ($w->showCountdown)
            <div class="rb-date-count">
              <p class="rb-soft">រាប់ថយក្រោយ</p>
              <div class="rb-count" id="rb-count" data-target="{{ $w->isoDate }}">
                @foreach (['d' => 'ថ្ងៃ', 'h' => 'ម៉ោង', 'm' => 'នាទី', 's' => 'វិនាទី'] as $u => $l)<div><b data-u="{{ $u }}">០០</b><span>{{ $l }}</span></div>@endforeach
              </div>
            </div>
          @endif
        </div>
      </section>
    @endif

    @if ($w->story->isNotEmpty())
      <section class="rb-sec">
        <h3 class="rb-h ik-r" data-ik="up"><span class="en">Our story</span>ដំណើររឿងរបស់យើង</h3>
        <ol class="rb-story">
          @foreach ($w->story as $c)
            <li class="ik-r" data-ik="{{ $loop->odd ? 'left' : 'right' }}">
              <span class="rb-dot" aria-hidden="true"><b class="rb-floret" style="--c:#ffffff;--s:16px"></b></span>
              <div class="rb-story-card rb-glass">
                <b class="{{ trim($kh($c['place'])) }}">{{ $c['place'] }}</b>@if ($c['when'])<small>{{ $c['when'] }}</small>@endif
                @if ($c['text'])<p>{{ $c['text'] }}</p>@endif
              </div>
            </li>
          @endforeach
        </ol>
      </section>
    @endif

    @if ($w->scheduleImage || $w->schedule->isNotEmpty())
      <section class="rb-sec">
        <h3 class="rb-h ik-r" data-ik="up"><span class="en">Programme</span>កម្មវិធី</h3>
        @if ($w->scheduleImage)
          <button type="button" class="rb-sched-img ik-r" data-ik="zoom" data-ik-photo data-group="sched" data-full="{{ $w->scheduleImage }}"><img src="{{ $w->scheduleImage }}" alt="កម្មវិធី" loading="lazy"></button>
        @else
          <ul class="rb-sched rb-glass rb-card ik-r" data-ik="up">
            @foreach ($w->schedule as $row)
              <li><b>{{ $row['time'] }}</b><i class="rb-floret" aria-hidden="true" style="--c:#c9d6ff;--s:12px"></i><span>{{ $row['label'] }}</span></li>
            @endforeach
          </ul>
        @endif
      </section>
    @endif

    @if ($w->gallery->isNotEmpty())
      <section class="rb-sec rb-sec--wide">
        <h3 class="rb-h ik-r" data-ik="up"><span class="en">Moments</span>អនុស្សាវរីយ៍</h3>
        <div class="rb-gal">
          {{-- rows: one wide photo, then pairs; a last photo that would sit alone in its pair goes wide too --}}
          @foreach ($w->gallery as $i => $url)
            <button type="button" class="ik-r{{ $i % 5 === 0 || ($loop->last && in_array($i % 5, [1, 3], true)) ? ' wide' : '' }}" data-ik="mask" data-ik-photo data-group="gallery" data-g="{{ $i }}" data-full="{{ $url }}" data-cap="{{ $w->captions[$i] ?? '' }}" aria-label="{{ ($w->captions[$i] ?? '') ?: 'រូបភាពទី '.W::khDigits($i + 1) }}"><img src="{{ $url }}" alt="" loading="lazy"></button>
          @endforeach
        </div>
      </section>
    @endif

    @if ($w->showVenue)
      <section class="rb-sec">
        <h3 class="rb-h ik-r" data-ik="up"><span class="en">Venue</span>ទីតាំង</h3>
        <div class="rb-card rb-glass rb-venue ik-r" data-ik="up">
          <div class="rb-venue-text">
            @if ($w->venueName)<p class="rb-venue-name{{ $kh($w->venueName) }}">{{ $w->venueName }}</p>@endif
            @if ($w->venueAddress)<p class="rb-soft">{{ $w->venueAddress }}</p>@endif
            @if ($w->mapUrl)<a class="rb-btn" href="{{ $w->mapUrl }}" target="_blank" rel="noopener noreferrer" data-sfx="tap">មើលផែនទី</a>@endif
          </div>
          @if ($w->mapEmbed)<iframe class="rb-map" src="{{ $w->mapEmbed }}" loading="lazy" title="ផែនទី"></iframe>@endif
        </div>
      </section>
    @endif

    @if ($w->dressCode !== '' || $w->whatToBring !== '' || $w->rsvpBy)
      <section class="rb-sec rb-sec--guests">
        <h3 class="rb-h ik-r" data-ik="up"><span class="en">For our guests</span>ព័ត៌មានសម្រាប់ភ្ញៀវ</h3>
        <div class="rb-guests">
          @if ($w->dressCode !== '')
            <div class="rb-card rb-glass ik-r" data-ik="up">
              <b>ពណ៌សម្លៀកបំពាក់</b>
              @if ($w->dressColours)
                <ul class="rb-swatches">@foreach ($w->dressColours as $c)<li style="--c:{{ $c['hex'] }}"><i></i><span class="{{ trim($kh($c['name'])) }}">{{ $c['name'] }}</span></li>@endforeach</ul>
              @endif
              <p class="rb-soft">{{ $w->dressCode }}</p>
            </div>
          @endif
          @if ($w->whatToBring !== '' || $w->rsvpBy)
            <div class="rb-notes">
              @if ($w->whatToBring !== '')<p class="rb-glass ik-r" data-ik="up"><small>សូមយកមកជាមួយ</small>{{ $w->whatToBring }}</p>@endif
              @if ($w->rsvpBy)<p class="rb-glass ik-r" data-ik="up"><small>សូមឆ្លើយតបមុន</small>{{ $w->rsvpBy }}</p>@endif
            </div>
          @endif
        </div>
      </section>
    @endif

    @if ($w->showRsvp)
      <section class="rb-sec">
        <div class="rb-card rb-glass rb-rsvp ik-r" data-ik="fold" id="rb-rsvp-card">
          {!! $crest('rb-crest-rsvp') !!}
          <h3 class="rb-h"><span class="en">RSVP</span>ការឆ្លើយតប</h3>
          <p>{{ $w->rsvpQuestion }}</p>
          <div class="rb-opts" id="rb-rsvp-opts" role="radiogroup" aria-label="ការឆ្លើយតប">
            <button type="button" role="radio" aria-checked="false" data-status="yes">ខ្ញុំនឹងចូលរួម ♥</button>
            <button type="button" role="radio" aria-checked="false" data-status="no">សោកស្ដាយ មិនអាចចូលរួមបាន</button>
          </div>
          <form class="rb-form" id="rb-rsvp-form">
            <textarea id="rb-rsvp-note" rows="2" maxlength="500" placeholder="សរសេរពាក្យជូនពរ (មិនចាំបាច់)"></textarea>
            <button type="submit" class="rb-btn">ផ្ញើ</button>
          </form>
          <p id="rb-rsvp-thanks" class="rb-hi" role="status"></p>
        </div>
      </section>
    @endif

    @if ($w->giftQr)
      <section class="rb-sec">
        <h3 class="rb-h ik-r" data-ik="up"><span class="en">Wedding gift</span>ចំណងដៃ</h3>
        <div class="rb-card rb-glass rb-gift ik-r" data-ik="zoom">
          <div class="rb-qr-plate"><img class="rb-qr" src="{{ $w->giftQr }}" alt="QR code សម្រាប់ផ្ញើចំណងដៃ" loading="lazy"><i class="rb-qr-scan" aria-hidden="true"></i></div>
          <div class="rb-gift-text">
            <p>{{ $w->giftMessage }}</p>
            @if ($w->giftAccount)<p class="rb-pre">{{ $w->giftAccount }}</p>@endif
            <div class="rb-row">
              @if ($w->giftNumber)<button type="button" class="rb-btn" data-copy="{{ $w->giftNumber }}">ចម្លងលេខគណនី</button>@endif
              <a class="rb-btn ghost" href="{{ $w->giftQr }}" download target="_blank" rel="noopener noreferrer" data-sfx="tap">រក្សាទុក QR</a>
            </div>
          </div>
        </div>
      </section>
    @endif

    @if ($w->contacts->isNotEmpty() || $w->ctaLabel)
      <section class="rb-sec">
        <h3 class="rb-h ik-r" data-ik="up"><span class="en">Contact</span>ទំនាក់ទំនង</h3>
        <div class="rb-contacts">
          @foreach ($w->contacts as $c)
            <a class="rb-glass ik-r" data-ik="up" href="tel:{{ $c['tel'] }}" data-sfx="tap"><small>{{ $c['role'] }}</small><b>{{ $c['name'] }}</b><span>{{ $c['phone'] }}</span></a>
          @endforeach
        </div>
        @if ($w->ctaLabel)<p class="rb-center"><a class="rb-btn" href="{{ $w->ctaUrl }}" target="_blank" rel="noopener noreferrer" data-sfx="tap">{{ $w->ctaLabel }}</a></p>@endif
      </section>
    @endif

    @foreach ($w->letters as [$khHead, $en, $text])
      <section class="rb-sec rb-sec--tight">
        <div class="rb-card rb-glass rb-letter ik-r" data-ik="up"><h3 class="rb-h"><span class="en">{{ $en }}</span>{{ $khHead }}</h3><p>{{ $text }}</p></div>
      </section>
    @endforeach

    {{-- ===== finale: back on the stage — the couple's photo, the closing line, the flower bed of the stage ===== --}}
    <section class="rb-sec rb-finale">
      @if ($w->background)
        <div class="ik-r" data-ik="zoom">
          <button type="button" class="rb-arch rb-finale-photo" data-ik-photo data-group="finale" data-full="{{ $w->background }}" data-cap="{{ $w->closingLine }}"><img src="{{ $w->background }}" alt="" loading="lazy"></button>
        </div>
      @endif
      <p class="rb-closing ik-r{{ $kh($w->closingLine) }}" data-ik="blur">{{ $w->closingLine }}</p>
      <button type="button" class="rb-btn ghost ik-r" data-ik="up" id="rb-love">ផ្ញើក្តីស្រឡាញ់ ♥</button>
      <div class="rb-finale-bed" aria-hidden="true">{!! $piece('rb-pc--finale', [0, 40, 1584, 632]) !!}</div>
    </section>

    <x-invitation-footer :names="$w->coupleTitle" :names-class="W::isKhmer($w->coupleTitle) ? 'ik-kh' : ''" :date="$w->dateNumeric"
      style="--inv-footer-bg:#0a1844; --inv-footer-text:#eef2ff; --inv-footer-muted:#aebde6; --inv-footer-accent:#c9d6ff; --inv-footer-names-font:'Great Vibes','Moulpali',cursive; --inv-footer-kh-font:'Kantumruy Pro',sans-serif;" />
  </main>

  <x-flower-drop color="#a9bdf5" :leaves="false" density=".55" :tap="false" />
  <x-invite-kit :w="$w" :sfx="['whoosh' => 'whoosh.wav']" wait />
</div>

<script src="{{ $rbAsset('js/invitations/royal-blue-wedding.js') }}"></script>
