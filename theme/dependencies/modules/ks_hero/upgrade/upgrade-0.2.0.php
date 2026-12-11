<?php
/**
 * Upgrade to 0.2.0, where blocks replace the single homepage hero: creates the block tables,
 * registers the wrapper hooks, turns the 0.1.0 settings (KS_HERO_* in Configuration) into a first
 * homepage block that keeps their images and content, and deletes those settings.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_2_0($module)
{
    if (!KsHeroBlock::installTables()
        || !$module->registerHook(['displayWrapperTop', 'displayWrapperBottom'])
    ) {
        return false;
    }

    // Each 0.1.0 setting is KS_HERO_ followed by the block field's name in capitals.
    $fields = [
        'desktop_image', 'mobile_image', 'button_1_style', 'button_2_style', 'background_color',
        'text_color', 'accent_color', 'overlay_color', 'overlay_opacity', 'mobile_content_position',
        'mobile_text_alignment', 'mobile_height', 'desktop_content_position', 'desktop_text_alignment',
        'desktop_height', 'padding_top', 'padding_bottom',
    ];
    $langFields = [
        'image_alt', 'subheading', 'heading', 'text', 'button_1_label', 'button_1_link',
        'button_2_label', 'button_2_link',
    ];
    $key = static fn (string $field): string => 'KS_HERO_' . strtoupper($field);
    $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

    if (KsHeroBlock::countAll() === 0 && Configuration::hasKey($key('heading'), $idLangDefault)) {
        $block = new KsHeroBlock();
        $block->title = 'Homepage hero';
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

        foreach (KsHeroImage::SLOTS as $field) {
            $block->$field = KsHeroImage::parse((string) $block->$field) ? (string) $block->$field : '';
        }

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
