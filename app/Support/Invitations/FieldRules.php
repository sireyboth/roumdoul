<?php

namespace App\Support\Invitations;

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use Carbon\Carbon;

/**
 * The validation rules for an invitation's field values — ONE definition for every editor (the dashboard's
 * Livewire tabs and the step-by-step editor), keyed by field key: ['groom_name' => [...], 'event_schedule.*.time' => [...]].
 *
 * Built from the template's fields and each field's catalog type, so every field a customer can fill in is checked
 * server-side, not just whatever the form happens to render. URL fields are limited to http/https (they become real
 * links on the public page: a javascript:/data: link would be stored XSS against the guest); stored photo/audio values
 * must be paths this invitation's own upload flow produced; colours must be exactly #rrggbb.
 */
class FieldRules
{
    /** Fields that hold a link (http/https only). */
    public const URL_FIELDS = ['music_url', 'cta_url', 'map_url'];

    /**
     * @param  list<string>  $keys  the fields to build rules for (usually the template's `fields`)
     * @param  array  $values  the values being checked (the end-time / reply-by rules compare against `event_date`)
     * @return array<string, array>
     */
    public static function build(Invitation $invitation, array $keys, array $values): array
    {
        $catalog = InvitationTemplate::FIELD_CATALOG;
        $overrides = $invitation->template->fieldOverrides();
        $rules = [];

        foreach ($keys as $key) {
            $type = $catalog[$key]['type'] ?? null;

            $rules[$key] = match (true) {
                in_array($key, self::URL_FIELDS, true) => ['nullable', 'url', 'starts_with:https://,http://', 'max:2048'],
                $type === 'textarea' => ['nullable', 'string', 'max:2000'],
                $type === 'text' => ['nullable', 'string', 'max:'.($overrides[$key]['max'] ?? 255)],
                $type === 'boolean' => ['nullable', 'boolean'],
                $type === 'datetime' => ['nullable', 'date'],
                $type === 'date' => ['nullable', 'date_format:Y-m-d'],
                $type === 'time' => ['nullable', 'date_format:H:i'],
                // exactly #rrggbb — anything else would be ignored by the templates anyway (Accent::resolve)
                $type === 'color' => ['nullable', 'regex:'.Accent::PATTERN],
                $type === 'colors' => ['nullable', 'array', 'max:'.DressCode::MAX_CHOSEN],
                $type === 'schedule' => ['nullable', 'array', 'max:20'],
                $type === 'story' => ['nullable', 'array', 'max:8'],
                // photos saved before an admin lowered the plan's limit may stay; just no new ones
                $type === 'gallery' => ['nullable', 'array', 'max:'.max(
                    $invitation->maxGalleryPhotos(),
                    count((array) ($invitation->field_values[$key] ?? [])),
                )],
                $type === 'image', $type === 'audio' => ['nullable', 'string', self::ownStoragePath($invitation)],
                default => null,
            };

            if ($type === 'colors') {
                $rules["{$key}.*"] = ['string', 'regex:'.Accent::PATTERN];
            }
            if ($type === 'gallery') {
                $rules["{$key}.*"] = ['string', self::ownStoragePath($invitation)];
            }
            if ($type === 'schedule') {
                $rules["{$key}.*.time"] = ['nullable', 'string', 'max:50'];
                $rules["{$key}.*.label"] = ['nullable', 'string', 'max:200'];
            }
            if ($type === 'story') {
                $rules["{$key}.*.title"] = ['nullable', 'string', 'max:120'];
                $rules["{$key}.*.text"] = ['nullable', 'string', 'max:600'];
            }
        }

        if ($invitation->template->usesLatinNames()) {
            $rules[InvitationTemplate::LATIN_NAMES_SWITCH] = ['nullable', 'boolean'];
        }

        foreach (self::eventDateRules($values) as $key => $rule) {
            if (isset($rules[$key])) {
                $rules[$key][] = $rule;
            }
        }

        return array_filter($rules);
    }

    /**
     * Fields that must fit around the event's own date and start time (`event_date`): the end time comes after the
     * start, and the reply-by date is on or before the event day. Only checked when both values are filled in.
     *
     * @return array<string, \Closure>
     */
    public static function eventDateRules(array $values): array
    {
        $start = null;
        try {
            $start = filled($values['event_date'] ?? null) ? Carbon::parse($values['event_date']) : null;
        } catch (\Throwable) {
            // an unparseable event date already fails its own rule
        }

        return [
            'end_time' => function (string $attribute, mixed $value, \Closure $fail) use ($start) {
                if ($start && is_string($value) && preg_match('/^\d{2}:\d{2}$/', $value) && $value <= $start->format('H:i')) {
                    $fail(__('The end time must be after the start time (:time).', ['time' => $start->format('g:i A')]));
                }
            },
            'rsvp_deadline' => function (string $attribute, mixed $value, \Closure $fail) use ($start) {
                if ($start && is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && $value > $start->toDateString()) {
                    $fail(__('The reply-by date must be on or before the event date.'));
                }
            },
            // the start of a relationship is today at the latest (Cambodian calendar day)
            'together_since' => function (string $attribute, mixed $value, \Closure $fail) {
                if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && $value > EventDate::now()->toDateString()) {
                    $fail(__("The day you started dating can't be in the future."));
                }
            },
        ];
    }

    /**
     * Stored photo values must be paths this invitation's own upload flow produced (invitations/{id}/{file}) —
     * never an external URL (a tracking pixel for every guest) or another customer's storage key.
     */
    public static function ownStoragePath(Invitation $invitation): \Closure
    {
        $prefix = 'invitations/'.$invitation->id.'/';

        return function (string $attribute, mixed $value, \Closure $fail) use ($prefix) {
            if (! is_string($value) || ! str_starts_with($value, $prefix)
                || ! preg_match('#^[A-Za-z0-9._-]+$#', substr($value, strlen($prefix)))) {
                $fail('That photo is not valid. Please upload it again.');
            }
        };
    }
}
