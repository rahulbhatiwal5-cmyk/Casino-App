<?php

namespace App\Game;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns an uploaded QR image into an unscannable demo picture before anything is saved.
 *
 * The image is shrunk to a 10×10 mosaic (a QR code needs at least 21×21 modules, so no
 * scanner can read it any more) and stamped "DEMO · DO NOT PAY". Only this processed copy
 * is stored; the original upload is never written to disk.
 */
class DemoQrStamper
{
    public const DIRECTORY = 'deposit-qr';

    public const WITHDRAWAL_DIRECTORY = 'withdrawal-qr';

    public const SIZE = 240;

    private const MOSAIC_CELLS = 10;

    /**
     * Process the upload and store it on the public disk, in $directory.
     *
     * @return string the stored path on the public disk
     *
     * @throws RuntimeException when the file is not a readable image
     */
    public function store(UploadedFile $upload, string $directory = self::DIRECTORY): string
    {
        $original = @imagecreatefromstring((string) file_get_contents($upload->getRealPath()));

        if (! $original instanceof GdImage) {
            throw new RuntimeException('The uploaded file is not a readable image.');
        }

        $demoImage = $this->stamp($this->mosaic($this->fitOnWhiteSquare($original)));

        ob_start();
        imagepng($demoImage);
        $png = (string) ob_get_clean();

        $path = $directory.'/'.Str::uuid().'.png';
        Storage::disk('public')->put($path, $png);

        return $path;
    }

    /**
     * Scale the image to fit a white square, keeping its proportions.
     */
    private function fitOnWhiteSquare(GdImage $original): GdImage
    {
        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($square, 0, 0, imagecolorallocate($square, 255, 255, 255));

        $scale = min(self::SIZE / imagesx($original), self::SIZE / imagesy($original));
        $width = (int) round(imagesx($original) * $scale);
        $height = (int) round(imagesy($original) * $scale);

        imagecopyresampled($square, $original, intdiv(self::SIZE - $width, 2), intdiv(self::SIZE - $height, 2), 0, 0, $width, $height, imagesx($original), imagesy($original));

        return $square;
    }

    /**
     * Average the image down to a few big blocks, which wipes out the QR data for good.
     */
    private function mosaic(GdImage $square): GdImage
    {
        $tiny = imagecreatetruecolor(self::MOSAIC_CELLS, self::MOSAIC_CELLS);
        imagecopyresampled($tiny, $square, 0, 0, 0, 0, self::MOSAIC_CELLS, self::MOSAIC_CELLS, self::SIZE, self::SIZE);

        $blocky = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagecopyresized($blocky, $tiny, 0, 0, 0, 0, self::SIZE, self::SIZE, self::MOSAIC_CELLS, self::MOSAIC_CELLS);

        return $blocky;
    }

    /**
     * Draw a red frame and a red "DEMO / DO NOT PAY" band across the middle.
     */
    private function stamp(GdImage $image): GdImage
    {
        $red = imagecolorallocate($image, 200, 20, 30);

        imagesetthickness($image, 8);
        imagerectangle($image, 4, 4, self::SIZE - 5, self::SIZE - 5, $red);
        imagefilledrectangle($image, 0, 68, self::SIZE, 172, $red);

        $this->drawScaledText($image, 'DEMO', 4, 74);
        $this->drawScaledText($image, 'DO NOT PAY', 2, 138);

        return $image;
    }

    /**
     * GD's built-in font is tiny, so draw the text small and scale it up, centred.
     */
    private function drawScaledText(GdImage $image, string $text, int $scale, int $top): void
    {
        $font = 5;
        $textWidth = imagefontwidth($font) * strlen($text);
        $textHeight = imagefontheight($font);

        $label = imagecreatetruecolor($textWidth, $textHeight);
        $background = imagecolorallocate($label, 200, 20, 30);
        imagefill($label, 0, 0, $background);
        imagestring($label, $font, 0, 0, $text, imagecolorallocate($label, 255, 255, 255));

        $scaledWidth = $textWidth * $scale;
        $scaledHeight = $textHeight * $scale;
        imagecopyresized($image, $label, intdiv(self::SIZE - $scaledWidth, 2), $top, 0, 0, $scaledWidth, $scaledHeight, $textWidth, $textHeight);
    }
}
