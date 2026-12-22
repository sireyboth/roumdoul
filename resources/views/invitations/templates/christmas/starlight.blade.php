{{--
  PAPER CHRISTMAS (file christmas/starlight, prefix `sl`) — a Christmas party invitation in a cut-paper style: cream
  paper, a green serif title with a red script second line, round honeycomb paper lamps, folded paper stars and a
  geometric ornament hanging from strings at the top (they swing with a little physics: a breeze, a tap, the scroll),
  a layered paper village (church, houses with lit windows and chimney smoke, folded pine trees, snowy hills), berry
  branches and a gold paper deer. Everything is inline SVG drawn here; motion is CSS + public/js/invitations/christmas-starlight.js.
  The hero is the cover: «បើកលិខិតអញ្ជើញ» starts the music, sets the lamps swinging and unlocks the page. ?open=1 skips it.
  Built on WeddingData + <x-invite-kit> (works for any event: the wedding names just stay empty for a party).
  headline «Christmas | Party»: the part before « | » is the big serif line, the rest the red script line
  (no « | »: the last word of a Latin headline is the script line; a Khmer headline stays one line).
--}}
@php
    use App\Support\Invitations\WeddingData as W;

    $w = W::from($fields, $invitation, $recipient ?? null, [
        'accent' => '#c9a35a',
        'headline' => 'Christmas | Party',
        'closing_line' => 'Merry Christmas & Happy New Year',
        'reception_message' => 'សូមគោរពអញ្ជើញមកចូលរួមពិធីជប់លៀងបុណ្យណូអែល ដើម្បីអបអររដូវកាលដ៏កក់ក្ដៅ ញ៉ាំអាហារជុំគ្នា ដូរកាដូ និងបង្កើតអនុស្សាវរីយ៍ដ៏រីករាយជាមួយគ្នា។',
        'rsvp_message' => 'តើអ្នកនឹងមកចូលរួមពិធីជប់លៀងណូអែលជាមួយយើងដែរឬទេ?',
        'gift_message' => 'វត្តមានរបស់អ្នកគឺជាកាដូដ៏ល្អបំផុតហើយ។ បើចង់ផ្ញើកាដូពីចម្ងាយ សូមស្កេន QR ខាងក្រោម។',
    ]);
    $kh = fn (?string $s) => W::isKhmer($s) ? ' sl-kh' : '';
    $guest = ! empty($recipientName) ? $recipientName : 'ភ្ញៀវកិត្តិយស';
    $sender = $w->field('sender_name');
    $hosts = collect(preg_split('/\r\n|\r|\n/', $w->field('host_names')))->map(fn ($l) => trim($l))->filter()->values();
    $from = $sender ?: (string) $hosts->first();
    $skipCover = request()->boolean('open');
    $css = 'css/invitations/christmas-starlight.css';
    $js = 'js/invitations/christmas-starlight.js';
    $d = $w->eventDate;
    $hasNotes = $w->dressCode !== '' || $w->dressColours || $w->whatToBring !== '' || $w->rsvpBy;

    // title: «Christmas | Party» → serif line + script line
    $head = $w->headline;
    if (str_contains($head, '|')) {
        [$h1, $h2] = array_map('trim', explode('|', $head, 2));
    } elseif (! W::isKhmer($head) && preg_match('/^(.+)\s+(\S+)$/u', trim($head), $m)) {
        [$h1, $h2] = [$m[1], $m[2]];
    } else {
        [$h1, $h2] = [$head, ''];
    }
    $plainHead = trim($h1.' '.$h2);

    // a folded paper star: each point split into a light and a dark facet
    $star = function (float $R = 48, float $r = 20) {
        $pt = fn ($a, $len) => round(cos(deg2rad($a)) * $len, 2).','.round(sin(deg2rad($a)) * $len, 2);
        $out = '';
        for ($i = 0; $i < 5; $i++) {
            $a = -90 + 72 * $i;
            $out .= '<polygon class="lt" points="0,0 '.$pt($a, $R).' '.$pt($a + 36, $r).'"/>';
            $out .= '<polygon class="dk" points="0,0 '.$pt($a - 36, $r).' '.$pt($a, $R).'"/>';
        }

        return $out;
    };
    // a folded paper pine: tiers with a zigzag hem, light left half / dark right half
    $pine = function () {
        $out = '<rect x="45" y="140" width="10" height="20" fill="#7a5a3c"/>';
        foreach ([[60, 148, 46], [38, 118, 38], [18, 90, 30], [2, 62, 21]] as [$t, $b, $hw]) {
            $l = [50, $t, 50 - $hw, $b, 50 - $hw * .66, $b - 7, 50 - $hw * .33, $b, 50, $b - 7];
            $r = [50, $t, 50 + $hw, $b, 50 + $hw * .66, $b - 7, 50 + $hw * .33, $b, 50, $b - 7];
            $out .= '<polygon fill="#5d8a56" points="'.implode(' ', array_map(fn ($p) => implode(',', $p), array_chunk($l, 2))).'"/>';
            $out .= '<polygon fill="#3f6a3d" points="'.implode(' ', array_map(fn ($p) => implode(',', $p), array_chunk($r, 2))).'"/>';
        }

        return $out;
    };

    // A rigged paper reindeer facing right: hip/shoulder + knee joints, nodding head, flicking tail.
    // Each joint is a <g> at the joint's position, so CSS rotates it about its own origin.
    $reindeer = function (float $x, float $y, float $s, string $phase, string $nose = '#3a2618') {
        $leg = function ($jx, $jy, $ux, $uy, $lx, $ly, $cls, $col) {
            return "<g transform=\"translate($jx $jy)\"><g class=\"$cls\"><path d=\"M0 0L$ux $uy\" stroke=\"$col\" stroke-width=\"3.2\" stroke-linecap=\"round\"/>"
                ."<g transform=\"translate($ux $uy)\"><g class=\"$cls-k\"><path d=\"M0 0L$lx $ly\" stroke=\"$col\" stroke-width=\"2.3\" stroke-linecap=\"round\"/>"
                ."<circle cx=\"$lx\" cy=\"$ly\" r=\"1.5\" fill=\"#3a2618\"/></g></g></g></g>";
        };
        $legs = fn ($c, $far) => '<g class="rd-legs'.($far ? ' far' : '').'">'
            .$leg(-9, 1, -3, 7, -5, 3, 'rd-b', $c).$leg(8, 1, 2, 7, 5, 2, 'rd-f', $c).'</g>';

        return "<g transform=\"translate($x $y) scale($s)\"><g class=\"rd\" style=\"--ph:$phase\">"
            .$legs('#5f3b22', true)
            .'<g transform="translate(-13 -3)"><g class="rd-tail"><ellipse cx="-1" cy="0" rx="3.2" ry="2.2" fill="#f6efe2"/></g></g>'
            .'<path d="M-13 -1q2-7 13-7t13 6q-1 7-13 7t-13-6z" fill="#8a5a3b"/>'
            .'<path d="M-12 1q12 4 24 0q-2 4-12 4t-12-4z" fill="#b08463"/>'
            .'<path d="M-6 -6.5q8 3 15 0" fill="none" stroke="#a3282b" stroke-width="2"/><circle cx="1.5" cy="-4.2" r="1.3" fill="var(--gold, #c9a35a)"/>'
            .$legs('#7a4c2f', false)
            .'<g transform="translate(9 -3)"><g class="rd-head">'
            .'<path d="M-2 0l7-11 5 1-6 13z" fill="#8a5a3b"/><path d="M-1 1q4-3 6-8" fill="none" stroke="#a3282b" stroke-width="2.2"/>'
            .'<ellipse cx="10" cy="-10" rx="5.6" ry="3.5" fill="#8a5a3b"/><path d="M5 -13l-4-3 3 4z" fill="#6e4529"/>'
            .'<g fill="none" stroke-width="1.7" stroke-linecap="round" style="stroke: var(--gold, #c9a35a)"><path d="M7-13l-3-7m1.5 3.5h-3.5"/><path d="M10-13l1-7m-.4 3.5l3.4-1.5"/></g>'
            ."<circle cx=\"15.6\" cy=\"-9.5\" r=\"1.9\" fill=\"$nose\"/><circle cx=\"10.6\" cy=\"-11\" r=\".95\" fill=\"#2a1c12\"/>"
            .'</g></g></g></g>';
    };
    // what hangs from the top of the hero: [kind, left %, string length (vh), size px, colour]
    $hangs = [
        ['ball', 13, 6, 112, '#4f7a4c'], ['star', 30, 3, 62, ''], ['star', 49, 1, 40, ''], ['ball', 66, 2, 106, '#a3282b'],
        ['star', 82, 5, 44, ''], ['gem', 92, 9, 84, ''],
    ];
@endphp
<title>{{ $plainHead }}{{ $from ? ' · '.$from : '' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Great+Vibes&family=Moulpali&family=Noto+Serif+Khmer:wght@400;600;700&family=Kantumruy+Pro:wght@300;400;500;600&display=swap">
<link rel="stylesheet" href="{{ asset($css) }}?v={{ @filemtime(public_path($css)) }}">

<div class="sl{{ $skipCover ? ' is-open' : '' }}" id="sl" style="{{ \App\Support\Invitations\Accent::forTemplate('starlight', $w->accent) }} --ik-accent:{{ $w->accent }};">
  {{-- paper snow over the whole invitation (fixed, falls forever, never blocks taps) --}}
  <div class="sl-snow" id="sl-snow" aria-hidden="true"></div>
  {{-- shared paper pieces --}}
  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
      <radialGradient id="sl-shade" cx="34%" cy="30%" r="75%">
        <stop offset="0" stop-color="#fff" stop-opacity=".38"/><stop offset=".45" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".32"/>
      </radialGradient>
      <pattern id="sl-tiles" width="8" height="6" patternUnits="userSpaceOnUse"><path d="M0 6 Q4 0 8 6" fill="none" stroke="rgba(0,0,0,.18)" stroke-width="1"/></pattern>
      {{-- honeycomb paper ball, coloured with `color` --}}
      <symbol id="sl-ball" viewBox="0 0 100 112">
        <rect x="41" y="0" width="18" height="11" rx="2" class="sl-gold"/>
        <ellipse cx="50" cy="62" rx="48" ry="48" fill="currentColor"/>
        <g fill="none" stroke="rgba(0,0,0,.2)" stroke-width="1.6"><ellipse cx="50" cy="62" rx="38" ry="48"/><ellipse cx="50" cy="62" rx="25" ry="48"/><ellipse cx="50" cy="62" rx="11" ry="48"/><line x1="50" y1="14" x2="50" y2="110"/></g>
        <g fill="none" stroke="rgba(255,255,255,.22)" stroke-width="1.4"><ellipse cx="48" cy="62" rx="31" ry="48"/><ellipse cx="48" cy="62" rx="18" ry="48"/></g>
        <ellipse cx="50" cy="62" rx="48" ry="48" fill="url(#sl-shade)"/>
      </symbol>
      <symbol id="sl-star" viewBox="-50 -50 100 100"><g class="sl-star-g">{!! $star() !!}</g></symbol>
      <symbol id="sl-gem" viewBox="0 0 100 120">
        <rect x="44" y="0" width="12" height="8" rx="2" class="sl-gold"/>
        <polygon points="50,8 14,60 50,60" fill="#fbf7ef"/><polygon points="50,8 50,60 86,60" fill="#e6dccb"/>
        <polygon points="14,60 50,60 50,118" fill="#efe7d9"/><polygon points="50,60 86,60 50,118" fill="#d4c8b3"/>
        <polygon points="50,8 32,60 50,60" fill="#fff" opacity=".5"/>
      </symbol>
      <symbol id="sl-pine" viewBox="0 0 100 160">{!! $pine() !!}</symbol>
      <symbol id="sl-branch" viewBox="0 0 140 140">
        <path d="M8 132 C40 100 70 70 128 14" fill="none" stroke="#7a5a3c" stroke-width="3" stroke-linecap="round"/>
        <path d="M60 80 C70 60 84 52 98 50 M44 98 C34 80 30 66 32 50" fill="none" stroke="#7a5a3c" stroke-width="2" stroke-linecap="round"/>
        @foreach ([[30, 110, -40, '#6f9668'], [52, 86, 30, '#4f7a4c'], [74, 64, -50, '#8aa77f'], [96, 44, 25, '#5d8a56'], [116, 26, -35, '#4f7a4c'], [92, 52, -70, '#8aa77f'], [33, 56, 70, '#6f9668'], [42, 76, -10, '#c9a35a']] as [$x, $y, $r, $c])
          <ellipse cx="{{ $x }}" cy="{{ $y }}" rx="15" ry="5.5" fill="{{ $c }}" transform="rotate({{ $r }} {{ $x }} {{ $y }})"/>
        @endforeach
        @foreach ([[98, 50], [104, 44], [100, 58], [32, 50], [26, 56], [37, 44]] as [$x, $y])
          <circle cx="{{ $x }}" cy="{{ $y }}" r="5" fill="#a3282b"/><circle cx="{{ $x - 1.6 }}" cy="{{ $y - 1.8 }}" r="1.5" fill="#fff" opacity=".55"/>
        @endforeach
      </symbol>
      <symbol id="sl-deer" viewBox="0 0 110 100">
        <g class="sl-gold">
          <path d="M30 30 L22 8 M26 18 L16 12 M24 12 L28 2 M34 30 L42 8 M38 18 L48 12 M40 12 L36 2" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
          <ellipse cx="32" cy="34" rx="9" ry="6"/><ellipse cx="25" cy="37" rx="5" ry="3.6"/>
          <polygon points="30,36 42,36 50,58 38,60"/>
          <ellipse cx="66" cy="60" rx="27" ry="13"/>
          <rect x="44" y="64" width="5" height="32" rx="2"/><rect x="53" y="66" width="5" height="30" rx="2"/>
          <rect x="76" y="64" width="5" height="32" rx="2"/><rect x="85" y="62" width="5" height="32" rx="2"/>
          <path d="M92 54 q8 -4 6 4 z"/>
        </g>
        <g fill="#fff" opacity=".5"><circle cx="60" cy="54" r="1.8"/><circle cx="70" cy="52" r="1.8"/><circle cx="78" cy="56" r="1.8"/><circle cx="66" cy="60" r="1.6"/></g>
      </symbol>
      <symbol id="sl-gift" viewBox="0 0 60 60">
        <path d="M6 24h48v32H6z" fill="var(--c)"/><path d="M30 24h24v32H30z" fill="#000" opacity=".14"/>
        <path d="M3 16h54v10H3z" fill="var(--c)"/><path d="M30 16h27v10H30z" fill="#000" opacity=".2"/><path d="M3 26h54v3H3z" fill="#000" opacity=".12"/>
        <path d="M26 16h8v40h-8z" fill="var(--rb)"/><path d="M30 16h4v40h-4z" fill="#000" opacity=".12"/>
        <path d="M30 16q-14-16-20-8t20 8q14-16 20-8t-20 8z" fill="var(--rb)"/><circle cx="30" cy="15" r="3.4" fill="var(--rb)"/><circle cx="30" cy="15" r="3.4" fill="#000" opacity=".15"/>
      </symbol>
      <symbol id="sl-range" viewBox="0 0 1200 330" preserveAspectRatio="xMidYMax slice"><circle class="m-moon" cx="760" cy="96" r="54" fill="#f4e3b4"/><circle cx="742" cy="84" r="9" fill="#ead39a" opacity=".6"/><circle cx="782" cy="110" r="6" fill="#ead39a" opacity=".6"/><g class="m-far"><path d="M-100 300L80 110L109 300z" fill="#e6e0cf"/><path d="M80 110L260 300L109 300z" fill="#d9d1bc"/><path d="M80 110L134 167L112 158L91 175L66 156L44 171L26 167z" fill="#fbf7ef"/><path d="M80 110L134 167L112 158L91 175z" fill="#e6dfd0"/><path d="M100 300L300 60L332 300z" fill="#e6e0cf"/><path d="M300 60L500 300L332 300z" fill="#d9d1bc"/><path d="M300 60L360 132L336 120L312 142L284 118L260 137L240 132z" fill="#fbf7ef"/><path d="M300 60L360 132L336 120L312 142z" fill="#e6dfd0"/><path d="M340 300L520 100L549 300z" fill="#e6e0cf"/><path d="M520 100L700 300L549 300z" fill="#d9d1bc"/><path d="M520 100L574 160L552 150L531 168L506 148L484 164L466 160z" fill="#fbf7ef"/><path d="M520 100L574 160L552 150L531 168z" fill="#e6dfd0"/><path d="M550 300L760 50L794 300z" fill="#e6e0cf"/><path d="M760 50L970 300L794 300z" fill="#d9d1bc"/><path d="M760 50L823 125L798 112L773 135L743 110L718 130L697 125z" fill="#fbf7ef"/><path d="M760 50L823 125L798 112L773 135z" fill="#e6dfd0"/><path d="M790 300L980 90L1010 300z" fill="#e6e0cf"/><path d="M980 90L1170 300L1010 300z" fill="#d9d1bc"/><path d="M980 90L1037 153L1014 142L991 161L965 140L942 157L923 153z" fill="#fbf7ef"/><path d="M980 90L1037 153L1014 142L991 161z" fill="#e6dfd0"/><path d="M990 300L1180 70L1210 300z" fill="#e6e0cf"/><path d="M1180 70L1370 300L1210 300z" fill="#d9d1bc"/><path d="M1180 70L1237 139L1214 128L1191 148L1165 125L1142 144L1123 139z" fill="#fbf7ef"/><path d="M1180 70L1237 139L1214 128L1191 148z" fill="#e6dfd0"/><rect x="-50" y="299" width="1300" height="80" fill="#e0d9c6"/></g><g class="m-mid"><path d="M-180 312L-20 162L6 312z" fill="#c3cdb2"/><path d="M-20 162L140 312L6 312z" fill="#aebb9b"/><path d="M-20 162L28 207L9 200L-10 213L-33 198L-52 210L-68 207z" fill="#fbf7ef"/><path d="M-20 162L28 207L9 200L-10 213z" fill="#e6dfd0"/><path d="M20 312L190 122L217 312z" fill="#c3cdb2"/><path d="M190 122L360 312L217 312z" fill="#aebb9b"/><path d="M190 122L241 179L221 170L200 187L176 168L156 183L139 179z" fill="#fbf7ef"/><path d="M190 122L241 179L221 170L200 187z" fill="#e6dfd0"/><path d="M270 312L420 162L444 312z" fill="#c3cdb2"/><path d="M420 162L570 312L444 312z" fill="#aebb9b"/><path d="M420 162L465 207L447 200L429 213L408 198L390 210L375 207z" fill="#fbf7ef"/><path d="M420 162L465 207L447 200L429 213z" fill="#e6dfd0"/><path d="M460 312L640 112L669 312z" fill="#c3cdb2"/><path d="M640 112L820 312L669 312z" fill="#aebb9b"/><path d="M640 112L694 172L672 162L651 180L626 160L604 176L586 172z" fill="#fbf7ef"/><path d="M640 112L694 172L672 162L651 180z" fill="#e6dfd0"/><path d="M720 312L880 147L906 312z" fill="#c3cdb2"/><path d="M880 147L1040 312L906 312z" fill="#aebb9b"/><path d="M880 147L928 196L909 188L890 203L867 187L848 200L832 196z" fill="#fbf7ef"/><path d="M880 147L928 196L909 188L890 203z" fill="#e6dfd0"/><path d="M930 312L1100 127L1127 312z" fill="#c3cdb2"/><path d="M1100 127L1270 312L1127 312z" fill="#aebb9b"/><path d="M1100 127L1151 182L1131 173L1110 190L1086 171L1066 186L1049 182z" fill="#fbf7ef"/><path d="M1100 127L1151 182L1131 173L1110 190z" fill="#e6dfd0"/><rect x="-50" y="311" width="1300" height="80" fill="#b9c5a7"/></g><g class="m-near"><path d="M-60 322L90 212L114 322z" fill="#a3b894"/><path d="M90 212L240 322L114 322z" fill="#8ea47f"/><path d="M170 322L330 192L356 322z" fill="#a3b894"/><path d="M330 192L490 322L356 322z" fill="#8ea47f"/><path d="M420 322L560 227L582 322z" fill="#a3b894"/><path d="M560 227L700 322L582 322z" fill="#8ea47f"/><path d="M640 322L800 197L826 322z" fill="#a3b894"/><path d="M800 197L960 322L826 322z" fill="#8ea47f"/><path d="M890 322L1040 217L1064 322z" fill="#a3b894"/><path d="M1040 217L1190 322L1064 322z" fill="#8ea47f"/><path d="M1090 322L1240 202L1264 322z" fill="#a3b894"/><path d="M1240 202L1390 322L1264 322z" fill="#8ea47f"/><rect x="-50" y="321" width="1300" height="80" fill="#9db191"/></g></symbol>
    </defs>
  </svg>

  {{-- ===== hero = the cover: hanging lamps, title, the paper village ===== --}}
  {{-- the winter scene behind the content: fixed while the page scrolls --}}
  <div class="sl-backdrop" aria-hidden="true">
    <svg class="sl-spark" style="--x:12%; --y:14%; --s:12px; --d:-.6s"><use href="#sl-star"/></svg>
    <svg class="sl-spark" style="--x:84%; --y:10%; --s:15px; --d:-1.8s"><use href="#sl-star"/></svg>
    <svg class="sl-spark" style="--x:70%; --y:30%; --s:10px; --d:-2.4s"><use href="#sl-star"/></svg>
    <svg class="sl-spark" style="--x:26%; --y:38%; --s:9px; --d:-1.1s"><use href="#sl-star"/></svg>
    <svg class="sl-cloud" style="--x:6%; --y:22%; --w:110px; --t:30s" viewBox="0 0 120 50"><path d="M10 44q-10 0-8-10t14-8q2-14 18-14t22 10q6-12 22-10t18 16q14-2 16 8t-8 8z" fill="#fbf7ef"/></svg>
    <svg class="sl-cloud" style="--x:66%; --y:44%; --w:90px; --t:26s; --d:-8s" viewBox="0 0 120 50"><path d="M10 44q-10 0-8-10t14-8q2-14 18-14t22 10q6-12 22-10t18 16q14-2 16 8t-8 8z" fill="#fbf7ef"/></svg>
    <svg class="sl-bd-range"><use href="#sl-range" width="100%" height="100%"/></svg>
    <svg class="sl-bd-pines" viewBox="0 0 1200 160" preserveAspectRatio="xMidYMax slice"><use href="#sl-pine" x="10" y="44" width="60" height="96"/><use href="#sl-pine" x="70" y="76" width="40" height="64"/><use href="#sl-pine" x="150" y="30" width="68" height="110"/><use href="#sl-pine" x="230" y="68" width="45" height="72"/><use href="#sl-pine" x="330" y="52" width="55" height="88"/><use href="#sl-pine" x="420" y="82" width="36" height="58"/><use href="#sl-pine" x="520" y="40" width="62" height="100"/><use href="#sl-pine" x="610" y="70" width="43" height="70"/><use href="#sl-pine" x="700" y="48" width="57" height="92"/><use href="#sl-pine" x="790" y="80" width="37" height="60"/><use href="#sl-pine" x="870" y="36" width="64" height="104"/><use href="#sl-pine" x="960" y="66" width="46" height="74"/><use href="#sl-pine" x="1040" y="50" width="56" height="90"/><use href="#sl-pine" x="1120" y="74" width="41" height="66"/><use href="#sl-pine" x="1170" y="42" width="61" height="98"/><path d="M0 132C200 118 380 136 600 128S960 116 1200 130V160H0z" fill="#f8f3e9"/></svg>
  </div>
  {{-- Santa's sleigh: JS flies it on a new random curve every pass; the reindeer are rigged --}}
  <div class="sl-sky" id="sl-sky" aria-hidden="true">
    <button type="button" class="sl-sleigh" id="sl-sleigh" tabindex="-1">
      <svg class="sl-sleigh-svg" viewBox="-6 -34 286 96">
        <path class="sl-reins" d="M64 18Q88 26 108 14T164 12T222 8" stroke-width=".9" style="fill: none; stroke: var(--gold, #c9a35a)"/>
        <g class="sl-sled">
          <path d="M0 52h54q16 0 18-12" stroke-width="2.6" stroke-linecap="round" style="fill: none; stroke: var(--gold, #c9a35a)"/>
          <path d="M12 44v8M44 44v8" stroke="#7a1d20" stroke-width="2.4"/>
          <ellipse cx="18" cy="18" rx="12" ry="11" fill="#2f5a3a"/><path d="M13 9q5-6 10 0" fill="none" stroke="#c9a35a" stroke-width="1.6"/>
          <path d="M28 22q0-12 9-12t9 12z" fill="#a3282b"/>
          <g transform="translate(44 14)"><g class="sl-wave"><path d="M0 0l7-12" stroke="#a3282b" stroke-width="4.2" stroke-linecap="round"/><circle cx="7.5" cy="-13" r="2.6" fill="#2f5a3a"/></g></g>
          <circle cx="38" cy="5" r="5" fill="#f1c9a5"/>
          <path d="M33 6q5 10 10 0q-1 6-5 7t-5-7z" fill="#fffdf8"/>
          <path d="M32 3q2-12 14-5l-3 4z" fill="#a3282b"/><g transform="translate(46 -2)"><circle class="sl-pom" r="2.3" fill="#fffdf8"/></g><path d="M32 3h11" stroke="#fffdf8" stroke-width="2.4" stroke-linecap="round"/>
          <path d="M4 40q0-18 16-18h30q8 0 10-8h8q0 30-18 30H12q-8 0-8-4z" fill="#a3282b"/>
          <path d="M8 37q8 2 50 0" stroke-width="1.6" style="fill: none; stroke: var(--gold, #c9a35a)"/>
        </g>
        {!! $reindeer(110, 10, 1.3, '0s') !!}
        {!! $reindeer(166, 7, 1.3, '-.2s') !!}
        {!! $reindeer(222, 4, 1.3, '-.4s', '#d4282b') !!}
      </svg>
    </button>
  </div>
  <header class="sl-hero" id="sl-top">
    <div class="sl-hangs">
      @foreach ($hangs as $i => [$kind, $x, $len, $size, $color])
        <button type="button" class="sl-hang sl-hang-{{ $kind }}" data-swing="{{ 1 + $len / 12 }}" data-sfx-swing="{{ $kind === 'ball' ? 'pop' : 'chime' }}"
          style="--x:{{ $x }}%; --len:{{ $len }}vh; --size:{{ $size }}px; color:{{ $color ?: 'inherit' }};" aria-label="ប៉ះដើម្បីយោល" tabindex="-1">
          <i class="str"></i>
          <svg class="orn" aria-hidden="true"><use href="#sl-{{ $kind }}"/></svg>
        </button>
      @endforeach
    </div>
    <svg class="sl-spark" style="--x:6%; --y:30%; --s:16px" aria-hidden="true"><use href="#sl-star"/></svg>
    <svg class="sl-spark" style="--x:91%; --y:28%; --s:18px; --d:1.2s" aria-hidden="true"><use href="#sl-star"/></svg>
    <svg class="sl-spark" style="--x:22%; --y:42%; --s:14px; --d:.6s" aria-hidden="true"><use href="#sl-star"/></svg>

    <div class="sl-heading">
      @if ($from)<p class="sl-from{{ $kh($from) }}">{{ $from }} <span>សូមគោរពអញ្ជើញ</span></p>@endif
      @if ($w->titleImage)
        <img class="sl-title-img" src="{{ $w->titleImage }}" alt="{{ $plainHead }}">
      @else
        <h1 class="sl-title">
          <span class="l1{{ $kh($h1) }}">{{ $h1 }}</span>
          @if ($h2 !== '')<span class="l2{{ $kh($h2) }}">{{ $h2 }}</span>@endif
        </h1>
      @endif
    </div>

    <svg class="sl-branch sl-branch-r" aria-hidden="true"><use href="#sl-branch"/></svg>

    {{-- the paper village (on wide screens full-width hills + side pines carry it to the edges) --}}
    <svg class="sl-cloud" style="--x:5%; --y:34%; --w:96px; --t:26s" viewBox="0 0 120 50" aria-hidden="true"><path d="M10 44q-10 0-8-10t14-8q2-14 18-14t22 10q6-12 22-10t18 16q14-2 16 8t-8 8z" fill="#fbf7ef"/><path d="M12 44h96" stroke="#e8dfcd" stroke-width="2"/></svg>
    <svg class="sl-cloud" style="--x:70%; --y:60%; --w:120px; --t:32s; --d:-9s" viewBox="0 0 120 50" aria-hidden="true"><path d="M10 44q-10 0-8-10t14-8q2-14 18-14t22 10q6-12 22-10t18 16q14-2 16 8t-8 8z" fill="#fbf7ef"/><path d="M12 44h96" stroke="#e8dfcd" stroke-width="2"/></svg>
    <svg class="sl-cloud" style="--x:28%; --y:56%; --w:74px; --t:22s; --d:-4s" viewBox="0 0 120 50" aria-hidden="true"><path d="M10 44q-10 0-8-10t14-8q2-14 18-14t22 10q6-12 22-10t18 16q14-2 16 8t-8 8z" fill="#fbf7ef"/><path d="M12 44h96" stroke="#e8dfcd" stroke-width="2"/></svg>
    <div class="sl-land">
      {{-- layered paper mountains, a pale moon and drifting clouds fill the sky behind the village --}}
      <svg class="sl-mtns" aria-hidden="true"><use href="#sl-range" width="100%" height="100%"/></svg>
    <svg class="sl-hills" viewBox="0 0 1000 100" preserveAspectRatio="none" aria-hidden="true"><path d="M0 34 C200 8 400 28 600 32 S850 12 1000 28 V100 H0Z" fill="#f3ebdc"/><path d="M0 70 C250 52 500 80 750 60 S950 74 1000 66 V100 H0Z" fill="#f8f3e9"/></svg>
    @foreach (['l', 'r'] as $side)
      <div class="sl-side sl-side-{{ $side }}" aria-hidden="true">@foreach ([1, 2, 3] as $n)<svg class="t{{ $n }}"><use href="#sl-pine"/></svg>@endforeach</div>
    @endforeach
    <svg class="sl-village" viewBox="0 0 420 250" preserveAspectRatio="xMidYMax meet" aria-hidden="true">
      <path class="pp" d="M0 176 C70 150 140 160 210 172 S350 148 420 164 V250 H0Z" fill="#ebe1cf"/>
      {{-- church --}}
      <g class="pp">
        <rect x="78" y="148" width="48" height="52" fill="#f7f1e5"/>
        <polygon points="74,150 101,126 101,150" fill="#5d8a56"/><polygon points="101,126 128,150 101,150" fill="#3f6a3d"/>
        <rect x="88" y="160" width="8" height="12" rx="1" class="win"/><rect x="106" y="160" width="8" height="12" rx="1" class="win"/>
        <rect x="46" y="108" width="34" height="92" fill="#fbf6ec"/>
        <polygon points="42,110 63,48 63,110" fill="#5d8a56"/><polygon points="63,48 84,110 63,110" fill="#3f6a3d"/>
        <path d="M63 34 V50 M57 40 H69" stroke="var(--gold)" stroke-width="2.4" stroke-linecap="round"/>
        <path d="M54 140 V126 a9 9 0 0 1 18 0 V140Z" fill="#e7dcc7"/>
        <path class="bell" d="M63 125 c-4 0 -5 4 -5 8 l-2 3 h14 l-2 -3 c0 -4 -1 -8 -5 -8z" fill="var(--gold)"/>
        <rect x="58" y="148" width="9" height="12" rx="1" class="win"/>
        <path d="M56 200 V181 a7 7 0 0 1 14 0 V200Z" fill="#a3282b"/>
      </g>
      {{-- red house with a wreath --}}
      <g class="pp">
        <rect x="160" y="128" width="10" height="22" fill="#f7f1e5"/><rect x="158" y="126" width="14" height="4" fill="#a3282b"/>
        <polygon points="152,200 152,158 184,130 216,158 216,200" fill="#f8f2e6"/>
        <polygon points="142,162 184,124 184,133 150,166" fill="#b8373a"/><polygon points="184,124 226,162 218,166 184,133" fill="#8e2224"/>
        <circle cx="184" cy="152" r="7" fill="none" stroke="#3f6a3d" stroke-width="3.6"/><circle cx="184" cy="159" r="2" fill="#a3282b"/>
        <rect x="160" y="172" width="9" height="12" rx="1" class="win"/><rect x="199" y="172" width="9" height="12" rx="1" class="win"/>
        <path d="M177 200 V183 a7 7 0 0 1 14 0 V200Z" fill="#a3282b"/>
      </g>
      <g class="sl-smoke" aria-hidden="true"><circle cx="165" cy="118" r="5"/><circle cx="165" cy="118" r="5"/><circle cx="165" cy="118" r="5"/></g>
      <use href="#sl-pine" x="226" y="150" width="30" height="50" class="pp"/>
      {{-- tall house with a green roof --}}
      <g class="pp">
        <rect x="346" y="100" width="9" height="20" fill="#f7f1e5"/>
        <polygon points="300,208 300,132 334,104 368,132 368,208" fill="#fbf6ec"/>
        <polygon points="292,136 334,98 334,107 300,140" fill="#5d8a56"/><polygon points="334,98 376,136 368,140 334,107" fill="#3f6a3d"/>
        @foreach ([312, 330, 348] as $x)@foreach ([142, 162, 182] as $y)<rect x="{{ $x }}" y="{{ $y }}" width="8" height="11" rx="1" class="win"/>@endforeach @endforeach
      </g>
      <g class="sl-smoke" style="--sd:1.4s" aria-hidden="true"><circle cx="350" cy="92" r="5"/><circle cx="350" cy="92" r="5"/><circle cx="350" cy="92" r="5"/></g>
      {{-- little house with a red tiled roof --}}
      <g class="pp">
        <rect x="262" y="182" width="56" height="34" fill="#f8f2e6"/>
        <polygon points="254,184 268,158 308,158 324,184" fill="#b8373a"/><polygon points="254,184 268,158 308,158 324,184" fill="url(#sl-tiles)"/>
        <rect x="270" y="192" width="9" height="11" rx="1" class="win"/><rect x="284" y="192" width="9" height="11" rx="1" class="win"/>
        <path d="M300 216 V203 a6 6 0 0 1 12 0 V216Z" fill="#3f6a3d"/>
      </g>
      <path class="pp" d="M0 214 C80 196 150 206 232 214 S360 198 420 208 V250 H0Z" fill="#f3ebdc"/>
      <use href="#sl-pine" x="-14" y="118" width="74" height="120" class="pp"/>
      <use href="#sl-pine" x="30" y="168" width="40" height="64" class="pp"/>
      <use href="#sl-pine" x="356" y="112" width="78" height="126" class="pp"/>
      <use href="#sl-pine" x="330" y="182" width="34" height="54" class="pp"/>
      <path class="pp" d="M0 234 C100 220 200 238 300 226 S400 236 420 230 V250 H0Z" fill="#f8f3e9"/>
    </svg>
    </div>

    <div class="sl-cover-bar">
      @unless ($skipCover)
        <div class="sl-cover-in">
          {{-- paper presents on the snow: a tap makes one hop --}}
          <div class="sl-gifts sl-gifts-l">
            <button type="button" class="sl-gift" data-gift style="--w:58px; --c:#a3282b; --rb:var(--gold)" aria-label="កាដូ"><svg aria-hidden="true"><use href="#sl-gift"/></svg></button>
            <button type="button" class="sl-gift up" data-gift style="--w:40px; --c:#2f5a3a; --rb:#d94a4d" aria-label="កាដូ"><svg aria-hidden="true"><use href="#sl-gift"/></svg></button>
          </div>
          <div class="sl-gifts sl-gifts-r">
            <button type="button" class="sl-gift" data-gift style="--w:46px; --c:#c9a35a; --rb:#a3282b" aria-label="កាដូ"><svg aria-hidden="true"><use href="#sl-gift"/></svg></button>
            <button type="button" class="sl-gift" data-gift style="--w:62px; --c:#4f7a4c; --rb:#f6efe2" aria-label="កាដូ"><svg aria-hidden="true"><use href="#sl-gift"/></svg></button>
          </div>

          {{-- the guest's gift tag, hanging from a twine bow --}}
          <div class="sl-tagwrap">
            <svg class="sl-twine" viewBox="0 0 60 30" aria-hidden="true">
              <path d="M30 14q-16-14-22-6t22 6q16-14 22-6t-22 6z" fill="#a3282b"/><path d="M30 14q-4 8-10 14M30 14q4 8 10 14" stroke="#a3282b" stroke-width="2.4" fill="none" stroke-linecap="round"/>
              <circle cx="30" cy="14" r="3.4" fill="#7a1d20"/><path d="M30 17v13" stroke="#c9a35a" stroke-width="1.4" stroke-dasharray="2 2"/>
            </svg>
            <p class="sl-tag">
              <svg class="sl-tag-holly" viewBox="0 0 40 28" aria-hidden="true"><path d="M4 18q6-14 18-10q-6 2-6 8q-6-4-12 2z" fill="#4f7a4c"/><path d="M36 20q-4-14-16-12q6 3 5 9q5-5 11 3z" fill="#2f5a3a"/><circle cx="19" cy="12" r="3" fill="#a3282b"/><circle cx="24" cy="14" r="2.6" fill="#c0393c"/><circle cx="21" cy="17" r="2.4" fill="#a3282b"/></svg>
              <small>សម្រាប់</small><b class="{{ trim($kh($guest)) }}">{{ $guest }}</b>
            </p>
          </div>
          <button type="button" class="sl-btn sl-gift-btn" id="sl-open">
          <svg class="bow" viewBox="0 0 30 22" aria-hidden="true"><path d="M15 11q-9-10-13-5t13 5q9-10 13-5t-13 5z" fill="#f3d58a"/><path d="M15 11l-5 10M15 11l5 10" stroke="#f3d58a" stroke-width="2.2" stroke-linecap="round"/><circle cx="15" cy="11" r="2.6" fill="#c9a35a"/></svg>
          <span>បើកលិខិតអញ្ជើញ</span><i class="shine" aria-hidden="true"></i>
          </button>
        </div>
      @endunless
      <p class="sl-scroll-hint" aria-hidden="true">អូសចុះ <i></i></p>
    </div>
  </header>

  <main class="sl-page" id="sl-page">
    {{-- the poster details: who, when, where (like the bottom of a printed card) --}}
    <section class="sl-poster ik-r" data-ik="up">
      <svg class="sl-branch sl-branch-l" aria-hidden="true"><use href="#sl-branch"/></svg>
      @if ($w->cover)
        <button type="button" class="sl-wreath" data-ik-photo data-group="cover" data-g="0" data-full="{{ $w->cover }}" data-cap="{{ $plainHead }}" aria-label="{{ $plainHead }}">
          <img src="{{ $w->cover }}" alt="" loading="lazy">
          <svg class="w1" aria-hidden="true"><use href="#sl-branch"/></svg><svg class="w2" aria-hidden="true"><use href="#sl-branch"/></svg>
        </button>
      @endif
      <p class="sl-to">ជូនចំពោះ<b class="{{ trim($kh($guest)) }}">{{ $guest }}</b></p>
      <p class="sl-text">{{ $w->receptionText }}</p>
      <div class="sl-divider" aria-hidden="true"><span></span><svg><use href="#sl-star"/></svg><span></span></div>
      @if ($w->dateKhmer)<p class="sl-when">{{ $w->dateKhmer }}@if ($w->timeKhmer)<br><small>{{ $w->timeKhmer }}</small>@endif</p>@endif
      @if ($w->venueName)<h2 class="sl-venue{{ $kh($w->venueName) }}">{{ $w->venueName }}</h2>@endif
      @if ($w->venueAddress)<p class="sl-addr">{{ $w->venueAddress }}</p>@endif
      @if ($w->showVenue && ($w->mapEmbed || $w->mapUrl))
        @if ($w->mapEmbed)<div class="sl-map" id="sl-map" data-src="{{ $w->mapEmbed }}"><button type="button" class="sl-btn ghost" data-map>បង្ហាញផែនទី</button></div>@endif
        @if ($w->mapUrl)<a class="sl-btn" href="{{ $w->mapUrl }}" target="_blank" rel="noopener noreferrer" data-sfx="tap">មើលផែនទី · Google Maps</a>@endif
      @endif
      @if ($w->contacts->isNotEmpty())<p class="sl-phone">@foreach ($w->contacts as $c)<a href="tel:{{ $c['tel'] }}" data-sfx="tap">{{ $c['phone'] }}</a>@endforeach</p>@endif
      <div class="sl-divider" aria-hidden="true"><span class="arr"></span><svg><use href="#sl-star"/></svg><span class="arr r"></span></div>
      @if ($w->rsvpBy)<p class="sl-rsvp-by">សូមឆ្លើយតបមុន {{ $w->rsvpBy }}</p>@endif
      <svg class="sl-deer" aria-hidden="true"><use href="#sl-deer"/></svg>
    </section>

    {{-- the nativity: carved-wood crib scene, the star of Bethlehem glows above it; a tap rings a chime --}}
    <section class="sl-nativity ik-r" data-ik="up">
      <p class="sl-kicker">រាត្រីដ៏វិសុទ្ធ <em>O Holy Night</em></p>
      <button type="button" class="sl-nat" id="sl-nat" aria-label="រាត្រីដ៏វិសុទ្ធ">
        <span class="sl-nat-glow" aria-hidden="true"></span>
        <svg class="sl-nat-star" aria-hidden="true"><use href="#sl-star"/></svg>
        <img src="{{ asset('images/invitations/christmas-starlight/nativity.png') }}" alt="" loading="lazy" width="603" height="240">
      </button>
    </section>

    <div class="sl-grid">
      @if ($w->message !== '')
        <section class="sl-card sl-span ik-r" data-ik="up">
          <p class="sl-kicker">ពាក្យពីបេះដូង <em>A note for you</em></p>
          <p class="sl-message{{ $kh($w->message) }}">{{ $w->message }}</p>
          @if ($from)<p class="sl-sign{{ $kh($from) }}">— {{ $from }}</p>@endif
        </section>
      @endif

      @if ($d)
        <section class="sl-card ik-r" data-ik="up">
          <p class="sl-kicker">ថ្ងៃជប់លៀង <em>Save the date</em></p>
          @if ($w->calendar)
            <div class="sl-cal" aria-label="{{ $w->calendar['title'] }}">
              <p>{{ $w->calendar['title'] }}</p>
              <div class="sl-cal-grid">
                @foreach (W::KH_DAYS_SHORT as $h)<i>{{ $h }}</i>@endforeach
                @foreach ($w->calendar['cells'] as $c)<span class="{{ $c === $w->calendar['day'] ? 'is-day' : '' }}">{{ $c ? W::khDigits($c) : '' }}</span>@endforeach
              </div>
            </div>
          @endif
          @if ($w->khmerDate)<p class="sl-soft">{{ $w->khmerDate }}</p>@endif
          @if ($w->showCountdown)
            <div class="sl-count" id="sl-count" data-target="{{ $w->isoDate }}">
              @foreach (['d' => 'ថ្ងៃ', 'h' => 'ម៉ោង', 'm' => 'នាទី', 's' => 'វិនាទី'] as $u => $l)<div><b data-u="{{ $u }}">០០</b><span>{{ $l }}</span></div>@endforeach
            </div>
          @endif
        </section>
      @endif

      @if ($w->scheduleImage || $w->schedule->isNotEmpty())
        <section class="sl-card ik-r" data-ik="up">
          <p class="sl-kicker">កម្មវិធី <em>Programme</em></p>
          @if ($w->scheduleImage)
            <button type="button" class="sl-photo-btn" data-ik-photo data-group="sched" data-g="0" data-full="{{ $w->scheduleImage }}" data-cap="កម្មវិធី" aria-label="កម្មវិធី"><img src="{{ $w->scheduleImage }}" alt="" loading="lazy"></button>
          @else
            <ol class="sl-sched">
              @foreach ($w->schedule as $row)<li><svg aria-hidden="true"><use href="#sl-star"/></svg><time>{{ $row['time'] }}</time><span class="{{ trim($kh($row['label'])) }}">{{ $row['label'] }}</span></li>@endforeach
            </ol>
          @endif
        </section>
      @endif

      @if ($hosts->isNotEmpty())
        <section class="sl-card ik-r" data-ik="up">
          <p class="sl-kicker">ម្ចាស់កម្មវិធី <em>Hosted by</em></p>
          <ul class="sl-hosts">@foreach ($hosts as $h)<li class="{{ trim($kh($h)) }}">{{ $h }}</li>@endforeach</ul>
        </section>
      @endif

      @if ($hasNotes)
        <section class="sl-card ik-r" data-ik="up">
          <p class="sl-kicker">ព័ត៌មានសម្រាប់ភ្ញៀវ <em>Good to know</em></p>
          @if ($w->dressCode !== '' || $w->dressColours)
            <div class="sl-note">
              <b>សម្លៀកបំពាក់</b>
              @if ($w->dressColours)
                <ul class="sl-swatches">
                  @foreach ($w->dressColours as $c)
                    <li style="--c:{{ $c['hex'] }}"><button type="button" class="sl-swing-mini" data-swatch data-swing="1" aria-label="{{ $c['name'] }}"><i class="str"></i><svg style="color:{{ $c['hex'] }}" aria-hidden="true"><use href="#sl-ball"/></svg></button><span class="{{ trim($kh($c['name'])) }}">{{ $c['name'] }}</span></li>
                  @endforeach
                </ul>
              @endif
              @if ($w->dressCode !== '')<p>{{ $w->dressCode }}</p>@endif
            </div>
          @endif
          @if ($w->whatToBring !== '')<div class="sl-note"><b>សូមយកមកជាមួយ</b><p>{{ $w->whatToBring }}</p></div>@endif
          @if ($w->rsvpBy)<div class="sl-note"><b>សូមឆ្លើយតបមុន</b><p>{{ $w->rsvpBy }}</p></div>@endif
        </section>
      @endif

      @if ($w->story->isNotEmpty())
        <section class="sl-card sl-span ik-r" data-ik="up">
          <p class="sl-kicker">រឿងរ៉ាវរបស់យើង <em>Open a little door</em></p>
          <div class="sl-advent">
            @foreach ($w->story as $i => $ch)
              <button type="button" class="sl-door" data-door aria-expanded="false">
                <span class="sl-door-front" aria-hidden="true"><b>{{ W::khDigits($i + 1) }}</b><small class="{{ trim($kh($ch['place'])) }}">{{ $ch['place'] }}</small></span>
                <span class="sl-door-in">
                  <strong class="{{ trim($kh($ch['place'])) }}">{{ $ch['place'] }}</strong>
                  @if ($ch['when'])<em>{{ $ch['when'] }}</em>@endif
                  @if ($ch['text'])<span>{{ $ch['text'] }}</span>@endif
                </span>
              </button>
            @endforeach
          </div>
        </section>
      @endif

      @if ($w->gallery->isNotEmpty())
        <section class="sl-card sl-span ik-r" data-ik="up">
          <p class="sl-kicker">រូបភាពអនុស្សាវរីយ៍ <em>Memories on a string</em></p>
          @foreach ($w->gallery->chunk(3) as $row)
            <div class="sl-line">
              @foreach ($row as $gi => $url)
                @php $cap = $w->captions[$gi] ?? ''; @endphp
                <figure class="sl-polaroid" data-swing="1.4" style="--r:{{ [-3, 2, -1.5][$gi % 3] }}deg">
                  <i class="peg" aria-hidden="true"></i>
                  <button type="button" data-ik-photo data-group="gallery" data-g="{{ $gi }}" data-full="{{ $url }}" data-cap="{{ $cap }}" aria-label="{{ $cap ?: 'រូបភាពទី '.W::khDigits($gi + 1) }}"><img src="{{ $url }}" alt="" loading="lazy"></button>
                  @if ($cap !== '')<figcaption class="{{ trim($kh($cap)) }}">{{ $cap }}</figcaption>@endif
                </figure>
              @endforeach
            </div>
          @endforeach
        </section>
      @endif

      @if ($w->showRsvp)
        <section class="sl-card ik-r" data-ik="up" id="sl-rsvp">
          <p class="sl-kicker">ការឆ្លើយតប <em>RSVP</em></p>
          <p class="sl-text">{{ $w->rsvpQuestion }}</p>
          <div class="sl-opts" id="sl-rsvp-opts" role="radiogroup" aria-label="ការឆ្លើយតប">
            <button type="button" role="radio" aria-checked="false" data-status="yes">ខ្ញុំនឹងមកចូលរួម 🎄</button>
            <button type="button" role="radio" aria-checked="false" data-status="no">សោកស្ដាយ មិនអាចមកបាន</button>
          </div>
          <form class="sl-form" id="sl-rsvp-form"><textarea id="sl-rsvp-note" rows="2" maxlength="500" placeholder="សរសេរពាក្យជូនពរណូអែល (មិនចាំបាច់)"></textarea><button type="submit" class="sl-btn">ផ្ញើចម្លើយ</button></form>
          <p class="sl-thanks" id="sl-rsvp-thanks" role="status"></p>
        </section>
      @endif

      @if ($w->giftQr)
        <section class="sl-card ik-r" data-ik="up">
          <p class="sl-kicker">កាដូពីចម្ងាយ <em>Send a gift</em></p>
          <p class="sl-text">{{ $w->giftMessage }}</p>
          <img class="sl-qr" src="{{ $w->giftQr }}" alt="QR code សម្រាប់ផ្ញើកាដូ" loading="lazy">
          @if ($w->giftAccount)<p class="sl-text sl-pre">{{ $w->giftAccount }}</p>@endif
          <div class="sl-row">
            @if ($w->giftNumber)<button type="button" class="sl-btn" data-copy="{{ $w->giftNumber }}">ចម្លងលេខគណនី</button>@endif
            <a class="sl-btn ghost" href="{{ $w->giftQr }}" download target="_blank" rel="noopener noreferrer" data-sfx="tap">រក្សាទុក QR</a>
          </div>
        </section>
      @endif

      @if ($w->ctaLabel)
        <section class="sl-card ik-r" data-ik="up">
          <p class="sl-kicker">តំណភ្ជាប់ <em>One more thing</em></p>
          <a class="sl-btn" href="{{ $w->ctaUrl }}" target="_blank" rel="noopener noreferrer" data-sfx="tap">{{ $w->ctaLabel }}</a>
        </section>
      @endif

      @foreach ($w->letters as [$khHead, $en, $text])
        <article class="sl-card sl-span sl-letter ik-r" data-ik="up">
          <p class="sl-kicker">{{ $khHead }} <em>{{ $en }}</em></p>
          <p class="sl-text{{ $kh($text) }}">{{ $text }}</p>
        </article>
      @endforeach
    </div>

    {{-- finale --}}
    <section class="sl-finale" id="sl-finale">
      <div class="sl-finale-in ik-r" data-ik="zoom">
        @if ($w->background)
          <button type="button" class="sl-finale-photo" data-ik-photo data-group="finale" data-g="0" data-full="{{ $w->background }}" data-cap="{{ $w->closingLine }}" aria-label="{{ $w->closingLine }}"><img src="{{ $w->background }}" alt="" loading="lazy"></button>
        @endif
        <p class="sl-closing{{ $kh($w->closingLine) }}">{{ $w->closingLine }}</p>
        <p class="sl-soft">សូមអរគុណ ហើយជួបគ្នានៅរាត្រីណូអែល</p>
        <button type="button" class="sl-btn" id="sl-wish">ផ្ញើពរណូអែល ✦</button>
      </div>
      <x-invitation-footer prefix="sl" :names="$from ?: $plainHead" :names-class="trim($kh($from ?: $plainHead))" :date="$w->dateNumeric" love="រៀបចំឡើងដោយក្តីស្រឡាញ់ និងពន្លឺណូអែល"
        style="--inv-footer-bg:#efe6d6; --inv-footer-text:#2f4a33; --inv-footer-muted:#7c7360; --inv-footer-accent:{{ $w->accent }}; --inv-footer-names-font:'Great Vibes','Moulpali',cursive;">
        <x-slot:ornament><svg viewBox="-50 -50 100 100" aria-hidden="true"><use href="#sl-star"/></svg></x-slot:ornament>
      </x-invitation-footer>
    </section>
  </main>

  <x-invite-kit :w="$w" :sfx="['jingle' => 'jingle.wav', 'whoosh' => 'whoosh.wav']" wait />
  <script type="application/json" id="sl-data">{!! json_encode(['accent' => $w->accent, 'rsvpUrl' => $w->rsvpUrl], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
  <script src="{{ asset($js) }}?v={{ @filemtime(public_path($js)) }}"></script>
</div>
