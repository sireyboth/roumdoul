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
      <span id="saved" role="status" aria-live="polite"><i class="ti ti-cloud-check"></i> {{ __('All changes saved') }}</span>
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

  <main class="wrap">
    <div class="mobile-steps" id="msteps"></div>

    <aside class="rail">
      <div class="rail-card">
        <p class="rail-h">{{ __('Your progress') }}</p>
        <p class="rail-p" id="progtxt"></p>
        <div class="prog"><div id="bar"></div></div>
        <div id="steps"></div>
      </div>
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

  <script type="application/json" id="ed-config">@json($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)</script>
</body>

</html>
