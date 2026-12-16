<?php

namespace TechnoSapiens;

use TechnoSapiens\Core\Singleton;

/**
 * Class GravityFormsTrackingComponent
 * @package TechnoSapiens
 */
class GravityFormsTrackingComponent extends Singleton {

    /**
     * Name of the tracking event that is pushed to the dataLayer.
     * @var string
     */
    const TRACKING_EVENT_NAME = 'ts_form_submit_enhanced';

    /**
     * Query parameter name that is used to track the form entry ID on redirect.
     * @var string
     */
    const TRACKING_QUERY_PARAM = 'ts-form-entry-id';

    /**
     * Query parameter name for the HMAC token that authorises entry field exposure.
     * @var string
     */
    const TRACKING_TOKEN_PARAM = 'ts-form-entry-token';

    /**
     * Verified redirect entry for the current request, or null when missing/invalid.
     * @var array|null
     */
    private static ?array $verifiedRedirectEntry = null;

    /**
     * Whether the verified redirect entry has already been resolved this request.
     * @var bool
     */
    private static bool $verifiedRedirectEntryResolved = false;

    /**
     * GravityFormsTrackingComponent constructor.
     */
    protected function __construct() {
        global $pagenow;
        if (!is_admin()) {

            //add advanced form submit event tracking using dataLayer for submission with confirmation
            add_filter('gform_confirmation', [$this, 'filterGravityFormConfirmation'], PHP_INT_MAX, 4);

            //add advanced form submit event tracking for submission with redirect
            if (
                isset($_GET[self::TRACKING_QUERY_PARAM], $_GET[self::TRACKING_TOKEN_PARAM])
                && is_numeric($_GET[self::TRACKING_QUERY_PARAM])
            ) {
                add_action('wp_footer', [$this, 'handleGravityFormRedirectTracking']);
            }
        }
    }

    /**
     * Load the Gravity Forms entry from redirect query params when the HMAC token is valid.
     * Cached per request so tracking and personalisation share one lookup.
     * @return array|null
     */
    public static function getVerifiedRedirectEntry(): ?array {
        if (self::$verifiedRedirectEntryResolved) {
            return self::$verifiedRedirectEntry;
        }

        self::$verifiedRedirectEntryResolved = true;
        self::$verifiedRedirectEntry = null;

        if (
            !isset($_GET[self::TRACKING_QUERY_PARAM], $_GET[self::TRACKING_TOKEN_PARAM])
            || !is_numeric($_GET[self::TRACKING_QUERY_PARAM])
        ) {
            return null;
        }

        $entryId = (int)$_GET[self::TRACKING_QUERY_PARAM];
        $token = sanitize_text_field(wp_unslash($_GET[self::TRACKING_TOKEN_PARAM]));

        if (!self::verifyTrackingToken($entryId, $token)) {
            return null;
        }

        $entry = \GFAPI::get_entry($entryId);
        if (is_wp_error($entry) || !is_array($entry)) {
            return null;
        }

        self::$verifiedRedirectEntry = $entry;
        return self::$verifiedRedirectEntry;
    }

    /**
     * Create a time-limited HMAC token bound to an entry ID so redirect tracking cannot be guessed.
     * @param int $entryId
     * @return string
     */
    public static function createTrackingToken(int $entryId): string {
        return FormTrackingToken::create($entryId, wp_salt('auth'));
    }

    /**
     * Verify a tracking token for the given entry ID (signature + expiry).
     * @param int $entryId
     * @param string $token
     * @return bool
     */
    public static function verifyTrackingToken(int $entryId, string $token): bool {
        return FormTrackingToken::verify($entryId, $token, wp_salt('auth'));
    }

    /**
     * Add script tag which fires dataLayer event after successful form submission
     * @param string|array $confirmation
     * @param array $form
     * @param array $entry
     * @param bool $ajax
     * @return string|array
     */
    public static function filterGravityFormConfirmation(string|array $confirmation, array $form, array $entry, bool $ajax): string|array {
        //handle redirect confirmation - add the entry to the query parameter string
        if (isset($confirmation['redirect'])) {
            $entryId = (int)rgar($entry, 'id');
            $confirmation['redirect'] = add_query_arg([
                self::TRACKING_QUERY_PARAM => $entryId,
                self::TRACKING_TOKEN_PARAM => self::createTrackingToken($entryId),
            ], $confirmation['redirect']);

            return $confirmation;
        } elseif (is_string($confirmation)) {

            //check if entry is already tracked
            if (rgar($entry, (self::TRACKING_EVENT_NAME . '_tracked'))) return $confirmation;

            //set up basic data layer variables
            $dataLayerObject = new \stdClass();
            $dataLayerObject->event = self::TRACKING_EVENT_NAME;
            $dataLayerObject->timestamp = time();
            $dataLayerObject->formId = (int)rgar($form, 'id');
            $dataLayerObject->formTitle = (string)rgar($form, 'title');
            $dataLayerObject->entryId = (int)rgar($entry, 'id');
            $dataLayerObject->entryUrl = (string)rgar($entry, 'source_url');
            $dataLayerObject->entryIsSpam = rgar($entry, 'status') === 'spam';;

            // Non-PII only: field types/ids and consent flags — never email, phone, name, or message text
            $doNotTrackTypes = ['section', 'honeypot', 'captcha', 'html', 'password', 'page', 'post_image', 'post_title', 'post_content', 'post_tags', 'post_custom_field', 'singleproduct', 'singleshipping', 'total', 'row_start', 'row_end'];
            $piiFieldTypes = ['email', 'phone', 'name', 'text', 'textarea', 'address', 'website', 'list'];

            $dataLayerObject->fieldSummary = [];
            $dataLayerObject->consentFlags = [];
            foreach ($form['fields'] as $field) {
                if (\GFCommon::is_product_field($field->type) || \GFCommon::is_post_field($field)) {
                    continue;
                }

                $inputType = $field->get_input_type();
                if (in_array($inputType, $doNotTrackTypes, true)) {
                    continue;
                }

                $fieldId = (int)rgar($field, 'id');
                $fieldType = (string)rgar($field, 'type');
                $dataLayerObject->fieldSummary[] = [
                    'id' => $fieldId,
                    'type' => $fieldType,
                ];

                if ($fieldType === 'consent' || $inputType === 'consent') {
                    $parsedValue = \RGFormsModel::get_lead_field_value($entry, $field);
                    if (is_serialized($parsedValue)) {
                        $parsedValue = unserialize($parsedValue, ['allowed_classes' => false]);
                    }
                    $granted = false;
                    if (is_array($parsedValue)) {
                        $first = $parsedValue[array_key_first($parsedValue)] ?? '';
                        $granted = is_string($first) && $first !== '';
                    } elseif (is_string($parsedValue)) {
                        $granted = $parsedValue !== '';
                    }
                    $dataLayerObject->consentFlags[] = [
                        'id' => $fieldId,
                        'granted' => $granted,
                    ];
                    continue;
                }

                if (in_array($inputType, $piiFieldTypes, true) || in_array($fieldType, $piiFieldTypes, true)) {
                    continue;
                }
            }

            ob_start(); ?>

            <script type="text/javascript">
                (function () {
                    window.dataLayer = window.dataLayer || [];
                    var submitEvent = <?php echo wp_json_encode($dataLayerObject, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
                    var eventExists = window.dataLayer.find((event) => JSON.stringify(event) === JSON.stringify(submitEvent));
                    if (!eventExists) window.dataLayer.push(submitEvent);
                }());
            </script>

            <?php

            $confirmation .= ob_get_clean();

            //set event to tracked to prevent multiple executions
            gform_update_meta($entry['id'], (self::TRACKING_EVENT_NAME . '_tracked'), true);
        }

        return $confirmation;
    }

    /**
     * Add enhanced form tracking event on redirect page
     * @return void
     */
    public static function handleGravityFormRedirectTracking(): void {
        $entry = self::getVerifiedRedirectEntry();
        if (!$entry) {
            return;
        }

        $form = \GFAPI::get_form($entry['form_id']);
        if ($form) {
            $confirmation = self::filterGravityFormConfirmation('', $form, $entry, false);
            if ($confirmation) echo $confirmation;
        }
    }
}
