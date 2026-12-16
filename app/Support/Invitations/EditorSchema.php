<?php

namespace App\Support\Invitations;

use App\Models\Invitation;
use App\Models\InvitationTemplate;

/**
 * The field schema of the step-by-step invitation editor, built per template from the field catalog
 * (InvitationTemplate::FIELD_CATALOG + the template's own FIELD_OVERRIDES) and the layout table below.
 * The editor (resources/js/modules/invitationEditor.js) renders ONLY from this: a template shows just the fields it
 * uses, and a step with no fields is skipped. Nothing here changes how a value is stored or validated (FieldRules).
 *
 * A field entry: key, label_km, label_en, type, step, order, required, design_max (the length that still fits the
 * design — a warning, not a block), hard_max (the stored limit), placeholder, help, premium (★ on this template),
 * locked (premium and not in this invitation's plan), more (under «More options»), show_if (another field's key that
 * must be on / filled), shape (photos), plus type extras (keys, max, inputmode).
 */
class EditorSchema
{
    /** The steps, in order. The last one (Share) has no fields. */
    public const STEPS = [
        1 => ['key' => 'people', 'icon' => 'ti-users', 'en' => 'People', 'sub' => 'Who the invitation is from and for.'],
        2 => ['key' => 'families', 'icon' => 'ti-home-heart', 'en' => 'Families', 'sub' => 'Parents and hosts shown on the card.'],
        3 => ['key' => 'when', 'icon' => 'ti-calendar-event', 'en' => 'When and where', 'sub' => 'Guests see this on the first page.'],
        4 => ['key' => 'photos', 'icon' => 'ti-photo', 'en' => 'Photos and look', 'sub' => 'Photos make the card feel personal.'],
        5 => ['key' => 'words', 'icon' => 'ti-music', 'en' => 'Words and music', 'sub' => 'The words guests read and the song they hear.'],
        6 => ['key' => 'extras', 'icon' => 'ti-gift', 'en' => 'Extras', 'sub' => 'RSVP, gifts and guest notes.'],
        7 => ['key' => 'share', 'icon' => 'ti-send', 'en' => 'Share', 'sub' => 'Check everything, then send it to your guests.'],
    ];

    public const SHARE_STEP = 7;

    /** Required fields by template type (only those the template actually uses count). */
    public const REQUIRED = [
        'wedding' => ['groom_name', 'bride_name', 'event_date', 'venue_name', 'cover_image'],
        'love' => ['sender_name', 'cover_image', 'message'],
        'birthday' => ['celebrant_name', 'event_date', 'venue_name'],
    ];

    /** Recommended on the Share checklist (never blocks). */
    public const RECOMMENDED = ['photo_gallery', 'map_url'];

    /**
     * The layout: key => [step, more (under «More options»), + optional type/shape/design_max/show_if/inputmode].
     * The order of this list is the order inside a step. `music` stands for the two fields music_file + music_url.
     */
    public const LAYOUT = [
        // 1 People
        'groom_name' => ['step' => 1, 'design_max' => 24],
        'bride_name' => ['step' => 1, 'design_max' => 24],
        'sender_name' => ['step' => 1, 'design_max' => 40],
        'celebrant_name' => ['step' => 1, 'design_max' => 24],
        'turning_age' => ['step' => 1, 'design_max' => 3, 'inputmode' => 'numeric'],
        'show_latin_names' => ['step' => 1, 'more' => true, 'type' => 'toggle'],
        'groom_name_latin' => ['step' => 1, 'more' => true, 'design_max' => 24, 'show_if' => 'show_latin_names'],
        'bride_name_latin' => ['step' => 1, 'more' => true, 'design_max' => 24, 'show_if' => 'show_latin_names'],
        'couple_initials' => ['step' => 1, 'more' => true, 'design_max' => 5],
        'headline' => ['step' => 1, 'more' => true, 'design_max' => 40],
        'opening_line' => ['step' => 1, 'more' => true, 'design_max' => 80],
        // 2 Families
        'groom_father' => ['step' => 2, 'design_max' => 40],
        'groom_mother' => ['step' => 2, 'design_max' => 40],
        'bride_father' => ['step' => 2, 'design_max' => 40],
        'bride_mother' => ['step' => 2, 'design_max' => 40],
        'host_names' => ['step' => 2, 'type' => 'lines'],
        'groom_phone' => ['step' => 2, 'more' => true, 'type' => 'tel'],
        'bride_phone' => ['step' => 2, 'more' => true, 'type' => 'tel'],
        'contact_phone' => ['step' => 2, 'more' => true, 'type' => 'tel'],
        // 3 When and where
        'event_date' => ['step' => 3],
        'together_since' => ['step' => 3],
        'venue_name' => ['step' => 3, 'design_max' => 40],
        'map_url' => ['step' => 3, 'type' => 'url'],
        'event_schedule' => ['step' => 3],
        'end_time' => ['step' => 3, 'more' => true],
        'khmer_date' => ['step' => 3, 'more' => true, 'design_max' => 60],
        'venue_address' => ['step' => 3, 'more' => true, 'design_max' => 80],
        'schedule_image' => ['step' => 3, 'more' => true, 'shape' => 'square'],
        'countdown_enabled' => ['step' => 3, 'more' => true],
        // 4 Photos and look
        'cover_image' => ['step' => 4, 'shape' => 'arch'],
        'groom_photo' => ['step' => 4, 'shape' => 'circle'],
        'bride_photo' => ['step' => 4, 'shape' => 'circle'],
        'photo_gallery' => ['step' => 4],
        'accent_color' => ['step' => 4],
        'title_image' => ['step' => 4, 'more' => true, 'shape' => 'square'],
        'background_image' => ['step' => 4, 'more' => true, 'shape' => 'square'],
        'gallery_feed' => ['step' => 4, 'more' => true],
        // 5 Words and music
        'message' => ['step' => 5, 'design_max' => 300],
        'love_reasons' => ['step' => 5, 'type' => 'lines'],
        'music' => ['step' => 5, 'type' => 'music', 'keys' => ['music_file', 'music_url']],
        'story_chapters' => ['step' => 5, 'more' => true], // a main field on love-card templates (see build())
        'song_title' => ['step' => 5, 'more' => true, 'design_max' => 60],
        'reception_message' => ['step' => 5, 'more' => true, 'design_max' => 300],
        'thanks_message' => ['step' => 5, 'more' => true, 'design_max' => 300],
        'apology_message' => ['step' => 5, 'more' => true, 'design_max' => 300],
        'closing_line' => ['step' => 5, 'more' => true, 'design_max' => 80],
        // 6 Extras
        'rsvp_enabled' => ['step' => 6],
        'rsvp_message' => ['step' => 6, 'design_max' => 80, 'show_if' => 'rsvp_enabled'],
        'rsvp_deadline' => ['step' => 6, 'show_if' => 'rsvp_enabled'],
        'dress_code_colors' => ['step' => 6],
        'dress_code' => ['step' => 6, 'design_max' => 40],
        'qr_code' => ['step' => 6, 'shape' => 'square'],
        'gift_account' => ['step' => 6, 'design_max' => 200],
        'gift_message' => ['step' => 6, 'design_max' => 200, 'show_if' => 'qr_code'],
        'what_to_bring' => ['step' => 6, 'more' => true, 'design_max' => 80],
        'cta_label' => ['step' => 6, 'more' => true, 'design_max' => 24],
        'cta_url' => ['step' => 6, 'more' => true, 'type' => 'url'],
    ];

    /**
     * Catalog keys the editor shows as part of another field instead of on their own:
     * the captions are typed under each gallery photo and written back to photo_captions.
     */
    public const MERGED = ['photo_captions' => 'photo_gallery'];

    /** The step-by-step names, the date helper line and all other UI strings live in EditorStrings. */
    public static function build(Invitation $invitation): array
    {
        $template = $invitation->template;
        $used = $template->editorFields();
        $type = self::templateType($template);
        $required = array_values(array_intersect(self::REQUIRED[$type], $used));
        $catalog = InvitationTemplate::FIELD_CATALOG;
        $overrides = $template->fieldOverrides();

        $fields = [];
        $order = 0;

        foreach (self::LAYOUT as $key => $layout) {
            $keys = $layout['keys'] ?? [$key];
            $present = $key === 'show_latin_names' ? $template->usesLatinNames() : (bool) array_intersect($keys, $used);
            if (! $present) {
                continue;
            }

            $entry = $catalog[$key] ?? ['label' => self::PSEUDO_LABELS[$key] ?? $key, 'type' => 'boolean'];
            $override = $overrides[$key] ?? [];
            $labelEn = $override['label'] ?? $entry['label'];
            $hint = $override['hint'] ?? ($entry['hint'] ?? null);
            $example = $override['example'] ?? ($entry['example'] ?? null);
            $catalogType = $entry['type'];

            $fieldType = $layout['type'] ?? match ($catalogType) {
                'boolean' => 'toggle',
                'audio' => 'music',
                default => $catalogType,
            };
            $hardMax = $override['max'] ?? match ($fieldType) {
                'text', 'tel', 'url' => 255,
                'textarea', 'lines' => 2000,
                default => null,
            };
            if ($fieldType === 'url') {
                $hardMax = 2048;
            }

            // the permission to edit: a ★ field the plan doesn't include is shown locked
            $premium = $key !== 'show_latin_names' && $key !== 'music' && $template->isPremiumField($key);
            $locked = $premium && ! $invitation->fieldUnlocked($key);

            $more = (bool) ($layout['more'] ?? false);
            // on love-card templates the story is the heart of the card, not an extra
            if ($key === 'story_chapters' && $type === 'love') {
                $more = false;
            }

            $fields[$key] = array_filter([
                'key' => $key,
                'keys' => count($keys) > 1 ? $keys : null,
                'label_km' => __($labelEn, [], 'km'),
                'label_en' => $labelEn,
                'type' => $fieldType,
                'step' => $layout['step'],
                'order' => ++$order,
                'required' => in_array($key, $required, true),
                'design_max' => $layout['design_max'] ?? null,
                'hard_max' => $hardMax,
                'placeholder' => $example,
                'help_en' => $hint ? __($hint, [], 'en') : null,
                'help_km' => $hint ? __($hint, [], 'km') : null,
                'premium' => $premium,
                'locked' => $locked,
                'more' => $more,
                'show_if' => $layout['show_if'] ?? null,
                'shape' => $layout['shape'] ?? null,
                'inputmode' => $layout['inputmode'] ?? null,
                'max' => $fieldType === 'gallery' ? $invitation->maxGalleryPhotos() : ($fieldType === 'schedule' ? 20 : ($fieldType === 'story' ? 8 : ($fieldType === 'colors' ? DressCode::MAX_CHOSEN : null))),
            ], fn ($v) => $v !== null && $v !== false) + ['required' => in_array($key, $required, true), 'premium' => $premium, 'locked' => $locked, 'more' => $more];
        }

        // steps that have at least one field; Share is always there
        $steps = [];
        foreach (self::STEPS as $id => $step) {
            $inStep = array_values(array_filter($fields, fn ($f) => $f['step'] === $id));
            if ($inStep === [] && $id !== self::SHARE_STEP) {
                continue;
            }
            $steps[] = [
                'id' => $id,
                'key' => $step['key'],
                'icon' => $step['icon'],
                'label_en' => __($step['en'], [], 'en'),
                'label_km' => __($step['en'], [], 'km'),
                'sub_en' => __($step['sub'], [], 'en'),
                'sub_km' => __($step['sub'], [], 'km'),
                'fields' => array_column($inStep, 'key'),
            ];
        }

        return ['type' => $type, 'steps' => $steps, 'fields' => $fields, 'required' => $required];
    }

    /** Labels of the editor-only switches that aren't in the catalog. */
    public const PSEUDO_LABELS = [
        'show_latin_names' => 'Also show names in Latin letters',
    ];

    /**
     * wedding / love / birthday: decides the required fields. A template that is none of them (a ceremony, a date
     * ask…) takes the closest: the couple's names → wedding, a celebrant → birthday, otherwise the love card.
     */
    public static function templateType(InvitationTemplate $template): string
    {
        $fields = $template->fields ?? [];

        return match (true) {
            (bool) array_intersect(['groom_name', 'bride_name'], $fields) => 'wedding',
            in_array('celebrant_name', $fields, true) => 'birthday',
            default => 'love',
        };
    }

    /** Every FIELD_CATALOG key the editor can place: in LAYOUT, inside a layout entry (`keys`), or merged into another. */
    public static function coveredCatalogKeys(): array
    {
        $covered = array_keys(self::MERGED);
        foreach (self::LAYOUT as $key => $layout) {
            $covered = array_merge($covered, $layout['keys'] ?? [$key]);
        }

        return array_values(array_unique($covered));
    }
}
