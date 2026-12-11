<?php
/**
 * Upgrade to 0.2.0, where blocks replace the single homepage section: creates the block tables,
 * registers the wrapper hooks, turns the 0.1.0 settings (KS_FEATUREDPRODUCTS_* in Configuration)
 * into a first homepage block that keeps their category and content, and deletes those settings.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_2_0($module)
{
    if (!KsFeaturedProductsBlock::installTables()
        || !$module->registerHook(['displayWrapperTop', 'displayWrapperBottom'])
    ) {
        return false;
    }

    $fieldMap = [
        'KS_FEATUREDPRODUCTS_CATEGORY' => 'id_category',
        'KS_FEATUREDPRODUCTS_COUNT' => 'product_count',
        'KS_FEATUREDPRODUCTS_SORT' => 'sort_order',
        'KS_FEATUREDPRODUCTS_LAYOUT' => 'layout',
        'KS_FEATUREDPRODUCTS_MOBILE_COLUMNS' => 'mobile_columns',
        'KS_FEATUREDPRODUCTS_DESKTOP_COLUMNS' => 'desktop_columns',
        'KS_FEATUREDPRODUCTS_PARTIAL_SLIDE_MOBILE' => 'partial_slide_mobile',
        'KS_FEATUREDPRODUCTS_SHOW_NAVIGATION' => 'show_navigation',
        'KS_FEATUREDPRODUCTS_ALIGN_NAVIGATION' => 'align_navigation',
        'KS_FEATUREDPRODUCTS_SHOW_PROGRESS' => 'show_progress',
        'KS_FEATUREDPRODUCTS_SHOW_VIEW_ALL' => 'show_view_all',
        'KS_FEATUREDPRODUCTS_VIEW_ALL_STYLE' => 'view_all_style',
        'KS_FEATUREDPRODUCTS_VIEW_ALL_SIZE' => 'view_all_size',
        'KS_FEATUREDPRODUCTS_CUSTOM_COLORS' => 'custom_colors',
        'KS_FEATUREDPRODUCTS_BACKGROUND_COLOR' => 'background_color',
        'KS_FEATUREDPRODUCTS_TEXT_COLOR' => 'text_color',
        'KS_FEATUREDPRODUCTS_ACCENT_COLOR' => 'accent_color',
        'KS_FEATUREDPRODUCTS_PADDING_TOP' => 'padding_top',
        'KS_FEATUREDPRODUCTS_PADDING_BOTTOM' => 'padding_bottom',
    ];
    $langMap = [
        'KS_FEATUREDPRODUCTS_HEADING' => 'heading',
        'KS_FEATUREDPRODUCTS_TEXT' => 'text',
        'KS_FEATUREDPRODUCTS_VIEW_ALL_LABEL' => 'view_all_label',
    ];
    $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

    if (KsFeaturedProductsBlock::countAll() === 0 && Configuration::hasKey('KS_FEATUREDPRODUCTS_HEADING', $idLangDefault)) {
        $block = new KsFeaturedProductsBlock();
        $block->title = 'Homepage featured products';
        $block->placement = 'home';
        $block->target_ids = '';
        $block->active = 1;
        $block->position = 0;

        foreach ($fieldMap as $key => $field) {
            $value = Configuration::get($key);

            if ($value !== false && $value !== null) {
                $block->$field = $value;
            }
        }

        if ((int) $block->id_category <= 0) {
            $block->id_category = (int) Context::getContext()->shop->getCategory();
        }

        foreach ($langMap as $key => $field) {
            $values = [];

            foreach (Language::getIDs(false) as $idLang) {
                $values[(int) $idLang] = (string) Configuration::get($key, (int) $idLang);
            }

            $block->$field = $values;
        }

        try {
            $added = $block->add();
        } catch (PrestaShopException $exception) {
            $added = false;
        }

        if (!$added) {
            return false;
        }
    }

    foreach (array_merge(array_keys($fieldMap), array_keys($langMap)) as $key) {
        Configuration::deleteByName($key);
    }

    return true;
}
