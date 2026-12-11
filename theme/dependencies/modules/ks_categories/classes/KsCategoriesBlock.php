<?php
/**
 * One KS Categories block (the ks_categories table, with ks_categories_lang for its per-language
 * heading and description, and ks_categories_shop for the shops that show it). Each block holds
 * its ordered list of category IDs, grid/carousel layout and columns, card image ratio, text
 * alignment, product count toggle, colors, spacing, placement (homepage, top or bottom of product,
 * category, or CMS pages, or bottom of every page), optional target IDs, enabled state, and
 * drag-and-drop position.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsCategoriesBlock extends ObjectModel
{
    public $id_ks_categories;
    public $title;
    public $placement = 'home';
    public $target_ids = '';
    public $active = 1;
    public $position = 0;
    public $category_ids = '';
    public $layout = 'grid';
    public $mobile_columns = 2;
    public $desktop_columns = 3;
    public $partial_slide_mobile = 1;
    public $show_navigation = 1;
    public $align_navigation = 1;
    public $show_progress = 1;
    public $image_ratio = 'square';
    public $text_alignment = 'left';
    public $show_product_count = 1;
    public $surface_background = 1;
    public $custom_colors = 0;
    public $background_color = '#f6f6f6';
    public $text_color = '#0a0a0a';
    public $accent_color = '#0069a9';
    public $padding_top = 60;
    public $padding_bottom = 60;

    // Per-language fields (ks_categories_lang)
    public $heading;
    public $text;

    public static $definition = [
        'table' => 'ks_categories',
        'primary' => 'id_ks_categories',
        'multilang' => true,
        'multishop' => true,
        'fields' => [
            'title' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 128],
            'placement' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 32],
            'target_ids' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'category_ids' => ['type' => self::TYPE_STRING, 'validate' => 'isString'],
            'layout' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'mobile_columns' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'desktop_columns' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'partial_slide_mobile' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'show_navigation' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'align_navigation' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'show_progress' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'image_ratio' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'text_alignment' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'show_product_count' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'surface_background' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'custom_colors' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'background_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'text_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'accent_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'padding_top' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'padding_bottom' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],

            'heading' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'text' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'],
        ],
    ];

    public static function installTables(): bool
    {
        $engine = _MYSQL_ENGINE_;
        $prefix = _DB_PREFIX_;

        $queries = [
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_categories` (
                `id_ks_categories` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(128) NOT NULL,
                `placement` VARCHAR(32) NOT NULL DEFAULT 'home',
                `target_ids` VARCHAR(255) NOT NULL DEFAULT '',
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `category_ids` TEXT NULL,
                `layout` VARCHAR(16) NOT NULL DEFAULT 'grid',
                `mobile_columns` TINYINT UNSIGNED NOT NULL DEFAULT 2,
                `desktop_columns` TINYINT UNSIGNED NOT NULL DEFAULT 3,
                `partial_slide_mobile` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `show_navigation` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `align_navigation` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `show_progress` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `image_ratio` VARCHAR(16) NOT NULL DEFAULT 'square',
                `text_alignment` VARCHAR(16) NOT NULL DEFAULT 'left',
                `show_product_count` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `surface_background` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `custom_colors` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `background_color` VARCHAR(7) NOT NULL DEFAULT '#f6f6f6',
                `text_color` VARCHAR(7) NOT NULL DEFAULT '#0a0a0a',
                `accent_color` VARCHAR(7) NOT NULL DEFAULT '#0069a9',
                `padding_top` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                `padding_bottom` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                PRIMARY KEY (`id_ks_categories`),
                KEY `idx_placement_active` (`placement`, `active`, `position`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_categories_lang` (
                `id_ks_categories` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `heading` VARCHAR(255) NOT NULL DEFAULT '',
                `text` TEXT NULL,
                PRIMARY KEY (`id_ks_categories`, `id_lang`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_categories_shop` (
                `id_ks_categories` INT UNSIGNED NOT NULL,
                `id_shop` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_ks_categories`, `id_shop`)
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

        return $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_categories_shop`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_categories_lang`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_categories`");
    }

    public static function countAll(): int
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'ks_categories`'
        );
    }

    public static function getNextPosition(): int
    {
        $max = Db::getInstance()->getValue(
            'SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . 'ks_categories`'
        );

        return $max === false || $max === null ? 0 : (int) $max + 1;
    }

    public static function getListForShop(int $idShop, int $idLang): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT b.`id_ks_categories`, b.`title`, b.`placement`, b.`target_ids`,
                b.`category_ids`, b.`layout`, b.`active`, b.`position`, l.`heading`
            FROM `' . _DB_PREFIX_ . 'ks_categories` b
            INNER JOIN `' . _DB_PREFIX_ . 'ks_categories_shop` bs
                ON bs.`id_ks_categories` = b.`id_ks_categories` AND bs.`id_shop` = ' . (int) $idShop . '
            LEFT JOIN `' . _DB_PREFIX_ . 'ks_categories_lang` l
                ON l.`id_ks_categories` = b.`id_ks_categories` AND l.`id_lang` = ' . (int) $idLang . '
            ORDER BY b.`position` ASC, b.`id_ks_categories` ASC'
        );

        return $rows ?: [];
    }

    public static function getActive(int $idShop, int $idLang): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT b.*, l.`heading`, l.`text`
            FROM `' . _DB_PREFIX_ . 'ks_categories` b
            INNER JOIN `' . _DB_PREFIX_ . 'ks_categories_shop` bs
                ON bs.`id_ks_categories` = b.`id_ks_categories` AND bs.`id_shop` = ' . (int) $idShop . '
            LEFT JOIN `' . _DB_PREFIX_ . 'ks_categories_lang` l
                ON l.`id_ks_categories` = b.`id_ks_categories` AND l.`id_lang` = ' . (int) $idLang . '
            WHERE b.`active` = 1
            ORDER BY b.`position` ASC, b.`id_ks_categories` ASC'
        );

        return $rows ?: [];
    }

    /**
     * @param int[] $ids
     */
    public static function updatePositions(array $ids): bool
    {
        $db = Db::getInstance();
        $result = true;

        foreach (array_values($ids) as $position => $id) {
            $result &= $db->update(
                'ks_categories',
                ['position' => (int) $position],
                '`id_ks_categories` = ' . (int) $id
            );
        }

        return (bool) $result;
    }

    public static function cleanPositions(): bool
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_ks_categories` FROM `' . _DB_PREFIX_ . 'ks_categories`
            ORDER BY `position` ASC, `id_ks_categories` ASC'
        );

        return self::updatePositions(array_column($rows ?: [], 'id_ks_categories'));
    }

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
