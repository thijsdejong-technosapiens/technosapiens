<?php

namespace TechnoSapiens\FactoryPlugin;

use TechnoSapiens\Core\Enqueue;
use TechnoSapiens\Core\GlobalScripts;
use TechnoSapiens\Core\PostType;

/**
 * Archive/single frontend CSS/JS enqueue for factory CPTs.
 * Split from PostTypeFactory so asset loading is one job in one place.
 */
trait PostTypeFrontendAssetsTrait {

    /**
     * Enqueue CSS and JS depending on context.
     * @return void
     */
    public static function enqueueAssets(): void {

        //check if we are in the archive or single context
        $isArchive = is_archive() && PostType::getPostType() === static::TYPE;
        $isSingle = is_single() && PostType::getPostType() === static::TYPE;

        //get snippet CSS
        $snippetDefaultCss = Enqueue::getWebpackAssetUrlByKey(WFACP_MANIFEST_URL, 'snippet-default.css');
        $usingDefaultSnippet = self::usingFactoryTemplate('snippets/snippet', true);

        //handle assets for both archive and single context
        if (($isArchive || $isSingle) && $snippetDefaultCss && $usingDefaultSnippet) {
            wp_enqueue_style('ts_snippet_default', $snippetDefaultCss, [], null);
            GlobalScripts::getInstance()->enqueueCoreLinkSnippetAssets();
        }

        //handle archive assets
        if ($isArchive) {

            //handle archive page CSS
            $archiveCss = Enqueue::getWebpackAssetUrlByKey(WFACP_MANIFEST_URL, 'archive-default.css');
            $usingDefaultArchive = self::usingFactoryTemplate('templates/archive', true);
            if ($archiveCss && $usingDefaultArchive) {
                wp_enqueue_style('ts_archive_page_default', $archiveCss, [], null);
            }

            //handle archive top filters
            $usingDefaultArchiveTopFilters = self::usingFactoryTemplate('archive/archive-filters-top', true) && static::CATEGORY_SLUG;
            if (static::featureEnabled('enableArchiveTopButtonFilters') && $usingDefaultArchiveTopFilters) {
                if ($archiveFiltersTopCss = Enqueue::getWebpackAssetUrlByKey(WFACP_MANIFEST_URL, 'archive-filters-top.css')) {
                    wp_enqueue_style('ts_archive_top_filters_css', $archiveFiltersTopCss, [], null);
                }
                if ($archiveFiltersMobileCss = Enqueue::getWebpackAssetUrlByKey(WFACP_MANIFEST_URL, 'archive-filters-mobile.css')) {
                    wp_enqueue_style('ts_archive_mobile_filters_css', $archiveFiltersMobileCss, [], null);
                }
                if ($archiveFilterSelectJs = Enqueue::getWebpackAssetUrlByKey(WFACP_MANIFEST_URL, 'ts-filter-select.js')) {
                    wp_enqueue_script('ts_filter_select_js', $archiveFilterSelectJs, [], null, true);
                }
            }
        }

        //handle single assets
        if ($isSingle) {

            //handle single page CSS
            $singleCss = Enqueue::getWebpackAssetUrlByKey(WFACP_MANIFEST_URL, 'single-default.css');
            $usingDefaultSingle = self::usingFactoryTemplate('templates/single', true);
            if ($singleCss && $usingDefaultSingle) {
                wp_enqueue_style('ts_single_page_default', $singleCss, [], null);
            }

            //handle single back button CSS
            $usingDefaultSingleBackButton = self::usingFactoryTemplate('single/single-back-button', true);
            if (static::featureEnabled('enableSingleBackButton') && $usingDefaultSingleBackButton) {
                if ($singleBackButtonCss = Enqueue::getWebpackAssetUrlByKey(WFACP_MANIFEST_URL, 'single-back-button.css')) {
                    wp_enqueue_style('ts_single_back_button_css', $singleBackButtonCss, [], null);
                }
            }

            //handle single next/prev posts
            $usingDefaultSinglePrevNext = self::usingFactoryTemplate('single/single-next-prev-posts', true);
            if (static::featureEnabled('enableSinglePrevNextLinks') && $usingDefaultSinglePrevNext) {
                if ($singlePrevNextCss = Enqueue::getWebpackAssetUrlByKey(WFACP_MANIFEST_URL, 'single-next-prev-posts.css')) {
                    wp_enqueue_style('ts_single_next_prev_posts', $singlePrevNextCss, [], null);
                }
            }

            //handle single related posts
            $usingDefaultSingleRelatedPosts = self::usingFactoryTemplate('single/single-related-posts', true);
            if (static::featureEnabled('enableSingleRelatedPosts') && $usingDefaultSingleRelatedPosts) {
                if ($singleRelatedPostCss = Enqueue::getWebpackAssetUrlByKey(WFACP_MANIFEST_URL, 'single-related-posts.css')) {
                    wp_enqueue_style('ts_single_related_posts', $singleRelatedPostCss, [], null);
                }
            }
        }

        //enqueue other assets from child instances
        static::enqueueAssetsAdditional();
    }

    /**
     * Enqueue additional assets for child classes.
     * This method can be overridden by child classes to enqueue additional assets.
     * @return void
     */
    protected static function enqueueAssetsAdditional(): void {
        //silence is golden
    }
}
