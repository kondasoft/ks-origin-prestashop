<?php
/**
 * One KS Hero block (the ks_hero table, with ks_hero_lang for its per-language content and
 * ks_hero_shop for the shops that show it). Each block holds its desktop and mobile images (see
 * KsHeroImage), content and buttons, colors and overlay, layout, spacing, placement (homepage, top
 * or bottom of product, category, or CMS pages, or bottom of every page), the IDs it is limited
 * to, whether it is enabled, and its position, set by dragging in the back office list.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsHeroBlock extends ObjectModel
{
    public $id_ks_hero;
    public $title;
    public $placement = 'home';
    public $target_ids = '';
    public $active = 1;
    public $position = 0;
    public $desktop_image = '';
    public $mobile_image = '';
    public $button_1_style = 'btn-accent-solid';
    public $button_2_style = 'btn-text-solid';
    public $background_color = '#0a0a0a';
    public $text_color = '#ffffff';
    public $accent_color = '#66a5cb';
    public $overlay_color = '#000000';
    public $overlay_opacity = 30;
    public $mobile_content_position = 'center';
    public $mobile_text_alignment = 'center';
    public $mobile_height = 'medium';
    public $desktop_content_position = 'center';
    public $desktop_text_alignment = 'center';
    public $desktop_height = 'medium';
    public $padding_top = 0;
    public $padding_bottom = 0;

    // Per-language fields (ks_hero_lang)
    public $image_alt;
    public $subheading;
    public $heading;
    public $text;
    public $button_1_label;
    public $button_1_link;
    public $button_2_label;
    public $button_2_link;

    public static $definition = [
        'table' => 'ks_hero',
        'primary' => 'id_ks_hero',
        'multilang' => true,
        'multishop' => true,
        'fields' => [
            'title' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 128],
            'placement' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 32],
            'target_ids' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'desktop_image' => ['type' => self::TYPE_STRING, 'validate' => 'isString'],
            'mobile_image' => ['type' => self::TYPE_STRING, 'validate' => 'isString'],
            'button_1_style' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 32],
            'button_2_style' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 32],
            'background_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'text_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'accent_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'overlay_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'overlay_opacity' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'mobile_content_position' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'mobile_text_alignment' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'mobile_height' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'desktop_content_position' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 16],
            'desktop_text_alignment' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'desktop_height' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'padding_top' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'padding_bottom' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],

            'image_alt' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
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
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_hero` (
                `id_ks_hero` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(128) NOT NULL,
                `placement` VARCHAR(32) NOT NULL DEFAULT 'home',
                `target_ids` VARCHAR(255) NOT NULL DEFAULT '',
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `desktop_image` TEXT NULL,
                `mobile_image` TEXT NULL,
                `button_1_style` VARCHAR(32) NOT NULL DEFAULT 'btn-accent-solid',
                `button_2_style` VARCHAR(32) NOT NULL DEFAULT 'btn-text-solid',
                `background_color` VARCHAR(7) NOT NULL DEFAULT '#0a0a0a',
                `text_color` VARCHAR(7) NOT NULL DEFAULT '#ffffff',
                `accent_color` VARCHAR(7) NOT NULL DEFAULT '#66a5cb',
                `overlay_color` VARCHAR(7) NOT NULL DEFAULT '#000000',
                `overlay_opacity` TINYINT UNSIGNED NOT NULL DEFAULT 30,
                `mobile_content_position` VARCHAR(16) NOT NULL DEFAULT 'center',
                `mobile_text_alignment` VARCHAR(16) NOT NULL DEFAULT 'center',
                `mobile_height` VARCHAR(16) NOT NULL DEFAULT 'medium',
                `desktop_content_position` VARCHAR(16) NOT NULL DEFAULT 'center',
                `desktop_text_alignment` VARCHAR(16) NOT NULL DEFAULT 'center',
                `desktop_height` VARCHAR(16) NOT NULL DEFAULT 'medium',
                `padding_top` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `padding_bottom` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id_ks_hero`),
                KEY `idx_placement_active` (`placement`, `active`, `position`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_hero_lang` (
                `id_ks_hero` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `image_alt` VARCHAR(255) NOT NULL DEFAULT '',
                `subheading` VARCHAR(255) NOT NULL DEFAULT '',
                `heading` VARCHAR(255) NOT NULL DEFAULT '',
                `text` TEXT NULL,
                `button_1_label` VARCHAR(128) NOT NULL DEFAULT '',
                `button_1_link` VARCHAR(255) NOT NULL DEFAULT '',
                `button_2_label` VARCHAR(128) NOT NULL DEFAULT '',
                `button_2_link` VARCHAR(255) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_ks_hero`, `id_lang`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_hero_shop` (
                `id_ks_hero` INT UNSIGNED NOT NULL,
                `id_shop` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_ks_hero`, `id_shop`)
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

        return $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_hero_shop`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_hero_lang`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_hero`");
    }

    public static function countAll(): int
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'ks_hero`'
        );
    }

    // Every block's stored images (desktop and mobile), for uninstall.
    public static function getAllImages(): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `desktop_image`, `mobile_image` FROM `' . _DB_PREFIX_ . 'ks_hero`'
        );
        $images = [];

        foreach ($rows ?: [] as $row) {
            $images[] = (string) $row['desktop_image'];
            $images[] = (string) $row['mobile_image'];
        }

        return array_values(array_filter($images, static fn (string $image): bool => $image !== ''));
    }

    // The position of a new block: after the others (positions start at 0).
    public static function getNextPosition(): int
    {
        $max = Db::getInstance()->getValue(
            'SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . 'ks_hero`'
        );

        return $max === false || $max === null ? 0 : (int) $max + 1;
    }

    /**
     * All blocks for the current shop, for the back-office HelperList table.
     */
    public static function getListForShop(int $idShop, int $idLang): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT b.`id_ks_hero`, b.`title`, b.`placement`, b.`target_ids`,
                b.`active`, b.`position`, l.`heading`
            FROM `' . _DB_PREFIX_ . 'ks_hero` b
            INNER JOIN `' . _DB_PREFIX_ . 'ks_hero_shop` bs
                ON bs.`id_ks_hero` = b.`id_ks_hero` AND bs.`id_shop` = ' . (int) $idShop . '
            LEFT JOIN `' . _DB_PREFIX_ . 'ks_hero_lang` l
                ON l.`id_ks_hero` = b.`id_ks_hero` AND l.`id_lang` = ' . (int) $idLang . '
            ORDER BY b.`position` ASC, b.`id_ks_hero` ASC'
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
            'SELECT b.*, l.`image_alt`, l.`subheading`, l.`heading`, l.`text`,
                l.`button_1_label`, l.`button_1_link`, l.`button_2_label`, l.`button_2_link`
            FROM `' . _DB_PREFIX_ . 'ks_hero` b
            INNER JOIN `' . _DB_PREFIX_ . 'ks_hero_shop` bs
                ON bs.`id_ks_hero` = b.`id_ks_hero` AND bs.`id_shop` = ' . (int) $idShop . '
            LEFT JOIN `' . _DB_PREFIX_ . 'ks_hero_lang` l
                ON l.`id_ks_hero` = b.`id_ks_hero` AND l.`id_lang` = ' . (int) $idLang . '
            WHERE b.`active` = 1
            ORDER BY b.`position` ASC, b.`id_ks_hero` ASC'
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
                'ks_hero',
                ['position' => (int) $position],
                '`id_ks_hero` = ' . (int) $id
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
            'SELECT `id_ks_hero` FROM `' . _DB_PREFIX_ . 'ks_hero`
            ORDER BY `position` ASC, `id_ks_hero` ASC'
        );

        return self::updatePositions(array_column($rows ?: [], 'id_ks_hero'));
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
