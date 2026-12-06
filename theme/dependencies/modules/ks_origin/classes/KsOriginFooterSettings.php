<?php
/**
 * The footer settings of the KS Origin theme (Modules > KS Origin > Configure > Footer): the
 * description in the first column, the payment icons and the message below them, and the credits.
 * The theme's footer reads them with {widget_block name='ks_origin'} (see getVariables()).
 *
 * Holds the settings' keys and defaults, the back office form, and its validation.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginFooterSettings
{
    public const SUBMIT_ACTION = 'submitKsOriginFooter';

    /**
     * Configuration keys and defaults. The keys in MULTILANG_KEYS have one value per language.
     */
    private const DEFAULTS = [
        'KS_ORIGIN_FOOTER_DESCRIPTION' => 'Share store details, brand story, or customer care info with your shoppers.',
        'KS_ORIGIN_FOOTER_PAYMENT_ICONS' => 'visa,mastercard,amex,paypal,applepay,googlepay',
        'KS_ORIGIN_FOOTER_PAYMENT_MESSAGE' => 'Pay securely with trusted payment methods',
        'KS_ORIGIN_FOOTER_SHOW_CREDITS' => 1,
        'KS_ORIGIN_FOOTER_SHOW_POWERED_BY' => 1,
    ];

    private const MULTILANG_KEYS = [
        'KS_ORIGIN_FOOTER_DESCRIPTION',
        'KS_ORIGIN_FOOTER_PAYMENT_MESSAGE',
    ];

    /**
     * Payment icons the footer can show, by file name in the theme's assets/img/payment-icons/.
     * KS_ORIGIN_FOOTER_PAYMENT_ICONS stores the chosen ones, comma-separated, in this order.
     */
    private const PAYMENT_ICONS = [
        'visa' => 'Visa',
        'mastercard' => 'Mastercard',
        'amex' => 'American Express',
        'paypal' => 'PayPal',
        'applepay' => 'Apple Pay',
        'googlepay' => 'Google Pay',
        'discover' => 'Discover',
        'maestro' => 'Maestro',
        'jcb' => 'JCB',
        'diners' => 'Diners Club',
    ];

    private const MAX_DESCRIPTION_LENGTH = 500;

    private const MAX_PAYMENT_MESSAGE_LENGTH = 200;

    /** @var Module */
    private $module;

    public function __construct(Module $module)
    {
        $this->module = $module;
    }

    /**
     * Saves the defaults, keeping the settings the shop already has. hasKey() sees a value per
     * language only when given a language.
     */
    public static function installDefaults(): void
    {
        $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

        foreach (self::DEFAULTS as $key => $value) {
            $multilang = in_array($key, self::MULTILANG_KEYS, true);

            if (Configuration::hasKey($key, $multilang ? $idLangDefault : null)) {
                continue;
            }

            if ($multilang) {
                $value = array_fill_keys(Language::getIDs(false), $value);
            }

            Configuration::updateValue($key, $value);
        }
    }

    public static function deleteAll(): void
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            Configuration::deleteByName($key);
        }
    }

    /**
     * The settings for a language: description and payment_message (plain text, empty to hide
     * them), payment_icons (see getPaymentIcons()), show_credits, and show_powered_by.
     */
    public function getVariables(int $idLang): array
    {
        return [
            'description' => trim((string) Configuration::get('KS_ORIGIN_FOOTER_DESCRIPTION', $idLang)),
            'payment_icons' => $this->getPaymentIcons(),
            'payment_message' => trim((string) Configuration::get('KS_ORIGIN_FOOTER_PAYMENT_MESSAGE', $idLang)),
            'show_credits' => (bool) Configuration::get('KS_ORIGIN_FOOTER_SHOW_CREDITS'),
            'show_powered_by' => (bool) Configuration::get('KS_ORIGIN_FOOTER_SHOW_POWERED_BY'),
        ];
    }

    /**
     * Validates and saves the submitted form. Returns the error messages; nothing is saved when
     * there is one.
     */
    public function save(): array
    {
        $descriptions = [];
        $paymentMessages = [];
        $errors = [];

        foreach (Language::getIDs(false) as $idLang) {
            $descriptions[$idLang] = trim((string) Tools::getValue('KS_ORIGIN_FOOTER_DESCRIPTION_' . $idLang));
            $paymentMessages[$idLang] = trim((string) Tools::getValue('KS_ORIGIN_FOOTER_PAYMENT_MESSAGE_' . $idLang));

            if (mb_strlen($descriptions[$idLang]) > self::MAX_DESCRIPTION_LENGTH) {
                $errors['description'] = $this->trans('Keep the description under %max% characters.', ['%max%' => self::MAX_DESCRIPTION_LENGTH], 'Modules.Ksorigin.Admin');
            }

            if (mb_strlen($paymentMessages[$idLang]) > self::MAX_PAYMENT_MESSAGE_LENGTH) {
                $errors['payment_message'] = $this->trans('Keep the payment message under %max% characters.', ['%max%' => self::MAX_PAYMENT_MESSAGE_LENGTH], 'Modules.Ksorigin.Admin');
            }
        }

        if ($errors) {
            return array_values($errors);
        }

        $paymentIcons = array_filter(
            array_keys(self::PAYMENT_ICONS),
            static fn (string $name) => (bool) Tools::getValue('KS_ORIGIN_FOOTER_PAYMENT_ICONS_' . $name)
        );

        Configuration::updateValue('KS_ORIGIN_FOOTER_DESCRIPTION', $descriptions);
        Configuration::updateValue('KS_ORIGIN_FOOTER_PAYMENT_ICONS', implode(',', $paymentIcons));
        Configuration::updateValue('KS_ORIGIN_FOOTER_PAYMENT_MESSAGE', $paymentMessages);
        Configuration::updateValue('KS_ORIGIN_FOOTER_SHOW_CREDITS', (int) (bool) Tools::getValue('KS_ORIGIN_FOOTER_SHOW_CREDITS'));
        Configuration::updateValue('KS_ORIGIN_FOOTER_SHOW_POWERED_BY', (int) (bool) Tools::getValue('KS_ORIGIN_FOOTER_SHOW_POWERED_BY'));

        return [];
    }

    public function renderForm(): string
    {
        $paymentIcons = [];

        foreach (self::PAYMENT_ICONS as $name => $label) {
            $paymentIcons[] = ['id' => $name, 'name' => $label];
        }

        $switchValues = [
            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];

        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Footer', [], 'Modules.Ksorigin.Admin'),
                    'icon' => 'icon-columns',
                ],
                'input' => [
                    [
                        'type' => 'textarea',
                        'label' => $this->trans('Description', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FOOTER_DESCRIPTION',
                        'lang' => true,
                        'rows' => 3,
                        'desc' => $this->trans('Shown below the shop name in the footer\'s first column, with the store details (Shop Parameters > Contact > Stores) and the social links (Modules > Social media follow links). Plain text; leave empty to hide it.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'checkbox',
                        'label' => $this->trans('Payment icons', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FOOTER_PAYMENT_ICONS',
                        'values' => ['query' => $paymentIcons, 'id' => 'id', 'name' => 'name'],
                        'desc' => $this->trans('Shown at the bottom of the footer. Choose the payment methods your shop accepts.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Payment message', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FOOTER_PAYMENT_MESSAGE',
                        'lang' => true,
                        'desc' => $this->trans('A line below the payment icons. Leave empty to hide it.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show theme credits', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FOOTER_SHOW_CREDITS',
                        'values' => $switchValues,
                        'desc' => $this->trans('Thank you for supporting KondaSoft. This optional credit does not affect the theme, and its link is set not to influence search rankings.', [], 'Modules.Ksorigin.Admin'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Show Powered by PrestaShop', [], 'Modules.Ksorigin.Admin'),
                        'name' => 'KS_ORIGIN_FOOTER_SHOW_POWERED_BY',
                        'values' => $switchValues,
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Save', [], 'Admin.Actions'),
                ],
            ],
        ];

        $context = Context::getContext();
        $helper = new HelperForm();
        $helper->module = $this->module;
        $helper->name_controller = $this->module->name;
        $helper->table = 'module';
        $helper->identifier = 'id_module';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->module->name;
        $helper->submit_action = self::SUBMIT_ACTION;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->tpl_vars = [
            'fields_value' => $this->getFormValues(),
            'languages' => $context->controller->getLanguages(),
            'id_language' => (int) $context->language->id,
        ];

        return $helper->generateForm([$form]);
    }

    /**
     * Form values: the submitted ones after a failed save, otherwise the saved settings.
     */
    private function getFormValues(): array
    {
        $values = [];

        foreach (array_keys(self::DEFAULTS) as $key) {
            if (in_array($key, self::MULTILANG_KEYS, true)) {
                foreach (Language::getIDs(false) as $idLang) {
                    $values[$key][$idLang] = Tools::getValue($key . '_' . $idLang, Configuration::get($key, $idLang));
                }
            } else {
                $values[$key] = Tools::getValue($key, Configuration::get($key));
            }
        }

        // Checkboxes: one value per icon, KS_ORIGIN_FOOTER_PAYMENT_ICONS_<name>.
        $chosen = explode(',', (string) Configuration::get('KS_ORIGIN_FOOTER_PAYMENT_ICONS'));
        $submitted = Tools::isSubmit(self::SUBMIT_ACTION);

        foreach (array_keys(self::PAYMENT_ICONS) as $name) {
            $field = 'KS_ORIGIN_FOOTER_PAYMENT_ICONS_' . $name;
            $values[$field] = $submitted ? (bool) Tools::getValue($field) : in_array($name, $chosen, true);
        }

        return $values;
    }

    /**
     * The chosen payment icons, in PAYMENT_ICONS order: [['name' => 'visa', 'label' => 'Visa'], ...].
     */
    private function getPaymentIcons(): array
    {
        $chosen = explode(',', (string) Configuration::get('KS_ORIGIN_FOOTER_PAYMENT_ICONS'));
        $icons = [];

        foreach (self::PAYMENT_ICONS as $name => $label) {
            if (in_array($name, $chosen, true)) {
                $icons[] = ['name' => $name, 'label' => $label];
            }
        }

        return $icons;
    }

    // Each call names its domain, so PrestaShop's translation extractor finds the string.
    private function trans(string $id, array $parameters, string $domain): string
    {
        return $this->module->getTranslator()->trans($id, $parameters, $domain);
    }
}
