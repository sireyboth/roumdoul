{{--
  Blossom Swing — soft watercolour wedding (prefix `rr`). The hanging head-flower garland
  (public/images/invitations/assets/head-flowers/garland-top.webp, cut from Cover-Frame.png) and the bouquet at the
  bottom (garland-bottom.webp) sway in an endless, never-repeating breeze: each picture is split into a few
  feather-masked pieces (one per flower cluster) that swing round their own stem point, the wind passes across them
  like a wave, and a tap, a finger brushing them or a fast scroll sends a gust through them (with a leaf rustle).
  CSS public/css/invitations/violet-black-wedding.css · JS public/js/invitations/violet-black-wedding.js · demo /demo/wedding/violet-black-wedding
  (?open=1 skips the cover). Built on WeddingData + <x-invite-kit>; supports every wedding field.
--}}
@php
    use App\Support\Invitations\WeddingData as W;

    $w = W::from($fields, $invitation, $recipient ?? null, ['accent' => '#e2bd6b', 'closing_line' => 'Happily ever after']);
    $kh = fn (?string $s) => W::isKhmer($s) ? ' ik-kh' : '';
    $guest = ! empty($recipientName) ? $recipientName : 'លោក លោកស្រី អ្នកនាង កញ្ញា';
    $skipCover = request()->boolean('open');
    $rrAsset = fn (string $f) => asset($f).'?v='.@filemtime(public_path($f));

    // the two watercolour pieces and where each is cut into clusters that sway on their own (0–1 across the width)
    $garland = [
        'top' => ['src' => $rrAsset('images/invitations/assets/head-flowers/garland-top.webp'), 'ratio' => '1400 / 410', 'cuts' => [.17, .31, .71, .86]],
        'bottom' => ['src' => $rrAsset('images/invitations/assets/head-flowers/garland-bottom.webp'), 'ratio' => '1400 / 447', 'cuts' => [.40, .59, .84]],
    ];
    // one swinging garland, built like a branch: the middle cluster is the root, and each cluster further out is a
    // CHILD of its neighbour (nested), turning round the joint they share. So a piece always stays attached to the one
    // it hangs from however far they swing, the motion adds up towards the light ends (a whip-like wave), and blooming
    // grows the garland outward from the middle. A bone carries the motion; its .rr-petal holds the whole picture,
    // masked to its cluster. On each seam the outer (upper) piece fades in, and the inner one keeps full cover across
    // the seam underneath it, then fades out softly, so seams never thin out or show a hard edge, even mid-bloom.
    $swing = function (string $where, string $class = '') use ($garland) {
        $g = $garland[$where];
        $edges = array_merge([0], $g['cuts'], [1]);
        $n = count($edges) - 1;
        $f = 4;
        $root = 0;
        for ($i = 0; $i < $n; $i++) {
            if ($edges[$i] <= .5 && $edges[$i + 1] > .5) {
                $root = $i;
            }
        }
        $y = $where === 'top' ? '0%' : '100%';
        $bone = function (int $i) use (&$bone, $edges, $n, $root, $f, $y, $g) {
            $a = $edges[$i] * 100;
            $b = $edges[$i + 1] * 100;
            if ($i === 0) {
                $left = '#000 0%';
            } elseif ($i > $root) {
                $left = 'transparent '.($a - $f).'%,#000 '.($a + $f).'%';      // I'm the outer piece: fade in
            } else {
                $left = 'transparent '.($a - $f - 7).'%,#000 '.($a - $f).'%';     // under the outer piece: soft, never a hard cut while it is still folded
            }
            if ($i === $n - 1) {
                $right = '#000 100%';
            } elseif ($i < $root) {
                $right = '#000 '.($b - $f).'%,transparent '.($b + $f).'%';
            } else {
                $right = '#000 '.($b + $f).'%,transparent '.($b + $f + 7).'%';
            }
            $mask = "linear-gradient(90deg,{$left},{$right})";
            $mid = ($a + $b) / 2;
            $pivot = $i === $root ? $mid : ($i < $root ? $b : $a);           // the joint with the piece it hangs from
            $kids = $i === $root ? array_filter([$i - 1, $i + 1], fn ($k) => $k >= 0 && $k < $n) : array_filter([$i < $root ? $i - 1 : $i + 1], fn ($k) => $k >= 0 && $k < $n);

            return '<div class="rr-bone" data-x="'.round($mid / 100, 3).'" data-depth="'.abs($i - $root).'" data-side="'.($i === $root ? 0 : ($i < $root ? -1 : 1)).'" style="transform-origin:'.$pivot.'% '.$y.'">'
                .'<div class="rr-petal" style="-webkit-mask-image:'.$mask.';mask-image:'.$mask.'"><img src="'.$g['src'].'" alt="" draggable="false" decoding="async"></div>'
                .implode('', array_map($bone, $kids))
                .'</div>';
        };

        return '<div class="rr-swing rr-swing--'.$where.($class ? ' '.$class : '').'" data-swing="'.$where.'" style="aspect-ratio:'.$g['ratio'].'" aria-hidden="true">'
            .$bone($root).'</div>';
    };

    // the floral gold frame (assets/img-frame/3.png, trimmed to 3.webp) with the names + date inside it — no photo.
    // The art is drawn into the frame's own box; .rr-nf-in sits over the inside of the gold octagon.
    // the watercolour bouquet (head-flowers/flowers-3.webp, trimmed to flower-3.webp) dressing the photo ovals + note card
    $bouquet = $rrAsset('images/invitations/assets/img-frame/romdoul.png');   // the golden romdoul flower
    // a random corner cluster of romdoul flowers: one big, a few medium, several small and tiny, each with its own spot + tilt
    $cluster = function () use ($bouquet) {
        $sizes = [38, 20];
        $h = '<span class="rr-cl">';
        foreach ($sizes as $i => $sz) {
            $sz = $sz + random_int(-3, 3);
            $x = $i === 0 ? random_int(40, 60) : random_int(30, 70);
            $y = $i === 0 ? random_int(40, 60) : random_int(30, 70);
            $h .= '<img class="fl" src="'.$bouquet.'" alt="" loading="lazy" draggable="false" style="left:'.$x.'%;top:'.$y.'%;width:'.$sz.'%;rotate:'.random_int(0, 359).'deg">';
        }
        return $h.'</span>';
    };

    // the Khmer title artwork «សិរីមង្គលអាពាហ៍ពិពាហ៍» (assets/text/kh-wedding.png, trimmed to .webp) between the head
    // garland and the frame; a light sweeps across its letters (the shine is masked to the lettering).
    // `headline` still shows as a small line under it — unless it just repeats the same words.
    // the title is live text in two lines, each bent along a gentle arc, filled with a gold → champagne → rose-gold gradient
    // that flows across the letters (tones taken from the violet quilted background); used twice, so ids get a counter
    $khTitleN = 0;
    $khTitleLines = ['សិរីមង្គល', 'អាពាហ៍ពិពាហ៍'];
    $khTitle = function () use (&$khTitleN, $khTitleLines) {
        $n = ++$khTitleN;
        $text = '';
        foreach ($khTitleLines as $i => $line) {
            $text .= '<text class="rr-kh-title-t" x="200" y="'.(48 + $i * 52).'" text-anchor="middle" fill="url(#rr-tg'.$n.')">'.$line.'</text>';
        }

        return '<div class="rr-kh-title" role="img" aria-label="'.implode(' ', $khTitleLines).'"><svg viewBox="0 0 400 130" aria-hidden="true" focusable="false">'
            .'<defs><linearGradient id="rr-tg'.$n.'" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="200" y2="0" spreadMethod="reflect">'
            .'<stop offset="0" stop-color="#b8862f"/><stop offset=".3" stop-color="#f6dc92"/><stop offset=".5" stop-color="#fff4d6"/>'
            .'<stop offset=".7" stop-color="#d0a0e8"/><stop offset="1" stop-color="#c9953c"/>'
            .'<animateTransform attributeName="gradientTransform" type="translate" from="0 0" to="400 0" dur="6s" repeatCount="indefinite"/></linearGradient>'
            .'</defs>'
            .$text
            .'</svg></div>';
    };
    $eyebrow = trim((string) $w->headline);
    if (preg_replace('/\s+/u', '', $eyebrow) === 'សិរីមង្គលអាពាហ៍ពិពាហ៍') {
        $eyebrow = '';
    }
    $nameFrame = function (string $tag, string $id) use ($w, $kh) {
        $names = $w->titleImage
            ? '<img class="rr-title-img" src="'.e($w->titleImage).'" alt="'.e($w->coupleTitle).'">'
            : "<{$tag} class=\"rr-names\"><span class=\"".trim($kh($w->groom)).'">'.e($w->groom).'</span>'
              .'<i class="rr-amp">&amp;</i><span class="'.trim($kh($w->bride)).'">'.e($w->bride)."</span></{$tag}>";

        return '<div class="rr-nf" id="'.$id.'">'
            .'<div class="rr-nf-in">'.$names
            .($w->dateKhmer ? '<p class="rr-date">'.e($w->dateKhmer).'</p>' : '')
            .'</div></div>';
    };
@endphp
<title>{{ $w->coupleTitle ?: 'សិរីមង្គលអាពាហ៍ពិពាហ៍' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Great+Vibes&family=Moulpali&family=Noto+Serif+Khmer:wght@400;600&family=Kantumruy+Pro:wght@300;400;500;600&display=swap">
<link rel="preload" as="image" href="{{ $garland['top']['src'] }}">
<link rel="preload" as="image" href="{{ $garland['bottom']['src'] }}">
<link rel="stylesheet" href="{{ $rrAsset('css/invitations/violet-black-wedding.css') }}">

<div class="rr{{ $skipCover ? ' is-open' : '' }}" style="--ik-accent:{{ $w->accent }}; --rr-accent:{{ $w->accent }}; --rr-smoke-wide:url('{{ $rrAsset('images/invitations/assets/background/image/bg-violet-black.webp') }}'); --rr-smoke-tall:url('{{ $rrAsset('images/invitations/assets/background/image/bg-violet-black.webp') }}');" data-rsvp-url="{{ $w->rsvpUrl }}" data-blooms="{{ collect(range(1, 3))->map(fn ($i) => $rrAsset("images/invitations/assets/head-flowers/flower-{$i}.webp"))->implode('|') }}" data-wall="{{ $rrAsset('images/invitations/assets/img-frame/romdoul.png') }}">
  {{-- the flowers start folded (they bloom open from JS); if the script never runs they show after 3 s anyway --}}
  <script>(function (r) { r.classList.add('js', 'rr-bud'); setTimeout(function () { if (!r.classList.contains('rr-live')) r.classList.remove('rr-bud'); }, 3000); })(document.currentScript.parentNode);</script>
  {{-- violet quilted background (bg-violet-black.png, static) --}}
  <div class="rr-smoke" aria-hidden="true"><i></i><i></i></div>

  {{-- ===== cover: the full flower frame swaying, the couple photo, the guest's name, «open» ===== --}}
  @unless ($skipCover)
    <div class="rr-cover" id="rr-cover" role="dialog" aria-modal="true" aria-label="{{ trim('លិខិតអញ្ជើញ '.$w->coupleTitle) }}">
      <div class="rr-smoke rr-smoke--cover" aria-hidden="true"><i></i><i></i></div>
      <div class="rr-frame">
        <div class="rr-smoke rr-smoke--frame" aria-hidden="true"><i></i><i></i></div>
        {!! $swing('top', 'rr-cover-top') !!}
        <div class="rr-cover-body">
          {!! $khTitle() !!}
          @if ($eyebrow)<p class="rr-eyebrow">{{ $eyebrow }}</p>@endif
          {!! $nameFrame('h1', 'rr-cover-frame') !!}
          <div class="rr-guest">
            <small>សូមគោរពអញ្ជើញ</small>
            <b class="{{ trim($kh($guest)) }}">{{ $guest }}</b>
          </div>
          <button type="button" class="rr-btn rr-open" id="rr-open">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.3 3 4.5 6.7 4.5c2.1 0 3.6 1.2 5.3 3.2 1.7-2 3.2-3.2 5.3-3.2 3.7 0 5.8 3.8 4.3 7.3C19.5 16.4 12 21 12 21z"/></svg>
            បើកសំបុត្រ
          </button>
        </div>
        {{-- the wrapper is display:contents on phones; on desktop it fades the bouquet's flat-cut ends --}}
        <div class="rr-cover-fade">{!! $swing('bottom', 'rr-cover-bottom') !!}</div>
        {{-- desktop only: full-width flower bands along the top and bottom (random flower-1…3, built in JS) --}}
        <div class="rr-band rr-band--top" data-band="top" aria-hidden="true"></div>
        <div class="rr-band rr-band--bottom" data-band="bottom" aria-hidden="true"></div>
        {{-- desktop only: watercolour blooms swaying on the left and right edges of the wide cover --}}
        @foreach (['l' => [1, 3, 5], 'r' => [4, 2, 3]] as $side => $blooms)
          <span class="rr-dk-side {{ $side }}" aria-hidden="true">
            @foreach ($blooms as $n)<img class="f{{ $loop->iteration }}" src="{{ $rrAsset("images/invitations/assets/head-flowers/bloom-{$n}.webp") }}" alt="" draggable="false">@endforeach
          </span>
        @endforeach
      </div>
    </div>
  @endunless

  {{-- romdoul flowers drifting down the screen (img-frame/romdoul.png; spawned by violet-black-wedding.js once open) --}}
  <div class="rr-fall" aria-hidden="true" data-src="{{ $rrAsset('images/invitations/assets/img-frame/romdoul.png') }}"></div>
  {{-- the same flowers as a footer frame along the bottom edge --}}
  <div class="rr-fall rr-fall-b" aria-hidden="true" data-src="{{ $rrAsset('images/invitations/assets/img-frame/romdoul.png') }}"></div>
  {{-- romdoul flowers that pop up and fade along the left / right / bottom margins (same image, violet-black-wedding.js) --}}
  <div class="rr-pop" aria-hidden="true" data-src="{{ $rrAsset('images/invitations/assets/img-frame/romdoul.png') }}"></div>

  {{-- the old pink garland header / bouquet footer (and desktop flower bands) are gone: only the romdoul flowers above frame the page --}}

  <main class="rr-page">
    {{-- ===== first section (what the flowers part to show): the invitation itself inside the garland panel —
         not a second cover. Its lines rise in one after another once the transition has ended (.rr-landed). ===== --}}
    <section class="rr-hero rr-first">
      <div class="rr-smoke rr-smoke--panel" aria-hidden="true"><i></i><i></i></div>
      <div class="rr-hero-body rr-invite">
        {!! $khTitle() !!}
        @php($ringSrc = $rrAsset('images/invitations/assets/img-frame/ring.webp'))
        @if ($w->groomPhoto || $w->bridePhoto)
          {{-- the groom and the bride, each in the gold oval frame (img-frame/wedding-frame.webp) --}}
          <div class="rr-fpair">
            @foreach ([[$w->groomPhoto, $w->groom, $w->groomParents, 'ខាងកូនប្រុស'], [$w->bridePhoto, $w->bride, $w->brideParents, 'ខាងកូនស្រី']] as [$photo, $name, $parents, $side])
              @if ($photo)
                <div class="rr-fcol">
                  @if ($parents)
                    <div class="rr-fparents"><small>{{ $side }}</small>@foreach ($parents as $p)<p>{{ $p }}</p>@endforeach</div>
                  @endif
                  <div class="rr-fframe">
                    <img class="rr-fframe-photo" src="{{ $photo }}" alt="{{ $name }}" loading="lazy">
                    <img class="rr-fframe-art" src="{{ $rrAsset('images/invitations/assets/img-frame/wedding-frame.webp') }}" alt="" draggable="false">
                  </div>
                  <b class="rr-fname {{ trim($kh($name)) }}">{{ $name }}</b>
                </div>
              @endif
            @endforeach
          </div>
        @else
          <div class="rr-rings" style="--rr-rings:url('{{ $ringSrc }}')" aria-hidden="true"><img src="{{ $ringSrc }}" alt="" loading="lazy" draggable="false"></div>
        @endif
        <div class="rr-inv-text">
        @if (! ($w->groomPhoto || $w->bridePhoto) && ($w->groomParents || $w->brideParents))
          <div class="rr-parents">
            <div><small>ខាងកូនប្រុស</small>@foreach ($w->groomParents as $p)<p>{{ $p }}</p>@endforeach</div>
            <div><small>ខាងកូនស្រី</small>@foreach ($w->brideParents as $p)<p>{{ $p }}</p>@endforeach</div>
          </div>
        @endif
        <h2 class="rr-h"><span class="en">You are invited</span>សូមគោរពអញ្ជើញ</h2>
        <p class="rr-guest-name{{ $kh($guest) }}" id="rr-guest-name">{{ $guest }}</p>
        <p class="rr-reception">{{ $w->receptionText }}</p>
        </div>
        <p class="rr-invite-couple">
          <span class="{{ trim($kh($w->groom)) }}">{{ $w->groom }}</span>
          <i class="rr-amp">&amp;</i>
          <span class="{{ trim($kh($w->bride)) }}">{{ $w->bride }}</span>
        </p>
        <div class="rr-when">
          <p>{{ $w->dateKhmer }}</p>
          @if ($w->khmerDate)<p class="rr-soft">{{ $w->khmerDate }}</p>@endif
          @if ($w->timeKhmer)<p class="rr-accent">{{ $w->timeKhmer }}</p>@endif
        </div>
      </div>
    </section>

    @if ($w->message !== '')
      {{-- the couple's note on a glass letter card: pink → gold hairline, a dashed gold inner edge, flowers on two corners --}}
      <section class="rr-sec rr-sec--tight">
        <blockquote class="rr-card rr-glass rr-note ik-r" data-ik="up">
          {{-- the flowers-3 bouquet hanging upside down from the top-left corner, standing on the bottom-right one --}}
          <span class="rr-note-fl tl" aria-hidden="true">{!! $cluster() !!}</span>
          <span class="rr-note-fl br" aria-hidden="true">{!! $cluster() !!}</span>
          <span class="rr-note-mark" aria-hidden="true">“</span>
          <p class="{{ trim($kh($w->message)) }}" data-ik-words>{{ $w->message }}</p>
        </blockquote>
      </section>
    @endif

    {{-- ===== save the date ===== --}}
    @if ($w->calendar)
      <section class="rr-sec">
        <h3 class="rr-h ik-r" data-ik="up"><span class="en">Save the date</span>ថ្ងៃមង្គល</h3>
        <div class="rr-card rr-glass ik-r" data-ik="zoom">
          <p class="rr-cal-title">{{ $w->calendar['title'] }}</p>
          <div class="rr-cal">
            @foreach (W::KH_DAYS_SHORT as $d)<span class="rr-soft">{{ $d }}</span>@endforeach
            @foreach ($w->calendar['cells'] as $c)<span class="{{ $c === $w->calendar['day'] ? 'on' : '' }}">{{ $c ? W::khDigits($c) : '' }}</span>@endforeach
          </div>
          @if ($w->showCountdown)
            <div class="rr-count" id="rr-count" data-target="{{ $w->isoDate }}">
              @foreach (['d' => 'ថ្ងៃ', 'h' => 'ម៉ោង', 'm' => 'នាទី', 's' => 'វិនាទី'] as $u => $l)<div><b data-u="{{ $u }}">០០</b><span>{{ $l }}</span></div>@endforeach
            </div>
          @endif
        </div>
      </section>
    @endif

    @if ($w->story->isNotEmpty())
      <section class="rr-sec">
        <h3 class="rr-h ik-r" data-ik="up"><span class="en">Our story</span>ដំណើររឿងរបស់យើង</h3>
        <ol class="rr-story">
          @foreach ($w->story as $c)
            <li class="ik-r" data-ik="{{ $loop->odd ? 'left' : 'right' }}">
              <span class="rr-dot" aria-hidden="true" style="--n:{{ $loop->index }}"><img src="{{ $rrAsset('images/invitations/assets/img-frame/romdoul.png') }}" alt="" draggable="false"></span>
              <b class="{{ trim($kh($c['place'])) }}">{{ $c['place'] }}</b>@if ($c['when'])<small>{{ $c['when'] }}</small>@endif
              @if ($c['text'])<p>{{ $c['text'] }}</p>@endif
            </li>
          @endforeach
        </ol>
      </section>
    @endif

    @if ($w->scheduleImage || $w->schedule->isNotEmpty())
      <section class="rr-sec">
        <h3 class="rr-h ik-r" data-ik="up"><span class="en">Programme</span>កម្មវិធី</h3>
        @if ($w->scheduleImage)
          <button type="button" class="rr-sched-img ik-r" data-ik="zoom" data-ik-photo data-group="sched" data-full="{{ $w->scheduleImage }}"><img src="{{ $w->scheduleImage }}" alt="កម្មវិធី" loading="lazy"></button>
        @else
          <ul class="rr-sched">
            {{-- each row: a blossom badge on the left (centred on the row), joined to the next by a thin line --}}
            @foreach ($w->schedule as $row)
              <li class="ik-r" data-ik="up" style="--n:{{ $loop->index }}">
                <i class="rr-sched-ic" aria-hidden="true"><img src="{{ $rrAsset('images/invitations/assets/img-frame/romdoul.png') }}" alt="" draggable="false"></i>
                <b>{{ $row['time'] }}</b><span>{{ $row['label'] }}</span>
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    @endif

    @if ($w->gallery->isNotEmpty())
      <section class="rr-sec">
        <h3 class="rr-h ik-r" data-ik="up"><span class="en">Moments</span>អនុស្សាវរីយ៍</h3>
        <div class="rr-gal">
          @foreach ($w->gallery as $i => $url)
            <button type="button" class="ik-r{{ $i % 5 === 0 ? ' wide' : '' }}" data-ik="mask" data-ik-photo data-group="gallery" data-g="{{ $i }}" data-full="{{ $url }}" data-cap="{{ $w->captions[$i] ?? '' }}" aria-label="{{ ($w->captions[$i] ?? '') ?: 'រូបភាពទី '.W::khDigits($i + 1) }}"><img src="{{ $url }}" alt="" loading="lazy"></button>
          @endforeach
        </div>
      </section>
    @endif

    @if ($w->showVenue)
      <section class="rr-sec">
        <h3 class="rr-h ik-r" data-ik="up"><span class="en">Venue</span>ទីតាំង</h3>
        <div class="rr-card ik-r" data-ik="up">
          @if ($w->venueName)<p class="rr-venue{{ $kh($w->venueName) }}">{{ $w->venueName }}</p>@endif
          @if ($w->venueAddress)<p class="rr-soft">{{ $w->venueAddress }}</p>@endif
          @if ($w->mapEmbed)<iframe class="rr-map" src="{{ $w->mapEmbed }}" loading="lazy" title="ផែនទី"></iframe>@endif
          @if ($w->mapUrl)<a class="rr-btn" href="{{ $w->mapUrl }}" target="_blank" rel="noopener noreferrer" data-sfx="tap">មើលផែនទី</a>@endif
        </div>
      </section>
    @endif

    @if ($w->dressCode !== '' || $w->whatToBring !== '' || $w->rsvpBy)
      <section class="rr-sec rr-sec--guests">
        <h3 class="rr-h ik-r" data-ik="up"><span class="en">For our guests</span>ព័ត៌មានសម្រាប់ភ្ញៀវ</h3>
        @if ($w->dressCode !== '')
          <div class="rr-card ik-r" data-ik="up">
            <b>ពណ៌សម្លៀកបំពាក់</b>
            @if ($w->dressColours)
              <ul class="rr-swatches">@foreach ($w->dressColours as $c)<li style="--c:{{ $c['hex'] }}"><i></i><span class="{{ trim($kh($c['name'])) }}">{{ $c['name'] }}</span></li>@endforeach</ul>
            @endif
            <p class="rr-soft">{{ $w->dressCode }}</p>
          </div>
        @endif
        <div class="rr-notes">
          @if ($w->whatToBring !== '')<p class="ik-r" data-ik="up"><small>សូមយកមកជាមួយ</small>{{ $w->whatToBring }}</p>@endif
          @if ($w->rsvpBy)<p class="ik-r" data-ik="up"><small>សូមឆ្លើយតបមុន</small>{{ $w->rsvpBy }}</p>@endif
        </div>
      </section>
    @endif

    @if ($w->showRsvp)
      <section class="rr-sec rr-sec--rsvp">
        <div class="rr-card rr-crowned ik-r" data-ik="fold" id="rr-rsvp-card">
          <h3 class="rr-h"><span class="en">RSVP</span>ការឆ្លើយតប</h3>
          <p>{{ $w->rsvpQuestion }}</p>
          <div class="rr-opts" id="rr-rsvp-opts" role="radiogroup" aria-label="ការឆ្លើយតប">
            <button type="button" role="radio" aria-checked="false" data-status="yes">ខ្ញុំនឹងចូលរួម ♥</button>
            <button type="button" role="radio" aria-checked="false" data-status="no">សោកស្ដាយ មិនអាចចូលរួមបាន</button>
          </div>
          <form class="rr-form" id="rr-rsvp-form">
            <textarea id="rr-rsvp-note" rows="2" maxlength="500" placeholder="សរសេរពាក្យជូនពរ (មិនចាំបាច់)"></textarea>
            <button type="submit" class="rr-btn">ផ្ញើ</button>
          </form>
          <p id="rr-rsvp-thanks" class="rr-accent" role="status"></p>
        </div>
      </section>
    @endif

    @if ($w->giftQr)
      <section class="rr-sec">
        <h3 class="rr-h ik-r" data-ik="up"><span class="en">Wedding gift</span>ចំណងដៃ</h3>
        <div class="rr-card ik-r" data-ik="zoom">
          <p>{{ $w->giftMessage }}</p>
          <img class="rr-qr" src="{{ $w->giftQr }}" alt="QR code សម្រាប់ផ្ញើចំណងដៃ" loading="lazy">
          @if ($w->giftAccount)<p class="rr-pre">{{ $w->giftAccount }}</p>@endif
          <div class="rr-row">
            @if ($w->giftNumber)<button type="button" class="rr-btn" data-copy="{{ $w->giftNumber }}">ចម្លងលេខគណនី</button>@endif
            <a class="rr-btn ghost" href="{{ $w->giftQr }}" download target="_blank" rel="noopener noreferrer" data-sfx="tap">រក្សាទុក QR</a>
          </div>
        </div>
      </section>
    @endif

    @if ($w->contacts->isNotEmpty() || $w->ctaLabel)
      <section class="rr-sec">
        <h3 class="rr-h ik-r" data-ik="up"><span class="en">Contact</span>ទំនាក់ទំនង</h3>
        <div class="rr-contacts">
          @foreach ($w->contacts as $c)
            <a class="ik-r" data-ik="up" href="tel:{{ $c['tel'] }}" data-sfx="tap"><small>{{ $c['role'] }}</small><b>{{ $c['name'] }}</b><span>{{ $c['phone'] }}</span></a>
          @endforeach
        </div>
        @if ($w->ctaLabel)<p style="text-align:center"><a class="rr-btn" href="{{ $w->ctaUrl }}" target="_blank" rel="noopener noreferrer" data-sfx="tap">{{ $w->ctaLabel }}</a></p>@endif
      </section>
    @endif

    @foreach ($w->letters as [$khHead, $en, $text])
      <section class="rr-sec">
        <div class="rr-card rr-letter ik-r" data-ik="up"><h3 class="rr-h"><span class="en">{{ $en }}</span>{{ $khHead }}</h3><p>{{ $text }}</p></div>
      </section>
    @endforeach

    {{-- ===== finale: the frame one last time ===== --}}
    <section class="rr-hero rr-finale">
      <div class="rr-smoke rr-smoke--panel" aria-hidden="true"><i></i><i></i></div>
      <div class="rr-hero-body">
        @if ($w->background)
          {{-- the closing arch photo, with the flowers-3 bouquet standing on its bottom-left and (mirrored) bottom-right --}}
          <div class="rr-finale-frame ik-r" data-ik="zoom">
            <div class="rr-arch rr-finale-photo"><img src="{{ $w->background }}" alt="" loading="lazy"></div>
            <span class="rr-arch-fl l" aria-hidden="true">{!! $cluster() !!}</span>
            <span class="rr-arch-fl r" aria-hidden="true">{!! $cluster() !!}</span>
          </div>
        @endif
        <p class="rr-closing ik-r{{ $kh($w->closingLine) }}" data-ik="blur">{{ $w->closingLine }}</p>
        <button type="button" class="rr-btn ghost ik-r" data-ik="up" id="rr-breeze">ផ្ញើក្តីស្រឡាញ់ ♥</button>
      </div>
    </section>

    <x-invitation-footer :names="$w->coupleTitle" :names-class="W::isKhmer($w->coupleTitle) ? 'ik-kh' : ''" :date="$w->dateNumeric"
      style="--inv-footer-bg:#0f0415; --inv-footer-text:#f6efdc; --inv-footer-muted:#c8bfcf; --inv-footer-accent:{{ $w->accent }}; --inv-footer-names-font:'Great Vibes','Moulpali',cursive; --inv-footer-kh-font:'Kantumruy Pro',sans-serif;" />
  </main>

  <x-invite-kit :w="$w" :sfx="['rustle' => 'rustle.wav']" wait />
</div>

<script src="{{ $rrAsset('js/invitations/violet-black-wedding.js') }}"></script>
