<?php

namespace Tests\Feature;

use App\Livewire\Pages\Dashboard\InvitationManagePage;
use App\Models\Invitation;
use App\Support\Invitations\Accent;
use App\Support\Invitations\AccentFamilies;
use App\Support\Invitations\DressCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The accent colour (--accent, --accent-soft, --accent-contrast on every template's root) and the dress-code
 * colour circles (`dress_code_colors`): validation, rendering, and old invitations that only have text.
 */
class AccentAndDressCodeTest extends TestCase
{
    use RefreshDatabase;

    private function editor(array $fields, array $values = [])
    {
        $invitation = Invitation::factory()->create(['field_values' => $values]);
        $invitation->template->update(['fields' => $fields, 'premium_fields' => []]);

        return Livewire::actingAs($invitation->customer, 'customer')
            ->test(InvitationManagePage::class, ['invitation' => $invitation->fresh()])
            ->call('showSection', 'details');
    }

    private function render(string $view, array $fields): string
    {
        return view('invitations.show', ['view' => $view, 'recipientName' => 'Guest', 'invitation' => null, 'fields' => $fields])->render();
    }

    // ---- Accent ----

    public function test_only_a_six_digit_hex_counts_as_an_accent_colour(): void
    {
        $this->assertSame('#112233', Accent::resolve('#112233', '#d0668c'));
        $this->assertSame('#aabbcc', Accent::resolve('#AABBCC', '#d0668c'));
        foreach (['#123', '#11223344', 'red', 'javascript:1', '', null, ['#112233']] as $bad) {
            $this->assertSame('#d0668c', Accent::resolve($bad, '#d0668c'), 'ignored: '.json_encode($bad));
        }
    }

    public function test_the_contrast_colour_is_readable_on_the_accent(): void
    {
        $this->assertSame('#ffffff', Accent::contrast('#8e1b3a'));
        $this->assertSame('#1c1412', Accent::contrast('#f6e2a6'));
        $this->assertSame('#1c1412', Accent::contrast('#ffffff'));
        $this->assertSame('#ffffff', Accent::contrast('#000000'));
    }

    public function test_a_colour_shifts_the_way_the_accent_moved_and_stays_put_for_the_default(): void
    {
        $this->assertSame('#f6e2a6', Accent::shift('#f6e2a6', '#e2c27d', '#e2c27d'));
        $this->assertSame('#2f6fb0', Accent::shift('#e2c27d', '#2f6fb0', '#e2c27d'), 'the accent itself maps exactly');
        $tint = Accent::shift('#f6e2a6', '#2f6fb0', '#e2c27d'); // a gold tint follows a blue accent: it turns blue
        $this->assertNotSame('#f6e2a6', $tint);
        $this->assertGreaterThan(hexdec(substr($tint, 1, 2)), hexdec(substr($tint, 5, 2)), 'blue channel above red');
    }

    public function test_every_template_has_the_three_variables_and_the_default_changes_nothing(): void
    {
        foreach (AccentFamilies::ALL as $key => $entry) {
            $this->assertStringContainsString('--accent:'.$entry['default'], Accent::forTemplate($key, null));
            $this->assertStringNotContainsString('--ac-', Accent::forTemplate($key, null), "$key: the default accent emits no extra variables");
            $custom = Accent::forTemplate($key, '#2f6fb0');
            $this->assertStringContainsString('--accent:#2f6fb0;', $custom);
            $this->assertStringContainsString('--accent-soft:', $custom);
            $this->assertStringContainsString('--accent-contrast:#ffffff;', $custom);
        }
    }

    public function test_the_published_page_carries_the_saved_accent_and_ignores_a_bad_one(): void
    {
        $html = $this->render('invitations.templates.wedding.green-wedding', ['groom_name' => 'A', 'bride_name' => 'B', 'accent_color' => '#2f6fb0']);
        $this->assertStringContainsString('--accent:#2f6fb0;', $html);
        $this->assertStringContainsString('--gw-accent:#2f6fb0', str_replace(' ', '', $html));

        $html = $this->render('invitations.templates.wedding.green-wedding', ['groom_name' => 'A', 'bride_name' => 'B', 'accent_color' => 'url(x)']);
        $this->assertStringContainsString('--accent:#e2c27d;', $html);
        $this->assertStringNotContainsString('url(x)', $html);
    }

    public function test_the_editor_only_saves_a_six_digit_accent(): void
    {
        $this->editor(['accent_color'])->set('fieldValues.accent_color', '#abc')->call('save')->assertHasErrors('fieldValues.accent_color');
        $this->editor(['accent_color'])->set('fieldValues.accent_color', '#aabbcc')->call('save')->assertHasNoErrors();
    }

    // ---- Dress code colours ----

    public function test_chosen_colours_are_valid_hex_unique_and_at_most_four(): void
    {
        $chosen = DressCode::chosen(['#8E1B3A', '#8e1b3a', 'red', '#12', '#D4A62A', '#123456', '#FFFFFF', '#000000']);

        $this->assertSame(['#8e1b3a', '#d4a62a', '#123456', '#ffffff'], array_column($chosen, 'hex'));
        $this->assertSame(['Crimson', 'Gold', '#123456', 'White'], array_column($chosen, 'name'));
        $this->assertSame([], DressCode::chosen('not a list'));
    }

    public function test_the_editor_enforces_four_colours_each_a_six_digit_hex(): void
    {
        $this->editor(['dress_code_colors'])->set('fieldValues.dress_code_colors', ['#FFFFFF', '#F3E9D2', '#F4C0D1', '#C2547A', '#8E1B3A'])
            ->call('save')->assertHasErrors('fieldValues.dress_code_colors');
        $this->editor(['dress_code_colors'])->set('fieldValues.dress_code_colors', ['#FFF'])
            ->call('save')->assertHasErrors('fieldValues.dress_code_colors.0');

        $editor = $this->editor(['dress_code_colors'])->set('fieldValues.dress_code_colors', ['#8E1B3A', '#12AB34'])->call('save');
        $editor->assertHasNoErrors();
        $this->assertSame(['#8E1B3A', '#12AB34'], $editor->get('invitation')->fresh()->field_values['dress_code_colors']);
    }

    public function test_the_editor_draws_the_ten_circles_with_their_names(): void
    {
        $html = $this->editor(['dress_code_colors', 'dress_code'])->html();

        foreach (DressCode::PRESETS as $hex => $name) {
            $this->assertStringContainsString($hex, $html);
            $this->assertStringContainsString($name, $html);
        }
        $this->assertStringContainsString('dressColors(', $html);
    }

    public function test_the_live_preview_shows_the_circles_and_hides_the_block_when_both_are_empty(): void
    {
        $html = $this->editor(['dress_code_colors', 'dress_code'], ['dress_code_colors' => ['#8E1B3A']])->html();
        $this->assertStringContainsString('data-preview-colors="dress_code_colors"', $html);
        $this->assertStringContainsString('សូមស្លៀកពាក់ពណ៌', $html);
        $this->assertStringContainsString('class="pv-dot"', $html);

        $empty = $this->editor(['dress_code_colors', 'dress_code'])->html();
        $this->assertMatchesRegularExpression('/data-preview-dress\s+hidden/', $empty);
    }

    public function test_templates_show_the_circles_and_old_text_only_invitations_still_work(): void
    {
        $base = ['groom_name' => 'A', 'bride_name' => 'B', 'event_date' => '2030-01-01T17:00'];

        // circles chosen: the swatches are the chosen colours, and the section shows even without a note
        $html = $this->render('invitations.templates.wedding.kbach-meas', $base + ['dress_code_colors' => ['#8E1B3A', '#D4A62A']]);
        $this->assertStringContainsString('--c: #8e1b3a', $html);
        $this->assertStringContainsString('Crimson', $html);

        // made before circles existed: the colours named in the text, and the note, as always
        $html = $this->render('invitations.templates.wedding.kbach-meas', $base + ['dress_code' => 'ពណ៌ក្រែម មាស']);
        $this->assertStringContainsString('ពណ៌ក្រែម មាស', $html);
        $this->assertStringContainsString('--c: #efe4cc', $html);

        // a template built on the shared WeddingData
        $html = $this->render('invitations.templates.wedding.blossom-swing', $base + ['dress_code_colors' => ['#1E7A55'], 'dress_code' => 'Formal']);
        $this->assertStringContainsString('--c:#1e7a55', $html);
        $this->assertStringContainsString('Formal', $html);
    }

    /** every template that follows the accent: renders with the default and with a chosen colour, with the variables on its root */
    public function test_every_accent_template_renders_with_a_default_and_a_chosen_colour(): void
    {
        $paths = [
            'blossom-swing' => 'wedding/blossom-swing', 'green-wedding' => 'wedding/green-wedding', 'eternal-vows' => 'wedding/eternal-vows',
            'front-page' => 'wedding/front-page', 'golden-hour' => 'wedding/golden-hour', 'kbach-chhouk' => 'wedding/kbach-chhouk',
            'kbach-meas' => 'wedding/kbach-meas', 'love-bubble' => 'wedding/love-bubble', 'memory-hall' => 'wedding/memory-hall',
            'paper-bloom' => 'wedding/paper-bloom', 'vellum-garden' => 'wedding/vellum-garden', 'river-love' => 'anniversary-category/river-love',
            'rose-bloom' => 'anniversary-category/rose-bloom', 'chrome-bow' => 'birthday/chrome-bow',
            'starlight' => 'christmas/starlight',
        ];
        $this->assertSame(array_keys($paths), array_keys(AccentFamilies::ALL));

        foreach ($paths as $key => $path) {
            $this->get('/demo/'.$path)->assertOk()->assertSee('--accent:', false); // the demo's own sample colour

            $html = $this->render('invitations.templates.'.str_replace('/', '.', $path), [
                'groom_name' => 'A', 'bride_name' => 'B', 'sender_name' => 'A', 'celebrant_name' => 'A', 'event_date' => '2030-01-01T17:00', 'accent_color' => '#2f6fb0',
            ]);
            $this->assertStringContainsString('--accent:#2f6fb0;', $html, $key);
            $this->assertStringContainsString('--accent-contrast:#ffffff;', $html, $key);
        }
    }
}
