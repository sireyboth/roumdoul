<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class InvitationTemplate extends Model
{
    use HasFactory;

    /**
     * The standard field catalog: every key a template can declare in its `fields` schema,
     * with the input type the dashboard form should render for it. Adding a genuinely new
     * field means adding one entry here, not touching the dashboard or any template file.
     * Field types the dashboard form renderer understands: text, textarea, colors (up to 4 hex circles), image, gallery
     * (multiple images), schedule (repeatable time+label rows), story (repeatable title+text
     * rows), boolean, datetime, date, time, color.
     */
    public const FIELD_CATALOG = [
        // `hint` is the customer-facing explanation shown under each input in the dashboard
        // and in its "Guide" section — write it for the customer, not for admins. `example`
        // (optional) is a sample value, used as the input placeholder and in the help panel.
        // `label` and `hint` are English source strings: the dashboard shows them through
        // localizedCatalog(), so each needs an entry in lang/km.json and lang/en.json. The
        // admin panel uses `label` untranslated. `example` is sample invitation content and
        // stays as written (invitations are Khmer).

        // Identity / basics — always available on every plan once a template selects them,
        // see FREE_FIELDS below.
        'sender_name' => ['label' => 'Your name (sender)', 'type' => 'text', 'hint' => 'Your name — guests will see who is inviting them.', 'example' => 'សុខា'],
        'groom_name' => ['label' => "Groom's name", 'type' => 'text', 'hint' => "The groom's name, as you want it to appear on the invitation.", 'example' => 'សុខ សុខា'],
        'bride_name' => ['label' => "Bride's name", 'type' => 'text', 'hint' => "The bride's name, as you want it to appear on the invitation.", 'example' => 'ចាន់ ស្រីនាង'],
        // Latin spelling of the names. The customer can hide both from the invitation with the
        // «Latin names» switch next to Save (LATIN_NAMES_SWITCH below).
        'groom_name_latin' => ['label' => "Groom's name (Latin letters)", 'type' => 'text', 'hint' => "The groom's name in Latin letters. Don't want it on the invitation? Turn off «Latin names» next to Save.", 'example' => 'Sok Sokha'],
        'bride_name_latin' => ['label' => "Bride's name (Latin letters)", 'type' => 'text', 'hint' => "The bride's name in Latin letters. Don't want it on the invitation? Turn off «Latin names» next to Save.", 'example' => 'Chan Sreyneang'],
        'couple_initials' => ['label' => "Couple's initials", 'type' => 'text', 'hint' => "The couple's initials, shown large inside the gold frame on the cover, e.g. «ប&ម». Leave empty to use the first letters of the groom's and bride's names.", 'example' => 'ប&ម'],
        'celebrant_name' => ['label' => "Birthday person's name", 'type' => 'text', 'hint' => 'The name of the person whose birthday it is.', 'example' => 'ស្រីពៅ'],
        'turning_age' => ['label' => 'Turning (age)', 'type' => 'text', 'hint' => 'The age they are turning, e.g. 25.', 'example' => '25'],
        'headline' => ['label' => 'Headline', 'type' => 'text', 'hint' => 'The big title at the top of the invitation, e.g. «សូមគោរពអញ្ជើញ».', 'example' => 'សូមគោរពអញ្ជើញ'],
        'message' => ['label' => 'Message', 'type' => 'textarea', 'hint' => 'The message you want to send your guests — a few short sentences work best.'],
        'thanks_message' => ['label' => 'Thank-you message', 'type' => 'textarea', 'hint' => 'A thank-you note to your honored guests — shown at the bottom of the invitation. Leave empty to hide it.'],
        'apology_message' => ['label' => 'Apology letter', 'type' => 'textarea', 'hint' => 'A note apologizing for not inviting guests in person — shown at the bottom of the invitation. Leave empty to hide it.'],
        'reception_message' => ['label' => 'Reception invitation text', 'type' => 'textarea', 'hint' => "The text on the reception invitation card, under the guest's name, e.g. «និងញាតិមិត្ត អញ្ជើញចូលរួមជាអធិបតី… ដោយមេត្រីភាព ។» Leave empty to use the default text."],
        'opening_line' => ['label' => 'Opening line', 'type' => 'text', 'hint' => 'The very first line, under the title — leave empty to use «នមោ តស្ស ភគវតោ អរហតោ សម្មាសម្ពុទ្ធស្ស».', 'example' => 'នមោ តស្ស ភគវតោ អរហតោ សម្មាសម្ពុទ្ធស្ស'],
        'gift_message' => ['label' => 'Text above the QR code', 'type' => 'textarea', 'hint' => "The words above the QR code for donations or wedding gifts — leave empty to use the invitation's default text."],
        'rsvp_message' => ['label' => 'RSVP question', 'type' => 'text', 'hint' => "The question above the RSVP buttons — leave empty to use the invitation's default text.", 'example' => 'តើលោកអ្នកនឹងអញ្ជើញចូលរួមកុសលជាមួយយើងខ្ញុំដែរឬទេ?'],
        'background_image' => ['label' => 'Background image (optional)', 'type' => 'image', 'hint' => "A full-screen background image — portrait photos work best. Leave empty to use the invitation's default image."],
        'title_image' => ['label' => 'Title image (optional)', 'type' => 'image', 'hint' => "A large title image at the very top (e.g. decorative lettering as a transparent PNG). Leave empty to use the headline you typed or the invitation's default title image."],
        'cover_image' => ['label' => 'Cover image', 'type' => 'image', 'hint' => 'The big picture guests see first when they open the invitation — choose your clearest, most beautiful photo.'],
        'event_date' => ['label' => 'Event date', 'type' => 'datetime', 'hint' => 'The date and time of the event — used to show the date and the countdown.'],
        'venue_name' => ['label' => 'Venue name', 'type' => 'text', 'hint' => "The name of the venue, e.g. «គេហដ្ឋានខាងស្រី» (the bride's family home) or a hotel name.", 'example' => 'គេហដ្ឋានខាងស្រី'],
        'music_url' => ['label' => 'Background music (YouTube/TikTok link)', 'type' => 'text', 'hint' => 'Paste a song link from YouTube or TikTok — guests can listen to the music when they open the invitation.', 'example' => 'https://youtu.be/…'],
        'music_file' => ['label' => 'Background music (upload MP3)', 'type' => 'audio', 'section' => 'details', 'hint' => "Or upload an MP3 / M4A music file straight from your phone (max 10 MB ≈ a 10-minute song). If there's both a link and a file, the invitation plays the file."],
        'accent_color' => ['label' => 'Accent color', 'type' => 'color', 'hint' => "The invitation's main color (buttons, borders and decorative text)."],
        'groom_photo' => ['label' => "Groom's photo", 'type' => 'image', 'hint' => 'A photo of the groom — a portrait photo that clearly shows the face works best.'],
        'bride_photo' => ['label' => "Bride's photo", 'type' => 'image', 'hint' => 'A photo of the bride — a portrait photo that clearly shows the face works best.'],
        'groom_father' => ['label' => "Groom's father", 'type' => 'text', 'hint' => "The groom's father's name — type the name only («លោក» is added for you).", 'example' => 'ហេង ឌី'],
        'groom_mother' => ['label' => "Groom's mother", 'type' => 'text', 'hint' => "The groom's mother's name — type the name only («លោកស្រី» is added for you).", 'example' => 'សុខ ជា'],
        'bride_father' => ['label' => "Bride's father", 'type' => 'text', 'hint' => "The bride's father's name — type the name only («លោក» is added for you).", 'example' => 'ឈិន សារ៉ាត'],
        'bride_mother' => ['label' => "Bride's mother", 'type' => 'text', 'hint' => "The bride's mother's name — type the name only («លោកស្រី» is added for you).", 'example' => 'ពិស្ណុ សារ៉ាត'],
        'groom_phone' => ['label' => "Groom's phone number", 'type' => 'text', 'hint' => "A phone number on the groom's side that guests can call.", 'example' => '012 345 678'],
        'bride_phone' => ['label' => "Bride's phone number", 'type' => 'text', 'hint' => "A phone number on the bride's side that guests can call.", 'example' => '098 765 432'],
        'contact_phone' => ['label' => 'Contact phone number', 'type' => 'text', 'hint' => 'A phone number guests can call for more information.', 'example' => '012 345 678'],
        // Optional practical details for guests (parties, weddings, ...); each hides its line when empty.
        'end_time' => ['label' => 'End time', 'type' => 'time', 'hint' => 'When the event ends (optional) — shown after the start time from «Event date», e.g. «6:30 PM – 10:00 PM». Must be later than the start time.'],
        'rsvp_deadline' => ['label' => 'Reply by (date)', 'type' => 'date', 'hint' => 'The last day guests should let you know if they are coming — must be on or before the event date. Leave empty to hide it.'],
        // up to 4 hex colours (DressCode::chosen()); shown as circles. `dress_code` below stays as the optional note.
        'dress_code_colors' => ['label' => 'Dress code colours', 'type' => 'colors', 'hint' => 'Tap up to 4 colours you would like your guests to wear — they appear as circles on the invitation.'],
        'dress_code' => ['label' => 'Dress code note', 'type' => 'text', 'hint' => 'What guests should wear, e.g. red & green, a Christmas sweater, or formal. Leave empty to hide it.', 'example' => 'Red & Green'],
        'what_to_bring' => ['label' => 'What to bring', 'type' => 'text', 'hint' => 'Anything guests should bring, e.g. a small gift for the gift exchange. Leave empty to hide it.', 'example' => 'A small gift for the gift exchange'],
        'host_names' => ['label' => 'Hosts / organizers', 'type' => 'textarea', 'hint' => 'Names of the ceremony hosts or organizing committee — one name per line, e.g. «លោក សុខ ហេង និងលោកស្រី ចាន់ ធីតា».', 'example' => 'លោក សុខ ហេង និងលោកស្រី ចាន់ ធីតា'],
        // Anniversary / love-letter pages (Rose Bloom, ...)
        'together_since' => ['label' => 'The day you started dating', 'type' => 'date', 'hint' => 'The day your relationship began — the invitation counts how long you have been together, live.'],
        'love_reasons' => ['label' => 'Reasons I love you', 'type' => 'textarea', 'hint' => 'Little reasons you love them — one per line. Each line becomes a card they tap through. Leave empty to use a few gentle default reasons.', 'example' => 'The way you laugh at your own jokes.'],
        'photo_captions' => ['label' => 'Photo captions', 'type' => 'textarea', 'section' => 'media', 'hint' => 'One short caption per line, in the same order as your photo gallery. The first 4 go on the scratch-off stamps; the next 5 go on the photo strip — write those as «Title | small line», e.g. «Our first trip | Kep, 2023».', 'example' => 'Our first trip | Kep, 2023'],
        'song_title' => ['label' => 'Song title', 'type' => 'text', 'hint' => 'The name of your song, shown on the “Now playing” music card. Add the song itself in the music fields.', 'example' => 'Our song'],
        'closing_line' => ['label' => 'Closing line', 'type' => 'text', 'hint' => 'The last big line they see at the very end, e.g. «I love you, always.»', 'example' => 'I love you, always.'],

        // Premium extras — the pricing upsell lever, see FREE_FIELDS below. A plan only
        // shows these to the recipient if the plan's `features` list includes the key.
        'venue_address' => ['label' => 'Venue address (for map link)', 'type' => 'text', 'hint' => "The venue's full address — guests tap the directions button to open Google Maps.", 'example' => 'ផ្ទះលេខ 12, ផ្លូវ 271, ភ្នំពេញ'],
        'map_url' => ['label' => 'Google Maps link', 'type' => 'text', 'hint' => 'Paste the location link from Google Maps (tap Share → Copy link) — the «មើលផែនទី» (View map) button will open the exact location.', 'example' => 'https://maps.app.goo.gl/…'],
        'khmer_date' => ['label' => 'Khmer date (lunar)', 'type' => 'text', 'hint' => 'The date in the lunar calendar, e.g. «ថ្ងៃអាទិត្យ ៥កើត ខែមាឃ».', 'example' => 'ថ្ងៃអាទិត្យ ៥កើត ខែមាឃ'],
        'rsvp_enabled' => ['label' => 'Enable RSVP buttons', 'type' => 'boolean', 'hint' => 'Tick to let guests tap «ចូលរួម» (attending) or «មិនចូលរួម» (not attending) — you can see their answers in the "Responses" tab.'],
        'countdown_enabled' => ['label' => 'Show countdown', 'type' => 'boolean', 'hint' => 'Tick to show a countdown to the day of the event (Event date must be filled in too).'],
        // free on every plan (see FREE_FIELDS) — the plan sets how many photos instead
        'photo_gallery' => ['label' => 'Photo gallery', 'type' => 'gallery', 'hint' => 'Lots of photos (e.g. pre-wedding photos), shown as a gallery on the invitation.'],
        'gallery_feed' => ['label' => 'Scrolling photo feed', 'type' => 'boolean', 'hint' => 'Tick to show photos as big vertical panels you scroll down (like TikTok). Unticked = small photos in a frame.'],
        'event_schedule' => ['label' => 'Event schedule', 'type' => 'schedule', 'hint' => 'The event program — each time and activity, e.g. «7:00 AM — ហែជំនូន».'],
        // `section` puts a field under a different dashboard tab than its type would (an image
        // normally goes under "media"); see InvitationManagePage::fieldSection().
        'schedule_image' => ['label' => 'Schedule as an image (optional)', 'type' => 'image', 'section' => 'program', 'hint' => 'Already have a designed schedule as an image (e.g. a decorated card)? Put it here — the invitation will show this image instead of the schedule typed above. Leave empty to use the typed schedule.'],
        'story_chapters' => ['label' => 'Our story (chapters)', 'type' => 'story', 'hint' => 'The story of you two, split into chapters — a title and a short text for each.'],
        'qr_code' => ['label' => 'QR code image', 'type' => 'image', 'hint' => 'A QR code image, e.g. a bank QR, so guests can send a wedding gift from afar.'],
        'gift_account' => ['label' => 'Gift account details', 'type' => 'textarea', 'hint' => 'Bank account name and number, shown under the QR code, e.g. «ABA · SOKHA & SREYNEANG · 000 123 456».', 'example' => 'ABA · SOKHA · 000 123 456'],
        'cta_label' => ['label' => 'Button label', 'type' => 'text', 'hint' => 'The text on your own button, e.g. «ចូលរួម Telegram Group» — fill in together with Button link.', 'example' => 'ចូលរួម Telegram Group'],
        'cta_url' => ['label' => 'Button link', 'type' => 'text', 'hint' => 'The link the button opens — must start with https://', 'example' => 'https://t.me/…'],
    ];

    /**
     * Per-template changes to FIELD_CATALOG entries, keyed by the template's `view`: a different
     * `label` / `hint` / `example` (English source strings, translated like the catalog's — `example`
     * too, when lang/*.json has it), a `max` length for a text field, `group` to show the field in
     * another InvitationManagePage::FORM_GROUPS card (first in that card), and `hidden` to keep a field the
     * design no longer uses out of the editor even while the template's admin field list still has it
     * (values already saved stay stored). Only the dashboard editor
     * reads these; the admin panel and other templates keep the shared catalog.
     */
    public const FIELD_OVERRIDES = [
        'invitations.templates.anniversary-category.river-love' => [
            'sender_name' => self::LOVE_SENDER,
            // River Love only counts up from together_since: no countdown, so no event date or countdown switch
            'event_date' => ['hidden' => true],
            'countdown_enabled' => ['hidden' => true],
            'together_since' => [
                'hint' => 'The day your relationship began. The invitation counts the days, hours, minutes and seconds you have been together, live.',
            ],
            'headline' => [
                'hint' => 'The big line in the middle of the cover. Put « | » where the second line should start.',
                'example' => 'Every river finds its way back to you',
            ],
        ],
        'invitations.templates.anniversary-category.rose-bloom' => [
            'sender_name' => self::LOVE_SENDER,
        ],
    ];

    /** The sender's name on the love-letter templates: «Chetra ♡ Anna», «Forever yours, Chetra». */
    protected const LOVE_SENDER = [
        'label' => 'Your name',
        'hint' => 'Shows as the sender, e.g. Chetra ❤️ Anna',
        'example' => 'Chetra',
        'max' => 40,
        'group' => 'words',
    ];

    /**
     * The catalog's suggested free fields. Which fields are ★ (a plan must include them) is now the admin's
     * choice per template (`premium_fields`, see premiumFields()); this list only sets the starting
     * suggestion: when the admin ticks a field that is NOT in here, it starts out ★. Gating itself reads
     * the template's own list (Invitation::fieldUnlocked()).
     */
    public const FREE_FIELDS = [
        'sender_name', 'groom_name', 'bride_name', 'groom_name_latin', 'bride_name_latin', 'celebrant_name', 'turning_age',
        'headline', 'message', 'cover_image', 'event_date', 'venue_name',
        'music_url', 'accent_color', 'groom_photo', 'bride_photo', 'groom_phone', 'bride_phone',
        'groom_father', 'groom_mother', 'bride_father', 'bride_mother', 'thanks_message', 'apology_message', 'reception_message', 'gallery_feed', 'gift_account',
        'contact_phone', 'host_names', 'title_image', 'opening_line', 'gift_message', 'rsvp_message', 'background_image', 'music_file',
        'couple_initials', 'end_time', 'rsvp_deadline', 'dress_code', 'dress_code_colors', 'what_to_bring',
        'love_reasons', 'photo_captions', 'song_title', 'closing_line', 'together_since',
        // every plan gets the gallery (almost every design has one); plans differ by how many photos
        // it holds (service_plans.max_gallery_photos) and the «more photos» add-on
        'photo_gallery',
    ];

    /**
     * Premium fields that are an alternative form of another premium field, so they follow that
     * field's plan unlock instead of needing their own (see Invitation::fieldUnlocked()) — a plan
     * that includes the schedule includes it either way, typed rows or a ready-made image.
     */
    public const UNLOCKED_WITH = [
        'schedule_image' => 'event_schedule',
    ];

    /**
     * Every FIELD_CATALOG key grouped for the admin «Fields» tab — purely layout, no effect on
     * gating or rendering (that's FREE_FIELDS / fieldUnlocked()). The groups follow what a field
     * is for, in the order admins reach for them: «essentials» holds the fields almost every
     * template uses (sorted by how many template files read them), then the rest by purpose,
     * with the event-specific groups last. Every catalog key must sit in exactly one group
     * (tests/Feature/Admin/InvitationTemplateFormTest checks this). Labels/icons/descriptions
     * live in InvitationTemplateForm::GROUPS.
     */
    public const FIELD_SECTIONS = [
        'essentials' => [
            'message', 'event_date', 'venue_name', 'cover_image', 'photo_gallery',
            'music_url', 'music_file', 'headline', 'sender_name', 'accent_color', 'thanks_message',
        ],
        // every field a plan must unlock (FIELD_CATALOG minus FREE_FIELDS) — kept together in one card so a
        // field is never both «most used» and premium; a test checks this matches the premium list exactly
        'premium' => [
            'venue_address', 'map_url', 'rsvp_enabled', 'countdown_enabled', 'event_schedule', 'schedule_image',
            'story_chapters', 'khmer_date', 'qr_code', 'cta_label', 'cta_url',
        ],
        'wedding' => [
            'groom_name', 'bride_name', 'groom_name_latin', 'bride_name_latin', 'couple_initials', 'groom_father', 'groom_mother', 'bride_father', 'bride_mother',
            'groom_phone', 'bride_phone', 'groom_photo', 'bride_photo',
        ],
        'gifts' => ['gift_account', 'gift_message', 'contact_phone'],
        'wording' => ['end_time', 'reception_message', 'apology_message', 'rsvp_message', 'dress_code', 'dress_code_colors', 'what_to_bring', 'rsvp_deadline'],
        'photos' => ['photo_captions', 'background_image', 'title_image', 'gallery_feed'],
        // anniversaries / love letters (Rose Bloom, River Love, ...)
        'anniversary' => ['together_since', 'love_reasons', 'song_title', 'closing_line'],
        'birthday' => ['celebrant_name', 'turning_age'],
        // Buddhist merit-making ceremonies (Kathina, Phka Prak, ...)
        'ceremony' => ['host_names', 'opening_line'],
    ];

    /**
     * One short line per field for the ADMIN screens (Fields tab + a plan's «Unlocked fields»): what the field
     * shows on the invitation, so the admin knows what ticking it means. The catalog `hint` is the customer's
     * help text in the dashboard; this is the admin's. A key missing here falls back to the catalog hint.
     */
    public const ADMIN_HINTS = [
        'message' => 'The main paragraph / wish on the invitation.',
        'event_date' => 'Date + time of the event. Feeds the countdown and calendar.',
        'venue_name' => 'Name of the place, printed as text (no map button).',
        'cover_image' => 'The big hero photo at the top.',
        'photo_gallery' => 'Photo gallery. Every plan gets it; the plan sets how many photos.',
        'music_url' => 'Background song from a YouTube / TikTok link.',
        'music_file' => 'Background song uploaded as an MP3. Plays instead of the link.',
        'venue_address' => 'Full address as text + a directions button that SEARCHES Google Maps for it.',
        'map_url' => 'A Google Maps share link: the «View map» button opens the EXACT pin. Wins over the address.',
        'rsvp_enabled' => '«Attending / Not attending» buttons; answers show in the customer\'s Responses tab.',
        'countdown_enabled' => 'Live days / hours / minutes / seconds countdown to the event date.',
        'headline' => 'The big title text.',
        'sender_name' => 'Who sends the invitation (one person or a family).',
        'accent_color' => 'Theme colour the customer picks (buttons, petals, seal…).',
        'thanks_message' => 'Thank-you text near the end.',
        'groom_name' => 'Groom\'s name.',
        'bride_name' => 'Bride\'s name.',
        'groom_name_latin' => 'Groom\'s name in Latin letters. The customer can hide the Latin names (switch next to Save).',
        'bride_name_latin' => 'Bride\'s name in Latin letters. The customer can hide the Latin names (switch next to Save).',
        'couple_initials' => 'Initials like «ប&ម» on the seal / frame. Empty = first letters of the names.',
        'groom_father' => 'Parents\' names at the top of a wedding card («លោក/លោកស្រី» added).',
        'groom_mother' => 'Parents\' names at the top of a wedding card.',
        'bride_father' => 'Parents\' names at the top of a wedding card.',
        'bride_mother' => 'Parents\' names at the top of a wedding card.',
        'groom_phone' => 'Call button for the groom\'s side.',
        'bride_phone' => 'Call button for the bride\'s side.',
        'groom_photo' => 'Portrait of the groom.',
        'bride_photo' => 'Portrait of the bride.',
        'event_schedule' => 'The program: time + activity rows, e.g. «7:00 AM — ហែជំនូន».',
        'schedule_image' => 'A ready-made program picture shown instead of the typed rows. Unlocks with Event schedule.',
        'story_chapters' => 'The couple\'s love story in chapters (title + short text).',
        'khmer_date' => 'Lunar date as text, e.g. «ថ្ងៃអាទិត្យ ៥កើត ខែមាឃ».',
        'end_time' => 'When the event ends (shown next to the start time).',
        'qr_code' => 'Bank QR so far-away guests can send a gift.',
        'gift_account' => 'Bank name + account number under the QR.',
        'gift_message' => 'Text above the gift QR. Empty = the template\'s own text.',
        'contact_phone' => 'One phone number guests can call for details.',
        'cta_label' => 'Text of a custom button (e.g. «Join our Telegram group»). Needs Button link too.',
        'cta_url' => 'Where the custom button goes (Telegram, Facebook event, form…). Needs Button label too.',
        'reception_message' => 'Wording of the reception invitation card.',
        'apology_message' => 'Apology letter card (for guests not personally visited).',
        'rsvp_message' => 'The question above the RSVP buttons. Empty = the template\'s own text.',
        'dress_code_colors' => 'Up to 4 colour circles guests should wear (10 presets + any custom colour). Shown with the dress-code note.',
        'dress_code' => 'What to wear (a short note under the colour circles). Some templates turn colours into swatches. Empty = hidden.',
        'what_to_bring' => 'What guests should bring (e.g. a gift under $10). Empty = hidden.',
        'rsvp_deadline' => '«Please reply by …» date next to the RSVP.',
        'photo_captions' => 'One caption per gallery photo (line 1 = photo 1).',
        'background_image' => 'Optional full-screen background picture.',
        'title_image' => 'Optional picture of the title (decorated lettering) instead of typed text.',
        'gallery_feed' => 'Show photos as big full-screen panels you scroll (like TikTok).',
        'together_since' => 'The day they started dating: «together since» + a live count-up.',
        'love_reasons' => 'Reasons I love you, one per line (cards / paper boats).',
        'song_title' => 'Song name on the music card / record.',
        'closing_line' => 'The last big line at the very end.',
        'celebrant_name' => 'Birthday person\'s name.',
        'turning_age' => 'The age they are turning.',
        'host_names' => 'Ceremony hosts / organizers, one per line.',
        'opening_line' => 'Line under the title of a Buddhist ceremony. Empty = «នមោ តស្ស…».',
    ];

    /** The Latin-letter name fields, which the «Latin names» switch shows or hides together. */
    public const LATIN_NAME_FIELDS = ['groom_name_latin', 'bride_name_latin'];

    /**
     * The «Latin names» switch next to Save in the editor. Stored in field_values like a field
     * (true/false); missing = shown. Not a catalog field: every template that ticks a Latin name
     * field gets it automatically. A template showing the Latin names must check showsLatinNames().
     */
    public const LATIN_NAMES_SWITCH = 'show_latin_names';

    /** Whether this template uses at least one Latin name field (so the editor shows the switch). */
    public function usesLatinNames(): bool
    {
        return array_intersect(self::LATIN_NAME_FIELDS, $this->fields ?? []) !== [];
    }

    /** Whether the Latin names should appear on the invitation: on unless the customer turned it off. */
    public static function showsLatinNames(array $fieldValues): bool
    {
        return (bool) ($fieldValues[self::LATIN_NAMES_SWITCH] ?? true);
    }

    /** The admin's one-line explanation of a field (ADMIN_HINTS, falling back to the customer hint). */
    public static function adminHint(string $key): string
    {
        return self::ADMIN_HINTS[$key] ?? self::FIELD_CATALOG[$key]['hint'] ?? '';
    }

    protected $fillable = [
        'service_id',
        'name',
        'slug',
        'category',
        'is_premium',
        'is_active',
        'fields',
        'premium_fields',
        'view',
        'thumbnail',
    ];

    protected $casts = [
        'is_premium' => 'boolean',
        'is_active' => 'boolean',
        'fields' => 'array',
        'premium_fields' => 'array',
    ];

    protected static function booted(): void
    {
        // invitations.invitation_template_id is restrictOnDelete, and soft-deleted invitations
        // are still real rows — purge them first so they don't block deleting the template.
        // Live invitations still block it (on purpose: their public links would break).
        static::deleting(function (self $template) {
            $template->invitations()->onlyTrashed()->forceDelete();
        });
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * Create the shop Service (+ its plans) this template is sold as, under the
     * "Digital Invitations" category. Used on create, and to re-link a template whose
     * Service was deleted (service_id is nullOnDelete, which silently drops it from the shop).
     *
     * @param  array<int, array{label: string, price: mixed, max_recipients?: mixed, max_gallery_photos?: mixed, retention_months?: mixed, features?: array}>  $plans
     */
    public static function createServiceFor(string $name, bool $isActive, array $plans): Service
    {
        $category = Category::firstOrCreate(
            ['slug' => 'digital-invitations'],
            ['name_en' => 'Digital Invitations', 'name_km' => 'កម្មវត្ថុអញ្ជើញឌីជីថល', 'icon' => 'sparkles']
        );

        $service = Service::create([
            'category_id' => $category->id,
            'name_en' => $name,
            'name_km' => $name,
            'slug' => Str::slug($name).'-'.Str::random(6),
            'short_description' => $name,
            'description' => $name,
            'base_price' => $plans[0]['price'] ?? 0,
            'is_active' => $isActive,
        ]);

        foreach ($plans as $index => $plan) {
            $service->plans()->create([
                'label' => $plan['label'],
                'badge' => filled($plan['badge'] ?? null) ? $plan['badge'] : null,
                'price' => $plan['price'],
                'max_recipients' => $plan['max_recipients'] ?? null,
                'max_gallery_photos' => $plan['max_gallery_photos'] ?? null,
                'retention_months' => $plan['retention_months'] ?? null,
                'features' => $plan['features'] ?? [],
                // add-on prices (blank = not sold) — see docs «Add-ons»
                'extra_guest_price' => filled($plan['extra_guest_price'] ?? null) ? $plan['extra_guest_price'] : null,
                'extra_photo_price' => filled($plan['extra_photo_price'] ?? null) ? $plan['extra_photo_price'] : null,
                'feature_prices' => self::normalizeFeaturePrices($plan['feature_prices'] ?? null),
                'extend_price' => filled($plan['extend_price'] ?? null) ? $plan['extend_price'] : null,
                'extend_months' => filled($plan['extend_months'] ?? null) ? (int) $plan['extend_months'] : null,
                'sort_order' => $index,
            ]);
        }

        return $service;
    }

    /**
     * feature_prices as {field_key: price}: accepts that shape or a repeater's [['key' => …, 'price' => …], …];
     * drops unknown keys and blank/zero prices. Null when nothing is left.
     */
    public static function normalizeFeaturePrices(mixed $prices): ?array
    {
        if (! is_array($prices)) {
            return null;
        }
        $pairs = array_is_list($prices)
            ? collect($prices)->mapWithKeys(fn ($row) => [(string) ($row['key'] ?? $row['feature'] ?? '') => $row['price'] ?? null])
            : collect($prices);
        $valid = array_keys(self::markableFieldOptions());
        $clean = $pairs->filter(fn ($price, $key) => in_array($key, $valid, true) && is_numeric($price) && $price > 0)
            ->map(fn ($price) => round((float) $price, 2))
            ->all();

        return $clean ?: null;
    }

    /**
     * Short customer-facing names of the premium extras, for the plan cards in the shop («✓ Map · RSVP · …»).
     * Fields that are two halves of one thing share a name and are listed once. English source strings,
     * translated with __() (lang/km.json).
     */
    public const SHOP_EXTRA_NAMES = [
        'venue_address' => 'Map & directions',
        'map_url' => 'Map & directions',
        'rsvp_enabled' => 'RSVP',
        'countdown_enabled' => 'Countdown',
        'event_schedule' => 'Program',
        'schedule_image' => 'Program',
        'story_chapters' => 'Love story',
        'khmer_date' => 'Khmer date',
        'qr_code' => 'Gift QR',
        'cta_label' => 'Custom button',
        'cta_url' => 'Custom button',
    ];

    /**
     * Short translated names (once each) for the shop's plan cards: the ★ fields of this design, or only the
     * given keys (e.g. the ones a plan includes) when $keys is passed.
     */
    public function premiumExtraNames(?array $keys = null): array
    {
        return collect($this->premiumFields())
            ->when($keys !== null, fn ($c) => $c->intersect($keys))
            ->map(fn (string $key) => __(self::SHOP_EXTRA_NAMES[$key] ?? self::FIELD_CATALOG[$key]['label'] ?? $key))
            ->unique()->values()->all();
    }

    /**
     * The fields of this design a plan must include (★), chosen by the admin in the template's Fields tab
     * (`premium_fields`). Only fields the template ticks count. Before an admin saves a choice it is the
     * catalog's default ★ list (defaultPremiumFields()). Keys in UNLOCKED_WITH never appear here: they follow
     * the field they belong to (e.g. schedule_image follows event_schedule).
     *
     * @return list<string>
     */
    public function premiumFields(): array
    {
        $premium = $this->premium_fields ?? self::defaultPremiumFields();

        return array_values(array_diff(array_intersect($premium, $this->fields ?? []), array_keys(self::UNLOCKED_WITH)));
    }

    /**
     * Whether a plan must include this field (★) for this design: the admin's choice for fields the template
     * ticks; a field it doesn't tick keeps the catalog's default (so it never turns free by accident).
     */
    public function isPremiumField(string $key): bool
    {
        $key = self::UNLOCKED_WITH[$key] ?? $key;

        return $this->usesField($key)
            ? in_array($key, $this->premiumFields(), true)
            : ! in_array($key, self::FREE_FIELDS, true);
    }

    /**
     * The fields of this design every plan gets (ticked and not ★). A paid invitation keeps a copy
     * (`invitations.free_fields`), so marking one of them ★ later never takes it away from that customer.
     *
     * @return list<string>
     */
    public function freeFields(): array
    {
        return array_values(array_filter($this->fields ?? [], fn (string $key) => ! $this->isPremiumField($key)));
    }

    /**
     * The catalog's suggested ★ list (FIELD_CATALOG minus FREE_FIELDS and UNLOCKED_WITH followers): what a new
     * template starts with when the admin ticks those fields. The admin can change it per template.
     *
     * @return list<string>
     */
    public static function defaultPremiumFields(): array
    {
        return array_keys(self::premiumFieldOptions());
    }

    /**
     * Every catalog field that can be marked ★, labeled (all of them except UNLOCKED_WITH followers).
     *
     * @return array<string, string>
     */
    public static function markableFieldOptions(): array
    {
        return collect(self::FIELD_CATALOG)
            ->except(array_keys(self::UNLOCKED_WITH))
            ->map(fn (array $field) => $field['label'])
            ->all();
    }

    /**
     * The standard field catalog keys this template uses (e.g. 'sender_name', 'event_date', 'venue_address').
     */
    public function usesField(string $key): bool
    {
        return in_array($key, $this->fields ?? [], true);
    }

    /**
     * FIELD_CATALOG entries minus FREE_FIELDS (and UNLOCKED_WITH followers), labeled for a
     * plan's "unlocked fields" checkbox list — i.e. every field that *can* be gated behind a
     * pricing plan.
     */
    /** FIELD_CATALOG with `label` and `hint` in the current interface language (customer dashboard). */
    public static function localizedCatalog(): array
    {
        return array_map(fn (array $field) => array_merge($field, array_filter([
            'label' => __($field['label']),
            'hint' => isset($field['hint']) ? __($field['hint']) : null,
        ])), self::FIELD_CATALOG);
    }

    /** This template's FIELD_OVERRIDES (raw, untranslated): [key => ['label'?, 'hint'?, 'example'?, 'max'?, 'group'?]]. */
    public function fieldOverrides(): array
    {
        return self::FIELD_OVERRIDES[$this->view] ?? [];
    }

    /** The fields the customer's editor shows: the admin field list minus FIELD_OVERRIDES `hidden` ones. */
    public function editorFields(): array
    {
        $overrides = $this->fieldOverrides();

        return array_values(array_filter($this->fields ?? [], fn (string $key) => empty($overrides[$key]['hidden'])));
    }

    /** localizedCatalog() with this template's FIELD_OVERRIDES applied (dashboard editor). */
    public function localizedFields(): array
    {
        $catalog = self::localizedCatalog();

        foreach ($this->fieldOverrides() as $key => $override) {
            if (! isset($catalog[$key])) {
                continue;
            }
            foreach (['label', 'hint', 'example'] as $text) {
                if (isset($override[$text])) {
                    $catalog[$key][$text] = __($override[$text]);
                }
            }
            if (isset($override['max'])) {
                $catalog[$key]['max'] = $override['max'];
            }
        }

        return $catalog;
    }

    /** The catalog's suggested ★ fields, labeled (FIELD_CATALOG minus FREE_FIELDS and UNLOCKED_WITH followers). */
    public static function premiumFieldOptions(): array
    {
        return collect(self::FIELD_CATALOG)
            ->except([...self::FREE_FIELDS, ...array_keys(self::UNLOCKED_WITH)])
            ->map(fn (array $field) => $field['label'])
            ->all();
    }

    /**
     * Labeled options for one FIELD_SECTIONS group, for the admin "Fields this design uses"
     * checklist (one CheckboxList per section, since Filament's CheckboxList has no native
     * option-group support like Select does).
     */
    public static function sectionFieldOptions(string $section): array
    {
        // in the group's own order (most used first), not the catalog's
        return collect(self::FIELD_SECTIONS[$section] ?? [])
            ->filter(fn (string $key) => isset(self::FIELD_CATALOG[$key]))
            ->mapWithKeys(fn (string $key) => [$key => self::FIELD_CATALOG[$key]['label']])
            ->all();
    }

    /**
     * Splits a flat `fields` array (as stored on the model) into one sub-array per
     * FIELD_SECTIONS group, keyed 'fields_universal', 'fields_wedding', etc. — used to
     * populate the admin form's per-section checkbox lists when editing an existing template.
     */
    public static function splitFieldsBySection(array $fields): array
    {
        return collect(self::FIELD_SECTIONS)
            ->mapWithKeys(fn (array $keys, string $section) => [
                "fields_{$section}" => array_values(array_intersect($fields, $keys)),
            ])
            ->all();
    }

    /**
     * The inverse of splitFieldsBySection() — merges the admin form's per-section checkbox
     * values ('fields_universal', 'fields_wedding', ...) back into one flat `fields` array
     * to actually persist on the model.
     */
    public static function mergeFieldSections(array $data): array
    {
        $fields = [];

        foreach (array_keys(self::FIELD_SECTIONS) as $section) {
            $fields = array_merge($fields, $data["fields_{$section}"] ?? []);
            unset($data["fields_{$section}"]);
        }

        $data['fields'] = array_values(array_unique($fields));

        if (array_key_exists('premium_fields', $data)) {
            $data['premium_fields'] = array_values(array_intersect($data['premium_fields'] ?? [], $data['fields']));
        }

        return $data;
    }
}
