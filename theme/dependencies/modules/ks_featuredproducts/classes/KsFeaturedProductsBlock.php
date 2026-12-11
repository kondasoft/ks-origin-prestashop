<?php
/**
 * One KS Featured Products block (the ks_featuredproducts table, with ks_featuredproducts_lang for
 * its per-language heading, description, and View all label, and ks_featuredproducts_shop for the
 * shops that show it). Each block holds its chosen category, product count, sort order, carousel
 * or grid layout and options, View all button settings, colors, spacing, placement (homepage, top
 * or bottom of product, category, or CMS pages, or bottom of every page), optional target IDs,
 * enabled state, and drag-and-drop position.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsFeaturedProductsBlock extends ObjectModel
{
    public $id_ks_featuredproducts;
    public $title;
    public $placement = 'home';
    public $target_ids = '';
    public $active = 1;
    public $position = 0;
    public $id_category = 0;
    public $product_count = 8;
    public $sort_order = 'position';
    public $layout = 'carousel';
    public $mobile_columns = 2;
    public $desktop_columns = 4;
    public $partial_slide_mobile = 1;
    public $show_navigation = 1;
    public $align_navigation = 1;
    public $show_progress = 1;
    public $show_view_all = 1;
    public $view_all_style = 'btn-text-outline';
    public $view_all_size = 'btn-md';
    public $surface_background = 0;
    public $custom_colors = 0;
    public $background_color = '#ffffff';
    public $text_color = '#0a0a0a';
    public $accent_color = '#0069a9';
    public $padding_top = 60;
    public $padding_bottom = 60;

    // Per-language fields (ks_featuredproducts_lang)
    public $heading;
    public $text;
    public $view_all_label;

    public static $definition = [
        'table' => 'ks_featuredproducts',
        'primary' => 'id_ks_featuredproducts',
        'multilang' => true,
        'multishop' => true,
        'fields' => [
            'title' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 128],
            'placement' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 32],
            'target_ids' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'id_category' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'product_count' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'sort_order' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'layout' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'mobile_columns' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'desktop_columns' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'partial_slide_mobile' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'show_navigation' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'align_navigation' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'show_progress' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'show_view_all' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'view_all_style' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 32],
            'view_all_size' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 16],
            'surface_background' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'custom_colors' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'background_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'text_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'accent_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'padding_top' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'padding_bottom' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],

            'heading' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'text' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'],
            'view_all_label' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 128],
        ],
    ];

    public static function installTables(): bool
    {
        $engine = _MYSQL_ENGINE_;
        $prefix = _DB_PREFIX_;

        $queries = [
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_featuredproducts` (
                `id_ks_featuredproducts` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(128) NOT NULL,
                `placement` VARCHAR(32) NOT NULL DEFAULT 'home',
                `target_ids` VARCHAR(255) NOT NULL DEFAULT '',
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_category` INT UNSIGNED NOT NULL DEFAULT 0,
                `product_count` SMALLINT UNSIGNED NOT NULL DEFAULT 8,
                `sort_order` VARCHAR(16) NOT NULL DEFAULT 'position',
                `layout` VARCHAR(16) NOT NULL DEFAULT 'carousel',
                `mobile_columns` TINYINT UNSIGNED NOT NULL DEFAULT 2,
                `desktop_columns` TINYINT UNSIGNED NOT NULL DEFAULT 4,
                `partial_slide_mobile` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `show_navigation` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `align_navigation` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `show_progress` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `show_view_all` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `view_all_style` VARCHAR(32) NOT NULL DEFAULT 'btn-text-outline',
                `view_all_size` VARCHAR(16) NOT NULL DEFAULT 'btn-md',
                `surface_background` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `custom_colors` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `background_color` VARCHAR(7) NOT NULL DEFAULT '#ffffff',
                `text_color` VARCHAR(7) NOT NULL DEFAULT '#0a0a0a',
                `accent_color` VARCHAR(7) NOT NULL DEFAULT '#0069a9',
                `padding_top` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                `padding_bottom` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                PRIMARY KEY (`id_ks_featuredproducts`),
                KEY `idx_placement_active` (`placement`, `active`, `position`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_featuredproducts_lang` (
                `id_ks_featuredproducts` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `heading` VARCHAR(255) NOT NULL DEFAULT '',
                `text` TEXT NULL,
                `view_all_label` VARCHAR(128) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_ks_featuredproducts`, `id_lang`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_featuredproducts_shop` (
                `id_ks_featuredproducts` INT UNSIGNED NOT NULL,
                `id_shop` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_ks_featuredproducts`, `id_shop`)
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

        return $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_featuredproducts_shop`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_featuredproducts_lang`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_featuredproducts`");
    }

    public static function countAll(): int
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'ks_featuredproducts`'
        );
    }

    // The position of a new block: after the others (positions start at 0).
    public static function getNextPosition(): int
    {
        $max = Db::getInstance()->getValue(
            'SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . 'ks_featuredproducts`'
        );

        return $max === false || $max === null ? 0 : (int) $max + 1;
    }

    /**
     * All blocks for the current shop, for the back-office HelperList table.
     */
    public static function getListForShop(int $idShop, int $idLang): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT b.`id_ks_featuredproducts`, b.`title`, b.`placement`, b.`target_ids`,
                b.`id_category`, b.`layout`, b.`active`, b.`position`, l.`heading`,
                cl.`name` AS `category_name`
            FROM `' . _DB_PREFIX_ . 'ks_featuredproducts` b
            INNER JOIN `' . _DB_PREFIX_ . 'ks_featuredproducts_shop` bs
                ON bs.`id_ks_featuredproducts` = b.`id_ks_featuredproducts` AND bs.`id_shop` = ' . (int) $idShop . '
            LEFT JOIN `' . _DB_PREFIX_ . 'ks_featuredproducts_lang` l
                ON l.`id_ks_featuredproducts` = b.`id_ks_featuredproducts` AND l.`id_lang` = ' . (int) $idLang . '
            LEFT JOIN `' . _DB_PREFIX_ . 'category_lang` cl
                ON cl.`id_category` = b.`id_category` AND cl.`id_lang` = ' . (int) $idLang . ' AND cl.`id_shop` = ' . (int) $idShop . '
            ORDER BY b.`position` ASC, b.`id_ks_featuredproducts` ASC'
        );

        return $rows ?: [];
    }

    /**
     * The shop's active blocks with their content in the given language, ordered by position.
     */
    public static function getActive(int $idShop, int $idLang): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT b.*, l.`heading`, l.`text`, l.`view_all_label`
            FROM `' . _DB_PREFIX_ . 'ks_featuredproducts` b
            INNER JOIN `' . _DB_PREFIX_ . 'ks_featuredproducts_shop` bs
                ON bs.`id_ks_featuredproducts` = b.`id_ks_featuredproducts` AND bs.`id_shop` = ' . (int) $idShop . '
            LEFT JOIN `' . _DB_PREFIX_ . 'ks_featuredproducts_lang` l
                ON l.`id_ks_featuredproducts` = b.`id_ks_featuredproducts` AND l.`id_lang` = ' . (int) $idLang . '
            WHERE b.`active` = 1
            ORDER BY b.`position` ASC, b.`id_ks_featuredproducts` ASC'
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
                'ks_featuredproducts',
                ['position' => (int) $position],
                '`id_ks_featuredproducts` = ' . (int) $id
            );
        }

        return (bool) $result;
    }

    public static function cleanPositions(): bool
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_ks_featuredproducts` FROM `' . _DB_PREFIX_ . 'ks_featuredproducts`
            ORDER BY `position` ASC, `id_ks_featuredproducts` ASC'
        );

        return self::updatePositions(array_column($rows ?: [], 'id_ks_featuredproducts'));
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
