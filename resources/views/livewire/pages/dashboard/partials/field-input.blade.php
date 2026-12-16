{{-- One template field's input, picked by its FIELD_CATALOG type. Expects $key and $catalogField.
     name="{key}" links an input to its live-preview slot (data-preview-slot="{key}", see livePreview.js). --}}
@php $placeholder = ! empty($catalogField['example']) ? __('e.g.').' '.$catalogField['example'] : null; @endphp
@switch($catalogField['type'])
  @case('textarea')
    <textarea id="input-{{ $key }}" name="{{ $key }}" wire:model="fieldValues.{{ $key }}" rows="4" @if ($placeholder) placeholder="{{ $placeholder }}" @endif
      class="w-full rounded-lg border border-plum-200 bg-transparent px-4 py-3 text-base focus:border-brand-500 focus:outline-none dark:border-plum-700"></textarea>
    @break

  @case('image')
    @php
      $tempImage = $imageUploads[$key] ?? null;
      $page = \App\Livewire\Pages\Dashboard\InvitationManagePage::class;
    @endphp
    <div wire:key="uploader-{{ $key }}" class="relative max-w-lg" x-data="photoUploader({ name: 'imageUploads.{{ $key }}', maxMb: {{ $page::MAX_UPLOAD_KB / 1024 }}, gifMb: {{ $page::MAX_GIF_KB / 1024 }} })">
    @if ($tempImage || ! empty($fieldValues[$key]))
      <button type="button" wire:click="removeImage('{{ $key }}')" data-preview-remove="{{ $key }}" x-show="!busy" title="{{ __('Remove photo') }}"
        class="absolute right-2 top-2 z-10 flex h-7 w-7 items-center justify-center rounded-full bg-red-600 text-base font-bold text-white shadow hover:bg-red-700">&times;</button>
    @endif
    <label
      for="upload-{{ $key }}"
      :class="busy && 'pointer-events-none'"
      class="group relative flex aspect-video w-full cursor-pointer flex-col items-center justify-center gap-1.5 overflow-hidden rounded-xl border-2 border-dashed border-plum-300 bg-plum-50 text-center transition-colors hover:border-brand-400 hover:bg-brand-50/50 dark:border-plum-700 dark:bg-plum-800/40 dark:hover:border-brand-500 dark:hover:bg-brand-500/5"
    >
      @if ($tempImage && $tempImage->isPreviewable())
        <img src="{{ $tempImage->temporaryUrl() }}" alt="" class="absolute inset-0 h-full w-full object-cover" />
      @elseif (! empty($fieldValues[$key]))
        <img src="{{ \Illuminate\Support\Facades\Storage::disk('s3')->url($fieldValues[$key]) }}" alt="" class="absolute inset-0 h-full w-full object-cover" />
      @endif

      @if ($tempImage || ! empty($fieldValues[$key]))
        <div class="absolute inset-0 flex flex-col items-center justify-center gap-1 bg-black/0 opacity-0 transition-all group-hover:bg-black/50 group-hover:opacity-100">
          <x-app-icon name="upload" class="h-5 w-5 text-white" />
          <span class="text-xs font-semibold text-white">{{ __('Change photo') }}</span>
        </div>
      @else
        <x-app-icon name="upload" class="h-6 w-6 text-plum-400 group-hover:text-brand-500" />
        <span class="text-xs font-semibold text-plum-600 dark:text-plum-300">{{ __('Click to upload photo') }}</span>
        <span class="text-[11px] text-plum-400">{{ __('JPG, PNG or WebP · up to 3 MB') }}</span>
      @endif

      <div x-show="busy" style="display: none" class="pointer-events-auto absolute inset-0 flex flex-col items-center justify-center gap-2 bg-white/85 dark:bg-plum-900/85">
        <span class="text-xs font-semibold text-plum-600 dark:text-plum-300" x-text="preparing ? 'Preparing photo…' : `Uploading… ${progress}%`"></span>
        <div class="h-1.5 w-2/3 overflow-hidden rounded-full bg-plum-200 dark:bg-plum-700">
          <div class="h-full bg-brand-500 transition-all" :style="`width: ${progress}%`"></div>
        </div>
        <button type="button" x-on:click.prevent="cancel()" class="text-[11px] font-semibold text-plum-500 underline hover:text-red-600">{{ __('Cancel') }}</button>
      </div>

      <input id="upload-{{ $key }}" name="{{ $key }}" type="file" x-on:change="pick($event)" :disabled="busy" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" />
    </label>
    <p x-show="error" x-text="error" style="display: none" class="mt-1 text-xs text-red-600 dark:text-red-400"></p>
    @error('imageUploads.'.$key) <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
    </div>
    @break

  @case('audio')
    @php
      $tempAudio = $audioUploads[$key] ?? null;
      $page = \App\Livewire\Pages\Dashboard\InvitationManagePage::class;
    @endphp
    <div wire:key="uploader-{{ $key }}" class="max-w-lg" x-data="audioUploader({ name: 'audioUploads.{{ $key }}', maxMb: {{ $page::MAX_AUDIO_KB / 1024 }} })">
      @if ($tempAudio || ! empty($fieldValues[$key]))
        <div class="mb-2 flex items-center gap-2 rounded-xl border border-plum-200 bg-plum-50 p-2 dark:border-plum-700 dark:bg-plum-800/40">
          @if (! $tempAudio)
            <audio controls preload="none" class="h-10 min-w-0 flex-1" src="{{ \Illuminate\Support\Facades\Storage::disk('s3')->url($fieldValues[$key]) }}"></audio>
          @else
            <span class="flex-1 truncate px-2 text-sm font-semibold text-plum-700 dark:text-plum-200">🎵 {{ $tempAudio->getClientOriginalName() }} — {{ __('press Save') }}</span>
          @endif
          <button type="button" wire:click="removeAudio('{{ $key }}')" x-show="!busy" title="{{ __('Remove song') }}"
            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-red-600 text-base font-bold text-white shadow hover:bg-red-700">&times;</button>
        </div>
      @endif
      <label for="upload-{{ $key }}" :class="busy && 'pointer-events-none'"
        class="group relative flex w-full cursor-pointer flex-col items-center justify-center gap-1 overflow-hidden rounded-xl border-2 border-dashed border-plum-300 bg-plum-50 px-4 py-5 text-center transition-colors hover:border-brand-400 hover:bg-brand-50/50 dark:border-plum-700 dark:bg-plum-800/40 dark:hover:border-brand-500 dark:hover:bg-brand-500/5">
        <x-app-icon name="upload" class="h-6 w-6 text-plum-400 group-hover:text-brand-500" />
        <span class="text-xs font-semibold text-plum-600 dark:text-plum-300">{{ ($tempAudio || ! empty($fieldValues[$key])) ? 'Change song' : 'Click to upload a song' }}</span>
        <span class="text-[11px] text-plum-400">MP3 or M4A &middot; up to {{ $page::MAX_AUDIO_KB / 1024 }} MB</span>

        <div x-show="busy" style="display: none" class="pointer-events-auto absolute inset-0 flex flex-col items-center justify-center gap-2 bg-white/90 dark:bg-plum-900/90">
          <span class="text-xs font-semibold text-plum-600 dark:text-plum-300" x-text="`Uploading… ${progress}%`"></span>
          <div class="h-1.5 w-2/3 overflow-hidden rounded-full bg-plum-200 dark:bg-plum-700">
            <div class="h-full bg-brand-500 transition-all" :style="`width: ${progress}%`"></div>
          </div>
          <button type="button" x-on:click.prevent="cancel()" class="text-[11px] font-semibold text-plum-500 underline hover:text-red-600">{{ __('Cancel') }}</button>
        </div>

        <input id="upload-{{ $key }}" type="file" x-on:change="pick($event)" :disabled="busy" accept="audio/mpeg,audio/mp4,audio/x-m4a,audio/aac,.mp3,.m4a,.aac" class="sr-only" />
      </label>
      <p x-show="error" x-text="error" style="display: none" class="mt-1 text-xs text-red-600 dark:text-red-400"></p>
      @error('audioUploads.'.$key) <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
    </div>
    @break

  @case('gallery')
    @php
      $page = \App\Livewire\Pages\Dashboard\InvitationManagePage::class;
      $galleryMax = $this->invitation->maxGalleryPhotos();
      $galleryRoom = max(0, $galleryMax - count($fieldValues[$key] ?? []) - count($galleryUploads[$key] ?? []));
    @endphp
    <div wire:key="uploader-{{ $key }}" data-room="{{ $galleryRoom }}"
      x-data="photoUploader({ name: 'galleryUploads.{{ $key }}', multiple: true, maxMb: {{ $page::MAX_UPLOAD_KB / 1024 }}, gifMb: {{ $page::MAX_GIF_KB / 1024 }} })">
    <div class="flex flex-wrap gap-2">
      @foreach (($fieldValues[$key] ?? []) as $i => $path)
        <div wire:key="gallery-{{ $key }}-{{ $i }}" class="relative">
          <img src="{{ \Illuminate\Support\Facades\Storage::disk('s3')->url($path) }}" alt="" class="h-28 w-28 rounded-lg object-cover" />
          <button type="button" wire:click="removeGalleryImage('{{ $key }}', {{ $i }})"
            class="absolute -right-1.5 -top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-red-600 text-xs font-bold text-white shadow">&times;</button>
        </div>
      @endforeach

      @foreach ((($galleryUploads[$key] ?? [])) as $i => $tempFile)
        @continue(! $tempFile->isPreviewable())
        <div wire:key="gallery-pending-{{ $key }}-{{ $i }}" class="relative">
          <img src="{{ $tempFile->temporaryUrl() }}" alt="" class="h-28 w-28 rounded-lg object-cover opacity-60" />
        </div>
      @endforeach

      @if ($galleryRoom > 0)
        <label
          for="upload-{{ $key }}"
          :class="busy && 'pointer-events-none opacity-50'"
          class="group flex h-28 w-28 shrink-0 cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed border-plum-300 bg-plum-50 text-center transition-colors hover:border-brand-400 hover:bg-brand-50/50 dark:border-plum-700 dark:bg-plum-800/40 dark:hover:border-brand-500 dark:hover:bg-brand-500/5"
        >
          <x-app-icon name="upload" class="h-5 w-5 text-plum-400 group-hover:text-brand-500" />
          <span class="text-xs font-semibold text-plum-600 dark:text-plum-300">{{ __('Add photos') }}</span>
          <input id="upload-{{ $key }}" type="file" x-on:change="pick($event)" :disabled="busy" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" />
        </label>
      @elseif ($this->addonOptions()['photos'] || $this->addonOptions()['upgrades'])
        {{-- gallery full: offer the «more photos» add-on --}}
        <button type="button" wire:click="showSection('addons')"
          class="flex h-28 w-28 shrink-0 flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed border-brand-300 bg-brand-50/60 text-center transition-colors hover:border-brand-500 dark:border-brand-500/40 dark:bg-brand-500/5">
          <x-app-icon name="sparkles" class="h-5 w-5 text-brand-500" />
          <span class="px-2 text-xs font-semibold text-brand-700 dark:text-brand-300">{{ __('Add more photos') }}</span>
        </button>
      @endif
    </div>
    <div x-show="busy" style="display: none" class="mt-2 flex items-center gap-3">
      <div class="h-1.5 w-40 overflow-hidden rounded-full bg-plum-200 dark:bg-plum-700">
        <div class="h-full bg-brand-500 transition-all" :style="`width: ${progress}%`"></div>
      </div>
      <span class="text-xs font-semibold text-plum-500 dark:text-plum-400" x-text="preparing ? 'Preparing photos…' : `Uploading… ${progress}%`"></span>
      <button type="button" x-on:click="cancel()" class="text-[11px] font-semibold text-plum-500 underline hover:text-red-600">{{ __('Cancel') }}</button>
    </div>
    <p x-show="error" x-text="error" style="display: none" class="mt-1 text-xs text-red-600 dark:text-red-400"></p>
    <p class="mt-1.5 text-[11px] text-plum-400">{{ $galleryRoom }} of {{ $galleryMax }} spots left &middot; JPG, PNG or WebP &middot; big photos are shrunk automatically</p>
    {{-- per-file errors land on galleryUploads.{key}.{n}; show each distinct message once --}}
    @foreach (collect([...$errors->get('galleryUploads.'.$key), ...\Illuminate\Support\Arr::flatten($errors->get('galleryUploads.'.$key.'.*'))])->unique() as $message)
      <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
    @endforeach
    </div>
    @break

  @case('schedule')
    <div class="flex flex-col gap-2">
      @foreach (($fieldValues[$key] ?? []) as $i => $row)
        <div wire:key="schedule-{{ $key }}-{{ $i }}" class="flex gap-2">
          <input type="text" wire:model="fieldValues.{{ $key }}.{{ $i }}.time" placeholder="5:00 PM"
            class="w-28 shrink-0 rounded-lg border border-plum-200 bg-transparent px-3 py-2 text-sm focus:border-brand-500 focus:outline-none dark:border-plum-700" />
          <input type="text" wire:model="fieldValues.{{ $key }}.{{ $i }}.label" placeholder="{{ __('Ceremony begins') }}"
            class="flex-1 rounded-lg border border-plum-200 bg-transparent px-3 py-2 text-sm focus:border-brand-500 focus:outline-none dark:border-plum-700" />
          <button type="button" wire:click="removeScheduleItem('{{ $key }}', {{ $i }})" class="shrink-0 text-plum-400 hover:text-red-600">
            <x-app-icon name="trash" class="h-4 w-4" />
          </button>
        </div>
      @endforeach
      <button type="button" wire:click="addScheduleItem('{{ $key }}')"
        class="w-fit rounded-full border border-plum-200 px-3 py-1.5 text-xs font-semibold text-plum-600 hover:border-brand-400 dark:border-plum-700 dark:text-plum-300">
        + Add item
      </button>
    </div>
    @break

  @case('story')
    <div class="flex flex-col gap-3">
      @foreach (($fieldValues[$key] ?? []) as $i => $row)
        <div wire:key="story-{{ $key }}-{{ $i }}" class="flex gap-2">
          <div class="flex flex-1 flex-col gap-2">
            <input type="text" wire:model="fieldValues.{{ $key }}.{{ $i }}.title" placeholder="{{ __('Chapter title') }}"
              class="w-full rounded-lg border border-plum-200 bg-transparent px-3 py-2 text-sm focus:border-brand-500 focus:outline-none dark:border-plum-700" />
            <textarea wire:model="fieldValues.{{ $key }}.{{ $i }}.text" rows="2" placeholder="{{ __('What happened in this chapter?') }}"
              class="w-full rounded-lg border border-plum-200 bg-transparent px-3 py-2 text-sm focus:border-brand-500 focus:outline-none dark:border-plum-700"></textarea>
          </div>
          <button type="button" wire:click="removeStoryItem('{{ $key }}', {{ $i }})" class="shrink-0 self-start pt-2 text-plum-400 hover:text-red-600">
            <x-app-icon name="trash" class="h-4 w-4" />
          </button>
        </div>
      @endforeach
      <button type="button" wire:click="addStoryItem('{{ $key }}')"
        class="w-fit rounded-full border border-plum-200 px-3 py-1.5 text-xs font-semibold text-plum-600 hover:border-brand-400 dark:border-plum-700 dark:text-plum-300">
        + Add chapter
      </button>
    </div>
    @break

  @case('boolean')
    <span class="relative inline-flex shrink-0 cursor-pointer items-center">
      <input id="input-{{ $key }}" name="{{ $key }}" type="checkbox" wire:model="fieldValues.{{ $key }}" class="peer sr-only" />
      <span class="h-7 w-12 rounded-full bg-plum-300 transition-colors peer-checked:bg-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400 dark:bg-plum-700"></span>
      <span class="pointer-events-none absolute left-1 top-1 h-5 w-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
    </span>
    @break

  @case('datetime')
    <input id="input-{{ $key }}" name="{{ $key }}" type="datetime-local" wire:model="fieldValues.{{ $key }}"
      class="w-full rounded-lg border border-plum-200 bg-transparent px-4 py-3 text-base focus:border-brand-500 focus:outline-none dark:border-plum-700" />
    @break

  @case('date')
    <input id="input-{{ $key }}" name="{{ $key }}" type="date" wire:model="fieldValues.{{ $key }}"
      class="w-full rounded-lg border border-plum-200 bg-transparent px-4 py-3 text-base focus:border-brand-500 focus:outline-none dark:border-plum-700" />
    @break

  @case('time')
    <input id="input-{{ $key }}" name="{{ $key }}" type="time" wire:model="fieldValues.{{ $key }}"
      class="w-full rounded-lg border border-plum-200 bg-transparent px-4 py-3 text-base focus:border-brand-500 focus:outline-none dark:border-plum-700" />
    @break

  @case('colors')
    {{-- Dress-code colour circles: tap to choose / tap again to remove, at most 4, plus any other colour.
         Alpine owns the list (wire:ignore); every change is written to the form state without a server
         round trip ($wire.$set(..., false)) and announced to the live preview. --}}
    @php
      $dressMax = \App\Support\Invitations\DressCode::MAX_CHOSEN;
      $dressPresets = collect(\App\Support\Invitations\DressCode::PRESETS)->map(fn ($name, $hex) => ['hex' => $hex, 'name' => __($name)])->values();
    @endphp
    <div wire:ignore wire:key="colors-{{ $key }}"
      x-data="dressColors({ key: '{{ $key }}', max: {{ $dressMax }}, selected: @js(\App\Support\Invitations\DressCode::chosen($fieldValues[$key] ?? [])), presets: @js($dressPresets) })">
      <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ $catalogField['label'] }}">
        <template x-for="c in presets" :key="c.hex">
          <button type="button" @click="toggle(c.hex)" :title="c.name" :aria-label="c.name" :aria-pressed="has(c.hex)"
            class="relative flex h-11 w-11 items-center justify-center rounded-full border border-black/15 shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 focus-visible:ring-offset-2"
            :class="has(c.hex) ? 'ring-2 ring-plum-900 ring-offset-2 dark:ring-white' : ''" :style="`background:${c.hex}`">
            <svg x-show="has(c.hex)" style="display:none" viewBox="0 0 20 20" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" :style="`color:${isLight(c.hex) ? '#2B1B17' : '#fff'}`"><path d="M4 10.5l4 4 8-9"/></svg>
          </button>
        </template>
        <template x-for="c in custom" :key="c.hex">
          <button type="button" @click="toggle(c.hex)" :title="c.name" :aria-label="c.name" aria-pressed="true"
            class="relative flex h-11 w-11 items-center justify-center rounded-full border border-black/15 shadow-sm ring-2 ring-plum-900 ring-offset-2 focus:outline-none focus-visible:ring-brand-400 dark:ring-white" :style="`background:${c.hex}`">
            <svg viewBox="0 0 20 20" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" :style="`color:${isLight(c.hex) ? '#2B1B17' : '#fff'}`"><path d="M4 10.5l4 4 8-9"/></svg>
          </button>
        </template>
        <label x-show="selected.length < max" class="flex min-h-11 cursor-pointer items-center gap-2 rounded-full border border-plum-200 px-3 text-sm font-medium text-plum-700 dark:border-plum-700 dark:text-plum-200">
          <input type="color" value="#c2547a" @change="add($event.target.value)" class="h-6 w-6 cursor-pointer border-0 bg-transparent p-0" aria-label="{{ __('Other colour') }}" />
          {{ __('Other colour') }}
        </label>
      </div>
      <p class="mt-2 text-xs text-plum-500" aria-live="polite"><span x-text="selected.length"></span> / {{ $dressMax }} {{ __('chosen') }} &middot; {{ __('Tap a colour again to remove it.') }}</p>
    </div>
    @break

  @case('color')
    <input id="input-{{ $key }}" type="color" wire:model="fieldValues.{{ $key }}" class="h-12 w-full cursor-pointer rounded-lg border border-plum-200 bg-transparent p-1 dark:border-plum-700" />
    @break

  @default
    <input id="input-{{ $key }}" name="{{ $key }}" type="text" wire:model="fieldValues.{{ $key }}" @if ($placeholder) placeholder="{{ $placeholder }}" @endif
      @if (! empty($catalogField['max'])) maxlength="{{ $catalogField['max'] }}" @endif
      class="w-full rounded-lg border border-plum-200 bg-transparent px-4 py-3 text-base focus:border-brand-500 focus:outline-none dark:border-plum-700" />
@endswitch
