<?php
/**
 * One KS Rich text block (the ks_richtext table, with ks_richtext_lang for its per-language
 * content and buttons and ks_richtext_shop for the shops that show it). Each block holds an
 * optional subheading, heading, rich text, up to two buttons, container width, text alignment,
 * colors, spacing, placement (homepage, top or bottom of product, category, or CMS pages, or
 * bottom of every page), optional target IDs, active flag, and position.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsRichTextBlock extends ObjectModel
{
    public $id_ks_richtext;
    public $title;
    public $placement = 'home';
    public $target_ids = '';
    public $active = 1;
    public $position = 0;
    public $container_width = 'content';
    public $mobile_text_alignment = 'center';
    public $desktop_text_alignment = 'center';
    public $button_1_style = 'btn-accent-solid';
    public $button_2_style = 'btn-text-outline';
    public $surface_background = 0;
    public $custom_colors = 0;
    public $background_color = '#ffffff';
    public $text_color = '#0a0a0a';
    public $accent_color = '#0069a9';
    public $padding_top = 60;
    public $padding_bottom = 60;

    // Per-language fields (ks_richtext_lang)
    public $subheading;
    public $heading;
    public $text;
    public $button_1_label;
    public $button_1_link;
    public $button_2_label;
    public $button_2_link;

    public static $definition = [
        'table' => 'ks_richtext',
        'primary' => 'id_ks_richtext',
        'multilang' => true,
        'multishop' => true,
        'fields' => [
            'title' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 128],
            'placement' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 32],
            'target_ids' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'container_width' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'mobile_text_alignment' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'desktop_text_alignment' => ['type' => self::TYPE_STRING, 'validate' => 'isConfigName', 'size' => 16],
            'button_1_style' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 32],
            'button_2_style' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 32],
            'surface_background' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'custom_colors' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'background_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'text_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'accent_color' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 7],
            'padding_top' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'padding_bottom' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],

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
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_richtext` (
                `id_ks_richtext` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(128) NOT NULL,
                `placement` VARCHAR(32) NOT NULL DEFAULT 'home',
                `target_ids` VARCHAR(255) NOT NULL DEFAULT '',
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `container_width` VARCHAR(16) NOT NULL DEFAULT 'content',
                `mobile_text_alignment` VARCHAR(16) NOT NULL DEFAULT 'center',
                `desktop_text_alignment` VARCHAR(16) NOT NULL DEFAULT 'center',
                `button_1_style` VARCHAR(32) NOT NULL DEFAULT 'btn-accent-solid',
                `button_2_style` VARCHAR(32) NOT NULL DEFAULT 'btn-text-outline',
                `surface_background` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `custom_colors` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `background_color` VARCHAR(7) NOT NULL DEFAULT '#ffffff',
                `text_color` VARCHAR(7) NOT NULL DEFAULT '#0a0a0a',
                `accent_color` VARCHAR(7) NOT NULL DEFAULT '#0069a9',
                `padding_top` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                `padding_bottom` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
                PRIMARY KEY (`id_ks_richtext`),
                KEY `active_position` (`active`, `position`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_richtext_lang` (
                `id_ks_richtext` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `subheading` VARCHAR(255) NOT NULL DEFAULT '',
                `heading` VARCHAR(255) NOT NULL DEFAULT '',
                `text` TEXT NULL,
                `button_1_label` VARCHAR(128) NOT NULL DEFAULT '',
                `button_1_link` VARCHAR(255) NOT NULL DEFAULT '',
                `button_2_label` VARCHAR(128) NOT NULL DEFAULT '',
                `button_2_link` VARCHAR(255) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_ks_richtext`, `id_lang`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_richtext_shop` (
                `id_ks_richtext` INT UNSIGNED NOT NULL,
                `id_shop` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_ks_richtext`, `id_shop`),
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

        return $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_richtext_shop`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_richtext_lang`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_richtext`");
    }

    public static function getNextPosition(): int
    {
        $max = Db::getInstance()->getValue('SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . 'ks_richtext`');

        return $max === false || $max === null ? 0 : ((int) $max + 1);
    }

    public static function getListRows(int $idLang, array $shopIds): array
    {
        $shopIds = array_values(array_filter(array_map('intval', $shopIds)));
        $prefix = _DB_PREFIX_;

        $sql = 'SELECT b.`id_ks_richtext`, b.`title`, b.`placement`, b.`target_ids`, b.`active`, b.`position`,
                bl.`heading`
            FROM `' . $prefix . 'ks_richtext` b
            LEFT JOIN `' . $prefix . 'ks_richtext_lang` bl
                ON bl.`id_ks_richtext` = b.`id_ks_richtext` AND bl.`id_lang` = ' . (int) $idLang;

        if ($shopIds) {
            $sql .= ' INNER JOIN `' . $prefix . 'ks_richtext_shop` bs
                ON bs.`id_ks_richtext` = b.`id_ks_richtext`
                AND bs.`id_shop` IN (' . implode(',', $shopIds) . ')';
        }

        $sql .= ' GROUP BY b.`id_ks_richtext` ORDER BY b.`position` ASC, b.`id_ks_richtext` ASC';

        return Db::getInstance()->executeS($sql) ?: [];
    }

    public static function getActiveForShop(int $idShop, int $idLang): array
    {
        $prefix = _DB_PREFIX_;
        $sql = 'SELECT b.*, bl.`subheading`, bl.`heading`, bl.`text`,
                bl.`button_1_label`, bl.`button_1_link`, bl.`button_2_label`, bl.`button_2_link`
            FROM `' . $prefix . 'ks_richtext` b
            INNER JOIN `' . $prefix . 'ks_richtext_shop` bs
                ON bs.`id_ks_richtext` = b.`id_ks_richtext` AND bs.`id_shop` = ' . (int) $idShop . '
            LEFT JOIN `' . $prefix . 'ks_richtext_lang` bl
                ON bl.`id_ks_richtext` = b.`id_ks_richtext` AND bl.`id_lang` = ' . (int) $idLang . '
            WHERE b.`active` = 1
            ORDER BY b.`position` ASC, b.`id_ks_richtext` ASC';

        return Db::getInstance()->executeS($sql) ?: [];
    }

    public static function updatePositions(array $ids): bool
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if (!$ids) {
            return false;
        }

        $db = Db::getInstance();

        foreach ($ids as $position => $id) {
            $ok = $db->update(
                'ks_richtext',
                ['position' => (int) $position],
                '`id_ks_richtext` = ' . (int) $id
            );

            if (!$ok) {
                return false;
            }
        }

        return true;
    }

    public static function cleanPositions(): void
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_ks_richtext` FROM `' . _DB_PREFIX_ . 'ks_richtext` ORDER BY `position` ASC, `id_ks_richtext` ASC'
        ) ?: [];

        if ($rows) {
            self::updatePositions(array_column($rows, 'id_ks_richtext'));
        }
    }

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

    public static function normalizeTargetIds(string $raw): string
    {
        return implode(', ', self::parseTargetIds($raw));
    }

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
