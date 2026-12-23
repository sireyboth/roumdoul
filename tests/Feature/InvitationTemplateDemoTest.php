<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\InvitationRecipient;
use App\Models\InvitationTemplate;
use App\Models\Service;
use App\Models\ServicePlan;
use App\Models\Setting;
use App\Support\DemoPhotos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvitationTemplateDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::forgetMemo(); // demo photos are a Setting row, memoised per process
    }

    public function test_the_date_asking_demo_renders(): void
    {
        $template = InvitationTemplate::factory()->create([
            'slug' => 'date-asking-cute',
            'view' => 'invitations.templates.date-asking',
            'is_active' => true,
        ]);

        $response = $this->get("/templates/{$template->slug}/demo");

        $response->assertStatus(200);
        $response->assertSee('Bella');
        $response->assertSee('Yes!', false);
    }

    public function test_the_admire_gallery_demo_renders(): void
    {
        $template = InvitationTemplate::factory()->create([
            'slug' => 'admire-gallery',
            'view' => 'invitations.templates.admire',
            'is_active' => true,
        ]);

        $response = $this->get("/templates/{$template->slug}/demo");

        $response->assertStatus(200);
        $response->assertSee('Bella');
        $response->assertSee('let&#039;s play a game', false);
    }

    public function test_the_khmer_traditional_wedding_demo_renders_every_section(): void
    {
        $template = InvitationTemplate::factory()->create([
            'slug' => 'khmer-traditional-wedding',
            'view' => 'invitations.templates.khmer-traditional-wedding',
            'is_active' => true,
        ]);

        $response = $this->get("/templates/{$template->slug}/demo");

        $response->assertOk();
        $response->assertSee('SOPHA');
        $response->assertSee('MASY');
        $response->assertSee('15 · 12 · 2026', false);
        $response->assertSee('ដំណើរជីវិតរបស់យើង');
        $response->assertSee('កម្មវិធីអាពាហ៍ពិពាហ៍');
        $response->assertSee('ពិធីបង្វិលពពិល');
        $response->assertSee('THE GRAND BALLROOM');
        $response->assertSee('សូមអញ្ជើញបញ្ជាក់ការចូលរួម');
        $response->assertSee('+855 12 345 678');
    }

    public function test_the_khmer_traditional_2_demo_renders_the_cover_and_every_section(): void
    {
        $response = $this->get('/demo/khmer-traditional-2?to=Guest+Test');

        $response->assertOk();
        // cover: the couple's initials in the gold frame, the guest in the band
        $response->assertSee('class="k2-initials k2-kh"', false);
        $response->assertSee('ស&amp;ម', false);
        $response->assertSee('Guest Test');
        $response->assertSee('khmer-traditional-2/portrait/cover.mp4', false);
        $response->assertSee('khmer-traditional-2/landscape/background.mp4', false);
        $response->assertSee('SOPHA');
        $response->assertSee('លោក ហេង ឌី');
        $response->assertSee('ដំណើរជីវិតរបស់យើង');
        $response->assertSee('ពិធីបង្វិលពពិល');
        $response->assertSee('THE GRAND BALLROOM');
        $response->assertSee('ចំណងដៃ');
        $response->assertSee('សូមអញ្ជើញបញ្ជាក់ការចូលរួម');
        $response->assertSee('+855 12 345 678');
        $response->assertSee('លិខិតសូមអភ័យទោស');
    }

    public function test_the_khmer_traditional_2_initials_fall_back_to_the_names_and_empty_sections_hide(): void
    {
        $template = InvitationTemplate::factory()->create([
            'view' => 'invitations.templates.khmer-traditional-2',
        ]);
        $invitation = Invitation::factory()->create([
            'invitation_template_id' => $template->id,
            'field_values' => ['groom_name' => 'Dara', 'bride_name' => 'Maly'],
        ]);
        $recipient = InvitationRecipient::factory()->create(['invitation_id' => $invitation->id]);

        $response = $this->get(route('invitation.show', $recipient));

        $response->assertOk();
        $response->assertSee('<span>D</span><span class="amp" aria-hidden="true">&amp;</span><span>M</span>', false);
        $response->assertSee('DARA');
        $response->assertDontSee('កម្មវិធីអាពាហ៍ពិពាហ៍');
        $response->assertDontSee('ទីតាំងប្រារព្ធពិធី');
        $response->assertDontSee('សូមអញ្ជើញបញ្ជាក់ការចូលរួម');
    }

    public function test_the_khmer_wedding_hides_sections_with_no_customer_data(): void
    {
        $template = InvitationTemplate::factory()->create([
            'view' => 'invitations.templates.khmer-traditional-wedding',
        ]);
        $invitation = Invitation::factory()->create([
            'invitation_template_id' => $template->id,
            'field_values' => ['groom_name' => 'Dara', 'bride_name' => 'Maly'],
        ]);
        $recipient = InvitationRecipient::factory()->create(['invitation_id' => $invitation->id]);

        $response = $this->get(route('invitation.show', $recipient));

        $response->assertOk();
        $response->assertSee('DARA');
        $response->assertSee('MALY');
        $response->assertDontSee('កម្មវិធីពិធីមង្គលការ');
        $response->assertDontSee('ទីតាំងប្រារព្ធពិធី');
        $response->assertDontSee('សូមអញ្ជើញបញ្ជាក់ការចូលរួម');
    }

    public function test_the_khmer_wedding_shows_a_schedule_image_instead_of_the_typed_schedule(): void
    {
        Storage::fake('s3');
        $template = InvitationTemplate::factory()->create([
            'view' => 'invitations.templates.khmer-traditional-wedding',
        ]);
        $plan = ServicePlan::factory()->create([
            'service_id' => Service::factory()->create()->id,
            'features' => ['event_schedule'],
        ]);
        $invitation = Invitation::factory()->create([
            'invitation_template_id' => $template->id,
            'service_plan_id' => $plan->id,
            'field_values' => [
                'groom_name' => 'Dara', 'bride_name' => 'Maly',
                'event_schedule' => [['time' => '07:00', 'label' => 'TYPED-PROGRAM-ROW']],
                'schedule_image' => 'invitations/1/kbach-schedule.jpg',
            ],
        ]);
        $recipient = InvitationRecipient::factory()->create(['invitation_id' => $invitation->id]);

        $response = $this->get(route('invitation.show', $recipient));

        $response->assertOk();
        $response->assertSee('kbach-schedule.jpg');
        $response->assertDontSee('class="kw-sched-item', false);
    }

    public function test_the_kathina_demo_renders_every_section(): void
    {
        $template = InvitationTemplate::factory()->create([
            'slug' => 'kak-thern',
            'view' => 'invitations.templates.kak-thern',
            'is_active' => true,
        ]);

        $response = $this->get("/templates/{$template->slug}/demo");

        $response->assertOk();
        $response->assertSee('title.webp', false);
        $response->assertSee('សូមគោរពអញ្ជើញ');
        $response->assertSee('លោក លោកស្រី សុខ សុភា');
        $response->assertSee('លោក សុខ ហេង និងលោកស្រី ចាន់ ធីតា');
        $response->assertSee('22 · 11 · 2026', false);
        $response->assertSee('កម្មវិធីបុណ្យ');
        $response->assertSee('ពិធីវេរកឋិនទានប្រគេនព្រះសង្ឃ');
        $response->assertSee('វត្តឧណ្ណាលោម');
        $response->assertSee('ចូលរួមបច្ច័យ');
        $response->assertSee('សូមបញ្ជាក់ការចូលរួម');
        $response->assertSee('012 345 678');
        $response->assertDontSee('kt-gate', false);
    }

    public function test_the_christmas_starlight_demo_renders_every_section(): void
    {
        $response = $this->get('/demo/christmas/starlight');

        $response->assertOk();
        $response->assertSee('Merry Christmas');
        $response->assertSee('Dara &amp; Sophea', false);
        $response->assertSee('sl-wreath', false);                       // cover photo
        $response->assertSee('ក្រុមគ្រួសារ សុខ');                         // hosts
        $response->assertSee('id="sl-count"', false);                   // countdown
        $response->assertSee('Secret Santa — ដូរកាដូ');                  // schedule
        $response->assertSee('data-door', false);                       // story → advent doors
        $response->assertSee('Snow in Seoul');                          // gallery captions
        $response->assertSee('The Pine Lodge');
        $response->assertSee('id="sl-map"', false);
        $response->assertSee('--c:#b3121f', false);                     // dress-code swatches
        $response->assertSee('sl-rsvp-opts', false);
        $response->assertSee('000246810', false);                        // gift: copy account number
        $response->assertSee('Christmas playlist');
        $response->assertSee('Merry Christmas &amp; Happy New Year', false);
        $response->assertSee('jingle.wav', false);
        $response->assertSee('christmas-starlight', false);              // the 3D scene (Vite entry)
    }

    public function test_the_christmas_starlight_template_hides_sections_with_no_customer_data(): void
    {
        $html = view('invitations.show', [
            'view' => 'invitations.templates.christmas.starlight',
            'recipientName' => 'Bella',
            'invitation' => null,
            'fields' => ['event_date' => '2030-12-24 18:00:00'],
        ])->render();

        $this->assertStringContainsString('Merry Christmas', $html);    // default headline + closing line
        $this->assertStringContainsString('Bella', $html);
        foreach (['class="sl-wreath"', 'id="sl-count"', 'data-door', 'class="sl-bauble"', 'id="sl-map"', 'class="sl-swatches"', 'id="sl-rsvp-opts"', 'class="sl-qr"', 'class="sl-contacts"', 'class="sl-hosts"', 'class="sl-sched"', 'sl-finale-photo'] as $part) {
            $this->assertStringNotContainsString($part, $html, $part);
        }
    }

    public function test_the_kathina_template_hides_sections_with_no_customer_data(): void
    {
        $template = InvitationTemplate::factory()->create([
            'view' => 'invitations.templates.kak-thern',
        ]);
        $invitation = Invitation::factory()->create([
            'invitation_template_id' => $template->id,
            'field_values' => ['venue_name' => 'វត្តបទុមវតី'],
        ]);
        $recipient = InvitationRecipient::factory()->create(['invitation_id' => $invitation->id]);

        $response = $this->get(route('invitation.show', $recipient));

        $response->assertOk();
        $response->assertSee('បុណ្យកឋិនទានសាមគ្គី');
        $response->assertSee('វត្តបទុមវតី');
        $response->assertDontSee('កម្មវិធីបុណ្យ');
        $response->assertDontSee('ចូលរួមបច្ច័យ');
        $response->assertDontSee('សូមបញ្ជាក់ការចូលរួម');
    }

    public function test_the_kathina_title_is_the_uploaded_image_else_the_headline_text_else_the_artwork(): void
    {
        $template = InvitationTemplate::factory()->create([
            'view' => 'invitations.templates.kak-thern',
        ]);
        $render = function (array $fields) use ($template) {
            $invitation = Invitation::factory()->create([
                'invitation_template_id' => $template->id,
                'field_values' => $fields,
            ]);
            $recipient = InvitationRecipient::factory()->create(['invitation_id' => $invitation->id]);

            return $this->get(route('invitation.show', $recipient))->assertOk();
        };

        $render(['headline' => 'បុណ្យកឋិនវត្តថ្មី', 'title_image' => 'https://example.com/my-title.png'])
            ->assertSee('https://example.com/my-title.png', false)
            ->assertDontSee('title.webp', false)
            ->assertDontSee('<h1 class="kt-headline', false);

        $render(['headline' => 'បុណ្យកឋិនវត្តថ្មី'])
            ->assertSee('<h1 class="kt-headline kt-fit kt-rev">បុណ្យកឋិនវត្តថ្មី</h1>', false)
            ->assertDontSee('title.webp', false);

        $render([])->assertSee('title.webp', false);
    }

    public function test_the_kathina_wording_and_pictures_come_from_the_customer_when_filled_in(): void
    {
        $template = InvitationTemplate::factory()->create([
            'view' => 'invitations.templates.kak-thern',
        ]);
        $plan = ServicePlan::factory()->create([
            'service_id' => Service::factory()->create()->id,
            'features' => ['qr_code', 'rsvp_enabled'],
        ]);
        $invitation = Invitation::factory()->create([
            'invitation_template_id' => $template->id,
            'service_plan_id' => $plan->id,
            'field_values' => [
                'opening_line' => 'សូមនមស្ការព្រះរតនត្រ័យ',
                'cover_image' => 'https://example.com/my-trai.png',
                'background_image' => 'https://example.com/my-wat.jpg',
                'qr_code' => 'https://example.com/qr.png',
                'gift_message' => 'សូមចូលរួមកសាងព្រះវិហារ',
                'rsvp_enabled' => true,
                'rsvp_message' => 'តើលោកអ្នកមកដែរទេ?',
                'thanks_message' => 'សូមឲ្យលោកអ្នកមានសុខភាពល្អ',
            ],
        ]);
        $recipient = InvitationRecipient::factory()->create(['invitation_id' => $invitation->id]);

        $response = $this->get(route('invitation.show', $recipient))->assertOk();

        foreach (['សូមនមស្ការព្រះរតនត្រ័យ', 'https://example.com/my-trai.png', 'https://example.com/my-wat.jpg',
            'សូមចូលរួមកសាងព្រះវិហារ', 'តើលោកអ្នកមកដែរទេ?', 'សូមឲ្យលោកអ្នកមានសុខភាពល្អ'] as $own) {
            $response->assertSee($own, false);
        }
        foreach (['នមោ តស្ស', 'trai.webp', 'portrait.webp', 'សម្រាប់សប្បុរសជន', 'តើលោកអ្នកនឹងអញ្ជើញ', 'អាយុ វណ្ណៈ'] as $default) {
            $response->assertDontSee($default, false);
        }
    }

    public function test_an_uploaded_song_plays_instead_of_the_youtube_link_and_loads_only_on_play(): void
    {
        Storage::fake('s3');
        foreach (['kak-thern', 'khmer-traditional-wedding', 'admire', 'date-asking'] as $view) {
            $template = InvitationTemplate::factory()->create(['view' => 'invitations.templates.'.$view]);
            $invitation = Invitation::factory()->create([
                'invitation_template_id' => $template->id,
                'field_values' => [
                    'music_file' => 'invitations/1/song.mp3',
                    'music_url' => 'https://www.youtube.com/watch?v=lTRiuFIWV54',
                ],
            ]);
            $recipient = InvitationRecipient::factory()->create(['invitation_id' => $invitation->id]);

            $this->get(route('invitation.show', $recipient))
                ->assertOk()
                ->assertSee('song.mp3', false)
                ->assertSee('preload="none"', false)
                ->assertDontSee('youtube.com/embed', false);
        }
    }

    public function test_a_wedding_template_demo_uses_the_wedding_sample_whatever_its_slug(): void
    {
        $template = InvitationTemplate::factory()->create([
            'slug' => 'khmer-wedding-template',
            'view' => 'invitations.templates.khmer-traditional-2',
            'is_active' => true,
        ]);

        $this->get("/templates/{$template->slug}/demo")
            ->assertOk()
            ->assertSee('SOPHA')
            ->assertDontSee('just vibes')
            ->assertDontSee('Rooftop');
    }

    public function test_wedding_demos_show_the_shared_demo_photos_by_role_and_never_placeholders(): void
    {
        Storage::fake('s3');
        DemoPhotos::save(['photos' => [
            'cover' => 'demo/couple/cover-x.webp',
            'cover_tall' => 'demo/couple/tall-x.webp',
            'groom' => 'demo/couple/groom-x.webp',
            'gallery_1' => 'demo/couple/g1-x.webp',
            'story_1' => 'demo/couple/s1-x.webp',
        ], 'captions' => ['story_1' => 'MY-STORY-CAPTION']]);

        $this->get('/demo/wedding/kbach-meas')->assertOk()
            ->assertSee('tall-x.webp', false)
            ->assertSee('groom-x.webp', false)
            ->assertSee('g1-x.webp', false)
            ->assertSee('s1-x.webp', false)
            ->assertDontSee('picsum.photos', false);

        // a blank variant falls back to the cover
        $this->get('/demo/wedding/golden-hour')->assertOk()->assertSee('cover-x.webp', false);

        $this->assertSame(['gallery_1', 'story_1'], array_map(
            fn ($url) => str_contains($url, 'g1-x') ? 'gallery_1' : 'story_1', DemoPhotos::gallery()));
        $this->assertSame("ឈុតប្រពៃណីខ្មែរ ពណ៌មាសផ្កាឈូក\nMY-STORY-CAPTION", DemoPhotos::captions());
    }

    public function test_with_nothing_uploaded_the_demos_show_the_built_in_photos_from_public(): void
    {
        $this->assertSame(asset('images/invitations/demo/couple/groom.webp'), DemoPhotos::url('groom'));
        $this->assertSame(asset('images/invitations/demo/couple/cover.webp'), DemoPhotos::url('cover_wide'));
        $this->assertCount(12, DemoPhotos::gallery());
        $this->assertStringStartsWith(asset('images/invitations/demo/couple/gallery_1.webp'), DemoPhotos::gallery()[0]);

        $this->get('/demo/wedding/kbach-meas')->assertOk()->assertSee('images/invitations/demo/couple/', false);
    }

    public function test_wedding_demos_with_no_demo_photos_uploaded_show_no_placeholder_photos(): void
    {
        $this->withoutVite();
        foreach (['khmer-traditional-wedding', 'khmer-traditional-2', 'wedding/love-bubble', 'wedding/memory-hall', 'wedding/vellum-garden'] as $path) {
            $this->get("/demo/{$path}")->assertOk()->assertDontSee('picsum.photos', false);
        }
    }

    public function test_an_inactive_template_demo_404s(): void
    {
        $template = InvitationTemplate::factory()->create([
            'slug' => 'archived-template',
            'is_active' => false,
        ]);

        $this->get("/templates/{$template->slug}/demo")->assertNotFound();
    }
}
