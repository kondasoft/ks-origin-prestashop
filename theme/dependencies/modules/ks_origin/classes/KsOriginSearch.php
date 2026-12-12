<?php
/**
 * Category and CMS title matches for the search drawer. Product search and its total stay
 * with the search controller. Only the predictive listing template requests this widget.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginSearch
{
    public const WIDGET_HOOK = 'ksOriginSearch';

    public static function getVariables(Context $context): array
    {
        $settings = KsOriginSearchSettings::getVariables();
        $query = Tools::getValue('s');
        $query = is_string($query) ? trim($query) : '';
        if (!$settings['enabled'] || mb_strlen($query) < $settings['min_length']) {
            return ['search_categories' => [], 'search_pages' => []];
        }

        return [
            'search_categories' => $settings['show_categories']
                ? self::categories($context, $query, $settings['max_categories'])
                : [],
            'search_pages' => $settings['show_pages']
                ? self::pages($context, $query, $settings['max_pages'])
                : [],
        ];
    }

    private static function categories(Context $context, string $query, int $limit): array
    {
        $shop = (int) $context->shop->id;
        $lang = (int) $context->language->id;
        // Apply the group check before limiting results, including for parent names.
        $access = '';
        if (Group::isFeatureActive()) {
            $groups = $context->customer->id ? $context->customer->getGroups() : [Group::getCurrent()->id];
            if (!$groups) {
                return [];
            }
            $access = ' AND %s.id_category IN (SELECT id_category FROM ' . _DB_PREFIX_
                . 'category_group WHERE id_group IN (' . implode(',', array_map('intval', $groups)) . '))';
        }

        // LOCATE treats % and _ literally. Prefer exact names, then names starting with the query.
        $position = "LOCATE('" . pSQL($query) . "', l.name)";
        $sql = (new DbQuery())
            ->select('c.id_category, l.name, l.link_rewrite, pl.name AS parent_name')
            ->from('category', 'c')
            ->innerJoin('category_shop', 's', "s.id_category = c.id_category AND s.id_shop = $shop")
            ->innerJoin('category_lang', 'l', "l.id_category = c.id_category AND l.id_shop = $shop AND l.id_lang = $lang")
            ->leftJoin('category', 'p', 'p.id_category = c.id_parent AND p.active = 1 AND p.is_root_category = 0'
                . sprintf($access, 'p'))
            ->leftJoin('category_shop', 'ps', "ps.id_category = p.id_category AND ps.id_shop = $shop")
            ->leftJoin('category_lang', 'pl', "pl.id_category = ps.id_category AND pl.id_shop = $shop AND pl.id_lang = $lang")
            ->where('c.active = 1 AND c.is_root_category = 0 AND c.id_parent > 0' . sprintf($access, 'c'))
            ->where("$position > 0")
            ->orderBy("$position, CHAR_LENGTH(l.name), c.level_depth, l.name, c.id_category")
            ->limit($limit);

        $links = [];
        foreach (Db::getInstance()->executeS($sql) ?: [] as $row) {
            $links[] = [
                'title' => $row['name'],
                'parent' => $row['parent_name'],
                'url' => $context->link->getCategoryLink((int) $row['id_category'], $row['link_rewrite']),
            ];
        }

        return $links;
    }

    private static function pages(Context $context, string $query, int $limit): array
    {
        $shop = (int) $context->shop->id;
        $lang = (int) $context->language->id;
        $position = "LOCATE('" . pSQL($query) . "', l.meta_title)";
        $sql = (new DbQuery())
            ->select('c.id_cms, l.meta_title, l.link_rewrite')
            ->from('cms', 'c')
            ->innerJoin('cms_shop', 's', "s.id_cms = c.id_cms AND s.id_shop = $shop")
            ->innerJoin('cms_lang', 'l', "l.id_cms = c.id_cms AND l.id_shop = $shop AND l.id_lang = $lang")
            ->where('c.active = 1 AND c.indexation = 1')
            ->where("$position > 0")
            ->orderBy("$position, CHAR_LENGTH(l.meta_title), l.meta_title, c.id_cms")
            ->limit($limit);

        $links = [];
        foreach (Db::getInstance()->executeS($sql) ?: [] as $row) {
            $links[] = [
                'title' => $row['meta_title'],
                'url' => $context->link->getCMSLink((int) $row['id_cms'], $row['link_rewrite']),
            ];
        }

        return $links;
    }
}
