<?php

namespace Tests\Feature\Website;

use App\Modules\Access\Models\User;
use App\Modules\Website\Livewire\AboutPageEditor;
use App\Modules\Website\Models\AboutBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** "Haqqımızda": admin blocks (text, image, YouTube) and GET /api/v1/about. */
class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_youtube_links_are_parsed(): void
    {
        foreach ([
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10s', 'https://youtu.be/dQw4w9WgXcQ?si=abc', 'https://m.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ',
        ] as $link) {
            $this->assertSame('dQw4w9WgXcQ', AboutBlock::youtubeId($link), $link);
        }

        foreach (['https://vimeo.com/123', 'https://www.youtube.com/watch?v=short', 'hello', ''] as $link) {
            $this->assertNull(AboutBlock::youtubeId($link), $link);
        }
    }

    public function test_api_returns_heading_and_active_blocks_in_order(): void
    {
        AboutBlock::create(['type' => 'video', 'title' => 'Video', 'youtube_id' => 'dQw4w9WgXcQ', 'position' => 3, 'layout' => 'left', 'body' => "Bir.\n\nİki."]);
        AboutBlock::create(['type' => 'text', 'title' => 'Gizli', 'position' => 4, 'status' => false]);

        $data = $this->getJson('/api/v1/about')->assertOk()->json('data');

        $this->assertSame('Haqqımızda', $data['title']);
        $this->assertSame(['Biz kimik', 'Missiyamız', 'Video'], array_column($data['blocks'], 'title')); // 2 seeded by the migration
        $this->assertSame('dQw4w9WgXcQ', $data['blocks'][2]['youtube_id']);
        $this->assertSame(['Bir.', 'İki.'], $data['blocks'][2]['paragraphs']);
        $this->assertSame('left', $data['blocks'][2]['layout']);
    }

    public function test_staff_manage_blocks(): void
    {
        Storage::fake(AboutBlock::DISK);
        $this->actingAs(User::factory()->withPermissions(['website_content_read', 'website_content_create', 'website_content_update', 'website_content_delete'])->create());
        $this->get('/admin/website/about')->assertOk()->assertSee('Biz kimik');

        $page = Livewire::test(AboutPageEditor::class)
            ->set('pageTitle', 'Biz kimik?')->set('pageLead', 'Qısa giriş')->call('saveHeading')->assertHasNoErrors()
            ->call('create', 'video')->set('youtube', 'https://vimeo.com/1')->call('save')->assertHasErrors('youtube')
            ->set('youtube', 'https://youtu.be/dQw4w9WgXcQ')->set('title', 'Tanıtım')->call('save')->assertHasNoErrors()
            ->call('create', 'image')->call('save')->assertHasErrors(['image' => 'required'])
            ->set('image', UploadedFile::fake()->image('ofis.jpg', 800, 600))->set('layout', 'right')->set('body', 'Ofisimiz')->call('save')->assertHasNoErrors();

        $this->assertSame('Biz kimik?', $this->getJson('/api/v1/about')->json('data.title'));
        $video = AboutBlock::where('type', 'video')->firstOrFail();
        $image = AboutBlock::where('type', 'image')->firstOrFail();
        $this->assertSame('dQw4w9WgXcQ', $video->youtube_id);
        Storage::disk(AboutBlock::DISK)->assertExists($image->image_path);
        $this->assertSame([3, 4], [$video->position, $image->position]);

        $page->call('move', $image->id, -1);
        $this->assertSame([4, 3], [$video->fresh()->position, $image->fresh()->position]);

        $page->call('confirmDelete', $image->id)->call('delete');
        $this->assertModelMissing($image);
        Storage::disk(AboutBlock::DISK)->assertMissing($image->image_path);
    }

    public function test_read_only_staff_cannot_change_blocks(): void
    {
        $this->actingAs(User::factory()->withPermissions(['website_content_read'])->create());

        Livewire::test(AboutPageEditor::class)->call('create', 'text')->assertForbidden();
    }
}
