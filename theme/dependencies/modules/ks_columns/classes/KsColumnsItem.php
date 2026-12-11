<?php
/**
 * One column item inside a KS Columns section block (the ks_columns_item and ks_columns_item_lang
 * tables). Each column has an optional built-in icon or uploaded image (KsColumnsImage), a
 * per-language heading, rich text, and optional button, plus its enabled flag and position inside
 * its parent block.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsColumnsItem extends ObjectModel
{
    public $id_ks_columns_item;
    public $id_ks_columns;
    public $active = 1;
    public $position = 0;
    public $icon = 'none';
    public $image = '';
    public $button_style = 'btn-text-outline';

    // Per-language fields (ks_columns_item_lang)
    public $image_alt;
    public $heading;
    public $text;
    public $button_label;
    public $button_link;

    public static $definition = [
        'table' => 'ks_columns_item',
        'primary' => 'id_ks_columns_item',
        'multilang' => true,
        'fields' => [
            'id_ks_columns' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'icon' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 32],
            'image' => ['type' => self::TYPE_STRING, 'validate' => 'isString'],
            'button_style' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 32],

            'image_alt' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'heading' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'text' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'],
            'button_label' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 128],
            'button_link' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isString', 'size' => 255],
        ],
    ];

    public static function installTables(): bool
    {
        $engine = _MYSQL_ENGINE_;
        $prefix = _DB_PREFIX_;

        $queries = [
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_columns_item` (
                `id_ks_columns_item` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_ks_columns` INT UNSIGNED NOT NULL,
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `icon` VARCHAR(32) NOT NULL DEFAULT 'none',
                `image` TEXT NULL,
                `button_style` VARCHAR(32) NOT NULL DEFAULT 'btn-text-outline',
                PRIMARY KEY (`id_ks_columns_item`),
                KEY `block_active_position` (`id_ks_columns`, `active`, `position`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `{$prefix}ks_columns_item_lang` (
                `id_ks_columns_item` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `image_alt` VARCHAR(255) NOT NULL DEFAULT '',
                `heading` VARCHAR(255) NOT NULL DEFAULT '',
                `text` TEXT NULL,
                `button_label` VARCHAR(128) NOT NULL DEFAULT '',
                `button_link` VARCHAR(255) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_ks_columns_item`, `id_lang`)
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

        return $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_columns_item_lang`")
            && $db->execute("DROP TABLE IF EXISTS `{$prefix}ks_columns_item`");
    }

    public static function getNextPosition(int $idBlock): int
    {
        $max = Db::getInstance()->getValue(
            'SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . 'ks_columns_item` WHERE `id_ks_columns` = ' . (int) $idBlock
        );

        return $max === false || $max === null ? 0 : ((int) $max + 1);
    }

    /**
     * Rows for a block's back office items list.
     */
    public static function getListRows(int $idBlock, int $idLang): array
    {
        $prefix = _DB_PREFIX_;
        $sql = 'SELECT i.`id_ks_columns_item`, i.`id_ks_columns`, i.`active`, i.`position`, i.`icon`, i.`image`,
                il.`heading`, il.`button_label`
            FROM `' . $prefix . 'ks_columns_item` i
            LEFT JOIN `' . $prefix . 'ks_columns_item_lang` il
                ON il.`id_ks_columns_item` = i.`id_ks_columns_item` AND il.`id_lang` = ' . (int) $idLang . '
            WHERE i.`id_ks_columns` = ' . (int) $idBlock . '
            ORDER BY i.`position` ASC, i.`id_ks_columns_item` ASC';

        return Db::getInstance()->executeS($sql) ?: [];
    }

    /**
     * Active column items for one or more blocks, grouped by id_ks_columns, in display order.
     */
    public static function getActiveForBlocks(array $blockIds, int $idLang): array
    {
        $blockIds = array_values(array_unique(array_filter(array_map('intval', $blockIds))));

        if (!$blockIds) {
            return [];
        }

        $prefix = _DB_PREFIX_;
        $sql = 'SELECT i.*, il.`image_alt`, il.`heading`, il.`text`, il.`button_label`, il.`button_link`
            FROM `' . $prefix . 'ks_columns_item` i
            LEFT JOIN `' . $prefix . 'ks_columns_item_lang` il
                ON il.`id_ks_columns_item` = i.`id_ks_columns_item` AND il.`id_lang` = ' . (int) $idLang . '
            WHERE i.`id_ks_columns` IN (' . implode(',', $blockIds) . ')
                AND i.`active` = 1
            ORDER BY i.`position` ASC, i.`id_ks_columns_item` ASC';

        $rows = Db::getInstance()->executeS($sql) ?: [];
        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(int) $row['id_ks_columns']][] = $row;
        }

        return $grouped;
    }

    /**
     * Every stored image JSON string for one block (or all blocks when $idBlock is 0).
     */
    public static function getAllImages(int $idBlock = 0): array
    {
        $sql = 'SELECT `image` FROM `' . _DB_PREFIX_ . 'ks_columns_item` WHERE `image` IS NOT NULL AND `image` != \'\'';

        if ($idBlock > 0) {
            $sql .= ' AND `id_ks_columns` = ' . (int) $idBlock;
        }

        $rows = Db::getInstance()->executeS($sql) ?: [];

        return array_column($rows, 'image');
    }

    /**
     * Deletes every column item (and its image files) belonging to one block.
     */
    public static function deleteByBlock(int $idBlock): void
    {
        foreach (self::getAllImages($idBlock) as $rawImage) {
            KsColumnsImage::delete(KsColumnsImage::parse($rawImage));
        }

        $prefix = _DB_PREFIX_;
        $db = Db::getInstance();

        $db->execute(
            'DELETE il FROM `' . $prefix . 'ks_columns_item_lang` il
            INNER JOIN `' . $prefix . 'ks_columns_item` i ON i.`id_ks_columns_item` = il.`id_ks_columns_item`
            WHERE i.`id_ks_columns` = ' . (int) $idBlock
        );
        $db->execute('DELETE FROM `' . $prefix . 'ks_columns_item` WHERE `id_ks_columns` = ' . (int) $idBlock);
    }

    /**
     * Saves the order from a drag-and-drop list update ($ids in their new order) inside one block.
     */
    public static function updatePositions(int $idBlock, array $ids): bool
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($idBlock <= 0 || !$ids) {
            return false;
        }

        $db = Db::getInstance();

        foreach ($ids as $position => $id) {
            $ok = $db->update(
                'ks_columns_item',
                ['position' => (int) $position],
                '`id_ks_columns_item` = ' . (int) $id . ' AND `id_ks_columns` = ' . (int) $idBlock
            );

            if (!$ok) {
                return false;
            }
        }

        return true;
    }

    /**
     * Compacts positions to 0, 1, 2… inside one block after a delete.
     */
    public static function cleanPositions(int $idBlock): void
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_ks_columns_item` FROM `' . _DB_PREFIX_ . 'ks_columns_item`
            WHERE `id_ks_columns` = ' . (int) $idBlock . '
            ORDER BY `position` ASC, `id_ks_columns_item` ASC'
        ) ?: [];

        if ($rows) {
            self::updatePositions($idBlock, array_column($rows, 'id_ks_columns_item'));
        }
    }
}
