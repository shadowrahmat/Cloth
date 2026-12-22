<?php

namespace Tests\Feature;

use App\Models\ContentRevision;
use App\Models\HomepageSection;
use App\Models\Page;
use App\Models\User;
use App\Support\SiteConfig;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CmsWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::where('role', 'admin')->first();
    }

    private function marquee(): HomepageSection
    {
        return HomepageSection::firstOrCreate(['type' => 'marquee'], ['title' => 'Marquee', 'is_active' => true, 'display_order' => 4, 'content' => ['items' => ['Old text']]]);
    }

    private function publicSection(string $type, array $headers = []): ?array
    {
        return collect($this->getJson('/api/v1/public/homepage', $headers)->assertOk()->json('data.sections'))->firstWhere('type', $type);
    }

    private function token(): string
    {
        return $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/preview-token')->assertOk()->json('token');
    }

    public function test_draft_is_hidden_from_visitors_until_published(): void
    {
        $s = $this->marquee();
        $s->update(['is_active' => true, 'content' => ['items' => ['Old text']], 'draft' => null]);

        $this->actingAs($this->admin(), 'sanctum')
            ->putJson("/api/v1/admin/homepage-builder/{$s->id}", ['draft' => true, 'content' => ['items' => ['New text']]])->assertOk();

        $this->assertSame(['Old text'], $this->publicSection('marquee')['content']['items']);           // visitors
        $token = $this->token();
        $this->assertSame(['New text'], $this->publicSection('marquee', ['X-Preview-Token' => $token])['content']['items']); // preview frame
        $this->assertArrayNotHasKey('draft', $this->publicSection('marquee'));                           // never leaked

        $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/homepage-builder/publish')->assertOk();
        $this->assertSame(['New text'], $this->publicSection('marquee')['content']['items']);
        $this->assertNull($s->fresh()->draft);
        $this->assertTrue(ContentRevision::where('key', 'homepage')->exists());
    }

    public function test_discard_throws_the_draft_away(): void
    {
        $s = $this->marquee();
        $s->update(['draft' => ['content' => ['items' => ['Draft']]]]);

        $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/homepage-builder/discard')->assertOk();

        $this->assertNull($s->fresh()->draft);
    }

    public function test_made_up_preview_tokens_show_nothing_unpublished(): void
    {
        $s = $this->marquee();
        $s->update(['is_active' => true, 'content' => ['items' => ['Live']], 'draft' => ['content' => ['items' => ['Secret']]]]);

        $this->assertSame(['Live'], $this->publicSection('marquee', ['X-Preview-Token' => str_repeat('a', 40)])['content']['items']);
    }

    public function test_sections_and_hero_slides_follow_their_schedule(): void
    {
        $s = $this->marquee();
        $s->update(['is_active' => true, 'starts_at' => now()->addDay(), 'ends_at' => null, 'draft' => null]);
        $this->assertNull($this->publicSection('marquee'));                                      // not started yet

        $s->update(['starts_at' => now()->subDay(), 'ends_at' => now()->subHour()]);
        $this->assertNull($this->publicSection('marquee'));                                      // already over

        $s->update(['starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);
        $this->assertNotNull($this->publicSection('marquee'));                                   // running

        $hero = HomepageSection::where('type', 'hero')->first();
        $hero->update(['is_active' => true, 'starts_at' => null, 'ends_at' => null, 'draft' => null, 'content' => ['slides' => [
            ['title' => 'Always', 'image' => '/a.jpg'],
            ['title' => 'Eid only', 'image' => '/b.jpg', 'starts_at' => now()->addDays(3)->toIso8601String()],
        ]]]);
        $this->assertSame(['Always'], array_column($this->publicSection('hero')['content']['slides'], 'title'));
    }

    public function test_announcement_schedule_and_appearance_draft(): void
    {
        $config = SiteConfig::get();
        $config['announcement'] = array_merge($config['announcement'], ['enabled' => true, 'text' => 'Eid sale', 'starts_at' => now()->addDay()->toIso8601String()]);
        SiteConfig::save($config);
        $this->assertFalse($this->getJson('/api/v1/public/site')->json('data.announcement.enabled'));

        $config['announcement']['starts_at'] = now()->subHour()->toIso8601String();
        SiteConfig::save($config);
        $this->assertTrue($this->getJson('/api/v1/public/site')->json('data.announcement.enabled'));

        // a draft is only visible in the preview
        $draft = SiteConfig::get();
        $draft['branding']['site_name'] = 'Draft Name';
        SiteConfig::saveDraft($draft);
        $this->assertNotSame('Draft Name', $this->getJson('/api/v1/public/site')->json('data.branding.site_name'));
        $token = $this->token();
        $this->assertSame('Draft Name', $this->getJson('/api/v1/public/site', ['X-Preview-Token' => $token])->json('data.branding.site_name'));
        SiteConfig::discardDraft();
    }

    public function test_page_versions_can_be_restored(): void
    {
        $this->actingAs($this->admin(), 'sanctum');
        $page = Page::create(['title' => 'Returns', 'slug' => 'returns-' . uniqid(), 'content' => 'Version one', 'is_active' => true]);
        $page->update(['content' => 'Version two']);

        $revs = $this->getJson('/api/v1/admin/revisions?key=page:' . $page->id)->assertOk()->json('data');
        $this->assertCount(2, $revs);                                       // created + saved
        $first = end($revs);

        $this->postJson("/api/v1/admin/revisions/{$first['id']}/restore")->assertOk();
        $this->assertSame('Version one', $page->fresh()->content);
    }

    public function test_homepage_restore_goes_into_the_draft(): void
    {
        $s = $this->marquee();
        $s->update(['is_active' => true, 'content' => ['items' => ['A']], 'draft' => null]);
        $this->actingAs($this->admin(), 'sanctum')->postJson('/api/v1/admin/homepage-builder/publish');
        $rev = ContentRevision::where('key', 'homepage')->latest('id')->first();

        $s->update(['content' => ['items' => ['B']]]);
        $this->postJson("/api/v1/admin/revisions/{$rev->id}/restore")->assertOk();

        $this->assertSame(['B'], $s->fresh()->content['items']);            // live untouched
        $this->assertSame(['A'], $s->fresh()->draft['content']['items']);   // ready to preview and publish
    }

    public function test_unknown_revision_keys_are_rejected(): void
    {
        $this->actingAs($this->admin(), 'sanctum')->getJson('/api/v1/admin/revisions?key=users')->assertStatus(422);
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
