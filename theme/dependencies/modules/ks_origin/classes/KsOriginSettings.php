<?php
/**
 * Base of each group of KS Origin settings (one panel of Modules > KS Origin > Configure): saves
 * the defaults on install, deletes the settings on uninstall, and builds the panel's HelperForm.
 *
 * A group lists its Configuration keys and defaults in DEFAULTS, the keys with one value per
 * language in MULTILANG_KEYS, and its submit button's name in SUBMIT_ACTION, and implements
 * save() and renderForm().
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

abstract class KsOriginSettings
{
    public const SUBMIT_ACTION = '';

    protected const DEFAULTS = [];

    protected const MULTILANG_KEYS = [];

    /** @var Module */
    protected $module;

    public function __construct(Module $module)
    {
        $this->module = $module;
    }

    /**
     * Validates and saves the submitted form. Returns the error messages; nothing is saved when
     * there is one.
     */
    abstract public function save(): array;

    abstract public function renderForm(): string;

    /**
     * Saves the defaults, keeping the settings the shop already has. hasKey() sees a value per
     * language only when given a language.
     */
    public static function installDefaults(): void
    {
        $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

        foreach (static::DEFAULTS as $key => $value) {
            $multilang = in_array($key, static::MULTILANG_KEYS, true);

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
        foreach (array_keys(static::DEFAULTS) as $key) {
            Configuration::deleteByName($key);
        }
    }

    /**
     * A saved choice, or the default when it isn't one of $choices.
     */
    protected static function getChoice(string $key, array $choices): string
    {
        $value = (string) Configuration::get($key);

        return in_array($value, $choices, true) ? $value : static::DEFAULTS[$key];
    }

    /**
     * A saved whole number, or the default when it is outside $min to $max.
     */
    protected static function getNumber(string $key, int $min, int $max): int
    {
        $value = (string) Configuration::get($key);

        return self::isNumber($value, $min, $max) ? (int) $value : static::DEFAULTS[$key];
    }

    protected static function isNumber(string $value, int $min, int $max): bool
    {
        return ctype_digit($value) && (int) $value >= $min && (int) $value <= $max;
    }

    /**
     * The panel's form, with the saved settings, or the submitted ones after a failed save.
     */
    protected function generateForm(array $form, array $extraValues = []): string
    {
        $context = Context::getContext();
        $helper = new HelperForm();
        $helper->module = $this->module;
        $helper->name_controller = $this->module->name;
        $helper->table = 'module';
        $helper->identifier = 'id_module';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->module->name;
        $helper->submit_action = static::SUBMIT_ACTION;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->tpl_vars = [
            'fields_value' => array_merge($this->getFormValues(), $extraValues),
            'languages' => $context->controller->getLanguages(),
            'id_language' => (int) $context->language->id,
        ];

        return $helper->generateForm([$form]);
    }

    /**
     * Yes and No for a switch field.
     */
    protected function getSwitchValues(): array
    {
        return [
            ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];
    }

    // Each call names its domain, so PrestaShop's translation extractor finds the string.
    protected function trans(string $id, array $parameters, string $domain): string
    {
        return $this->module->getTranslator()->trans($id, $parameters, $domain);
    }

    private function getFormValues(): array
    {
        $values = [];
        $submitted = Tools::isSubmit(static::SUBMIT_ACTION);

        foreach (static::DEFAULTS as $key => $default) {
            if (in_array($key, static::MULTILANG_KEYS, true)) {
                foreach (Language::getIDs(false) as $idLang) {
                    $saved = Configuration::get($key, $idLang);
                    $fallback = $saved === false ? $default : $saved;
                    $values[$key][$idLang] = $submitted ? Tools::getValue($key . '_' . $idLang, $fallback) : $fallback;
                }
            } else {
                $saved = Configuration::get($key);
                $fallback = $saved === false ? $default : $saved;
                $values[$key] = $submitted ? Tools::getValue($key, $fallback) : $fallback;
            }
        }

        return $values;
    }
}
