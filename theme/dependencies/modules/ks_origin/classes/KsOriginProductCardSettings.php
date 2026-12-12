<?php
/**
 * The product card settings of the KS Origin theme (Modules > KS Origin > Configure > Product
 * cards), for every product card in the shop: the image's aspect ratio, the text alignment, the
 * border and shadow, and which parts show (brand, review count, color swatches, button) and how.
 *
 * ks_origin gives them to every template as $modules.ks_origin.product_card (see getVariables())
 * for catalog/_partials/miniatures/product.tpl.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginProductCardSettings extends KsOriginSettings
{
    public const SUBMIT_ACTION = 'submitKsOriginProductCard';

    protected const DEFAULTS = [
        'KS_ORIGIN_PRODUCT_CARD_IMAGE_RATIO' => 'square',
        'KS_ORIGIN_PRODUCT_CARD_TEXT_ALIGNMENT' => 'left',
        'KS_ORIGIN_PRODUCT_CARD_BORDER_OPACITY' => 0,
        'KS_ORIGIN_PRODUCT_CARD_SHOW_BOX_SHADOW' => 0,
        'KS_ORIGIN_PRODUCT_CARD_SHOW_BRAND' => 0,
        'KS_ORIGIN_PRODUCT_CARD_SHOW_RATING_COUNT' => 1,
        'KS_ORIGIN_PRODUCT_CARD_SHOW_SWATCHES' => 1,
        'KS_ORIGIN_PRODUCT_CARD_SWATCH_SIZE' => 20,
        'KS_ORIGIN_PRODUCT_CARD_SHOW_BUTTON' => 1,
        'KS_ORIGIN_PRODUCT_CARD_QUICK_VIEW' => 1,
        'KS_ORIGIN_PRODUCT_CARD_BUTTON_STYLE' => 'btn-accent-solid',
        'KS_ORIGIN_PRODUCT_CARD_BUTTON_SIZE' => 'btn-sm',
    ];

    // The theme's aspect-ratio-* classes; adapt keeps the image's own shape.
    private const IMAGE_RATIOS = ['adapt', 'square', 'landscape', 'widescreen', 'portrait', 'vertical'];

    private const TEXT_ALIGNMENTS = ['left', 'center', 'right'];

    // The theme's button classes; btn-md is the default size, with no styles of its own.
    private const BUTTON_STYLES = ['btn-accent-solid', 'btn-accent-outline', 'btn-text-solid', 'btn-text-outline', 'btn-surface'];

    private const BUTTON_SIZES = ['btn-sm', 'btn-md', 'btn-lg'];

    private const SWITCHES = [
        'KS_ORIGIN_PRODUCT_CARD_SHOW_BOX_SHADOW',
        'KS_ORIGIN_PRODUCT_CARD_SHOW_BRAND',
        'KS_ORIGIN_PRODUCT_CARD_SHOW_RATING_COUNT',
        'KS_ORIGIN_PRODUCT_CARD_SHOW_SWATCHES',
        'KS_ORIGIN_PRODUCT_CARD_SHOW_BUTTON',
        'KS_ORIGIN_PRODUCT_CARD_QUICK_VIEW',
    ];

    private const MIN_SWATCH_SIZE = 10;

    private const MAX_SWATCH_SIZE = 40;

    /**
     * image_ratio, text_alignment, border_opacity (0 to 100), show_box_shadow, show_brand,
     * show_rating_count, show_swatches, swatch_size (px), show_button, quick_view, button_style, and
     * button_size. Each falls back to its default when the saved value isn't valid.
     */
    public static function getVariables(): array
    {
        return [
            'image_ratio' => self::getChoice('KS_ORIGIN_PRODUCT_CARD_IMAGE_RATIO', self::IMAGE_RATIOS),
            'text_alignment' => self::getChoice('KS_ORIGIN_PRODUCT_CARD_TEXT_ALIGNMENT', self::TEXT_ALIGNMENTS),
            'border_opacity' => self::getNumber('KS_ORIGIN_PRODUCT_CARD_BORDER_OPACITY', 0, 100),
            'show_box_shadow' => (bool) Configuration::get('KS_ORIGIN_PRODUCT_CARD_SHOW_BOX_SHADOW'),
            'show_brand' => self::showsBrand(),
            'show_rating_count' => (bool) Configuration::get('KS_ORIGIN_PRODUCT_CARD_SHOW_RATING_COUNT'),
            'show_swatches' => (bool) Configuration::get('KS_ORIGIN_PRODUCT_CARD_SHOW_SWATCHES'),
            'swatch_size' => self::getNumber('KS_ORIGIN_PRODUCT_CARD_SWATCH_SIZE', self::MIN_SWATCH_SIZE, self::MAX_SWATCH_SIZE),
            'show_button' => (bool) Configuration::get('KS_ORIGIN_PRODUCT_CARD_SHOW_BUTTON'),
            'quick_view' => (bool) Configuration::get('KS_ORIGIN_PRODUCT_CARD_QUICK_VIEW', null, null, null, 1),
            'button_style' => self::getChoice('KS_ORIGIN_PRODUCT_CARD_BUTTON_STYLE', self::BUTTON_STYLES),
            'button_size' => self::getChoice('KS_ORIGIN_PRODUCT_CARD_BUTTON_SIZE', self::BUTTON_SIZES),
        ];
    }

    public static function showsBrand(): bool
    {
        return (bool) Configuration::get('KS_ORIGIN_PRODUCT_CARD_SHOW_BRAND');
    }

    public function save(): array
    {
        $errors = [];
        $choices = [
            'KS_ORIGIN_PRODUCT_CARD_IMAGE_RATIO' => self::IMAGE_RATIOS,
            'KS_ORIGIN_PRODUCT_CARD_TEXT_ALIGNMENT' => self::TEXT_ALIGNMENTS,
            'KS_ORIGIN_PRODUCT_CARD_BUTTON_STYLE' => self::BUTTON_STYLES,
            'KS_ORIGIN_PRODUCT_CARD_BUTTON_SIZE' => self::BUTTON_SIZES,
        ];

        foreach ($choices as $key => $values) {
            if (!in_array((string) Tools::getValue($key), $values, true)) {
                $errors['choice'] = $this->trans('Choose each option from its list.', [], 'Modules.Ksorigin.Admin');
            }
        }

        foreach (self::SWITCHES as $key) {
            if (!in_array(Tools::getValue($key), ['0', '1'], true)) {
                $errors['switch'] = $this->trans('Choose Yes or No for each switch.', [], 'Modules.Ksorigin.Admin');
            }
        }

        $borderOpacity = trim((string) Tools::getValue('KS_ORIGIN_PRODUCT_CARD_BORDER_OPACITY'));
        $swatchSize = trim((string) Tools::getValue('KS_ORIGIN_PRODUCT_CARD_SWATCH_SIZE'));

        if (!self::isNumber($borderOpacity, 0, 100)) {
            $errors[] = $this->trans('Enter the border opacity as a whole number from 0 to 100.', [], 'Modules.Ksorigin.Admin');
        }

        if (!self::isNumber($swatchSize, self::MIN_SWATCH_SIZE, self::MAX_SWATCH_SIZE)) {
            $errors[] = $this->trans('Enter the swatch size as a whole number of pixels from %min% to %max%.', ['%min%' => self::MIN_SWATCH_SIZE, '%max%' => self::MAX_SWATCH_SIZE], 'Modules.Ksorigin.Admin');
        }

        if ($errors) {
            return array_values($errors);
        }

        foreach (array_keys($choices) as $key) {
            Configuration::updateValue($key, (string) Tools::getValue($key));
        }

        foreach (self::SWITCHES as $key) {
            Configuration::updateValue($key, (int) (bool) Tools::getValue($key));
        }

        Configuration::updateValue('KS_ORIGIN_PRODUCT_CARD_BORDER_OPACITY', (int) $borderOpacity);
        Configuration::updateValue('KS_ORIGIN_PRODUCT_CARD_SWATCH_SIZE', (int) $swatchSize);

        return [];
    }

    public function renderForm(): string
    {
        $switchValues = $this->getSwitchValues();

        $imageRatios = [
            ['id' => 'adapt', 'name' => $this->trans('Adapt to image', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'square', 'name' => $this->trans('Square (1:1)', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'landscape', 'name' => $this->trans('Landscape (4:3)', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'widescreen', 'name' => $this->trans('Widescreen (16:9)', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'portrait', 'name' => $this->trans('Portrait (3:4)', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'vertical', 'name' => $this->trans('Vertical (9:16)', [], 'Modules.Ksorigin.Admin')],
        ];
        $textAlignments = [
            ['id' => 'left', 'name' => $this->trans('Left', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'center', 'name' => $this->trans('Center', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'right', 'name' => $this->trans('Right', [], 'Modules.Ksorigin.Admin')],
        ];
        $buttonStyles = [
            ['id' => 'btn-accent-solid', 'name' => $this->trans('Accent solid', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'btn-accent-outline', 'name' => $this->trans('Accent outline', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'btn-text-solid', 'name' => $this->trans('Text solid', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'btn-text-outline', 'name' => $this->trans('Text outline', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'btn-surface', 'name' => $this->trans('Surface', [], 'Modules.Ksorigin.Admin')],
        ];
        $buttonSizes = [
            ['id' => 'btn-sm', 'name' => $this->trans('Small', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'btn-md', 'name' => $this->trans('Medium', [], 'Modules.Ksorigin.Admin')],
            ['id' => 'btn-lg', 'name' => $this->trans('Large', [], 'Modules.Ksorigin.Admin')],
        ];

        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Product cards', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-th',
                ],
                'description' => $this->trans('For every product card in the shop: product listings, search, and the product modules on other pages.', [], 'Modules.Ksorigin.Admin'),
                'input' => [
                    [
                        'type' => 'select',
                        'label' => $this->trans('Image aspect ratio', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_IMAGE_RATIO',
                        'options' => ['query' => $imageRatios, 'id' => 'id', 'name' => 'name'],
                        'desc' => $this->trans('Images are cropped to fit. PrestaShop generates product images in the sizes of Design > Image settings.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Text alignment', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_TEXT_ALIGNMENT',
                        'options' => ['query' => $textAlignments, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Border opacity', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_BORDER_OPACITY',
                        'suffix' => '%',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('From 0 (no border) to 100.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show box shadow', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_SHOW_BOX_SHADOW',
                        'values' => $switchValues,
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show brand', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_SHOW_BRAND',
                        'values' => $switchValues,
                        'desc' => $this->trans('Above the product name, for products with a brand (Catalog > Brands & Suppliers).', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show review count', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_SHOW_RATING_COUNT',
                        'values' => $switchValues,
                        'desc' => $this->trans('Next to the stars, which the Product Comments module shows for products with reviews.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show color swatches', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_SHOW_SWATCHES',
                        'values' => $switchValues,
                        'desc' => $this->trans('For products with combinations in a color attribute group (Catalog > Attributes & Features).', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Swatch size', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_SWATCH_SIZE',
                        'suffix' => 'px',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->trans('From %min% to %max% pixels.', ['%min%' => self::MIN_SWATCH_SIZE, '%max%' => self::MAX_SWATCH_SIZE], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show button', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_SHOW_BUTTON',
                        'values' => $switchValues,
                        'desc' => $this->trans('Add to cart, Choose options, or Sold out, at the bottom of the card.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Enable Quick View', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_QUICK_VIEW',
                        'values' => $switchValues,
                        'desc' => $this->trans('Open Choose options in a dialog for products with combinations. Products that require customization still open on the product page.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Button style', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_BUTTON_STYLE',
                        'options' => ['query' => $buttonStyles, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Button size', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_PRODUCT_CARD_BUTTON_SIZE',
                        'options' => ['query' => $buttonSizes, 'id' => 'id', 'name' => 'name'],
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Admin.Actions'),
                ],
            ],
        ];

        return $this->generateForm($form);
    }
}
