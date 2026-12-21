<!doctype html>
{{-- The step-by-step invitation editor. The page is a shell: resources/js/modules/invitationEditor.js draws every
     step from the schema in #ed-config (App\Support\Invitations\EditorSchema) and talks to
     App\Http\Controllers\InvitationEditorController. Styles: resources/css/editor.css (after docs/roumdoul-editor-mockup.html). --}}
<html lang="{{ app()->getLocale() }}">

<head>
  <meta charset="UTF-8" />
  <script>
    // light / dark like the rest of the site: the `dark` class on <html>, remembered in localStorage('theme')
    (function () {
      try { document.documentElement.classList.toggle('dark', localStorage.getItem('theme') === 'dark'); } catch (e) {}
    })();
  </script>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <meta name="robots" content="noindex" />
  <link rel="icon" type="image/png" href="/favicon.png" />
  <title>{{ __('Edit invitation') }} · {{ $invitation->template->name }} | ROUMDOUL</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:ital,wght@0,100..700;1,100..700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css" />
  @vite(['resources/css/editor.css', 'resources/js/editor.js'])
  <style>@media (prefers-reduced-motion: no-preference) { @view-transition { navigation: auto; } }</style>
</head>

<body>
  <header class="top">
    <div class="top-in">
      {{-- left: logo + template name · centre: the pages of this dashboard · right: saved status, language, dark mode --}}
      <div class="top-l">
        <a class="logo" href="{{ route('home') }}"><img src="/images/Roumdoul_Logo.png" alt="" />ROUMDOUL</a>
        <div class="tname"><small>{{ __('Editing invitation') }}</small><b>{{ $invitation->template->name }}</b></div>
      </div>
      {{-- the other pages of this dashboard (Livewire, same top bar) --}}
      <nav class="toplinks" aria-label="{{ __('Invitation') }}">
        {{-- no «Edit invitation» button here: you are already editing. The other pages' top bar has it. --}}
        <a href="{{ route('dashboard.invitations.preview', $invitation) }}" target="_blank" rel="noopener"><i class="ti ti-eye"></i> {{ __('Preview') }}</a>
        <a href="{{ route('dashboard.invitations.show', ['invitation' => $invitation, 'tab' => 'guests']) }}">{{ __('Guests') }}</a>
        @if ($invitation->template->usesField('rsvp_enabled'))
          <a href="{{ route('dashboard.invitations.show', ['invitation' => $invitation, 'tab' => 'responses']) }}">{{ __('Responses') }}</a>
        @endif
        <a href="{{ route('dashboard.invitations.show', ['invitation' => $invitation, 'tab' => 'guide']) }}">{{ __('Guide') }}</a>
        <a href="{{ route('shop') }}"><i class="ti ti-arrow-left"></i> {{ __('Back to shop') }}</a>
      </nav>
      <div class="top-r">
      <span id="saved" role="status" aria-live="polite"><i class="ti ti-cloud-check"></i> <span class="saved-t">{{ __('All changes saved') }}</span></span>
      <div class="langsw" role="group" aria-label="{{ __('Choose language') }}">
        @foreach (['km' => 'ខ្មែរ', 'en' => 'EN'] as $code => $name)
          <a href="{{ route('locale.switch', $code) }}" rel="nofollow" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $name }}</a>
        @endforeach
      </div>
      <button type="button" class="icon-toggle" id="theme" aria-label="{{ __('Toggle dark mode') }}" title="{{ __('Toggle dark mode') }}"><i class="ti ti-sun sun"></i><i class="ti ti-moon moon"></i></button>
      </div>
    </div>
  </header>

  <div class="banner" id="banner" hidden></div>

  {{-- Step progress, laptop + tablet (≥768px). Drawn by invitationEditor.js from progress.js — the phone bar and the
       «All steps» sheet below show the same data. --}}
  <nav class="stepper" id="stepper" aria-label="{{ __('Your progress') }}">
    <div class="stepper-in">
      <div class="stp-row">
        <span class="stp-label" id="stp-label"></span>
        <span class="stp-count" id="stp-count"></span>
      </div>
      <div class="stp-track" id="stp-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
        <span class="stp-line" aria-hidden="true"><span class="stp-fill" id="stp-fill"></span></span>
        <ol class="stp-list" id="stp-list"></ol>
      </div>
      <p class="sr" id="stp-sr" aria-live="polite"></p>
    </div>
  </nav>

  <main class="wrap">
    <aside class="rail">
      <a class="help" href="{{ config('roumdoul.telegram_chat') }}" target="_blank" rel="noopener">
        <i class="ti ti-brand-telegram"></i>
        <div><b>{{ __('Need help?') }}</b><br>{{ __('Message us on Telegram, we reply in minutes.') }}</div>
      </a>
    </aside>

    <section class="card">
      <div class="card-h">
        <div class="eyebrow" id="eyebrow"></div>
        <h1 id="stitle"></h1>
        <p id="ssub"></p>
        {{-- phone (<768px): «Step X of 7 · p% done», a 7-segment bar and the «All steps» sheet --}}
        <div class="pm" id="pm">
          <div class="pm-row">
            <span id="pm-txt"></span>
            <button type="button" class="pm-all" id="pm-all"><i class="ti ti-list-check"></i> {{ __('All steps') }}</button>
          </div>
          <div class="pm-bar" id="pm-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></div>
          <p class="sr" id="pm-sr"></p>
        </div>
      </div>
      <div id="form"></div>
      <p id="pubmsg" role="status"></p>
      <div class="nav">
        <button type="button" class="btn" id="back"><i class="ti ti-arrow-left"></i> {{ __('Back') }}</button>
        <button type="button" class="btn pri" id="next"></button>
      </div>
    </section>

    <aside class="pvwrap" id="pvwrap" aria-label="{{ __('Live preview') }}">
      <div class="pv-head">
        <span><i class="ti ti-eye"></i> {{ __('Live preview · what guests see') }}</span>
        <button type="button" class="btn sm close" id="pvclose"><i class="ti ti-x"></i> {{ __('Close') }}</button>
      </div>
      <div class="phone">
        <div class="screen" id="screen">
          <div class="notch"></div>
          {{-- The same simple wireframe for every template (resources/views/components/preview/); the server draws it from the
               saved values and invitationEditor.js + livePreview.js fill in what is typed. The real design is the «Preview» link. --}}
          @php
            $preview = new \App\Support\Invitations\LivePreviewData($invitation, $invitation->field_values ?? [], []);
            $accent = $preview->has('accent_color') ? $preview->value('accent_color') : '';
          @endphp
          <div id="live-preview" class="live-preview"
            @if ($accent !== '' && preg_match(\App\Support\Invitations\Accent::PATTERN, $accent)) style="{{ \App\Support\Invitations\Accent::style($accent, '#000000') }}" @endif
            data-locale="{{ app()->getLocale() }}"
            data-text-days-left="{{ __(':count days left') }}"
            data-text-one-day-left="{{ __('1 day left') }}"
            data-text-today="{{ __('Today is the day') }}"
            data-text-passed="{{ __('This day has passed') }}">
            <div class="live-preview-scroll" data-preview-scroll>
              <x-preview.screen :preview="$preview">
                @include('livewire.pages.dashboard.partials.live-preview-page')
              </x-preview.screen>
            </div>
          </div>
        </div>
      </div>
      <p class="pv-note">{{ __('Updates as you type') }}</p>
    </aside>
  </main>

  <button type="button" class="btn pri fab" id="fab"><i class="ti ti-device-mobile"></i> {{ __('Live preview') }}</button>

  <dialog class="sheet" id="sheet" aria-labelledby="sheet-h">
    <div class="sheet-grip" aria-hidden="true"></div>
    <div class="sheet-head">
      <h2 id="sheet-h">{{ __('All steps') }}</h2>
      <button type="button" class="btn sm icon-btn" id="sheet-x" aria-label="{{ __('Close') }}"><i class="ti ti-x"></i></button>
    </div>
    <p class="sheet-sum" id="sheet-sum"></p>
    <ol class="sheet-list" id="sheet-list"></ol>
  </dialog>

  <script type="application/json" id="ed-config">@json($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)</script>
</body>

</html>
