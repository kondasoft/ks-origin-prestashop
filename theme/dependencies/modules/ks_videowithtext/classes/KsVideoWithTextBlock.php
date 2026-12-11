<?php
/**
 * One KS Video with text block (the ks_videowithtext table, with ks_videowithtext_lang for its
 * per-language content and ks_videowithtext_shop for the shops that show it). Each block holds its
 * video (uploaded MP4/WebM or YouTube/Vimeo URL), optional poster image, playback options, content
 * and buttons, layout, colors, spacing, placement (homepage, top or bottom of product, category,
 * or CMS pages, or bottom of every page), the IDs it is limited to, whether it is enabled, and its
 * position, set by dragging in the back office list.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsVideoWithTextBlock extends ObjectModel
{
    public $id_ks_videowithtext;
    public $title;
    public $placement = 'home';
    public $target_ids = '';
    public $active = 1;
    public $position = 0;
    public $video_source = 'uploaded';
    public $video_file = '';
    public $external_url = '';
    public $poster_image = '';
    public $video_ratio = 'adapt';
    public $autoplay = 0;
    public $muted = 0;
    public $loop = 0;
    public $show_controls = 1;
    public $button_1_style = 'btn-accent-solid';
    public $button_2_style = 'btn-text-outline';
    public $mobile_video_position = 'top';
    public $mobile_text_alignment = 'left';
    public $mobile_gap = 24;
    public $desktop_video_position = 'right';
    public $desktop_text_alignment = 'right';
    public $desktop_gap = 40;
    public $surface_background = 0;
    public $custom_colors = 0;
    public $background_color = '#ffffff';
    public $text_color = '#0a0a0a';
    public $accent_color = '#0069a9';
    public $padding_top = 60;
    public $padding_bottom = 60;

    // Per-language fields (ks_videowithtext_lang)
    public $video_alt;
    public $subheading;
    public $heading;
    public $text;
    public $button_1_label;
    public $button_1_link;
    public $button_2_label;
    public $button_2_link;

    public static $definition = [
        'table' => 'ks_videowithtext',
        'primary' => 'id_ks_videowithtext',
        'multilang' => true,
        'multishop' => true,
        'fields' => [
            'title' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 128],
            'placement' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 32],
            'target_ids' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'video_source' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'video_file' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 64],
            'external_url' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'poster_image' => ['type' => self::TYPE_STRING, 'validate' => 'isString'],
            'video_ratio' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'autoplay' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'muted' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'loop' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'show_controls' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'button_1_style' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 32],
            'button_2_style' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 32],
            'mobile_video_position' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'mobile_text_alignment' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'mobile_gap' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'desktop_video_position' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'desktop_text_alignment' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'desktop_gap' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'surface_background' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'custom_colors' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'background_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'text_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'accent_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'padding_top' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'padding_bottom' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],

            'video_alt' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'subheading' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'heading' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'text' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'],
            'button_1_label' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 128],
            'button_1_link' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isString', 'size' => 255],
            'button_2_label' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 128],
            'button_2_link' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isString', 'size' => 255],
        ],
    ];

    public static function installTables(): bool
    {
        $engine = _MYSQL_ENGINE_;
        $prefix = _DB_PREFIX_;

        $queries = [
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_videowithtext` (
                `id_ks_videowithtext` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(128) NOT NULL,
                `placement` VARCHAR(32) NOT NULL DEFAULT 'home',
                `target_ids` VARCHAR(255) NOT NULL DEFAULT '',
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `video_source` VARCHAR(16) NOT NULL DEFAULT 'uploaded',
                `video_file` VARCHAR(64) NOT NULL DEFAULT '',
                `external_url` VARCHAR(255) NOT NULL DEFAULT '',
                `poster_image` TEXT NULL,
                `video_ratio` VARCHAR(16) NOT NULL DEFAULT 'adapt',
                `autoplay` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `muted` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `loop` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `show_controls` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `button_1_style` VARCHAR(32) NOT NULL DEFAULT 'btn-accent-solid',
                `button_2_style` VARCHAR(32) NOT NULL DEFAULT 'btn-text-outline',
                `mobile_video_position` VARCHAR(16) NOT NULL DEFAULT 'top',
                `mobile_text_alignment` VARCHAR(16) NOT NULL DEFAULT 'left',
                `mobile_gap` SMALLINT UNSIGNED NOT NULL DEFAULT 24,
                `desktop_video_position` VARCHAR(16) NOT NULL DEFAULT 'right',
                `desktop_text_alignment` VARCHAR(16) NOT NULL DEFAULT 'right',
                `desktop_gap` SMALLINT UNSIGNED NOT NULL DEFAULT 40,
                `surface_background` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `custom_colors` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `background_color` VARCHAR(7) NOT NULL DEFAULT '#ffffff',
                `text_color` VARCHAR(7) NOT NULL DEFAULT '#0a0a0a',
                `accent_color` VARCHAR(7) NOT NULL DEFAULT '#0069a9',
                `padding_top` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                `padding_bottom` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                PRIMARY KEY (`id_ks_videowithtext`),
                KEY `idx_placement_active` (`placement`, `active`, `position`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_videowithtext_lang` (
                `id_ks_videowithtext` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `video_alt` VARCHAR(255) NOT NULL DEFAULT '',
                `subheading` VARCHAR(255) NOT NULL DEFAULT '',
                `heading` VARCHAR(255) NOT NULL DEFAULT '',
                `text` TEXT NULL,
                `button_1_label` VARCHAR(128) NOT NULL DEFAULT '',
                `button_1_link` VARCHAR(255) NOT NULL DEFAULT '',
                `button_2_label` VARCHAR(128) NOT NULL DEFAULT '',
                `button_2_link` VARCHAR(255) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_ks_videowithtext`, `id_lang`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_videowithtext_shop` (
                `id_ks_videowithtext` INT UNSIGNED NOT NULL,
                `id_shop` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_ks_videowithtext`, `id_shop`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        $db = Db::getInstance();

        foreach ($queries as $sql) {
            if (!$db->execute($sql)) {
                return false;
            }
        }

        return true;
    }

    public static function dropTables(): bool
    {
        $prefix = _DB_PREFIX_;
        $db = Db::getInstance();

        return $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_videowithtext_shop`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_videowithtext_lang`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_videowithtext`");
    }

    public static function countAll(): int
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'ks_videowithtext`'
        );
    }

    /**
     * All stored video files and poster image JSON strings, for cleanup on uninstall.
     */
    public static function getAllMedia(): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `video_file`, `poster_image` FROM `' . _DB_PREFIX_ . 'ks_videowithtext`'
        );

        return $rows ?: [];
    }

    // The position of a new block: after the others (positions start at 0).
    public static function getNextPosition(): int
    {
        $max = Db::getInstance()->getValue(
            'SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . 'ks_videowithtext`'
        );

        return $max === false || $max === null ? 0 : (int) $max + 1;
    }

    /**
     * All blocks for the current shop, for the back-office HelperList table.
     */
    public static function getListForShop(int $idShop, int $idLang): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT b.`id_ks_videowithtext`, b.`title`, b.`placement`, b.`target_ids`,
                b.`active`, b.`position`, l.`heading`
            FROM `' . _DB_PREFIX_ . 'ks_videowithtext` b
            INNER JOIN `' . _DB_PREFIX_ . 'ks_videowithtext_shop` bs
                ON bs.`id_ks_videowithtext` = b.`id_ks_videowithtext` AND bs.`id_shop` = ' . (int) $idShop . '
            LEFT JOIN `' . _DB_PREFIX_ . 'ks_videowithtext_lang` l
                ON l.`id_ks_videowithtext` = b.`id_ks_videowithtext` AND l.`id_lang` = ' . (int) $idLang . '
            ORDER BY b.`position` ASC, b.`id_ks_videowithtext` ASC'
        );

        return $rows ?: [];
    }

    /**
     * The shop's active blocks with their content in the given language, ordered by position.
     * The module reads them once per request and picks each hook's blocks from them.
     */
    public static function getActive(int $idShop, int $idLang): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT b.*, l.`video_alt`, l.`subheading`, l.`heading`, l.`text`,
                l.`button_1_label`, l.`button_1_link`, l.`button_2_label`, l.`button_2_link`
            FROM `' . _DB_PREFIX_ . 'ks_videowithtext` b
            INNER JOIN `' . _DB_PREFIX_ . 'ks_videowithtext_shop` bs
                ON bs.`id_ks_videowithtext` = b.`id_ks_videowithtext` AND bs.`id_shop` = ' . (int) $idShop . '
            LEFT JOIN `' . _DB_PREFIX_ . 'ks_videowithtext_lang` l
                ON l.`id_ks_videowithtext` = b.`id_ks_videowithtext` AND l.`id_lang` = ' . (int) $idLang . '
            WHERE b.`active` = 1
            ORDER BY b.`position` ASC, b.`id_ks_videowithtext` ASC'
        );

        return $rows ?: [];
    }

    /**
     * Saves the order of the blocks dragged in the back office list: positions 0, 1, 2... in
     * the order of $ids.
     *
     * @param int[] $ids
     */
    public static function updatePositions(array $ids): bool
    {
        $db = Db::getInstance();
        $result = true;

        foreach (array_values($ids) as $position => $id) {
            $result &= $db->update(
                'ks_videowithtext',
                ['position' => (int) $position],
                '`id_ks_videowithtext` = ' . (int) $id
            );
        }

        return (bool) $result;
    }

    /**
     * Numbers the positions 0, 1, 2... again in their current order, after a block is deleted.
     */
    public static function cleanPositions(): bool
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_ks_videowithtext` FROM `' . _DB_PREFIX_ . 'ks_videowithtext`
            ORDER BY `position` ASC, `id_ks_videowithtext` ASC'
        );

        return self::updatePositions(array_column($rows ?: [], 'id_ks_videowithtext'));
    }

    /**
     * Parses a comma-separated list of positive integers into a normalized string ("5,12").
     */
    public static function normalizeTargetIds(string $raw): string
    {
        $parts = array_filter(array_map('trim', explode(',', $raw)), static fn (string $v): bool => $v !== '');
        $ids = [];

        foreach ($parts as $part) {
            if (ctype_digit($part) && (int) $part > 0) {
                $ids[] = (int) $part;
            }
        }

        return implode(',', array_values(array_unique($ids)));
    }

    /**
     * Whether a block limited to $targetIds ("5,12", or empty for every page) shows on the page
     * of $targetId (a product, category, or CMS page ID).
     */
    public static function matchesTarget(string $targetIds, int $targetId): bool
    {
        $trimmed = trim($targetIds);

        if ($trimmed === '') {
            return true;
        }

        if ($targetId <= 0) {
            return false;
        }

        $allowed = array_map('intval', explode(',', $trimmed));

        return in_array($targetId, $allowed, true);
    }
}
