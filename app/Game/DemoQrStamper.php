<?php

namespace App\Game;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;


class DemoQrStamper
{
    public const DIRECTORY = 'deposit-qr';

    public const WITHDRAWAL_DIRECTORY = 'withdrawal-qr';

    public const SIZE = 240;

   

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

        $demoImage = $this->fitOnWhiteSquare($this->trimWhiteBorders($original));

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
     * Cut away plain white margins, so a QR with lots of empty space around it still fills
     * the square and sits under the band.
     */
    private function trimWhiteBorders(GdImage $original): GdImage
    {
        imagepalettetotruecolor($original);

        $trimmed = imagecropauto($original, IMG_CROP_THRESHOLD, 0.1, 0xFFFFFF);

        return $trimmed instanceof GdImage ? $trimmed : $original;
    }

    /**
     * Draw a red frame and a red "DEMO" band across the middle.
     */
   

    /**
     * GD's built-in font is tiny, so draw the text small and scale it up, centred.
     */
    
}
