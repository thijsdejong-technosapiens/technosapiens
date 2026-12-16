<?php

use TechnoSapiens\Core\Navigation;
use TechnoSapiens\Core\Partial;
use TechnoSapiens\Theme;
use TechnoSapiens\ThemeSettings;

//get navigation links
$mainItems = Navigation::getLinksByThemeLocation(Theme::MENU_PRIMARY);
$mobileItems = Navigation::getLinksByThemeLocation(Theme::MENU_MOBILE);

//get header button data
$headerButton = ThemeSettings::getHeaderButtonData();

//get HTML classes
$htmlClasses = apply_filters('ts_html_classes', [
    'ts-' . (is_admin_bar_showing() ? 'has-admin-bar' : 'has-no-admin-bar'),
    'ts-smooth-scroll',
]);

?>
<!doctype html>
<html <?php language_attributes(); ?><?php echo count($htmlClasses) > 0 ? ' class="' . implode(' ', $htmlClasses) . '"' : ''; ?>>
    <head>
        <meta charset="<?php bloginfo('charset'); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=yes, maximum-scale=5"/>

        <title><?php wp_title('|', true, 'right'); ?></title>
        
        <link rel="preload" as="font" type="font/woff2" crossorigin
              href="<?php echo get_stylesheet_directory_uri() . '/fonts/plus-jakarta-sans-latin-regular/plus-jakarta-sans-latin-regular.woff2'; ?>"/>
        <link rel="preload" as="font" type="font/woff2" crossorigin
              href="<?php echo get_stylesheet_directory_uri() . '/fonts/plus-jakarta-sans-latin-500/plus-jakarta-sans-latin-500.woff2'; ?>"/>
        <link rel="preload" as="font" type="font/woff2" crossorigin
              href="<?php echo get_stylesheet_directory_uri() . '/fonts/plus-jakarta-sans-latin-700/plus-jakarta-sans-latin-700.woff2'; ?>"/>
        <?php wp_head(); ?>
    </head>

<body <?php body_class(); ?>>

<?php wp_body_open(); ?>
<?php // Metronet Tag Manager outputs GTM in wp_head; its body field is kses-stripped on WP 7.2, so noscript lives here. ?>
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-57QBDZXW"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>

    <?php Partial::render('components/component-skip-link', [
        'hash' => 'ts-main',
        'text' => __("Skip to content", Theme::TEXT_DOMAIN)
    ]); ?>

    <header class="ts-header">

        <div class="ts-header__container container">

            <div class="ts-header__inner">
            
                <div class="ts-header__left">
                    <?php Partial::render('header/header-logo'); ?>
                </div>

                <div class="ts-header__right">
                    <?php Partial::render('header/main-navigation', ['items' => $mainItems, 'headerButton' => $headerButton]); ?>
                </div>

            </div>

        </div>

        <?php do_action('ts_render_search_overlay'); ?>

    </header>

    <?php Partial::render('header/mobile-navigation', ['items' => $mobileItems]); ?>