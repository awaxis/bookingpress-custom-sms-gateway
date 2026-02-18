<?php
/**
 * Encryption Utility Class
 * Handles encryption and decryption of sensitive data
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPCSG_Encryption
 */
class BPCSG_Encryption {

    /**
     * Encryption method
     */
    const METHOD = 'AES-256-CBC';

    /**
     * Get encryption key
     * Uses WordPress AUTH_KEY and SECURE_AUTH_KEY for extra security
     *
     * @return string
     */
    private static function get_key() {
        // Combine WordPress keys to create a unique encryption key
        $key = AUTH_KEY . SECURE_AUTH_KEY;

        // Hash to get consistent 32-byte key for AES-256
        return substr(hash('sha256', $key, true), 0, 32);
    }

    /**
     * Encrypt a value
     *
     * @param string $value Value to encrypt
     * @return string Encrypted value (base64 encoded)
     */
    public static function encrypt($value) {
        if (empty($value)) {
            return '';
        }

        // Generate random initialization vector
        $iv_length = openssl_cipher_iv_length(self::METHOD);
        $iv = openssl_random_pseudo_bytes($iv_length);

        // Encrypt the value
        $encrypted = openssl_encrypt(
            $value,
            self::METHOD,
            self::get_key(),
            0,
            $iv
        );

        // Combine IV and encrypted data, then base64 encode
        return base64_encode($iv . $encrypted);
    }

    /**
     * Decrypt a value
     *
     * @param string $encrypted_value Encrypted value (base64 encoded)
     * @return string Decrypted value
     */
    public static function decrypt($encrypted_value) {
        if (empty($encrypted_value)) {
            return '';
        }

        // Decode base64
        $data = base64_decode($encrypted_value, true);

        if ($data === false) {
            // Not valid base64, might be plain text (backward compatibility)
            return $encrypted_value;
        }

        // Extract IV and encrypted data
        $iv_length = openssl_cipher_iv_length(self::METHOD);

        if (strlen($data) < $iv_length) {
            // Data too short, might be plain text (backward compatibility)
            return $encrypted_value;
        }

        $iv = substr($data, 0, $iv_length);
        $encrypted = substr($data, $iv_length);

        // Decrypt the value
        $decrypted = openssl_decrypt(
            $encrypted,
            self::METHOD,
            self::get_key(),
            0,
            $iv
        );

        // If decryption failed, return original (backward compatibility)
        return $decrypted !== false ? $decrypted : $encrypted_value;
    }

    /**
     * Check if a value is encrypted
     *
     * @param string $value Value to check
     * @return bool True if encrypted, false otherwise
     */
    public static function is_encrypted($value) {
        if (empty($value)) {
            return false;
        }

        // Check if it's valid base64
        $decoded = base64_decode($value, true);
        if ($decoded === false) {
            return false;
        }

        // Check if it has the minimum length (IV + some encrypted data)
        $iv_length = openssl_cipher_iv_length(self::METHOD);
        return strlen($decoded) > $iv_length;
    }

    /**
     * Update option with encryption
     *
     * @param string $option_name Option name
     * @param string $value Value to encrypt and save
     * @return bool True on success, false on failure
     */
    public static function update_encrypted_option($option_name, $value) {
        if (empty($value)) {
            return update_option($option_name, '');
        }

        $encrypted = self::encrypt($value);
        return update_option($option_name, $encrypted);
    }

    /**
     * Get option with decryption
     *
     * @param string $option_name Option name
     * @param mixed $default Default value if option doesn't exist
     * @return string Decrypted value
     */
    public static function get_encrypted_option($option_name, $default = '') {
        $value = get_option($option_name, $default);

        if (empty($value)) {
            return $default;
        }

        return self::decrypt($value);
    }
}
