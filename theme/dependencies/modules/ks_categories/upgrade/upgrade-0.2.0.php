<?php
/**
 * Upgrade to 0.2.0, where blocks replace the single homepage section: creates the block tables,
 * registers the wrapper hooks, turns the 0.1.0 settings (KS_CATEGORIES_* in Configuration) into a
 * first homepage block that keeps their selected categories and content, and deletes those
 * settings.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_2_0($module)
{
    if (!KsCategoriesBlock::installTables()
        || !$module->registerHook(['displayWrapperTop', 'displayWrapperBottom'])
    ) {
        return false;
    }

    $fieldMap = [
        'KS_CATEGORIES_IDS' => 'category_ids',
        'KS_CATEGORIES_LAYOUT' => 'layout',
        'KS_CATEGORIES_MOBILE_COLUMNS' => 'mobile_columns',
        'KS_CATEGORIES_DESKTOP_COLUMNS' => 'desktop_columns',
        'KS_CATEGORIES_PARTIAL_SLIDE_MOBILE' => 'partial_slide_mobile',
        'KS_CATEGORIES_SHOW_NAVIGATION' => 'show_navigation',
        'KS_CATEGORIES_ALIGN_NAVIGATION' => 'align_navigation',
        'KS_CATEGORIES_SHOW_PROGRESS' => 'show_progress',
        'KS_CATEGORIES_IMAGE_RATIO' => 'image_ratio',
        'KS_CATEGORIES_TEXT_ALIGNMENT' => 'text_alignment',
        'KS_CATEGORIES_SHOW_PRODUCT_COUNT' => 'show_product_count',
        'KS_CATEGORIES_SURFACE_BACKGROUND' => 'surface_background',
        'KS_CATEGORIES_CUSTOM_COLORS' => 'custom_colors',
        'KS_CATEGORIES_BACKGROUND_COLOR' => 'background_color',
        'KS_CATEGORIES_TEXT_COLOR' => 'text_color',
        'KS_CATEGORIES_ACCENT_COLOR' => 'accent_color',
        'KS_CATEGORIES_PADDING_TOP' => 'padding_top',
        'KS_CATEGORIES_PADDING_BOTTOM' => 'padding_bottom',
    ];
    $langMap = [
        'KS_CATEGORIES_HEADING' => 'heading',
        'KS_CATEGORIES_TEXT' => 'text',
    ];
    $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

    if (KsCategoriesBlock::countAll() === 0 && Configuration::hasKey('KS_CATEGORIES_HEADING', $idLangDefault)) {
        $block = new KsCategoriesBlock();
        $block->title = 'Homepage categories';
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
