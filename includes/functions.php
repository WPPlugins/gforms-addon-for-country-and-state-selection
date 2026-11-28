<?php
// Ensure WordPress functions are available
if (!function_exists('add_action')) require_once(ABSPATH . 'wp-includes/plugin.php');
if (!function_exists('sanitize_text_field')) require_once(ABSPATH . 'wp-includes/formatting.php');
if (!function_exists('plugin_dir_path')) require_once(ABSPATH . 'wp-admin/includes/plugin.php');
if (!function_exists('wp_die')) require_once(ABSPATH . 'wp-includes/functions.php');
class GFCWS_Countrywisestate_Field_Ajax
{
    function __construct()
    {
        add_action('wp_ajax_Ajax_GFCWS_Filter_Record', array($this, 'Ajax_GFCWS_Filter_Record'));
        add_action('wp_ajax_nopriv_Ajax_GFCWS_Filter_Record', array($this, 'Ajax_GFCWS_Filter_Record'));
        add_action('wp_ajax_Ajax_GFCWS_Filter', array($this, 'Ajax_GFCWS_Filter'));
        add_action('wp_ajax_nopriv_Ajax_GFCWS_Filter', array($this, 'Ajax_GFCWS_Filter'));
    }
    // AJAX handler for state dropdown based on selected country
    function Ajax_GFCWS_Filter_Record()
    {
        $country_request = isset($_GET['country']) ? sanitize_text_field(wp_unslash($_GET['country'])) : '';
        $state_request = isset($_GET['state']) ? sanitize_text_field(wp_unslash($_GET['state'])) : '';
        $csvFile = file(plugin_dir_path(__DIR__) . 'assets/data/states.csv');
        $rows = [];
        foreach ($csvFile as $line) {
            $row = str_getcsv($line);
            // Skip header line if present
            if (isset($row[0]) && strtolower($row[0]) === 'statename') {
                continue;
            }
            $rows[] = $row;
        }

        // Build country map keyed by multiple identifiers for robustness
        // Structure: [countryCode3] => ['name' => countryName, 'code2' => code2, 'states' => [[abbr, name], ...]]
        $countryMap = array();
        foreach ($rows as $values) {
            // Skip if not an array or has less than 5 elements
            if (!is_array($values) || count($values) < 5) {
                continue;
            }
            $stateName = isset($values[0]) ? trim($values[0]) : '';
            $stateAbbr = isset($values[1]) ? trim($values[1]) : '';
            $countryCode2 = isset($values[2]) ? trim($values[2]) : '';
            $countryName = isset($values[3]) ? trim($values[3]) : '';
            $countryCode3 = isset($values[4]) ? trim($values[4]) : '';
            if ($countryCode3 === '' && $countryName === '' && $countryCode2 === '') {
                continue;
            }
            if (!isset($countryMap[$countryCode3])) {
                $countryMap[$countryCode3] = array(
                    'name' => $countryName,
                    'code2' => $countryCode2,
                    'states' => array()
                );
            }
            if ($stateName !== '' || $stateAbbr !== '') {
                $countryMap[$countryCode3]['states'][] = array($stateAbbr, $stateName);
            }
        }

        // Resolve requested country: accept 3-letter code, 2-letter code, or full name
        $resolvedCountryKey = '';
        foreach ($countryMap as $code3 => $info) {
            if (
                strcasecmp($code3, $country_request) === 0 ||
                strcasecmp($info['code2'], $country_request) === 0 ||
                strcasecmp($info['name'], $country_request) === 0
            ) {
                $resolvedCountryKey = $code3;
                break;
            }
        }

        $states_option = "<option value=''>Select State</option>";
        if ($resolvedCountryKey !== '' && isset($countryMap[$resolvedCountryKey])) {
            $states = $countryMap[$resolvedCountryKey]['states'];
            // Sort states alphabetically by name
            usort($states, function($a, $b) {
                return strcasecmp($a[1], $b[1]); // Compare by state name (index 1)
            });
            foreach ($states as $state) {
                $abbr = $state[0];
                $name = $state[1];
                if ($abbr === '' && $name === '') continue;
                $label = esc_html($name); // Show only the full name in dropdown text
                $value = trim($abbr) !== '' ? $abbr : $name;
                $selected = ( $state_request !== '' && ( strcasecmp( $state_request, $value ) === 0 || strcasecmp( $state_request, $name ) === 0 ) ) ? " selected='selected'" : '';
                $states_option .= "<option value='" . esc_attr($value) . "'{$selected}>" . $label . "</option>";
            }
        }

        echo $states_option;
        wp_die();
    }

    // AJAX handler for country dropdown and state selection (admin helper)
    function Ajax_GFCWS_Filter()
    {
        $country_request = isset($_GET['country']) ? sanitize_text_field($_GET['country']) : '';
        $state_request = isset($_GET['state']) ? sanitize_text_field($_GET['state']) : '';
        $csvFile = file(plugin_dir_path(__DIR__) . 'assets/data/states.csv');
        $rows = [];
        foreach ($csvFile as $line) {
            $row = str_getcsv($line);
            if (isset($row[0]) && strtolower($row[0]) === 'statename') {
                continue;
            }
            $rows[] = $row;
        }

        $countryMap = array();
        foreach ($rows as $values) {
            // Skip if not an array or has less than 5 elements
            if (!is_array($values) || count($values) < 5) {
                continue;
            }
            $stateName = isset($values[0]) ? trim($values[0]) : '';
            $stateAbbr = isset($values[1]) ? trim($values[1]) : '';
            $countryCode2 = isset($values[2]) ? trim($values[2]) : '';
            $countryName = isset($values[3]) ? trim($values[3]) : '';
            $countryCode3 = isset($values[4]) ? trim($values[4]) : '';
            if (!isset($countryMap[$countryCode3])) {
                $countryMap[$countryCode3] = array(
                    'name' => $countryName,
                    'code2' => $countryCode2,
                    'states' => array()
                );
            }
            if ($stateName !== '' || $stateAbbr !== '') {
                $countryMap[$countryCode3]['states'][] = array($stateAbbr, $stateName);
            }
        }

        // Sort countries alphabetically by name
        uasort($countryMap, function($a, $b) {
            return strcasecmp($a['name'], $b['name']);
        });
        
        $output_option = "<option value=''>Empty (no choices selected)</option>";
        if ($country_request === 'country') {
            // Return all countries
            foreach ($countryMap as $code3 => $info) {
                $label = esc_html($info['name']); // Show only the full name in dropdown text
                $output_option .= "<option value='" . esc_attr($code3) . "'>" . $label . "</option>";
            }
        } else {
            // Return states for a specific country
            $resolved = '';
            foreach ($countryMap as $code3 => $info) {
                if (
                    strcasecmp($code3, $country_request) === 0 ||
                    strcasecmp($info['code2'], $country_request) === 0 ||
                    strcasecmp($info['name'], $country_request) === 0
                ) {
                    $resolved = $code3;
                    break;
                }
            }
            if ($resolved !== '' && isset($countryMap[$resolved])) {
                $states = $countryMap[$resolved]['states'];
                // Sort states alphabetically by name
                usort($states, function($a, $b) { 
                    return strcasecmp($a[1], $b[1]); // Compare by state name (index 1)
                });
                foreach ($states as $state) {
                    $abbr = $state[0];
                    $name = $state[1];
                    $value = $abbr !== '' ? $abbr : $name;
                    $label = $name; // Show only the full name in dropdown text
                    $selected = ($state_request !== '' && strcasecmp($state_request, $value) === 0) ? 'selected' : '';
                    $output_option .= "<option value='" . esc_attr($value) . "' {$selected}>" . esc_html($label) . "</option>";
                }
            }
        }
        echo json_encode([$output_option]);
        wp_die();
    }
}
new GFCWS_Countrywisestate_Field_Ajax;
