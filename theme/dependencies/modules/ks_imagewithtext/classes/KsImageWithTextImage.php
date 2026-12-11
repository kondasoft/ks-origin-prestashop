<?php
/**
 * The images of KS Image with text blocks. PrestaShop doesn't resize module images, so each image
 * is saved in several widths (WIDTHS, up to the image's own) in img/ks_imagewithtext/, for the
 * browser to choose from. A block stores its image as JSON: the file name, format, size, and the
 * widths saved.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Domain\ImageSettings\ValueObject\ImageFitment;

class KsImageWithTextImage
{
    // The widths each image is saved in, up to its own width.
    public const WIDTHS = [320, 640, 960, 1280, 1600, 2000, 2400];

    // Accepted file extensions, and the format each is saved in.
    public const TYPES = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp', 'avif' => 'avif'];

    /**
     * Saves the image at $source in each width, as $type. Returns the image to store in the
     * block, or null when it couldn't be saved.
     */
    public static function create(string $source, string $type): ?array
    {
        $directory = self::getDirectory();

        if (!is_dir($directory) && !@mkdir($directory, 0755, true)) {
            return null;
        }

        if (!file_exists($directory . 'index.php')) {
            @copy(__DIR__ . '/index.php', $directory . 'index.php');
        }

        $size = @getimagesize($source);

        if (!$size || !$size[0] || !$size[1]) {
            return null;
        }

        [$sourceWidth, $sourceHeight] = $size;

        // Photos turned by their EXIF orientation are saved upright, with width and height swapped.
        if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($source);

            if (in_array($exif['Orientation'] ?? 0, [6, 8], true)) {
                [$sourceWidth, $sourceHeight] = [$sourceHeight, $sourceWidth];
            }
        }

        $largest = min($sourceWidth, max(self::WIDTHS));
        $widths = array_values(array_filter(self::WIDTHS, fn ($width) => $width < $largest));
        $widths[] = $largest;

        $image = [
            'name' => 'image-' . bin2hex(random_bytes(4)),
            'type' => $type,
            'width' => $largest,
            'height' => (int) round($largest * $sourceHeight / $sourceWidth),
            'widths' => $widths,
        ];

        // The largest width is made from the upload, the smaller ones from it.
        $largestFile = $directory . self::getFileName($image, $largest);

        foreach (array_reverse($widths) as $width) {
            $saved = ImageManager::resize(
                $width === $largest ? $source : $largestFile,
                $directory . self::getFileName($image, $width),
                $width,
                max(1, (int) round($width * $sourceHeight / $sourceWidth)),
                $type,
                true,
                $error,
                $targetWidth,
                $targetHeight,
                5,
                $resizedWidth,
                $resizedHeight,
                ImageFitment::CROP
            );

            if (!$saved) {
                self::delete($image);

                return null;
            }
        }

        return $image;
    }

    public static function delete(?array $image): void
    {
        if (!$image) {
            return;
        }

        foreach ($image['widths'] as $width) {
            @unlink(self::getDirectory() . self::getFileName($image, $width));
        }
    }

    // Removes the image folder, once its images are deleted.
    public static function deleteDirectory(): void
    {
        $directory = self::getDirectory();
        @unlink($directory . 'index.php');
        @rmdir($directory);
    }

    /**
     * Reads a block's stored image. Returns null when there is none or it isn't valid.
     */
    public static function parse(string $raw): ?array
    {
        $image = json_decode($raw, true);

        if (!is_array($image)
            || !preg_match('/^image-[0-9a-f]{8}$/', (string) ($image['name'] ?? ''))
            || !in_array($image['type'] ?? null, self::TYPES, true)
            || !is_int($image['width'] ?? null)
            || !is_int($image['height'] ?? null)
            || empty($image['widths'])
            || !is_array($image['widths'])
        ) {
            return null;
        }

        $image['widths'] = array_values(array_filter($image['widths'], 'is_int'));

        return $image['widths'] ? $image : null;
    }

    /**
     * The template's variables for an image: src, srcset, width, and height.
     */
    public static function present(?array $image, Link $link): ?array
    {
        if (!$image) {
            return null;
        }

        $srcset = [];

        foreach ($image['widths'] as $width) {
            $srcset[] = self::getUrl($image, $width, $link) . ' ' . $width . 'w';
        }

        return [
            'src' => self::getUrl($image, $image['width'], $link),
            'srcset' => implode(', ', $srcset),
            'width' => $image['width'],
            'height' => $image['height'],
        ];
    }

    public static function getUrl(array $image, int $width, Link $link): string
    {
        return $link->getMediaLink(_PS_IMG_ . 'ks_imagewithtext/' . self::getFileName($image, $width));
    }

    // The size of the largest width's file, in kilobytes.
    public static function getFileSize(array $image): int
    {
        return (int) round(@filesize(self::getDirectory() . self::getFileName($image, $image['width'])) / 1024);
    }

    private static function getDirectory(): string
    {
        return _PS_IMG_DIR_ . 'ks_imagewithtext/';
    }

    private static function getFileName(array $image, int $width): string
    {
        return $image['name'] . '-' . $width . '.' . $image['type'];
    }
}
