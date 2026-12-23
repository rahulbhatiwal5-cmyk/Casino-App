<?php

namespace Tests\Feature;

use App\Game\DemoQrStamper;
use App\Models\GameSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDepositQrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_players_cannot_upload_or_remove_the_qr_image(): void
    {
        $player = User::factory()->create();

        $this->actingAs($player)->post(route('admin.settings.deposit-qr.update'), ['qr_image' => UploadedFile::fake()->image('qr.png', 300, 300)])->assertForbidden();
        $this->actingAs($player)->delete(route('admin.settings.deposit-qr.destroy'))->assertForbidden();

        $this->assertNull(GameSetting::current()->deposit_qr_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_settings_page_offers_the_qr_upload(): void
    {
        $this->withoutVite()->actingAs(User::factory()->admin()->create())->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Deposit QR code (demo)')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('No image yet.');
    }

    public function test_upload_stores_only_a_stamped_demo_copy_never_the_original(): void
    {
        $admin = User::factory()->admin()->create();
        $upload = UploadedFile::fake()->image('real-qr.jpg', 600, 400);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->post(route('admin.settings.deposit-qr.update'), ['qr_image' => $upload])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status');

        $storedPath = GameSetting::current()->deposit_qr_path;
        $this->assertSame([$storedPath], Storage::disk('public')->allFiles());
        $this->assertStringStartsWith(DemoQrStamper::DIRECTORY.'/', $storedPath);
        $this->assertStringEndsWith('.png', $storedPath);

        $storedImage = imagecreatefromstring(Storage::disk('public')->get($storedPath));
        $this->assertSame([DemoQrStamper::SIZE, DemoQrStamper::SIZE], [imagesx($storedImage), imagesy($storedImage)]);

        /* The middle of the picture is covered by the red "DEMO" band, edge to edge. */
        foreach ([[4, DemoQrStamper::SIZE / 2], [20, DemoQrStamper::BAND_TOP], [20, DemoQrStamper::BAND_BOTTOM], [DemoQrStamper::SIZE - 20, DemoQrStamper::SIZE / 2]] as [$x, $y]) {
            $bandColor = imagecolorsforindex($storedImage, imagecolorat($storedImage, $x, $y));
            $this->assertSame(['red' => 200, 'green' => 20, 'blue' => 30], array_slice($bandColor, 0, 3));
        }
    }

    public function test_upload_keeps_the_picture_sharp_outside_the_band(): void
    {
        $admin = User::factory()->admin()->create();

        $stripes = imagecreatetruecolor(DemoQrStamper::SIZE, DemoQrStamper::SIZE);
        $black = imagecolorallocate($stripes, 0, 0, 0);
        $blue = imagecolorallocate($stripes, 0, 0, 255);
        for ($left = 0; $left < DemoQrStamper::SIZE; $left += 12) {
            imagefilledrectangle($stripes, $left, 0, $left + 11, DemoQrStamper::SIZE - 1, intdiv($left, 12) % 2 === 0 ? $black : $blue);
        }
        $stripesPath = tempnam(sys_get_temp_dir(), 'qr').'.png';
        imagepng($stripes, $stripesPath);

        $this->actingAs($admin)->post(route('admin.settings.deposit-qr.update'), [
            'qr_image' => new UploadedFile($stripesPath, 'stripes.png', 'image/png', null, true),
        ]);

        $storedImage = imagecreatefromstring(Storage::disk('public')->get(GameSetting::current()->deposit_qr_path));

        /* Thin 12px stripes above the band survive as they were, not averaged into blocks. */
        $this->assertSame(['red' => 0, 'green' => 0, 'blue' => 255], array_slice(imagecolorsforindex($storedImage, imagecolorat($storedImage, 18, 30)), 0, 3));
        $this->assertSame(['red' => 0, 'green' => 0, 'blue' => 0], array_slice(imagecolorsforindex($storedImage, imagecolorat($storedImage, 30, 30)), 0, 3));
    }

    public function test_upload_of_a_palette_png_trims_its_white_margins(): void
    {
        $admin = User::factory()->admin()->create();

        $paletteImage = imagecreate(400, 400);
        imagecolorallocate($paletteImage, 255, 255, 255);
        imagefilledrectangle($paletteImage, 100, 100, 299, 299, imagecolorallocate($paletteImage, 0, 0, 0));
        $palettePath = tempnam(sys_get_temp_dir(), 'qr').'.png';
        imagepng($paletteImage, $palettePath);

        $this->actingAs($admin)
            ->post(route('admin.settings.deposit-qr.update'), [
                'qr_image' => new UploadedFile($palettePath, 'palette.png', 'image/png', null, true),
            ])
            ->assertSessionHas('status');

        $storedImage = imagecreatefromstring(Storage::disk('public')->get(GameSetting::current()->deposit_qr_path));

        /* The white margin is cut away, so the black square now reaches close to the corner. */
        $this->assertSame(['red' => 0, 'green' => 0, 'blue' => 0], array_slice(imagecolorsforindex($storedImage, imagecolorat($storedImage, 30, 30)), 0, 3));
    }

    public function test_replacing_the_image_deletes_the_old_one(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.settings.deposit-qr.update'), ['qr_image' => UploadedFile::fake()->image('first.png', 300, 300)]);
        $firstPath = GameSetting::current()->deposit_qr_path;

        $this->actingAs($admin)->post(route('admin.settings.deposit-qr.update'), ['qr_image' => UploadedFile::fake()->image('second.png', 300, 300)]);
        $secondPath = GameSetting::current()->deposit_qr_path;

        $this->assertNotSame($firstPath, $secondPath);
        $this->assertSame([$secondPath], Storage::disk('public')->allFiles());
    }

    public function test_upload_must_be_a_big_enough_picture(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.settings.deposit-qr.update'), ['qr_image' => UploadedFile::fake()->create('qr.pdf', 50, 'application/pdf')])
            ->assertSessionHasErrors('qr_image');
        $this->actingAs($admin)->post(route('admin.settings.deposit-qr.update'), ['qr_image' => UploadedFile::fake()->image('tiny.png', 40, 40)])
            ->assertSessionHasErrors('qr_image');

        $this->assertNull(GameSetting::current()->deposit_qr_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_wallet_shows_the_demo_picture_and_falls_back_to_the_fake_pattern_after_removal(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.settings.deposit-qr.update'), ['qr_image' => UploadedFile::fake()->image('qr.png', 300, 300)]);
        $storedPath = GameSetting::current()->deposit_qr_path;

        $this->withoutVite()->actingAs($player)->get(route('wallet.deposits.create', ['step' => 'pay', 'amount' => 500]))
            ->assertSee('src="'.Storage::disk('public')->url($storedPath).'"', false)
            ->assertSee("the QR picture is a fake that can't be scanned", false);

        $this->actingAs($admin)->delete(route('admin.settings.deposit-qr.destroy'))->assertSessionHas('status');

        $this->assertNull(GameSetting::current()->deposit_qr_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->withoutVite()->actingAs($player)->get(route('wallet.deposits.create', ['step' => 'pay', 'amount' => 500]))
            ->assertDontSee('<img class="qr-demo-image"', false)
            ->assertSee('Demo QR code (not a real payment code)');
    }
}
