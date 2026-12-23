<?php

namespace App\Http\Controllers;

use App\Livewire\Pages\Dashboard\InvitationManagePage;
use App\Models\Invitation;
use App\Models\InvitationRecipient;
use App\Models\InvitationTemplate;
use App\Services\ImageOptimizer;
use App\Support\Invitations\AccentFamilies;
use App\Support\Invitations\DressCode;
use App\Support\Invitations\EditorSchema;
use App\Support\Invitations\EditorStrings;
use App\Support\Invitations\FieldRules;
use App\Support\Invitations\InvitationGuests;
use App\Support\Invitations\ShareCaption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * The step-by-step invitation editor (/dashboard/invitations/{id}/edit): the page itself plus the small JSON
 * endpoints it talks to — autosave, photo / song upload, publish, and the guest links of the Share step.
 * Values are stored exactly as the dashboard's tabs store them (`invitations.field_values`), checked by the same
 * FieldRules; only the layout is new.
 */
class InvitationEditorController extends Controller
{
    /** The invitation, only for its owner and only once paid (an unpaid one has nothing to edit yet). */
    private function owned(Invitation $invitation): Invitation
    {
        abort_unless($invitation->customer_id === Auth::guard('customer')->id(), 403);
        abort_unless($invitation->isPaid(), 403);

        return $invitation;
    }

    public function show(Invitation $invitation)
    {
        abort_unless($invitation->customer_id === Auth::guard('customer')->id(), 403);
        if (! $invitation->isPaid()) {
            return redirect()->route('dashboard.invitations.show', $invitation);
        }

        $invitation->load(['template', 'plan']);
        $schema = EditorSchema::build($invitation);
        $values = $this->valuesForEditor($invitation, $schema);
        $guests = $this->guestRows($invitation);

        $config = [
            'invitation' => $invitation->id,
            'templateName' => $invitation->template->name,
            'type' => $schema['type'],
            'steps' => $schema['steps'],
            'fields' => $schema['fields'],
            'required' => $schema['required'],
            'recommended' => array_values(array_intersect(EditorSchema::RECOMMENDED, array_keys($schema['fields']))),
            'values' => $values,
            'media' => $this->mediaUrls($values),
            'version' => $this->version($invitation->field_values ?? []),
            'accentDefault' => $this->accentDefault($invitation),
            'dressPresets' => collect(DressCode::PRESETS)->map(fn ($name, $hex) => ['hex' => $hex, 'name' => __($name)])->values(),
            'limits' => [
                'photoMb' => InvitationManagePage::MAX_UPLOAD_KB / 1024,
                'gifMb' => InvitationManagePage::MAX_GIF_KB / 1024,
                'audioMb' => InvitationManagePage::MAX_AUDIO_KB / 1024,
                'minWidth' => 800,
                'resizeEdge' => ImageOptimizer::MAX_EDGE,
                'galleryMax' => $invitation->maxGalleryPhotos(),
            ],
            'guests' => $guests,
            'maxGuests' => $invitation->max_recipients,
            'urls' => [
                'values' => route('dashboard.invitations.editor.values', $invitation),
                'upload' => route('dashboard.invitations.editor.upload', $invitation),
                'audio' => route('dashboard.invitations.editor.audio', $invitation),
                'publish' => route('dashboard.invitations.editor.publish', $invitation),
                'guests' => route('dashboard.invitations.editor.guests', $invitation),
                'preview' => route('dashboard.invitations.preview', $invitation),
                'dashboard' => route('dashboard.invitations.show', $invitation),
                'upgrade' => route('dashboard.invitations.show', ['invitation' => $invitation, 'tab' => 'addons']),
                'telegram' => config('roumdoul.social.telegram') ?? '',
            ],
            'i18n' => EditorStrings::all(),
            'locale' => app()->getLocale(),
        ];

        return view('dashboard.invitation-editor', ['invitation' => $invitation, 'config' => $config]);
    }

    /**
     * Saves the fields that changed. Only fields this template uses (and the plan includes) are accepted; each is
     * checked with FieldRules on its own, so one bad field never loses the others — the response lists what was
     * saved and what failed. `version` is the editor's last-known state: if the invitation changed elsewhere
     * meanwhile (another tab, the old editor) nothing is overwritten and the client is told (409).
     */
    public function values(Request $request, Invitation $invitation): JsonResponse
    {
        $this->owned($invitation);
        $invitation->load('template');

        $submitted = $request->input('values');
        abort_unless(is_array($submitted), 422);

        $editable = $this->editableKeys($invitation);
        // captions travel as a list in gallery order and are stored one per line
        if (isset($submitted['photo_captions']) && is_array($submitted['photo_captions'])) {
            $submitted['photo_captions'] = collect($submitted['photo_captions'])
                ->map(fn ($c) => trim(preg_replace('/\s*[\r\n]+\s*/', ' ', (string) $c)))
                ->implode("\n");
        }
        $accepted = Arr::only($submitted, $editable);
        $rejected = array_values(array_diff(array_keys($submitted), array_keys($accepted)));

        foreach ($accepted as $key => $value) {
            // one-line text is stored trimmed, as the dashboard's Save does
            if ((InvitationTemplate::FIELD_CATALOG[$key]['type'] ?? null) === 'text' && is_string($value)) {
                $accepted[$key] = trim($value);
            }
        }

        $errors = [];
        $valid = [];
        $current = $invitation->field_values ?? [];

        foreach ($accepted as $key => $value) {
            if ($key === InvitationTemplate::LATIN_NAMES_SWITCH) {
                $own = [$key => ['nullable', 'boolean']];
            } else {
                // this key's rules, and its nested ones (e.g. event_schedule.*.time)
                $own = collect(FieldRules::build($invitation, [$key], array_merge($current, $accepted)))
                    ->filter(fn ($r, $k) => $k === $key || str_starts_with($k, $key.'.'))->all();
            }
            $validator = Validator::make([$key => $value], $own);
            if ($validator->fails()) {
                $errors[$key] = $validator->errors()->first();
            } else {
                $valid[$key] = $value;
            }
        }

        $result = DB::transaction(function () use ($invitation, $request, $valid) {
            $locked = Invitation::whereKey($invitation->id)->lockForUpdate()->first();
            $stored = $locked->field_values ?? [];

            if (! hash_equals($this->version($stored), (string) $request->input('version'))) {
                return ['conflict' => true, 'version' => $this->version($stored), 'values' => $stored];
            }

            if ($valid !== []) {
                $locked->update(['field_values' => array_merge($stored, $valid)]);
                $stored = $locked->field_values;
            }

            return ['version' => $this->version($stored)];
        });

        if (! empty($result['conflict'])) {
            return response()->json(['conflict' => true, 'version' => $result['version']], 409);
        }

        return response()->json([
            'version' => $result['version'],
            'saved' => array_keys($valid),
            'errors' => $errors,
            'rejected' => $rejected,
        ]);
    }

    /** One photo (any image slot or one gallery photo): stored shrunk on the invitation's own folder, path returned. */
    public function upload(Request $request, Invitation $invitation): JsonResponse
    {
        $this->owned($invitation);
        $invitation->load('template');

        $key = (string) $request->input('key');
        $types = fn (string $k) => InvitationTemplate::FIELD_CATALOG[$k]['type'] ?? null;
        abort_unless(in_array($key, $this->editableKeys($invitation), true) && in_array($types($key), ['image', 'gallery'], true), 422);

        $request->validate([
            'file' => ['required', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:'.InvitationManagePage::MAX_UPLOAD_KB, 'dimensions:max_width=8000,max_height=8000'],
        ], [
            'file.max' => __('Each photo can be at most :mb MB.', ['mb' => InvitationManagePage::MAX_UPLOAD_KB / 1024]),
            'file.dimensions' => __('This photo is too large (max 8000 × 8000 pixels).'),
        ]);

        $file = $request->file('file');
        $size = @getimagesize($file->getRealPath()) ?: [0, 0];
        $path = app(ImageOptimizer::class)->store($file, 'invitations/'.$invitation->id);

        return response()->json(['path' => $path, 'url' => Storage::disk('s3')->url($path), 'width' => $size[0]]);
    }

    /** A song file: size and real content type checked, stored under a random name, never re-encoded. */
    public function audio(Request $request, Invitation $invitation): JsonResponse
    {
        $this->owned($invitation);
        $invitation->load('template');
        abort_unless(in_array('music_file', $this->editableKeys($invitation), true), 422);

        $request->validate([
            'file' => ['required', 'file', 'max:'.InvitationManagePage::MAX_AUDIO_KB, 'mimetypes:'.implode(',', array_keys(InvitationManagePage::AUDIO_TYPES))],
        ], [
            'file.max' => __('The music file is too big — at most :mb MB (≈ a 10-minute song).', ['mb' => InvitationManagePage::MAX_AUDIO_KB / 1024]),
            'file.mimetypes' => __('Please use an MP3 or M4A music file only.'),
        ]);

        $file = $request->file('file');
        $extension = InvitationManagePage::AUDIO_TYPES[$file->getMimeType()] ?? 'mp3';
        $path = $file->storeAs('invitations/'.$invitation->id, Str::random(40).'.'.$extension, 's3');

        return response()->json(['path' => $path, 'url' => Storage::disk('s3')->url($path), 'name' => $file->getClientOriginalName()]);
    }

    /** The last gate: every required field filled and every stored value valid. */
    public function publish(Invitation $invitation): JsonResponse
    {
        $this->owned($invitation);
        $invitation->load('template');

        $schema = EditorSchema::build($invitation);
        $values = $invitation->field_values ?? [];
        $missing = array_values(array_filter($schema['required'], function (string $key) use ($values, $schema) {
            return ! empty($schema['fields'][$key]['locked']) ? false : $this->isEmpty($values[$key] ?? null);
        }));

        $errors = [];
        $rules = FieldRules::build($invitation, $invitation->template->editorFields(), $values);
        $validator = Validator::make($values, $rules);
        if ($validator->fails()) {
            foreach ($validator->errors()->messages() as $attribute => $messages) {
                $errors[explode('.', $attribute)[0]] = $messages[0];
            }
        }

        if ($missing || $errors) {
            return response()->json(['ok' => false, 'missing' => $missing, 'errors' => $errors], 422);
        }

        return response()->json(['ok' => true]);
    }

    public function guests(Invitation $invitation): JsonResponse
    {
        $this->owned($invitation);

        return response()->json(['guests' => $this->guestRows($invitation)]);
    }

    public function addGuest(Request $request, Invitation $invitation): JsonResponse
    {
        $this->owned($invitation);
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        $created = InvitationGuests::add($invitation, trim($data['name']));
        if (! $created) {
            return response()->json(['message' => __('You have reached the guest limit for this plan.')], 422);
        }

        return response()->json(['guests' => $this->guestRows($invitation)], 201);
    }

    public function removeGuest(Invitation $invitation, int $recipient): JsonResponse
    {
        $this->owned($invitation);
        $invitation->recipients()->whereKey($recipient)->delete();

        return response()->json(['guests' => $this->guestRows($invitation)]);
    }

    // ------------------------------------------------------------------------------------------------

    /** The fields this invitation may change: the template's editor fields the plan includes, plus the editor-only keys. */
    private function editableKeys(Invitation $invitation): array
    {
        $keys = collect($invitation->template->editorFields())
            ->filter(fn (string $key) => $invitation->fieldUnlocked($key))
            ->values();

        if ($invitation->template->usesLatinNames()) {
            $keys->push(InvitationTemplate::LATIN_NAMES_SWITCH);
        }
        // the captions belong to the gallery
        if ($keys->contains('photo_gallery')) {
            $keys->push('photo_captions');
        }

        return $keys->unique()->values()->all();
    }

    /**
     * A short fingerprint of the stored values: changes whenever anything (this editor, another tab) saves.
     * Key order is ignored: MySQL's JSON column re-sorts object keys, so the same values come back in another
     * order than they were written and must not count as a change.
     */
    private function version(array $values): string
    {
        return md5(json_encode($this->sortKeys($values), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR));
    }

    /** Sorts object keys at every depth; lists (gallery, schedule rows…) keep their order. */
    private function sortKeys(array $values): array
    {
        if (! array_is_list($values)) {
            ksort($values, SORT_STRING);
        }

        return array_map(fn ($v) => is_array($v) ? $this->sortKeys($v) : $v, $values);
    }

    private function isEmpty(mixed $value): bool
    {
        return is_array($value) ? $value === [] : trim((string) $value) === '';
    }

    /** The stored values the editor starts with: the same defaults the dashboard form applies, captions as a list. */
    private function valuesForEditor(Invitation $invitation, array $schema): array
    {
        $values = $invitation->field_values ?? [];
        $fields = $invitation->template->fields ?? [];

        if (in_array('gallery_feed', $fields, true)) {
            $values += ['gallery_feed' => true]; // the feed is the default gallery layout
        }
        if ($invitation->template->usesLatinNames()) {
            $values += [InvitationTemplate::LATIN_NAMES_SWITCH => true]; // the «Latin names» switch starts ON
        }

        // captions: one per line, in gallery order → a list aligned with the photos
        $gallery = array_values((array) ($values['photo_gallery'] ?? []));
        $lines = preg_split('/\r\n|\r|\n/', (string) ($values['photo_captions'] ?? '')) ?: [];
        $values['photo_captions'] = array_map(fn ($i) => trim($lines[$i] ?? ''), array_keys($gallery));

        return $values;
    }

    /** path => public URL for every stored photo / song, so the editor can show them. */
    private function mediaUrls(array $values): array
    {
        $disk = Storage::disk('s3');
        $media = [];
        foreach (['cover_image', 'groom_photo', 'bride_photo', 'title_image', 'background_image', 'schedule_image', 'qr_code', 'music_file'] as $key) {
            if (! empty($values[$key]) && is_string($values[$key])) {
                $media[$values[$key]] = $disk->url($values[$key]);
            }
        }
        foreach ((array) ($values['photo_gallery'] ?? []) as $path) {
            if (is_string($path) && $path !== '') {
                $media[$path] = $disk->url($path);
            }
        }

        return $media;
    }

    /** The template's own default accent colour (so the picker shows what the invitation uses now). */
    private function accentDefault(Invitation $invitation): ?string
    {
        $key = basename(str_replace('.', '/', (string) $invitation->template->view));

        return AccentFamilies::ALL[$key]['default'] ?? null;
    }

    /** One query: the guest links with their share text. */
    private function guestRows(Invitation $invitation): array
    {
        $fields = $invitation->field_values ?? [];

        return $invitation->recipients()
            ->orderBy('id')
            ->get(['id', 'recipient_name', 'token', 'revoked_at', 'viewed_at'])
            ->map(function (InvitationRecipient $r) use ($fields) {
                $url = route('invitation.show', $r);

                return [
                    'id' => $r->id,
                    'name' => $r->recipient_name,
                    'url' => $url,
                    'paused' => (bool) $r->revoked_at,
                    'opened' => (bool) $r->viewed_at,
                    'caption' => ShareCaption::make($fields, $r->recipient_name, $url),
                ];
            })->all();
    }
}
