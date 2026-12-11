<?php
/**
 * Upgrade to 0.2.0, where blocks replace the single homepage section: creates the block tables,
 * registers the wrapper hooks, turns the 0.1.0 settings (KS_IMAGEWITHTEXT_* in Configuration)
 * into a first homepage block that keeps their image and content, and deletes those settings.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_2_0($module)
{
    if (!KsImageWithTextBlock::installTables()
        || !$module->registerHook(['displayWrapperTop', 'displayWrapperBottom'])
    ) {
        return false;
    }

    // Each 0.1.0 setting is KS_IMAGEWITHTEXT_ followed by the block field's name in capitals.
    $fields = [
        'image', 'image_ratio', 'button_1_style', 'button_2_style', 'mobile_image_position',
        'mobile_text_alignment', 'mobile_gap', 'desktop_image_position', 'desktop_text_alignment',
        'desktop_gap', 'surface_background', 'custom_colors', 'background_color', 'text_color',
        'accent_color', 'padding_top', 'padding_bottom',
    ];
    $langFields = [
        'image_alt', 'subheading', 'heading', 'text', 'button_1_label', 'button_1_link',
        'button_2_label', 'button_2_link',
    ];
    $key = static fn (string $field): string => 'KS_IMAGEWITHTEXT_' . strtoupper($field);
    $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

    if (KsImageWithTextBlock::countAll() === 0 && Configuration::hasKey($key('heading'), $idLangDefault)) {
        $block = new KsImageWithTextBlock();
        $block->title = 'Homepage image with text';
        $block->placement = 'home';
        $block->target_ids = '';
        $block->active = 1;
        $block->position = 0;

        foreach ($fields as $field) {
            $value = Configuration::get($key($field));

            if ($value !== false && $value !== null) {
                $block->$field = $value;
            }
        }

        $block->image = KsImageWithTextImage::parse((string) $block->image) ? (string) $block->image : '';

        foreach ($langFields as $field) {
            $values = [];

            foreach (Language::getIDs(false) as $idLang) {
                $values[(int) $idLang] = (string) Configuration::get($key($field), (int) $idLang);
            }

            $block->$field = $values;
        }

        try {
            $added = $block->add();
        } catch (PrestaShopException $exception) {
            $added = false;
        }

        // Keeps the settings when the block couldn't be made, so the upgrade can run again.
        if (!$added) {
            return false;
        }
    }

    foreach (array_merge($fields, $langFields) as $field) {
        Configuration::deleteByName($key($field));
    }

    return true;
}
