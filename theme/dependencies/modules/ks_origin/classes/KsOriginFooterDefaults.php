<?php
/**
 * Footer content that KS Origin fills in, on install, in the modules the theme's footer shows:
 * placeholder social links (ps_socialfollow) and a "Legal" link block (ps_linklist). Each is added
 * only when the shop has none yet, so a merchant's own content is never replaced. Uninstalling
 * ks_origin leaves them: they belong to those modules, where merchants edit them.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class KsOriginFooterDefaults
{
    /**
     * Placeholder social links, stored in the ps_socialfollow module's settings: the main networks,
     * as plain site addresses.
     */
    private const SOCIAL_LINKS = [
        'BLOCKSOCIAL_FACEBOOK' => 'https://www.facebook.com',
        'BLOCKSOCIAL_INSTAGRAM' => 'https://www.instagram.com',
        'BLOCKSOCIAL_TWITTER' => 'https://x.com',
        'BLOCKSOCIAL_TIKTOK' => 'https://www.tiktok.com',
        'BLOCKSOCIAL_YOUTUBE' => 'https://www.youtube.com',
        'BLOCKSOCIAL_LINKEDIN' => 'https://www.linkedin.com',
    ];

    // Every network ps_socialfollow stores, to check that none has a link yet.
    private const SOCIAL_LINK_KEYS = [
        'BLOCKSOCIAL_FACEBOOK',
        'BLOCKSOCIAL_TWITTER',
        'BLOCKSOCIAL_RSS',
        'BLOCKSOCIAL_YOUTUBE',
        'BLOCKSOCIAL_PINTEREST',
        'BLOCKSOCIAL_VIMEO',
        'BLOCKSOCIAL_INSTAGRAM',
        'BLOCKSOCIAL_LINKEDIN',
        'BLOCKSOCIAL_TIKTOK',
        'BLOCKSOCIAL_DISCORD',
    ];

    public static function install(): void
    {
        self::setSocialLinks();
        self::addLegalLinks();
    }

    /**
     * Fills in SOCIAL_LINKS for every language when ps_socialfollow is installed and has no link in
     * any language.
     */
    private static function setSocialLinks(): void
    {
        if (!Module::isInstalled('ps_socialfollow')) {
            return;
        }

        foreach (self::SOCIAL_LINK_KEYS as $key) {
            foreach ((array) Configuration::getConfigInMultipleLangs($key) as $value) {
                if (trim((string) $value) !== '') {
                    return;
                }
            }
        }

        foreach (self::SOCIAL_LINKS as $key => $url) {
            Configuration::updateValue($key, array_fill_keys(Language::getIDs(false), $url));
        }
    }

    /**
     * Adds a "Legal" link block to the ps_linklist module on the displayFooterAfter hook, which the
     * theme's footer shows as a row of links at the bottom: the Legal Notice page and the terms
     * page that checkout links to (Shop Parameters > Order Settings). Only when ps_linklist is
     * installed and has no block on that hook yet.
     */
    private static function addLegalLinks(): void
    {
        // Loading the module also loads its classes.
        if (!Module::isInstalled('ps_linklist') || !Module::getInstanceByName('ps_linklist')) {
            return;
        }

        $linkBlockClass = 'PrestaShop\\Module\\LinkList\\Model\\LinkBlock';
        $idHook = (int) Hook::getIdByName('displayFooterAfter');

        if (!class_exists($linkBlockClass) || !$idHook) {
            return;
        }

        $hasBlock = Db::getInstance()->getValue(
            'SELECT 1 FROM `' . _DB_PREFIX_ . 'link_block` WHERE `id_hook` = ' . $idHook
        );

        if ($hasBlock) {
            return;
        }

        // PrestaShop's installer creates the Legal Notice page with id 2.
        $cmsIds = [];

        foreach ([2, (int) Configuration::get('PS_CONDITIONS_CMS_ID')] as $idCms) {
            if ($idCms && !in_array((string) $idCms, $cmsIds, true) && Validate::isLoadedObject(new CMS($idCms))) {
                $cmsIds[] = (string) $idCms;
            }
        }

        if (!$cmsIds) {
            return;
        }

        $block = new $linkBlockClass();
        $block->name = array_fill_keys(Language::getIDs(false), 'Legal');
        $block->id_hook = $idHook;
        $block->position = 0;
        // The format ps_linklist saves: CMS page ids, product pages, and static pages.
        $block->content = json_encode(['cms' => $cmsIds, 'product' => [false], 'static' => [false]]);
        $block->add();
    }
}
