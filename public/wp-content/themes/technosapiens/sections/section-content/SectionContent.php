<?php

namespace TechnoSapiens;

use TechnoSapiens\Core\Formatting;
use TechnoSapiens\Core\Singleton;

class SectionContent extends Singleton {
    use SectionReferenceTrait;

    public const SECTION_ID = 'section_section_content';
    public const SECTION_SLUG = 'section-content';

    private const ALLOWED_INDENTS = ['1', '2', '3'];

    protected function __construct() {
        $supports = [];
        $postTypes = [];

        $this->registerReferenceSection(
            __('Content section.', Theme::TEXT_DOMAIN),
            'text',
            false,
            $supports,
            $postTypes
        );
    }

    public static function getSectionLabel(): string {
        return __('Content', Theme::TEXT_DOMAIN);
    }

    public function getSectionTitle(): string {
        return get_field('section_title') ?? '';
    }

    public function getContentBlocks(): array {
        $items = get_field('content_blocks') ?? [];

        if (!is_array($items)) {
            return [];
        }

        $blocks = [];

        foreach ($items as $item) {
            $text = $item['content_text'] ?? '';
            $indent = $item['content_indent'] ?? '1';

            if (!$text) {
                continue;
            }

            if (!in_array($indent, self::ALLOWED_INDENTS, true)) {
                $indent = '1';
            }

            $blocks[] = [
                'indent' => $indent,
                'text' => Formatting::toHtml($text),
            ];
        }

        return $blocks;
    }
}
