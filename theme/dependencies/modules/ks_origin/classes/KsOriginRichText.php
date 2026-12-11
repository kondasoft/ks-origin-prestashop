<?php
/**
 * The HTML elements the theme's rich text styles (.rte in theme.css) that PrestaShop's HTML
 * Purifier would remove. With "Use HTMLPurifier Library" on (Shop Parameters > General, on by
 * default), PrestaShop cleans the rich text it saves (CMS pages, product and category
 * descriptions) with HTML Purifier, which knows only HTML 4 elements: it keeps the text of
 * <details>, <summary>, <figure>, and <figcaption> but drops the tags, so a FAQ's panels or a
 * photo's caption lose their markup. This adds them to the purifier's definition
 * (actionModifyHtmlPurifierConfig), with <details>'s open and <img>'s loading attributes.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginRichText
{
    public static function allowElements(HTMLPurifier_Config $config): void
    {
        $definition = $config->getHTMLDefinition(true);

        if (!$definition) {
            return;
        }

        // Collapsible panels: the <summary> first, then the panel's content
        $definition->addElement('details', 'Block', 'Optional: summary | Flow | #PCDATA', 'Common', [
            'open' => 'Bool',
        ]);
        $definition->addElement('summary', false, 'Inline', 'Common');

        // An image (or other content) with its caption
        $definition->addElement('figure', 'Block', 'Optional: figcaption | Flow | #PCDATA', 'Common');
        $definition->addElement('figcaption', false, 'Flow', 'Common');

        $definition->addAttribute('img', 'loading', 'Enum#lazy,eager');
    }
}
