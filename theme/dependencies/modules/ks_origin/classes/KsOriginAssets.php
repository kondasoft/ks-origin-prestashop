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
     * The full, unmerged list of a FrontController asset manager (stylesheetManager or
     * javascriptManager).
     */
    private static function getList(FrontController $controller, string $manager): array
    {
        return (array) (new ReflectionProperty(FrontController::class, $manager))->getValue($controller)->getList();
    }
}
