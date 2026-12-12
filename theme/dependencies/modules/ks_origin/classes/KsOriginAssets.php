<?php
/**
 * The page's stylesheets and scripts reduced to the theme's allowlists, for its
 * _partials/stylesheets.tpl and _partials/javascript.tpl: {widget_block name='ks_origin'
 * hook='ksOriginAssets' allowed_stylesheets=[...]} gives ks_origin_stylesheets, and
 * allowed_scripts=[...] gives ks_origin_javascript, in the form PrestaShop gives the templates
 * $stylesheets and $javascript.
 *
 * The templates can't filter PrestaShop's lists themselves: with "Combine, compress and cache" on
 * (Advanced Parameters > Performance), PrestaShop merges every registered file into one
 * (theme-ccc, head-js-ccc, bottom-js-ccc), modules' files included. So this removes the other ids
 * from the controller and asks for the list again, which then merges only the allowed files. It
 * runs while the templates render, after every module has registered its files. The controller
 * keeps its full lists in protected properties, read here by reflection.
 *
 * It also gives module pages the My account files. config/theme.yml assigns files by the
 * controller's php_self, which module pages (index.php?fc=module) don't have, so the module pages
 * of My account (ps_emailalerts's My alerts, psgdpr's GDPR page, and other modules' pages that
 * extend customer/page.tpl) would get no account.css or account.js. They are registered on every
 * module page while a customer is signed in, the only time customer/page.tpl shows the account
 * menu.
 *
 * And it gives the version of product.css and product.js, which Quick View (theme.js) loads itself
 * outside the product page.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginAssets
{
    public const WIDGET_HOOK = 'ksOriginAssets';

    public static function getVariables(array $configuration): array
    {
        $controller = Context::getContext()->controller;

        if (!$controller instanceof FrontController) {
            return [];
        }

        $variables = [];

        if (isset($configuration['allowed_stylesheets'])) {
            $allowed = (array) $configuration['allowed_stylesheets'];

            foreach (self::getList($controller, 'stylesheetManager') as $items) {
                foreach (array_keys($items) as $id) {
                    if (!in_array($id, $allowed, true)) {
                        $controller->unregisterStylesheet($id);
                    }
                }
            }

            $variables['ks_origin_stylesheets'] = $controller->getStylesheets();
        }

        if (isset($configuration['allowed_scripts'])) {
            $allowed = (array) $configuration['allowed_scripts'];

            foreach (self::getList($controller, 'javascriptManager') as $types) {
                foreach ($types as $items) {
                    foreach (array_keys($items) as $id) {
                        if (!in_array($id, $allowed, true)) {
                            $controller->unregisterJavascript($id);
                        }
                    }
                }
            }

            $variables['ks_origin_javascript'] = $controller->getJavascript();
        }

        return $variables;
    }

    /**
     * Registers account.css and account.js (the ids and priority config/theme.yml gives them on
     * the My account pages) on a module page while a signed-in customer, not a guest, views it.
     */
    public static function registerModuleAccountAssets(Context $context): void
    {
        $controller = $context->controller;

        if (!$controller instanceof ModuleFrontController || !$context->customer || !$context->customer->isLogged()) {
            return;
        }

        $controller->registerStylesheet('theme-account', '/assets/css/account.css', ['media' => 'all', 'priority' => 60]);
        $controller->registerJavascript('theme-account', '/assets/js/account.js', ['position' => 'bottom', 'priority' => 60]);
    }

    /**
     * The version of the files Quick View loads itself outside the product page (theme.js:
     * product.css and product.js, which no controller registers there): their latest change time,
     * so browsers fetch them again after an update. Empty when neither file is found.
     */
    public static function getQuickViewVersion(): string
    {
        $times = [];

        foreach (['assets/css/product.css', 'assets/js/product.js'] as $file) {
            if (is_file(_PS_THEME_DIR_ . $file)) {
                $times[] = (int) filemtime(_PS_THEME_DIR_ . $file);
            }
        }

        return $times ? (string) max($times) : '';
    }

    /**
     * The full, unmerged list of a FrontController asset manager (stylesheetManager or
     * javascriptManager).
     */
    private static function getList(FrontController $controller, string $manager): array
    {
        return (array) (new ReflectionProperty(FrontController::class, $manager))->getValue($controller)->getList();
    }
}
