<?php

namespace Tests\Feature;

use App\Support\Holiday;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteExtraPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_faq_page_answers_the_common_questions(): void
    {
        $this->get('/faq')->assertOk()
            ->assertSee('Frequently asked questions')
            ->assertSee('Who is +3?')
            ->assertSee('Is +3 a recruitment agency?')
            ->assertSee('How is personal information protected?')
            ->assertSee('Share an opportunity');
    }

    public function test_the_about_section_uses_the_story_and_links_to_faq_and_reports(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('talent is universal, but access to opportunity is not')
            ->assertSee('We curate')
            ->assertSee('Guiding principles')
            ->assertSee('href="'.route('faq').'"', false)
            ->assertSee('href="'.route('report').'"', false);
    }

    public function test_the_about_section_is_an_accordion(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(4, substr_count($html, 'class="about-dropdown"'));
        $this->assertStringContainsString('<summary>Who we are</summary>', $html);
        $this->assertStringContainsString('<summary>What we do</summary>', $html);
        $this->assertStringContainsString('<summary>Guiding principles</summary>', $html);
        $this->assertStringContainsString('<summary>Vision and mission</summary>', $html);
    }

    public function test_the_header_about_menu_targets_the_accordion_and_faq(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('class="nav-about"', false)
            ->assertSee('href="'.route('home').'#who-we-are"', false)
            ->assertSee('href="'.route('home').'#what-we-do"', false)
            ->assertSee('href="'.route('home').'#guiding-principles"', false)
            ->assertSee('href="'.route('home').'#vision-and-mission"', false)
            ->assertSee('href="'.route('faq').'"', false)
            ->assertSee('id="who-we-are"', false)
            ->assertSee('id="vision-and-mission"', false);
    }

    public function test_the_report_page_is_noindex_and_absent_from_the_sitemap(): void
    {
        $this->get('/report')->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertDontSee('report-newsletter-email');

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee(route('faq'), false)
            ->assertDontSee(route('report'), false);
    }

    public function test_the_report_page_explains_measurement_without_inventing_results(): void
    {
        $this->get('/report')->assertOk()
            ->assertSee('How we measure success')
            ->assertSee('Access')
            ->assertSee('Talent intelligence')
            ->assertSee('No results are available yet');
    }

    public function test_the_footer_links_to_the_faq_and_reports(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('href="'.route('faq').'"', false)
            ->assertSee('href="'.route('report').'"', false);
    }

    public function test_the_holiday_window_includes_both_ends_and_the_new_year(): void
    {
        config([
            'holiday.enabled' => null,
            'holiday.starts' => '12-01',
            'holiday.ends' => '01-06',
        ]);

        $this->assertTrue(Holiday::isActive(CarbonImmutable::parse('2026-12-01 00:00', 'Africa/Nairobi')));
        $this->assertTrue(Holiday::isActive(CarbonImmutable::parse('2026-12-25 12:00', 'Africa/Nairobi')));
        $this->assertTrue(Holiday::isActive(CarbonImmutable::parse('2027-01-06 23:59', 'Africa/Nairobi')));
        $this->assertFalse(Holiday::isActive(CarbonImmutable::parse('2026-11-30 23:59', 'Africa/Nairobi')));
        $this->assertFalse(Holiday::isActive(CarbonImmutable::parse('2027-01-07 00:00', 'Africa/Nairobi')));
        $this->assertFalse(Holiday::isActive(CarbonImmutable::parse('2027-06-01 12:00', 'Africa/Nairobi')));
    }

    public function test_the_holiday_override_wins_over_the_window(): void
    {
        config(['holiday.enabled' => true]);
        $this->assertTrue(Holiday::isActive(CarbonImmutable::parse('2027-06-01 12:00', 'Africa/Nairobi')));

        config(['holiday.enabled' => false]);
        $this->assertFalse(Holiday::isActive(CarbonImmutable::parse('2026-12-25 12:00', 'Africa/Nairobi')));
    }

    public function test_the_ribbon_and_footer_note_render_only_when_enabled(): void
    {
        config(['holiday.enabled' => true]);

        $this->get('/')->assertOk()
            ->assertSee('holiday-ribbon', false)
            ->assertSee('Season’s greetings from plusthree')
            ->assertSee('holiday-note', false);

        config(['holiday.enabled' => false]);

        $this->get('/')->assertOk()
            ->assertDontSee('holiday-ribbon', false)
            ->assertDontSee('holiday-note', false);
    }
}
