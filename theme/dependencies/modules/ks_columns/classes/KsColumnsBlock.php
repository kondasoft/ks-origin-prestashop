<?php
/**
 * One KS Columns section block (the ks_columns table, with ks_columns_lang for its per-language
 * header and ks_columns_shop for the shops that show it). Each block holds its grid and card
 * layout, colors, spacing, placement (homepage, top or bottom of product, category, or CMS pages,
 * or bottom of every page), the IDs it is limited to, whether it is enabled, and its position, set
 * by dragging in the back office list. Its column items live in KsColumnsItem.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsColumnsBlock extends ObjectModel
{
    public $id_ks_columns;
    public $title;
    public $placement = 'home';
    public $target_ids = '';
    public $active = 1;
    public $position = 0;
    public $card_layout = 'horizontal';
    public $icon_size = 28;
    public $image_ratio = 'adapt';
    public $mobile_columns = 1;
    public $mobile_scroll = 0;
    public $mobile_text_alignment = 'left';
    public $mobile_gap = 16;
    public $desktop_columns = 3;
    public $desktop_text_alignment = 'left';
    public $desktop_gap = 24;
    public $surface_background = 0;
    public $column_surface_background = 1;
    public $custom_colors = 0;
    public $background_color = '#ffffff';
    public $column_background_color = '#f6f6f6';
    public $text_color = '#0a0a0a';
    public $accent_color = '#0069a9';
    public $padding_top = 60;
    public $padding_bottom = 60;

    // Per-language fields (ks_columns_lang)
    public $subheading;
    public $heading;
    public $text;

    public static $definition = [
        'table' => 'ks_columns',
        'primary' => 'id_ks_columns',
        'multilang' => true,
        'multishop' => true,
        'fields' => [
            'title' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 128],
            'placement' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 32],
            'target_ids' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'card_layout' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'icon_size' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'image_ratio' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'mobile_columns' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'mobile_scroll' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'mobile_text_alignment' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'mobile_gap' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'desktop_columns' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'desktop_text_alignment' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'desktop_gap' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'surface_background' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'column_surface_background' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'custom_colors' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'background_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'column_background_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'text_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'accent_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'padding_top' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'padding_bottom' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],

            'subheading' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'heading' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'text' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'],
        ],
    ];

    public static function installTables(): bool
    {
        $engine = _MYSQL_ENGINE_;
        $prefix = _DB_PREFIX_;

        $queries = [
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_columns` (
                `id_ks_columns` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(128) NOT NULL,
                `placement` VARCHAR(32) NOT NULL DEFAULT 'home',
                `target_ids` VARCHAR(255) NOT NULL DEFAULT '',
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `card_layout` VARCHAR(16) NOT NULL DEFAULT 'horizontal',
                `icon_size` TINYINT UNSIGNED NOT NULL DEFAULT 28,
                `image_ratio` VARCHAR(16) NOT NULL DEFAULT 'adapt',
                `mobile_columns` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `mobile_scroll` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `mobile_text_alignment` VARCHAR(16) NOT NULL DEFAULT 'left',
                `mobile_gap` SMALLINT UNSIGNED NOT NULL DEFAULT 16,
                `desktop_columns` TINYINT UNSIGNED NOT NULL DEFAULT 3,
                `desktop_text_alignment` VARCHAR(16) NOT NULL DEFAULT 'left',
                `desktop_gap` SMALLINT UNSIGNED NOT NULL DEFAULT 24,
                `surface_background` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `column_surface_background` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `custom_colors` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `background_color` VARCHAR(7) NOT NULL DEFAULT '#ffffff',
                `column_background_color` VARCHAR(7) NOT NULL DEFAULT '#f6f6f6',
                `text_color` VARCHAR(7) NOT NULL DEFAULT '#0a0a0a',
                `accent_color` VARCHAR(7) NOT NULL DEFAULT '#0069a9',
                `padding_top` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                `padding_bottom` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                PRIMARY KEY (`id_ks_columns`),
                KEY `active_position` (`active`, `position`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_columns_lang` (
                `id_ks_columns` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `subheading` VARCHAR(255) NOT NULL DEFAULT '',
                `heading` VARCHAR(255) NOT NULL DEFAULT '',
                `text` TEXT NULL,
                PRIMARY KEY (`id_ks_columns`, `id_lang`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_columns_shop` (
                `id_ks_columns` INT UNSIGNED NOT NULL,
                `id_shop` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_ks_columns`, `id_shop`),
                KEY `id_shop` (`id_shop`)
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

        return $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_columns_shop`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_columns_lang`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_columns`");
    }

    public static function countAll(): int
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'ks_columns`');
    }

    public static function getNextPosition(): int
    {
        $max = Db::getInstance()->getValue('SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . 'ks_columns`');

        return $max === false || $max === null ? 0 : ((int) $max + 1);
    }

    /**
     * Rows for the back office list in the current shop context, with the count of column items.
     */
    public static function getListRows(int $idLang, array $shopIds): array
    {
        $shopIds = array_values(array_filter(array_map('intval', $shopIds)));
        $prefix = _DB_PREFIX_;

        $sql = 'SELECT b.`id_ks_columns`, b.`title`, b.`placement`, b.`target_ids`, b.`active`, b.`position`,
                bl.`heading`,
                (SELECT COUNT(*) FROM `' . $prefix . 'ks_columns_item` i WHERE i.`id_ks_columns` = b.`id_ks_columns`) AS `items_count`
            FROM `' . $prefix . 'ks_columns` b
            LEFT JOIN `' . $prefix . 'ks_columns_lang` bl
                ON bl.`id_ks_columns` = b.`id_ks_columns` AND bl.`id_lang` = ' . (int) $idLang;

        if ($shopIds) {
            $sql .= ' INNER JOIN `' . $prefix . 'ks_columns_shop` bs
                ON bs.`id_ks_columns` = b.`id_ks_columns`
                AND bs.`id_shop` IN (' . implode(',', $shopIds) . ')';
        }

        $sql .= ' GROUP BY b.`id_ks_columns` ORDER BY b.`position` ASC, b.`id_ks_columns` ASC';

        return Db::getInstance()->executeS($sql) ?: [];
    }

    /**
     * Active blocks for one shop and language, in their display order.
     */
    public static function getActiveForShop(int $idShop, int $idLang): array
    {
        $prefix = _DB_PREFIX_;
        $sql = 'SELECT b.*, bl.`subheading`, bl.`heading`, bl.`text`
            FROM `' . $prefix . 'ks_columns` b
            INNER JOIN `' . $prefix . 'ks_columns_shop` bs
                ON bs.`id_ks_columns` = b.`id_ks_columns` AND bs.`id_shop` = ' . (int) $idShop . '
            LEFT JOIN `' . $prefix . 'ks_columns_lang` bl
                ON bl.`id_ks_columns` = b.`id_ks_columns` AND bl.`id_lang` = ' . (int) $idLang . '
            WHERE b.`active` = 1
            ORDER BY b.`position` ASC, b.`id_ks_columns` ASC';

        return Db::getInstance()->executeS($sql) ?: [];
    }

    /**
     * Saves the order from a drag-and-drop list update ($ids in their new order).
     */
    public static function updatePositions(array $ids): bool
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if (!$ids) {
            return false;
        }

        $db = Db::getInstance();

        foreach ($ids as $position => $id) {
            $ok = $db->update(
                'ks_columns',
                ['position' => (int) $position],
                '`id_ks_columns` = ' . (int) $id
            );

            if (!$ok) {
                return false;
            }
        }

        return true;
    }

    /**
     * Compacts positions to 0, 1, 2… after a delete.
     */
    public static function cleanPositions(): void
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_ks_columns` FROM `' . _DB_PREFIX_ . 'ks_columns` ORDER BY `position` ASC, `id_ks_columns` ASC'
        ) ?: [];

        if ($rows) {
            self::updatePositions(array_column($rows, 'id_ks_columns'));
        }
    }

    /**
     * Parses a comma-separated list of positive IDs (target_ids).
     */
    public static function parseTargetIds(string $raw): array
    {
        $ids = [];

        foreach (preg_split('/[\s,]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            if (ctype_digit($part) && (int) $part > 0) {
                $ids[] = (int) $part;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Normalizes a target_ids string to comma-separated positive integers.
     */
    public static function normalizeTargetIds(string $raw): string
    {
        return implode(', ', self::parseTargetIds($raw));
    }

    /**
     * Whether a block matches the current page's ID (empty target_ids matches every page).
     */
    public static function matchesTargetId(array $row, int $pageId): bool
    {
        $ids = self::parseTargetIds((string) ($row['target_ids'] ?? ''));

        if (!$ids) {
            return true;
        }

        return $pageId > 0 && in_array($pageId, $ids, true);
    }

    public static function isSafeLink(string $url): bool
    {
        if ($url === '') {
            return true;
        }

        return (bool) preg_match('#^(https?://|/)#i', $url);
    }

    public static function isHexColor(string $color): bool
    {
        return (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $color);
    }

    public static function hexToRgb(string $hex): string
    {
        $hex = ltrim($hex, '#');

        return sprintf(
            '%d %d %d',
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2))
        );
    }
}
