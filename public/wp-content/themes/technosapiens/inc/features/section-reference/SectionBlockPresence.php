<?php

namespace TechnoSapiens;

/**
 * One parse of the current request's posts to detect which ACF sections are present.
 * Avoids each section calling has_block() separately on the same content.
 */
class SectionBlockPresence {

    /**
     * Map of section slug => true for blocks found on this request.
     * @var array<string, true>|null
     */
    private static ?array $presentSlugs = null;

    /**
     * Whether the current page (plus $otherPosts) contains an ACF section block.
     * @param string $sectionSlug SECTION_SLUG without acf/ prefix (e.g. section-content)
     * @return bool
     */
    public static function pageHasSection(string $sectionSlug): bool {
        if (self::$presentSlugs === null) {
            self::$presentSlugs = self::detectPresentSlugs();
        }

        return isset(self::$presentSlugs[$sectionSlug]);
    }

    /**
     * Reset cache (tests / unusual bootstrap).
     * @return void
     */
    public static function reset(): void {
        self::$presentSlugs = null;
    }

    /**
     * @return array<string, true>
     */
    private static function detectPresentSlugs(): array {
        global $post, $otherPosts;

        $found = [];
        $posts = is_array($otherPosts) ? $otherPosts : [];
        if ($post) {
            array_unshift($posts, $post);
        }

        foreach ($posts as $pagePost) {
            if (!$pagePost || empty($pagePost->post_content) || !has_blocks($pagePost->post_content)) {
                continue;
            }

            $blocks = parse_blocks($pagePost->post_content);
            self::collectSectionSlugsFromBlocks($blocks, $found);
        }

        return $found;
    }

    /**
     * @param array $blocks
     * @param array<string, true> $found
     * @return void
     */
    private static function collectSectionSlugsFromBlocks(array $blocks, array &$found): void {
        foreach ($blocks as $block) {
            $name = $block['blockName'] ?? '';
            if (is_string($name) && str_starts_with($name, 'acf/section-')) {
                $slug = substr($name, strlen('acf/'));
                if ($slug !== '') {
                    $found[$slug] = true;
                }
            }

            if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                self::collectSectionSlugsFromBlocks($block['innerBlocks'], $found);
            }
        }
    }
}
