<?php

namespace TechnoSapiens;

use TechnoSapiens\Core\Singleton;

class SectionCookieDeclaration extends Singleton {
    use SectionReferenceTrait;

    public const SECTION_ID = 'section_section_cookie_declaration';
    public const SECTION_SLUG = 'section-cookie-declaration';

    protected function __construct() {
        $supports = [
            'multiple' => false,
        ];
        $postTypes = [];

        $this->registerReferenceSection(
            __('Show the Cookiebot cookie declaration on the page.', Theme::TEXT_DOMAIN),
            'privacy',
            false,
            $supports,
            $postTypes
        );
    }

    public static function getSectionLabel(): string {
        return __('Cookie declaration', Theme::TEXT_DOMAIN);
    }

    public function getCookiebotId(): string {
        $cookiebotId = get_field('cookiebot_id') ?? '';

        return is_string($cookiebotId) ? trim($cookiebotId) : '';
    }

    public function getDeclarationEmbedUrl(): string {
        $cookiebotId = $this->getCookiebotId();

        if ($cookiebotId === '') {
            return '';
        }

        return 'https://consent.cookiebot.com/' . rawurlencode($cookiebotId) . '/cd.js';
    }
}
