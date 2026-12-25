<?php

namespace Modules\Media\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Modules\Account\Models\Member;
use Modules\Account\Support\Avatar;
use Modules\Media\Services\ImageStore;
use Modules\Media\Support\Gd;
use Modules\Media\Support\Magick;
use Tests\TestCase;

/** Shared hosting: no ImageMagick, and `proc_open` switched off. Uploads must still work, resized by GD. */
class ImageFallbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Gd::available()) {
            $this->markTestSkipped('GD is not installed.');
        }
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Magick::reset();
        parent::tearDown();
    }

    public function test_images_are_resized_by_gd_when_imagemagick_is_missing(): void
    {
        Magick::reset(false);

        $stored = ImageStore::store(UploadedFile::fake()->image('big.jpg', 3000, 2000), 'image', 'listings', thumb: true);

        $this->assertSame(1920, $stored['width']);
        $this->assertSame(640, getimagesize(Storage::disk('public')->path($stored['thumb_path']))[0]);
    }

    public function test_a_server_that_cannot_start_processes_does_not_break_uploads(): void
    {
        Process::fake(fn () => throw new \RuntimeException('proc_open has been disabled for security reasons'));
        Magick::reset();

        $this->assertFalse(Magick::available());
        $this->assertNull(Magick::run(['magick', '-version']));

        $stored = ImageStore::store(UploadedFile::fake()->image('big.png', 2500, 1000), 'image', 'listings');
        $this->assertSame(1920, $stored['width']);
    }

    public function test_small_images_are_kept_at_their_size(): void
    {
        Magick::reset(false);

        $this->assertSame(800, ImageStore::store(UploadedFile::fake()->image('small.jpg', 800, 600), 'image', 'listings')['width']);
    }

    public function test_avatars_become_a_centred_square_without_imagemagick(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD has no WebP support.');
        }
        Magick::reset(false);
        $member = Member::query()->create(['name' => 'Rina', 'email' => 'rina@example.com', 'password' => 'password123']);

        $path = Avatar::store(UploadedFile::fake()->image('me.jpg', 900, 600), $member);

        $this->assertStringEndsWith('.webp', $path);
        $this->assertSame([256, 256], array_slice(getimagesize(Storage::disk('public')->path($path)), 0, 2));
    }

    public function test_share_pictures_fill_the_frame(): void
    {
        $source = tempnam(sys_get_temp_dir(), 'og').'.jpg';
        $target = tempnam(sys_get_temp_dir(), 'og').'.jpg';
        file_put_contents($source, UploadedFile::fake()->image('p.jpg', 1000, 1400)->get());

        $this->assertTrue(Gd::cover($source, $target, 1200, 630));
        $this->assertSame([1200, 630], array_slice(getimagesize($target), 0, 2));
        @unlink($source);
        @unlink($target);
    }

    public function test_a_file_that_is_not_an_image_is_refused_by_gd_without_an_error(): void
    {
        $bad = tempnam(sys_get_temp_dir(), 'bad');
        file_put_contents($bad, 'not an image');

        $this->assertFalse(Gd::resize($bad, $bad.'.jpg', 100));
        @unlink($bad);
    }
}
