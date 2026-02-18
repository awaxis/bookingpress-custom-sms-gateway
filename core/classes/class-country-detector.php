<?php
/**
 * Country Detector Class
 * Extracts country code from phone number
 *
 * @package BookingPress_Custom_SMS_Gateway
 * @since 2.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BPCSG_Country_Detector
 */
class BPCSG_Country_Detector {

    /**
     * Map of country calling codes to ISO country codes
     *
     * @var array
     */
    private static $country_calling_codes = array(
        '1'    => 'US',  '7'    => 'RU',  '20'   => 'EG',  '27'   => 'ZA',
        '30'   => 'GR',  '31'   => 'NL',  '32'   => 'BE',  '33'   => 'FR',
        '34'   => 'ES',  '36'   => 'HU',  '39'   => 'IT',  '40'   => 'RO',
        '41'   => 'CH',  '43'   => 'AT',  '44'   => 'GB',  '45'   => 'DK',
        '46'   => 'SE',  '47'   => 'NO',  '48'   => 'PL',  '49'   => 'DE',
        '51'   => 'PE',  '52'   => 'MX',  '53'   => 'CU',  '54'   => 'AR',
        '55'   => 'BR',  '56'   => 'CL',  '57'   => 'CO',  '58'   => 'VE',
        '60'   => 'MY',  '61'   => 'AU',  '62'   => 'ID',  '63'   => 'PH',
        '64'   => 'NZ',  '65'   => 'SG',  '66'   => 'TH',  '81'   => 'JP',
        '82'   => 'KR',  '84'   => 'VN',  '86'   => 'CN',  '90'   => 'TR',
        '91'   => 'IN',  '92'   => 'PK',  '93'   => 'AF',  '94'   => 'LK',
        '95'   => 'MM',  '98'   => 'IR',  '212'  => 'MA',  '213'  => 'DZ',
        '216'  => 'TN',  '218'  => 'LY',  '220'  => 'GM',  '221'  => 'SN',
        '222'  => 'MR',  '223'  => 'ML',  '224'  => 'GN',  '225'  => 'CI',
        '226'  => 'BF',  '227'  => 'NE',  '228'  => 'TG',  '229'  => 'BJ',
        '230'  => 'MU',  '231'  => 'LR',  '232'  => 'SL',  '233'  => 'GH',
        '234'  => 'NG',  '235'  => 'TD',  '236'  => 'CF',  '237'  => 'CM',
        '238'  => 'CV',  '239'  => 'ST',  '240'  => 'GQ',  '241'  => 'GA',
        '242'  => 'CG',  '243'  => 'CD',  '244'  => 'AO',  '245'  => 'GW',
        '246'  => 'IO',  '247'  => 'AC',  '248'  => 'SC',  '249'  => 'SD',
        '250'  => 'RW',  '251'  => 'ET',  '252'  => 'SO',  '253'  => 'DJ',
        '254'  => 'KE',  '255'  => 'TZ',  '256'  => 'UG',  '257'  => 'BI',
        '258'  => 'MZ',  '260'  => 'ZM',  '261'  => 'MG',  '262'  => 'RE',
        '263'  => 'ZW',  '264'  => 'NA',  '265'  => 'MW',  '266'  => 'LS',
        '267'  => 'BW',  '268'  => 'SZ',  '269'  => 'KM',  '290'  => 'SH',
        '291'  => 'ER',  '297'  => 'AW',  '298'  => 'FO',  '299'  => 'GL',
        '350'  => 'GI',  '351'  => 'PT',  '352'  => 'LU',  '353'  => 'IE',
        '354'  => 'IS',  '355'  => 'AL',  '356'  => 'MT',  '357'  => 'CY',
        '358'  => 'FI',  '359'  => 'BG',  '370'  => 'LT',  '371'  => 'LV',
        '372'  => 'EE',  '373'  => 'MD',  '374'  => 'AM',  '375'  => 'BY',
        '376'  => 'AD',  '377'  => 'MC',  '378'  => 'SM',  '380'  => 'UA',
        '381'  => 'RS',  '382'  => 'ME',  '383'  => 'XK',  '385'  => 'HR',
        '386'  => 'SI',  '387'  => 'BA',  '389'  => 'MK',  '420'  => 'CZ',
        '421'  => 'SK',  '423'  => 'LI',  '500'  => 'FK',  '501'  => 'BZ',
        '502'  => 'GT',  '503'  => 'SV',  '504'  => 'HN',  '505'  => 'NI',
        '506'  => 'CR',  '507'  => 'PA',  '508'  => 'PM',  '509'  => 'HT',
        '590'  => 'GP',  '591'  => 'BO',  '592'  => 'GY',  '593'  => 'EC',
        '594'  => 'GF',  '595'  => 'PY',  '596'  => 'MQ',  '597'  => 'SR',
        '598'  => 'UY',  '599'  => 'AN',  '670'  => 'TL',  '672'  => 'NF',
        '673'  => 'BN',  '674'  => 'NR',  '675'  => 'PG',  '676'  => 'TO',
        '677'  => 'SB',  '678'  => 'VU',  '679'  => 'FJ',  '680'  => 'PW',
        '681'  => 'WF',  '682'  => 'CK',  '683'  => 'NU',  '685'  => 'WS',
        '686'  => 'KI',  '687'  => 'NC',  '688'  => 'TV',  '689'  => 'PF',
        '690'  => 'TK',  '691'  => 'FM',  '692'  => 'MH',  '850'  => 'KP',
        '852'  => 'HK',  '853'  => 'MO',  '855'  => 'KH',  '856'  => 'LA',
        '880'  => 'BD',  '886'  => 'TW',  '960'  => 'MV',  '961'  => 'LB',
        '962'  => 'JO',  '963'  => 'SY',  '964'  => 'IQ',  '965'  => 'KW',
        '966'  => 'SA',  '967'  => 'YE',  '968'  => 'OM',  '970'  => 'PS',
        '971'  => 'AE',  '972'  => 'IL',  '973'  => 'BH',  '974'  => 'QA',
        '975'  => 'BT',  '976'  => 'MN',  '977'  => 'NP',  '992'  => 'TJ',
        '993'  => 'TM',  '994'  => 'AZ',  '995'  => 'GE',  '996'  => 'KG',
        '998'  => 'UZ',
    );

    /**
     * Extract country code from phone number
     * Converts country calling code (e.g., +49, +1) to ISO country code (e.g., DE, US)
     *
     * @param string $phone_number Phone number with country code
     * @return string ISO country code (default: DE)
     */
    public static function get_country_from_phone_number($phone_number) {
        // Remove spaces, dashes, parentheses
        $phone_number = preg_replace('/[\s\-\(\)]+/', '', $phone_number);

        // Try to match country calling codes (check longer codes first)
        if (preg_match('/^\+?(\d{1,4})/', $phone_number, $matches)) {
            $calling_code = $matches[1];

            // Try to find exact match, starting with longer codes
            for ($len = min(strlen($calling_code), 4); $len >= 1; $len--) {
                $code = substr($calling_code, 0, $len);
                if (isset(self::$country_calling_codes[$code])) {
                    return self::$country_calling_codes[$code];
                }
            }
        }

        // Default to Germany if no match found
        return 'DE';
    }

    /**
     * Get calling code from country code
     *
     * @param string $country_code ISO country code
     * @return string|null Calling code or null if not found
     */
    public static function get_calling_code_from_country($country_code) {
        $calling_code = array_search($country_code, self::$country_calling_codes);
        return $calling_code !== false ? $calling_code : null;
    }

    /**
     * Extract calling code from phone number (e.g., +49, +33)
     * Returns the country calling code with + prefix
     *
     * @param string $phone_number Phone number with country code
     * @return string Calling code with + prefix (e.g., '+49', '+33')
     */
    public static function extract_calling_code($phone_number) {
        // Remove spaces, dashes, parentheses, but keep + if present
        $phone_number = preg_replace('/[\s\-\(\)]+/', '', $phone_number);

        // Try to match country calling codes (check longer codes first)
        if (preg_match('/^\+?(\d{1,4})/', $phone_number, $matches)) {
            $calling_code = $matches[1];

            // Try to find exact match, starting with longer codes
            for ($len = min(strlen($calling_code), 4); $len >= 1; $len--) {
                $code = substr($calling_code, 0, $len);
                if (isset(self::$country_calling_codes[$code])) {
                    return '+' . $code;
                }
            }
        }

        // Default to +49 (Germany) if no match found
        return '+49';
    }

    /**
     * Extract phone number without country code
     * Removes country calling code and any special characters/spaces
     *
     * @param string $phone_number Full phone number with country code
     * @return string Phone number without country code (digits only)
     */
    public static function extract_phone_without_country_code($phone_number) {
        // Remove all special characters and spaces first
        $cleaned = preg_replace('/[\s\-\(\)]+/', '', $phone_number);

        // Remove leading + if present
        $cleaned = ltrim($cleaned, '+');

        // Extract the calling code length
        if (preg_match('/^(\d{1,4})/', $cleaned, $matches)) {
            $potential_code = $matches[1];

            // Try to find exact match, starting with longer codes
            for ($len = min(strlen($potential_code), 4); $len >= 1; $len--) {
                $code = substr($potential_code, 0, $len);
                if (isset(self::$country_calling_codes[$code])) {
                    // Remove the country code from the number
                    $phone_without_code = substr($cleaned, $len);
                    // Return only digits
                    return preg_replace('/[^0-9]/', '', $phone_without_code);
                }
            }
        }

        // If no country code found, return the cleaned number (digits only)
        return preg_replace('/[^0-9]/', '', $cleaned);
    }
}
