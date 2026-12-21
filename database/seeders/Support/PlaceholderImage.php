<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Generates simple PNG placeholders (gradient, scattered bubbles and a caption) on the public disk so demo
 * data has images without downloading anything. Files are only written once; re-running a seeder reuses them.
 */
class PlaceholderImage
{
    /** @var list<string> Candidate TrueType fonts; GD's built-in font is used when none exists. */
    private const array FONT_CANDIDATES = [
        '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
        'C:\\Windows\\Fonts\\arialbd.ttf',
    ];

    /**
     * Writes the placeholder (if missing) and returns its path relative to the public disk.
     *
     * @param  array{0: string, 1: string}  $colors  Two hex colours for the gradient (top-left → bottom-right).
     */
    public static function make(string $path, string $caption, array $colors, int $width = 1200, int $height = 1200): string
    {
        $disk = Storage::disk('public');

        if ($disk->exists($path)) {
            return $path;
        }

        $disk->put($path, self::render($caption, $colors, $width, $height, crc32($path)));

        return $path;
    }

    /**
     * @param  array{0: string, 1: string}  $colors
     */
    private static function render(string $caption, array $colors, int $width, int $height, int $seed): string
    {
        $width = max(1, $width);
        $height = max(1, $height);
        $image = imagecreatetruecolor($width, $height);
        [$from, $to] = [self::rgb($colors[0]), self::rgb($colors[1])];

        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / max(1, $height - 1);
            $color = imagecolorallocate(
                $image,
                self::channel($from[0] + ($to[0] - $from[0]) * $ratio),
                self::channel($from[1] + ($to[1] - $from[1]) * $ratio),
                self::channel($from[2] + ($to[2] - $from[2]) * $ratio),
            );
            imageline($image, 0, $y, $width, $y, (int) $color);
        }

        mt_srand($seed);
        $bubbleCount = 26;
        $minSide = min($width, $height);

        for ($index = 0; $index < $bubbleCount; $index++) {
            $diameter = mt_rand((int) ($minSide * 0.04), (int) ($minSide * 0.14));
            $centerX = mt_rand(0, $width);
            $centerY = mt_rand(0, $height);
            $bubble = imagecolorallocatealpha($image, 255, 255, 255, mt_rand(70, 110));

            imagefilledellipse($image, $centerX, $centerY, $diameter, $diameter, (int) $bubble);
        }

        self::caption($image, $caption, $width, $height);

        ob_start();
        imagepng($image, null, 8);

        return (string) ob_get_clean();
    }

    private static function caption(\GdImage $image, string $caption, int $width, int $height): void
    {
        $white = (int) imagecolorallocate($image, 255, 255, 255);
        $shadow = (int) imagecolorallocatealpha($image, 0, 0, 0, 80);
        $font = collect(self::FONT_CANDIDATES)->first(fn (string $candidate): bool => is_file($candidate));

        if ($font === null || ! function_exists('imagettftext')) {
            $textWidth = imagefontwidth(5) * strlen($caption);
            imagestring($image, 5, (int) (($width - $textWidth) / 2), (int) ($height / 2), $caption, $white);

            return;
        }

        $lines = explode("\n", wordwrap($caption, 18));
        $size = (int) round(min($width, $height) * 0.065);
        $lineHeight = (int) round($size * 1.35);
        $top = (int) (($height - ($lineHeight * count($lines))) / 2) + $size;

        foreach ($lines as $offset => $line) {
            $box = imagettfbbox($size, 0, $font, $line);
            $textWidth = $box === false ? 0 : $box[2] - $box[0];
            $x = (int) (($width - $textWidth) / 2);
            $y = $top + ($offset * $lineHeight);

            imagettftext($image, $size, 0, $x + 3, $y + 3, $shadow, $font, $line);
            imagettftext($image, $size, 0, $x, $y, $white, $font, $line);
        }
    }

    /**
     * @return int<0, 255>
     */
    private static function channel(float $value): int
    {
        return min(255, max(0, (int) round($value)));
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }
}
