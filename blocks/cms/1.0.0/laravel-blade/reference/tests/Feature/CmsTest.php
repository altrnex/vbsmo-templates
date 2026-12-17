<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_content_is_public(): void
    {
        foreach ([Page::class => '/', Post::class => '/news/'] as $model => $prefix) {
            $record = $model::create([
                'title' => 'Visible headline', 'slug' => 'headline', 'body' => '<p>Article body</p>',
                'status' => 'draft', 'published_at' => now()->subMinute(),
            ]);
            $this->get($prefix.'headline')->assertNotFound();
            $record->update(['status' => 'published', 'published_at' => now()->addDay()]);
            $this->get($prefix.'headline')->assertNotFound();
            $record->update(['published_at' => null]);
            $this->get($prefix.'headline')->assertOk()->assertSee('Visible headline');
            $record->update(['published_at' => now()->subMinute()]);
            $this->get($prefix.'headline')->assertOk()->assertSee('Visible headline');
        }
        Page::create([
            'title' => 'Reserved login slug', 'slug' => 'login', 'body' => 'Reserved',
            'status' => 'published', 'published_at' => now()->subMinute(),
        ]);
        $this->get('/login')->assertOk()->assertDontSee('Reserved login slug');
        $this->get('/news')->assertOk()->assertSee('Visible headline');
    }

    public function test_editor_can_manage_content(): void
    {
        $user = User::factory()->create()->assignRole('editor');
        $this->actingAs($user)->get('/admin/pages')->assertOk();
        $this->get('/admin/posts')->assertOk();
    }
}
