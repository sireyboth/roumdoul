{{-- The invitation workspace's top bar — the same one the step-by-step editor shows (resources/views/dashboard/invitation-editor.blade.php),
     so Overview / Guests / Responses / Add more / Guide feel like pages of one dashboard. Expects $invitation, $sections, $section,
     $navItems, $isPaid, $previewUrl, $stats. Details / Images / Program are edited in the editor, not here. --}}
@php
  $tabs = collect($sections)->reject(fn ($key) => $isPaid && in_array($key, ['details', 'media', 'program'], true));
  $link = 'inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold transition-colors';
@endphp

<header class="sticky top-0 z-30 border-b border-plum-200 bg-white/90 backdrop-blur dark:border-plum-800 dark:bg-plum-900/85">
  <div class="mx-auto flex max-w-[1320px] flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2 sm:px-6">
    <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5">
      <img src="/images/Roumdoul_Logo.png" alt="" class="h-9 w-9 rounded-full object-contain" />
      <span class="text-sm font-extrabold tracking-wide text-plum-900 dark:text-white">ROUMDOUL</span>
    </a>

    <div class="hidden min-w-0 border-l border-plum-200 pl-4 leading-tight sm:block dark:border-plum-800">
      <p class="truncate text-[11px] text-plum-500 dark:text-plum-400">{{ $invitation->plan?->label ?? __('Invitation') }}</p>
      <p class="truncate text-sm font-bold text-plum-900 dark:text-white">{{ $invitation->template->name }}</p>
    </div>

    <div class="flex-1"></div>

    @if ($invitation->isExpired())
      <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-[11px] font-bold text-red-700 dark:bg-red-900/30 dark:text-red-400">{{ __('Expired') }}</span>
    @elseif (! $isPaid)
      <span class="rounded-full bg-gold-500/15 px-2.5 py-0.5 text-[11px] font-bold text-gold-600 dark:text-gold-400">{{ __('Awaiting payment') }}</span>
    @else
      <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-[11px] font-bold text-green-700 dark:bg-green-900/30 dark:text-green-400">{{ __('Active') }}</span>
    @endif

    <x-language-toggle />
    <x-theme-toggle class="flex" />
    <a href="{{ route('shop') }}" class="{{ $link }} text-plum-600 hover:bg-plum-100 hover:text-plum-900 dark:text-plum-300 dark:hover:bg-plum-800 dark:hover:text-white">
      <x-app-icon name="chevron-left" class="h-4 w-4" /> {{ __('Back to shop') }}
    </a>
    <form method="POST" action="/logout">
      @csrf
      <button type="submit" aria-label="{{ __('Log out') }}" title="{{ __('Log out') }}" class="flex h-11 w-11 items-center justify-center rounded-lg text-plum-500 hover:bg-plum-100 hover:text-red-600 dark:text-plum-400 dark:hover:bg-plum-800 dark:hover:text-red-400">
        <x-app-icon name="logout" class="h-5 w-5" />
      </button>
    </form>
  </div>

  {{-- The pages of the workspace --}}
  <nav class="mx-auto flex max-w-[1320px] gap-1 overflow-x-auto px-3 pb-2 sm:px-5" aria-label="{{ __('Invitation') }}">
    @if ($isPaid)
      <a href="{{ route('dashboard.invitations.editor', $invitation) }}" class="{{ $link }} bg-brand-600 text-white hover:bg-brand-700">
        <x-app-icon name="pencil" class="h-4 w-4" /> {{ __('Edit invitation') }}
      </a>
      <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="{{ $link }} text-plum-600 hover:bg-plum-100 hover:text-plum-900 dark:text-plum-300 dark:hover:bg-plum-800 dark:hover:text-white">
        <x-app-icon name="eye" class="h-4 w-4" /> {{ __('Preview') }}
      </a>
    @endif
    @foreach ($tabs as $key)
      <button type="button" wire:click="showSection('{{ $key }}')" wire:key="nav-{{ $key }}" @class([
        $link,
        'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' => $section === $key,
        'text-plum-600 hover:bg-plum-100 hover:text-plum-900 dark:text-plum-300 dark:hover:bg-plum-800 dark:hover:text-white' => $section !== $key,
      ])>
        <x-app-icon :name="$navItems[$key]['icon']" class="h-4 w-4" />
        {{ $navItems[$key]['label'] }}
        @if ($key === 'guests')
          <span class="text-xs font-bold text-plum-400">{{ $stats['recipients'] }}/{{ $invitation->max_recipients }}</span>
        @elseif ($key === 'responses' && $stats['attending'] > 0)
          <span class="rounded-full bg-green-100 px-2 text-xs font-bold text-green-700 dark:bg-green-900/30 dark:text-green-400">{{ $stats['attending'] }}</span>
        @endif
      </button>
    @endforeach
  </nav>
</header>
