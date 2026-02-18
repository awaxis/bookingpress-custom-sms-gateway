<?php
/**
 * SMS Utils Class
 * Handles SMS Utils functions
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPCSG_SMS_Utils
 */
class BPCSG_SMS_Utils {

    /**
     * Constructor
     */
    private function __construct() {
        // Private constructor to prevent direct instantiation
    }

    /**
     * Sanitize SMS message to remove unsupported characters
     *
     * @param string $message Original SMS message
     * @return string Sanitized SMS message
     */
    public static function sanitize_sms_message($message) {
        $original_message = $message;

        // Step 1: Replace common problematic characters with safe alternatives
        $replacements = array(
            "\u{201C}" => '"',  "\u{201D}" => '"',  "\u{201E}" => '"',
            "\u{2018}" => "'",  "\u{2019}" => "'",  "\u{201A}" => "'",
            "\u{2013}" => '-',  "\u{2014}" => '-',  "\u{2015}" => '-',
            "\u{00A0}" => ' ',  "\u{2002}" => ' ',  "\u{2003}" => ' ',
            "\u{2009}" => ' ',  "\u{2022}" => '*',  "\u{2023}" => '*',
            "\u{2026}" => '...', "\u{2032}" => "'",  "\u{2033}" => '"',
        );

        $message = str_replace(array_keys($replacements), array_values($replacements), $message);

        // Step 2: Remove characters not supported by AWS SMS
        $sanitized_message = '';
        $allowed_special_chars = [338, 339, 352, 353, 376, 402];

        for ($i = 0; $i < mb_strlen($message); $i++) {
            $char = mb_substr($message, $i, 1);
            $char_code = mb_ord($char);

            if ($char_code <= 127 ||
                ($char_code >= 160 && $char_code <= 255) ||
                in_array($char_code, $allowed_special_chars)) {
                $sanitized_message .= $char;
            }
        }

        // Log sanitization if characters were removed
        if (get_option('bpcsg_enable_debug_logging', false) && $original_message !== $sanitized_message) {
            error_log(sprintf(
                '[BookingPress Custom SMS Gateway] SMS sanitized: %d characters removed',
                mb_strlen($original_message) - mb_strlen($sanitized_message)
            ));
        }

        return $sanitized_message;
    }

}