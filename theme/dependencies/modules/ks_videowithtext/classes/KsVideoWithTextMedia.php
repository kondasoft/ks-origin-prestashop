<?php
/**
 * Media storage and URL helpers for KS Video with text blocks: uploaded MP4/WebM videos,
 * responsive poster/cover images (saved across WIDTHS in img/ks_videowithtext/), and YouTube/Vimeo
 * embed URL parsing.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use PrestaShop\PrestaShop\Core\Domain\ImageSettings\ValueObject\ImageFitment;

class KsVideoWithTextMedia
{
    public const POSTER_WIDTHS = [320, 640, 960, 1280, 1600, 2000, 2400];

    public const IMAGE_TYPES = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp', 'avif' => 'avif'];

    public const VIDEO_TYPES = [
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
    ];

    /**
     * Copies or moves a video file into img/ks_videowithtext/ under a random file name.
     * Returns the stored filename ("video-<hex>.mp4"), or null on failure.
     */
    public static function saveVideo(string $source, string $extension, bool $isUpload = true): ?string
    {
        if (!isset(self::VIDEO_TYPES[$extension]) || !self::ensureDirectory()) {
            return null;
        }

        $fileName = 'video-' . bin2hex(random_bytes(4)) . '.' . $extension;
        $destination = self::getDirectory() . $fileName;
        $saved = $isUpload ? @move_uploaded_file($source, $destination) : @copy($source, $destination);

        return $saved ? $fileName : null;
    }

    public static function deleteVideo(?string $fileName): void
    {
        $valid = self::parseVideo((string) $fileName);

        if ($valid !== null) {
            @unlink(self::getDirectory() . $valid);
        }
    }

    public static function parseVideo(string $fileName): ?string
    {
        return preg_match('/^video-[0-9a-f]{8}\.(mp4|webm)$/', $fileName) ? $fileName : null;
    }

    public static function getVideoUrl(string $fileName, Link $link): string
    {
        return $link->getMediaLink(_PS_IMG_ . 'ks_videowithtext/' . $fileName);
    }

    public static function getVideoMime(string $fileName): string
    {
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        return self::VIDEO_TYPES[$ext] ?? 'video/mp4';
    }

    public static function getVideoFileSize(string $fileName): int
    {
        return (int) round(@filesize(self::getDirectory() . $fileName) / 1024);
    }

    /**
     * Parses a YouTube or Vimeo URL into ['provider' => 'youtube'|'vimeo', 'id' => '...'], or null
     * when the URL isn't a supported video URL.
     */
    public static function parseExternalUrl(string $url): ?array
    {
        $parts = parse_url(trim($url));

        if (!is_array($parts) || empty($parts['host']) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower(preg_replace('/^www\./', '', (string) $parts['host']));
        $path = trim((string) ($parts['path'] ?? ''), '/');

        if ($host === 'youtu.be') {
            $id = explode('/', $path)[0] ?? '';

            return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? ['provider' => 'youtube', 'id' => $id] : null;
        }

        if (in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com'], true)) {
            $query = [];

            if (!empty($parts['query'])) {
                parse_str((string) $parts['query'], $query);
            }

            $id = (string) ($query['v'] ?? '');

            if ($id === '' && preg_match('#^(?:embed|shorts)/([A-Za-z0-9_-]{11})(?:/|$)#', $path, $matches)) {
                $id = $matches[1];
            }

            return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? ['provider' => 'youtube', 'id' => $id] : null;
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)) {
            if (preg_match('#^(?:video/)?(\d+)(?:/|$)#', $path, $matches)) {
                return ['provider' => 'vimeo', 'id' => $matches[1]];
            }
        }

        return null;
    }

    /**
     * Builds the YouTube or Vimeo iframe embed URL for a parsed external video.
     */
    public static function buildEmbedUrl(array $external, bool $autoplay, bool $muted, bool $loop, bool $showControls): string
    {
        $muteFlag = ($autoplay || $muted) ? '1' : '0';
        $controlsFlag = $showControls ? '1' : '0';

        if ($external['provider'] === 'youtube') {
            $params = [
                'autoplay' => $autoplay ? '1' : '0',
                'mute' => $muteFlag,
                'controls' => $controlsFlag,
                'playsinline' => '1',
                'enablejsapi' => '1',
            ];

            if ($loop) {
                $params['loop'] = '1';
                $params['playlist'] = $external['id'];
            }

            return 'https://www.youtube.com/embed/' . $external['id'] . '?' . http_build_query($params);
        }

        $params = [
            'autoplay' => $autoplay ? '1' : '0',
            'muted' => $muteFlag,
            'controls' => $controlsFlag,
            'loop' => $loop ? '1' : '0',
            'dnt' => '1',
        ];

        return 'https://player.vimeo.com/video/' . $external['id'] . '?' . http_build_query($params);
    }

    /**
     * Saves the poster image at $source in each width, as $type. Returns the image data to store
     * in the block, or null when it couldn't be saved.
     */
    public static function createPoster(string $source, string $type): ?array
    {
        if (!self::ensureDirectory()) {
            return null;
        }

        $size = @getimagesize($source);

        if (!$size || !$size[0] || !$size[1]) {
            return null;
        }

        [$sourceWidth, $sourceHeight] = $size;

        if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($source);

            if (in_array($exif['Orientation'] ?? 0, [6, 8], true)) {
                [$sourceWidth, $sourceHeight] = [$sourceHeight, $sourceWidth];
            }
        }

        $largest = min($sourceWidth, max(self::POSTER_WIDTHS));
        $widths = array_values(array_filter(self::POSTER_WIDTHS, fn ($width) => $width < $largest));
        $widths[] = $largest;

        $image = [
            'name' => 'poster-' . bin2hex(random_bytes(4)),
            'type' => $type,
            'width' => $largest,
            'height' => (int) round($largest * $sourceHeight / $sourceWidth),
            'widths' => $widths,
        ];

        $directory = self::getDirectory();
        $largestFile = $directory . self::getPosterFileName($image, $largest);

        foreach (array_reverse($widths) as $width) {
            $saved = ImageManager::resize(
                $width === $largest ? $source : $largestFile,
                $directory . self::getPosterFileName($image, $width),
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
                self::deletePoster($image);

                return null;
            }
        }

        return $image;
    }

    public static function deletePoster(?array $image): void
    {
        if (!$image) {
            return;
        }

        foreach ($image['widths'] as $width) {
            @unlink(self::getDirectory() . self::getPosterFileName($image, $width));
        }
    }

    public static function parsePoster(string $raw): ?array
    {
        $image = json_decode($raw, true);

        if (!is_array($image)
            || !preg_match('/^poster-[0-9a-f]{8}$/', (string) ($image['name'] ?? ''))
            || !in_array($image['type'] ?? null, self::IMAGE_TYPES, true)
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

    public static function presentPoster(?array $image, Link $link): ?array
    {
        if (!$image) {
            return null;
        }

        $srcset = [];

        foreach ($image['widths'] as $width) {
            $srcset[] = self::getPosterUrl($image, $width, $link) . ' ' . $width . 'w';
        }

        return [
            'src' => self::getPosterUrl($image, $image['width'], $link),
            'srcset' => implode(', ', $srcset),
            'width' => $image['width'],
            'height' => $image['height'],
        ];
    }

    public static function getPosterUrl(array $image, int $width, Link $link): string
    {
        return $link->getMediaLink(_PS_IMG_ . 'ks_videowithtext/' . self::getPosterFileName($image, $width));
    }

    public static function getPosterFileSize(array $image): int
    {
        return (int) round(@filesize(self::getDirectory() . self::getPosterFileName($image, $image['width'])) / 1024);
    }

    public static function deleteDirectory(): void
    {
        $directory = self::getDirectory();
        @unlink($directory . 'index.php');
        @rmdir($directory);
    }

    private static function ensureDirectory(): bool
    {
        $directory = self::getDirectory();

        if (!is_dir($directory) && !@mkdir($directory, 0755, true)) {
            return false;
        }

        if (!file_exists($directory . 'index.php')) {
            @copy(__DIR__ . '/index.php', $directory . 'index.php');
        }

        return true;
    }

    private static function getDirectory(): string
    {
        return _PS_IMG_DIR_ . 'ks_videowithtext/';
    }

    private static function getPosterFileName(array $image, int $width): string
    {
        return $image['name'] . '-' . $width . '.' . $image['type'];
    }
}
