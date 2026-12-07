<?php

namespace Tests\Feature;

use App\Services\LandingGallery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LandingGalleryTest extends TestCase
{
    use DatabaseTransactions;

    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('settings')->where('setting_key', LandingGallery::KEY)->delete();
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $path) if (is_file(public_path($path))) unlink(public_path($path));
        parent::tearDown();
    }

    private function user(string $role): array
    {
        $user = (array) DB::table('users')->where('role', $role)->first();
        unset($user['password'], $user['password_hash']);
        return $user;
    }

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('campus.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    public function test_public_gallery_starts_with_six_sourced_photos_and_distinct_about_copy(): void
    {
        $this->get('/')->assertOk()->assertViewHas('aboutGalleryPhotos', fn ($photos) => count($photos) === 6)
            ->assertSee('data-about-gallery', false)->assertSee('data-gallery-next', false)
            ->assertSeeText('Culture connects us.')->assertSeeText('Music')
            ->assertSeeText('More than a performance. A shared identity.')->assertDontSeeText('OCA Services in One Place')
            ->assertDontSeeText('Authorized Accounts')->assertDontSeeText('Review History');
    }

    public function test_gallery_management_requires_admin(): void
    {
        $this->post('/admin/landing-gallery')->assertRedirect('/login');
        $this->withSession(['user' => $this->user('student')])->post('/admin/landing-gallery')->assertRedirect('/student/dashboard');
        $this->post('/admin/landing-gallery/manage', ['id' => str_repeat('a', 32), 'action' => 'remove'])->assertRedirect('/student/dashboard');
        $this->assertSame([], app(LandingGallery::class)->items());
    }

    public function test_admin_can_upload_reorder_and_remove_photos_without_exposing_html(): void
    {
        $this->withSession(['user' => $this->user('admin')])->withHeader('Accept', 'application/json');
        foreach (['Campus celebration', '<script>unsafe-caption</script>'] as $caption) {
            $this->post('/admin/landing-gallery', ['image' => $this->image(), 'caption' => $caption])->assertOk();
            $items = app(LandingGallery::class)->items();
            $this->files = array_column($items, 'path');
        }
        $this->assertCount(2, $items);
        foreach ($items as $item) $this->assertFileExists(public_path($item['path']));
        $this->get('/')->assertOk()->assertSee('&lt;script&gt;unsafe-caption&lt;/script&gt;', false)
            ->assertDontSee('<script>unsafe-caption</script>', false)->assertViewHas('aboutGalleryPhotos', fn ($photos) => count($photos) === 2);
        $this->get('/admin/dashboard?section=settings')->assertOk()->assertSeeText('Landing page photos');
        $this->postJson('/admin/landing-gallery/manage', ['id' => $items[1]['id'], 'action' => 'previous'])->assertOk();
        $this->assertSame($items[1]['id'], app(LandingGallery::class)->items()[0]['id']);
        foreach ($items as $item) {
            $this->postJson('/admin/landing-gallery/manage', ['id' => $item['id'], 'action' => 'remove'])->assertOk();
            $this->assertFileDoesNotExist(public_path($item['path']));
        }
        $this->assertCount(6, app(LandingGallery::class)->publicItems());
    }

    public function test_gallery_rejects_non_images_and_unknown_photo_ids(): void
    {
        $this->withSession(['user' => $this->user('admin')]);
        $this->postJson('/admin/landing-gallery', ['image' => UploadedFile::fake()->createWithContent('photo.php', '<?php echo 1;'), 'caption' => 'Not an image'])->assertUnprocessable();
        $this->postJson('/admin/landing-gallery/manage', ['id' => '../../outside', 'action' => 'remove'])->assertUnprocessable();
        $this->postJson('/admin/landing-gallery/manage', ['id' => str_repeat('a', 32), 'action' => 'remove'])->assertNotFound();
    }
    public function test_gallery_limit_returns_a_clear_error_and_preserves_existing_photos(): void
    {
        $items = [];
        for ($i = 1; $i <= 12; $i++) {
            $id = str_pad(dechex($i), 32, '0', STR_PAD_LEFT);
            $items[] = ['id' => $id, 'path' => 'uploads/landing-gallery/'.$id.'.png', 'caption' => 'Existing photo'];
        }
        DB::table('settings')->insert(['setting_key' => LandingGallery::KEY, 'setting_value' => json_encode($items)]);
        $this->withSession(['user' => $this->user('admin')])->post('/admin/landing-gallery', ['image' => $this->image(), 'caption' => 'Extra photo'])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertSame($items, app(LandingGallery::class)->items());
    }
}
