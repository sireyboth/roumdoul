<?php

namespace Tests\Feature;

use App\Http\Controllers\InvitationEditorController;
use App\Models\Customer;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Support\Invitations\EditorSchema;
use App\Support\Invitations\EditorStrings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use ReflectionMethod;
use Tests\TestCase;

/**
 * The step-by-step invitation editor: its schema (against the field catalog), the page for wedding / love /
 * birthday templates, autosave + validation, ★ locking, the gallery's order and captions, publish and guest links.
 */
class InvitationEditorTest extends TestCase
{
    use RefreshDatabase;

    private function invitation(array $fields, array $values = [], array $changes = [], array $premium = []): Invitation
    {
        $invitation = Invitation::factory()->create(['field_values' => $values] + $changes);
        $invitation->template->update(['fields' => $fields, 'premium_fields' => $premium]);

        return $invitation->fresh();
    }

    private function editorUrl(Invitation $i, string $suffix = ''): string
    {
        return '/dashboard/invitations/'.$i->id.'/edit'.$suffix;
    }

    private function save(Invitation $i, array $values, ?string $version = null)
    {
        $i = $i->fresh();
        $version ??= $this->version($i->field_values ?? []);

        return $this->actingAs($i->customer, 'customer')->patchJson($this->editorUrl($i, '/values'), ['values' => $values, 'version' => $version]);
    }

    /** The fingerprint the server gives the editor for these stored values. */
    private function version(array $values): string
    {
        return (new ReflectionMethod(InvitationEditorController::class, 'version'))->invoke(new InvitationEditorController, $values);
    }

    private function config(Invitation $i): array
    {
        $html = $this->actingAs($i->customer, 'customer')->get($this->editorUrl($i))->assertOk()->getContent();
        preg_match('#<script type="application/json" id="ed-config">(.*?)</script>#s', $html, $m);

        return json_decode($m[1], true);
    }

    private const WEDDING = ['groom_name', 'bride_name', 'event_date', 'venue_name', 'cover_image', 'message', 'photo_gallery', 'end_time', 'map_url', 'accent_color', 'rsvp_enabled', 'rsvp_message', 'rsvp_deadline', 'dress_code_colors', 'dress_code'];

    // ---- the schema against the field inventory ----

    public function test_every_catalog_field_has_a_place_in_the_editor(): void
    {
        $covered = EditorSchema::coveredCatalogKeys();

        foreach (array_keys(InvitationTemplate::FIELD_CATALOG) as $key) {
            $this->assertContains($key, $covered, "«{$key}» is a catalog field but the editor has no place for it");
        }
        foreach (array_keys(EditorSchema::LAYOUT) as $key) {
            $this->assertTrue(isset(InvitationTemplate::FIELD_CATALOG[$key]) || in_array($key, ['music', 'show_latin_names'], true), "«{$key}» is in the editor layout but not in the catalog");
        }
    }

    public function test_a_template_with_every_field_shows_every_field_in_a_step(): void
    {
        $i = $this->invitation(array_keys(InvitationTemplate::FIELD_CATALOG));
        $schema = EditorSchema::build($i);

        foreach (array_keys(InvitationTemplate::FIELD_CATALOG) as $key) {
            $own = $key === 'photo_captions' ? 'photo_gallery' : (in_array($key, ['music_file', 'music_url'], true) ? 'music' : $key);
            $this->assertArrayHasKey($own, $schema['fields'], "«{$key}» is missing from the editor");
        }
        // each field has its labels, type, step and order
        foreach ($schema['fields'] as $f) {
            foreach (['key', 'label_km', 'label_en', 'type', 'step', 'order', 'required', 'premium', 'more'] as $attr) {
                $this->assertArrayHasKey($attr, $f, "{$f['key']} lacks {$attr}");
            }
        }
    }

    public function test_steps_without_fields_are_skipped_and_share_is_last(): void
    {
        $i = $this->invitation(['sender_name', 'message', 'cover_image']);
        $steps = EditorSchema::build($i)['steps'];

        $this->assertSame(['people', 'photos', 'words', 'share'], array_column($steps, 'key'));
    }

    public function test_wedding_love_and_birthday_templates_get_their_own_required_fields(): void
    {
        $this->assertSame(['groom_name', 'bride_name', 'event_date', 'venue_name', 'cover_image'], EditorSchema::build($this->invitation(self::WEDDING))['required']);
        $this->assertSame(['sender_name', 'cover_image', 'message'], EditorSchema::build($this->invitation(['sender_name', 'message', 'cover_image', 'headline']))['required']);
        $this->assertSame(['celebrant_name', 'event_date', 'venue_name'], EditorSchema::build($this->invitation(['celebrant_name', 'turning_age', 'event_date', 'venue_name']))['required']);
        // only fields the template uses can be required
        $this->assertSame(['groom_name', 'event_date'], EditorSchema::build($this->invitation(['groom_name', 'event_date', 'message']))['required']);
    }

    public function test_conditional_fields_and_the_main_or_more_placement(): void
    {
        $f = EditorSchema::build($this->invitation(['groom_name', 'groom_name_latin', 'bride_name_latin', 'rsvp_enabled', 'rsvp_message', 'qr_code', 'gift_message', 'story_chapters', 'sender_name']))['fields'];

        $this->assertSame('show_latin_names', $f['groom_name_latin']['show_if']);
        $this->assertSame('rsvp_enabled', $f['rsvp_message']['show_if']);
        $this->assertSame('qr_code', $f['gift_message']['show_if']);
        $this->assertTrue($f['groom_name_latin']['more']);
        $this->assertFalse($f['groom_name']['more']);
        $this->assertTrue($f['story_chapters']['more'], 'an extra on a wedding');

        $love = EditorSchema::build($this->invitation(['sender_name', 'message', 'story_chapters']))['fields'];
        $this->assertFalse($love['story_chapters']['more'], 'the story is a main field on a love card');
    }

    // ---- the page ----

    public function test_the_page_opens_for_the_owner_only_and_after_payment(): void
    {
        $i = $this->invitation(self::WEDDING);

        $this->get($this->editorUrl($i))->assertRedirect();
        $this->actingAs(Customer::factory()->create(), 'customer')->get($this->editorUrl($i))->assertForbidden();
        $this->actingAs($i->customer, 'customer')->get($this->editorUrl($i))->assertOk()->assertSee('ed-config', false);

        $unpaid = Invitation::factory()->unpaid()->create();
        $this->actingAs($unpaid->customer, 'customer')->get($this->editorUrl($unpaid))->assertRedirect(route('dashboard.invitations.show', $unpaid));
    }

    public function test_an_older_invitation_opens_with_all_its_data(): void
    {
        $values = [
            'groom_name' => 'សុខា', 'bride_name' => 'ស្រីនាង', 'event_date' => '2030-01-16 17:00:00', 'venue_name' => 'សណ្ឋាគារ',
            'cover_image' => 'invitations/1/cover.webp', 'photo_gallery' => ['invitations/1/a.webp', 'invitations/1/b.webp', 'invitations/1/c.webp'],
            'photo_captions' => "first\n\nthird", // an empty caption in the middle keeps the order
            'music_file' => 'invitations/1/song.mp3', 'dress_code' => 'ក្រែម មាស', 'event_schedule' => [['time' => '07:00', 'label' => 'ហែជំនូន']],
        ];
        $config = $this->config($this->invitation(array_merge(self::WEDDING, ['music_file', 'event_schedule']), $values));

        $this->assertSame('សុខា', $config['values']['groom_name']);
        $this->assertSame($values['photo_gallery'], $config['values']['photo_gallery']);
        $this->assertSame(['first', '', 'third'], $config['values']['photo_captions']);
        $this->assertSame($values['event_schedule'], $config['values']['event_schedule']);
        $this->assertSame('ក្រែម មាស', $config['values']['dress_code']);
        $this->assertArrayHasKey('invitations/1/a.webp', $config['media']);
        $this->assertArrayHasKey('invitations/1/song.mp3', $config['media']);
    }

    public function test_every_script_string_is_listed_and_translated(): void
    {
        $js = file_get_contents(resource_path('js/modules/invitationEditor.js'));
        preg_match_all("/\\bt\\('((?:[^'\\\\]|\\\\.)*)'/", $js, $m);
        $used = collect($m[1])->map(fn ($s) => str_replace("\\'", "'", $s))->unique();

        foreach ($used as $string) {
            $this->assertContains($string, EditorStrings::KEYS, "«{$string}» is used by the editor script but missing from EditorStrings");
        }
        $km = json_decode(file_get_contents(lang_path('km.json')), true);
        foreach (EditorStrings::KEYS as $string) {
            $this->assertArrayHasKey($string, $km, "«{$string}» has no Khmer translation");
        }
    }

    // ---- autosave + validation ----

    public function test_autosave_saves_valid_fields_and_reports_the_invalid_ones(): void
    {
        $i = $this->invitation(self::WEDDING, ['venue_name' => 'old']);

        $res = $this->save($i, ['groom_name' => '  Sokha  ', 'map_url' => 'javascript:alert(1)', 'venue_name' => 'New hall', 'not_a_field' => 'x']);

        $res->assertOk()->assertJsonPath('saved', ['groom_name', 'venue_name'])->assertJsonPath('rejected', ['not_a_field']);
        $this->assertArrayHasKey('map_url', $res->json('errors'));
        $stored = $i->fresh()->field_values;
        $this->assertSame('Sokha', $stored['groom_name'], 'one-line text is stored trimmed');
        $this->assertSame('New hall', $stored['venue_name']);
        $this->assertArrayNotHasKey('map_url', $stored);
        $this->assertArrayNotHasKey('not_a_field', $stored);
    }

    public function test_the_validation_rules_are_the_dashboards(): void
    {
        $i = $this->invitation(self::WEDDING, ['event_date' => '2030-01-16T17:00']);

        $errors = $this->save($i, [
            'end_time' => '16:00', // before the start
            'rsvp_deadline' => '2030-02-01', // after the event
            'groom_name' => str_repeat('a', 256),
            'dress_code_colors' => ['#FFF', '#000000'],
            'accent_color' => 'red',
            'map_url' => 'maps.app.goo.gl/x', // not http(s)
        ])->assertOk()->json('errors');

        foreach (['end_time', 'rsvp_deadline', 'groom_name', 'dress_code_colors', 'accent_color', 'map_url'] as $key) {
            $this->assertArrayHasKey($key, $errors, $key);
        }

        $this->save($i, ['end_time' => '18:30', 'rsvp_deadline' => '2030-01-10', 'map_url' => 'https://maps.app.goo.gl/x', 'accent_color' => '#2f6fb0', 'dress_code_colors' => ['#8E1B3A', '#12AB34']])
            ->assertOk()->assertJsonPath('errors', []);
    }

    public function test_autosave_refuses_to_overwrite_newer_data(): void
    {
        $i = $this->invitation(self::WEDDING, ['venue_name' => 'one']);
        $first = $this->version($i->field_values);

        $this->save($i, ['venue_name' => 'two'], $first)->assertOk();
        // a second window still holding the first version
        $this->save($i, ['venue_name' => 'stale'], $first)->assertStatus(409)->assertJsonPath('conflict', true);

        $this->assertSame('two', $i->fresh()->field_values['venue_name']);
    }

    public function test_the_next_autosave_continues_from_the_version_it_returned(): void
    {
        $i = $this->invitation(self::WEDDING);

        $v1 = $this->save($i, ['venue_name' => 'a'])->assertOk()->json('version');
        $this->save($i, ['venue_name' => 'b'], $v1)->assertOk();

        $this->assertSame('b', $i->fresh()->field_values['venue_name']);
    }

    public function test_the_database_reordering_keys_is_not_a_change(): void
    {
        $i = $this->invitation(array_merge(self::WEDDING, ['story_chapters']), [
            'venue_name' => 'one', 'bride_name' => 'b', 'story_chapters' => [['title' => 't', 'text' => 'x']],
        ]);
        $version = $this->config($i)['version'];

        // what MySQL's JSON column does: same values, object keys in another order
        $i->update(['field_values' => ['story_chapters' => [['text' => 'x', 'title' => 't']], 'bride_name' => 'b', 'venue_name' => 'one']]);

        $this->save($i, ['venue_name' => 'two'], $version)->assertOk();
        $this->assertSame('two', $i->fresh()->field_values['venue_name']);
    }

    public function test_a_field_the_template_does_not_use_cannot_be_saved(): void
    {
        $i = $this->invitation(['groom_name']);

        $this->save($i, ['bride_name' => 'x', 'groom_name' => 'y'])->assertOk()->assertJsonPath('rejected', ['bride_name']);
        $this->assertArrayNotHasKey('bride_name', $i->fresh()->field_values);
    }

    // ---- ★ premium locking ----

    public function test_a_premium_field_the_plan_lacks_is_shown_locked_and_cannot_be_saved(): void
    {
        $i = $this->invitation(['groom_name', 'map_url', 'venue_address'], [], ['features' => [], 'free_fields' => []], ['map_url', 'venue_address']);
        $this->assertTrue(EditorSchema::build($i)['fields']['map_url']['locked']);

        $this->save($i, ['map_url' => 'https://maps.app.goo.gl/x', 'groom_name' => 'ok'])->assertOk()->assertJsonPath('rejected', ['map_url']);
        $this->assertArrayNotHasKey('map_url', $i->fresh()->field_values);

        // included in the plan: editable
        $i->update(['features' => ['map_url']]);
        $this->assertFalse(EditorSchema::build($i->fresh())['fields']['map_url']['locked']);
        $this->save($i, ['map_url' => 'https://maps.app.goo.gl/x'])->assertOk()->assertJsonPath('saved', ['map_url']);
        // a locked field never blocks publishing, even if the template made it required
        $this->assertTrue(EditorSchema::build($i->fresh())['fields']['venue_address']['locked']);
    }

    // ---- gallery order and captions ----

    public function test_the_gallery_order_and_captions_persist_and_come_back_aligned(): void
    {
        $i = $this->invitation(['photo_gallery']);
        $a = 'invitations/'.$i->id.'/a.webp';
        $b = 'invitations/'.$i->id.'/b.webp';
        $c = 'invitations/'.$i->id.'/c.webp';

        $this->save($i, ['photo_gallery' => [$a, $b, $c], 'photo_captions' => ['one', 'two', 'three']])->assertOk()->assertJsonPath('errors', []);
        // reordered: c first; the captions travel with their photos; one caption left empty; line breaks flattened
        $this->save($i, ['photo_gallery' => [$c, $a, $b], 'photo_captions' => ['three', "one\nstill one", '']])->assertOk();

        $stored = $i->fresh()->field_values;
        $this->assertSame([$c, $a, $b], $stored['photo_gallery']);
        $this->assertSame("three\none still one\n", $stored['photo_captions'], 'one caption per line, in gallery order');

        $config = $this->config($i->fresh());
        $this->assertSame([$c, $a, $b], $config['values']['photo_gallery']);
        $this->assertSame(['three', 'one still one', ''], $config['values']['photo_captions']);

        // removing a photo (and its caption) persists too
        $this->save($i, ['photo_gallery' => [$c, $b], 'photo_captions' => ['three', '']])->assertOk();
        $this->assertSame([$c, $b], $i->fresh()->field_values['photo_gallery']);
    }

    public function test_gallery_values_must_be_this_invitations_own_photos_within_the_plan_limit(): void
    {
        $i = $this->invitation(['photo_gallery'], [], ['max_gallery_photos' => 2]);

        $this->save($i, ['photo_gallery' => ['https://evil.example/x.png']])->assertOk()->assertJsonStructure(['errors' => ['photo_gallery']]);
        $own = fn ($n) => 'invitations/'.$i->id.'/'.$n.'.webp';
        $this->save($i, ['photo_gallery' => [$own(1), $own(2), $own(3)]])->assertOk()->assertJsonStructure(['errors' => ['photo_gallery']]);
        $this->save($i, ['photo_gallery' => [$own(1), $own(2)]])->assertOk()->assertJsonPath('errors', []);
    }

    // ---- uploads ----

    public function test_a_photo_upload_is_checked_for_type_and_slot(): void
    {
        $i = $this->invitation(['cover_image', 'groom_name']);
        $this->actingAs($i->customer, 'customer');

        // a slot the template does not have, and a text field
        $png = UploadedFile::fake()->createWithContent('a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
        $this->postJson($this->editorUrl($i, '/upload'), ['key' => 'groom_name', 'file' => $png])->assertStatus(422);
        $this->postJson($this->editorUrl($i, '/upload'), ['key' => 'bride_photo', 'file' => $png])->assertStatus(422);

        // not an image
        $txt = UploadedFile::fake()->createWithContent('a.png', 'not an image');
        $this->postJson($this->editorUrl($i, '/upload'), ['key' => 'cover_image', 'file' => $txt])->assertStatus(422)->assertJsonValidationErrors('file');
    }

    public function test_a_song_that_is_not_audio_is_refused(): void
    {
        $i = $this->invitation(['music_file']);
        $this->actingAs($i->customer, 'customer');

        $this->postJson($this->editorUrl($i, '/audio'), ['file' => UploadedFile::fake()->createWithContent('a.txt', 'plain text')])->assertStatus(422)->assertJsonValidationErrors('file');
    }

    // ---- publish ----

    public function test_publish_is_blocked_until_the_required_fields_are_filled(): void
    {
        $i = $this->invitation(['groom_name', 'bride_name', 'event_date', 'venue_name', 'cover_image', 'message']);
        $this->actingAs($i->customer, 'customer');

        $this->postJson($this->editorUrl($i, '/publish'))->assertStatus(422)->assertJsonPath('ok', false)
            ->assertJsonPath('missing', ['groom_name', 'bride_name', 'event_date', 'venue_name', 'cover_image']);

        $this->save($i, ['groom_name' => 'A', 'bride_name' => 'B', 'event_date' => '2030-01-16T17:00', 'venue_name' => 'Hall', 'cover_image' => 'invitations/'.$i->id.'/c.webp'])->assertOk();
        $this->postJson($this->editorUrl($i, '/publish'))->assertOk()->assertJsonPath('ok', true);
    }

    // ---- guest links (the Share step) ----

    public function test_guests_can_be_added_listed_and_removed_within_the_plan_limit(): void
    {
        $i = $this->invitation(['groom_name'], [], ['max_recipients' => 2]);
        $this->actingAs($i->customer, 'customer');

        $this->postJson($this->editorUrl($i, '/guests'), ['name' => 'លោក វណ្ណា'])->assertCreated()->assertJsonPath('guests.0.name', 'លោក វណ្ណា');
        $this->postJson($this->editorUrl($i, '/guests'), ['name' => 'Dara'])->assertCreated();
        $this->postJson($this->editorUrl($i, '/guests'), ['name' => 'Third'])->assertStatus(422);
        $this->postJson($this->editorUrl($i, '/guests'), ['name' => ''])->assertStatus(422);

        $guests = $this->getJson($this->editorUrl($i, '/guests'))->assertOk()->json('guests');
        $this->assertCount(2, $guests);
        $this->assertStringContainsString('/i/', $guests[0]['url']);
        $this->assertStringContainsString('លោក វណ្ណា', $guests[0]['caption']);

        $this->deleteJson($this->editorUrl($i, '/guests/'.$guests[0]['id']))->assertOk()->assertJsonCount(1, 'guests');
    }

    public function test_another_customer_cannot_use_the_endpoints(): void
    {
        $i = $this->invitation(self::WEDDING);
        $this->actingAs(Customer::factory()->create(), 'customer');

        $this->patchJson($this->editorUrl($i, '/values'), ['values' => ['venue_name' => 'x'], 'version' => 'x'])->assertForbidden();
        $this->postJson($this->editorUrl($i, '/publish'))->assertForbidden();
        $this->postJson($this->editorUrl($i, '/guests'), ['name' => 'x'])->assertForbidden();
    }

    public function test_opening_a_paid_invitation_lands_in_the_editor_and_tabs_still_open_the_workspace(): void
    {
        $i = $this->invitation(self::WEDDING);
        $this->actingAs($i->customer, 'customer');

        $this->get('/dashboard/invitations/'.$i->id)->assertRedirect(route('dashboard.invitations.editor', $i));
        $this->get('/dashboard/invitations/'.$i->id.'?tab=guests')->assertOk()->assertDontSee('ed-config', false);

        // an unpaid invitation has nothing to edit: it shows the payment overview (no redirect loop)
        $unpaid = Invitation::factory()->unpaid()->create();
        $this->actingAs($unpaid->customer, 'customer')->get('/dashboard/invitations/'.$unpaid->id)->assertOk();
    }

    public function test_the_editor_supports_dark_mode_and_links_back_to_the_workspace(): void
    {
        $i = $this->invitation(self::WEDDING);
        $html = $this->actingAs($i->customer, 'customer')->get($this->editorUrl($i))->assertOk()->getContent();

        $this->assertStringContainsString("localStorage.getItem('theme')", $html);
        $this->assertStringContainsString('id="theme"', $html);
        $this->assertStringContainsString('tab=addons', $html);
        $this->assertStringContainsString(route('shop'), $html);
        $this->assertStringNotContainsString('Back to dashboard', $html);

        // the other pages share the same top bar and no longer show the old sidebar
        $page = $this->get('/dashboard/invitations/'.$i->id.'?tab=guide')->assertOk()->getContent();
        $this->assertStringContainsString('Back to shop', $page);
        $this->assertStringContainsString(route('dashboard.invitations.editor', $i), $page);
        $this->assertStringNotContainsString('Back to dashboard', $page);
        $this->assertStringContainsString('/images/Roumdoul_Logo.png', $html);
        $css = file_get_contents(resource_path('css/editor.css'));
        $this->assertStringContainsString('.dark {', $css);
        $this->assertStringContainsString('--brand: #b02361', $css, 'the Roumdoul brand colour');
    }
}
