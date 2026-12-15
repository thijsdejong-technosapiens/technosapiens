<?php

namespace TechnoSapiens;

use TechnoSapiens\Core\Singleton;

/**
 * Class GravityFormsEntryNameComponent
 * @package TechnoSapiens
 */
class GravityFormsEntryNameComponent extends Singleton {

    /**
     * Shortcode tag that outputs the verified entry name.
     * @var string
     */
    const SHORTCODE = 'gf_entry_name';

    /**
     * Gravity Forms admin label used to locate the name field.
     * @var string
     */
    const FIELD_ADMIN_LABEL = 'entry_name';

    /**
     * GravityFormsEntryNameComponent constructor.
     */
    protected function __construct() {
        add_shortcode(self::SHORTCODE, [self::class, 'renderEntryNameShortcode']);
    }

    /**
     * Render the escaped entry name from a verified thank-you redirect, or empty string.
     * @return string
     */
    public static function renderEntryNameShortcode(): string {
        $entry = GravityFormsTrackingComponent::getVerifiedRedirectEntry();
        if (!$entry) {
            return '';
        }

        $name = self::getEntryValueByAdminLabel($entry, self::FIELD_ADMIN_LABEL);
        if ($name === '') {
            return '';
        }

        return esc_html($name);
    }

    /**
     * Read a trimmed plain-text value from the entry field with the given admin label.
     * @param array $entry
     * @param string $adminLabel
     * @return string
     */
    public static function getEntryValueByAdminLabel(array $entry, string $adminLabel): string {
        $formId = (int)rgar($entry, 'form_id');
        if ($formId < 1 || $adminLabel === '') {
            return '';
        }

        $form = \GFAPI::get_form($formId);
        if (!$form || empty($form['fields'])) {
            return '';
        }

        foreach ($form['fields'] as $field) {
            if ((string)rgar($field, 'adminLabel') !== $adminLabel) {
                continue;
            }

            $parsedValue = \RGFormsModel::get_lead_field_value($entry, $field);
            if (is_array($parsedValue)) {
                $values = [];
                foreach ($parsedValue as $valueItem) {
                    if ($valueItem) {
                        $values[] = trim(wp_strip_all_tags((string)$valueItem));
                    }
                }
                return trim(implode(' ', $values));
            }

            if (is_string($parsedValue) || is_numeric($parsedValue)) {
                return trim(wp_strip_all_tags((string)$parsedValue));
            }

            return '';
        }

        return '';
    }
}
