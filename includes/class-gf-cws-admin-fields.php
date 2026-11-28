<?php
// Ensure Gravity Forms and WordPress functions are available
if (!class_exists('GF_Field')) require_once(ABSPATH . 'wp-content/plugins/gravityforms/includes/fields/class-gf-field.php');
if (!function_exists('esc_attr__')) require_once(ABSPATH . 'wp-includes/l10n.php');
if (!class_exists('GFCommon')) require_once(ABSPATH . 'wp-content/plugins/gravityforms/common.php');
if (!function_exists('__')) require_once(ABSPATH . 'wp-includes/l10n.php');
if (!class_exists('GFForms')) die();

class GF_ADMIN_FIELDS_MODULE extends GF_Field {
    public $type = 'countrywisestate';

    public function get_form_editor_field_title() {
        return esc_attr__( 'Lookup', 'gfcws' );
    }
    public function get_form_editor_field_icon() {
        return 'gform-icon gform-icon--place';
    }
    public function get_form_editor_button() {
        return array(
            'group' => 'advanced_fields',
            'text'  => $this->get_form_editor_field_title(),
            'icon'  => $this->get_form_editor_field_icon(),
        );
    }
    function get_form_editor_field_settings() {
        return array(
            'label_setting',
            'description_setting',
            'input_placeholders_setting',
            'admin_label_setting',
            'label_placement_setting',
            'sub_label_placement_setting',
            'input_class_setting',
            'countrywisestate_setting',
            'css_class_setting',
            'visibility_setting',
            'conditional_logic_field_setting',
            'description_setting',
            'rules_setting',
            'prepopulate_field_setting',
        );
    }
    public function is_conditional_logic_supported() { return true; }
    public function get_required_inputs_ids() { return array( '1', '2'); }
    public function get_field_container_tag( $form ) {
        if ( GFCommon::is_legacy_markup_enabled( $form ) ) {
            return parent::get_field_container_tag( $form );
        }
        return 'fieldset';
    }
    function validate( $value, $form ) {
        $newval = array();
        foreach($value as $key => $data){
            $newval[$key] = ($data == 'No data') ? '' : sanitize_text_field($data);
        }
        if ( $this->isRequired ) {
            $message = $this->complex_validation_message( $newval, $this->get_required_inputs_ids() );
            if ( $message ) {
                $this->failed_validation  = true;
                $message_intro            = empty( $this->errorMessage ) ? __( 'This field is required.', 'gfcws' ) : $this->errorMessage;
                $this->validation_message = $message_intro . ' ' . $message;
            }
        }
    }
    public function get_conditional_logic_event_custom(){
        return "onchange='gf_apply_rules_addon(" . esc_attr($this->formId) . "," . GFCommon::json_encode( $this->conditionalLogicFields ) . ");'";
    }
    public function get_form_editor_inline_script_on_page_render() {
        $script = sprintf( "function SetDefaultValues_countrywisestate(field) {field.label = '%s';}", esc_js($this->get_form_editor_field_title()) ) . PHP_EOL;
        $script .= "jQuery(document).bind('gform_load_field_settings', function (event, field, form) {" .
                   "var inputClass = field.inputClass == undefined ? '' : field.inputClass;" .
                   "jQuery('#input_class_setting').val(inputClass);" .
                   "});" . PHP_EOL;
        $script .= "function SetInputClassSetting(value) {SetFieldProperty('inputClass', value);}" . PHP_EOL;
        return $script;
    }
    public function get_css_class() {
        $state_field_input  = GFFormsModel::get_input( $this, $this->id . '.1' );
        $country_field_input = GFFormsModel::get_input( $this, $this->id . '.2' );
        $css_class = '';
        if ( ! rgar( $state_field_input, 'isHidden' ) ) $css_class .= 'has_state ';
        if ( ! rgar( $country_field_input, 'isHidden' ) ) $css_class .= 'has_country ';
        $css_class .= 'ginput_container_address gform-grid-row';
        return trim( $css_class );
    }
    /**
     * Returns a country state fieldset.
     */
    public function get_field_input( $form, $value = '', $entry = null ) {
        $form_sub_label_placement  = rgar( $form, 'subLabelPlacement' );
        $id              = absint( $this->id );
        $form_id         = absint( $form['id'] );
        $is_entry_detail = $this->is_entry_detail();
        $is_form_editor  = $this->is_form_editor();
        $tabindex        = $this->get_tabindex();
        $is_admin        = $is_entry_detail || $is_form_editor;
        $css_class       = $this->get_css_class();
        $field_id        = $is_entry_detail || $is_form_editor || $form_id == 0 ? "input_$id" : 'input_' . $form_id . "_$id";
        $disabled_text   = $is_form_editor ? "disabled='disabled'" : '';
        $class_suffix    = $is_entry_detail ? '_admin' : '';
        $country = '';
        $states = '';
        if ( is_array( $value ) ) {
            $country_raw = rgar( $value, $this->id . '.1' );
            $states_raw = rgar( $value, $this->id . '.2' );
            
            // Convert to string if array
            if ( is_array( $country_raw ) ) {
                $country = esc_attr( implode( ', ', $country_raw ) );
            } else {
                $country = esc_attr( $country_raw );
            }
            
            if ( is_array( $states_raw ) ) {
                $states = esc_attr( implode( ', ', $states_raw ) );
            } else {
                $states = esc_attr( $states_raw );
            }
        }
        $country_input = GFFormsModel::get_input( $this, $this->id . '.1' );
        $states_input = GFFormsModel::get_input( $this, $this->id . '.2' );
        $country_sub_label = rgar( $country_input, 'customLabel' ) != '' ? esc_html($country_input['customLabel']) : apply_filters( "gform_name_country_{$form_id}", apply_filters( 'gform_name_country', __( 'Country', 'gforms-addon-for-country-and-state-selection' ), $form_id ), $form_id );
        $states_sub_label = rgar( $states_input, 'customLabel' ) != '' ? esc_html($states_input['customLabel']) : apply_filters( "gform_name_states_{$form_id}", apply_filters( 'gform_name_states', __( 'State', 'gforms-addon-for-country-and-state-selection' ), $form_id ), $form_id );
        $hide_country = isset($this->hideCountry) && $this->hideCountry || rgar( $country_input, 'isHidden' );
        $field = GFFormsModel::get_field( $form, $id );
        $logic_event           = 'class="gfield_select"';
        $inputClass            = isset($this->inputClass) ? esc_attr($this->inputClass) : '';
        $disabled_select       = $is_form_editor ? 'disabled="disabled"' : '';
        $required_attribute    = "";
        $field_sub_label_placement = isset($this->subLabelPlacement) ? $this->subLabelPlacement : '';
        $sub_label_class_attribute = $field_sub_label_placement == 'hidden_label' ? "class='hidden_sub_label'" : 'class="gform-field-label gform-field-label--type-sub"';
        $is_sub_label_above        = $field_sub_label_placement == 'above' || ( empty( $field_sub_label_placement ) && $form_sub_label_placement == 'above' );
        // Load country/state data
        $csvFile = file(plugin_dir_path( __DIR__ ) . 'assets/data/states.csv');
        $rows = [];
        foreach ($csvFile as $line) {
            $row = str_getcsv($line);
            // Skip header line if present
            if (isset($row[0]) && strtolower($row[0]) === 'statename') {
                continue;
            }
            $rows[] = $row;
        }

        // Build country map keyed by 3-letter country code
        $countryMap = array();
        foreach ($rows as $values) {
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
        // Sort countries alphabetically by name
        uasort($countryMap, function($a, $b) {
            return strcasecmp($a['name'], $b['name']);
        });
        $country_option = "";
        $states_option = "";
        $defaultValue = !empty($country) ? $country : (isset($field->defaultValue) ? $field->defaultValue : '');
        // Store original states value before it gets overwritten
        $original_states_value = !empty($states) ? $states : (isset($field->field_state_value) ? $field->field_state_value : '');
        $defaultstate = $original_states_value;
        // Build country and state dropdown options
        $boolean_defaultValue = false;
        $resolvedDefaultCountry = '';
        
        // Resolve default country (accept 3-letter code, 2-letter code, or full name)
        foreach ($countryMap as $code3 => $info) {
            if (
                strcasecmp($code3, $defaultValue) === 0 ||
                strcasecmp($info['code2'], $defaultValue) === 0 ||
                strcasecmp($info['name'], $defaultValue) === 0
            ) {
                $resolvedDefaultCountry = $code3;
                $boolean_defaultValue = true;
                break;
            }
        }
        
        if($boolean_defaultValue){
            foreach($countryMap as $code3 => $info){
                if ($code3 == $resolvedDefaultCountry) {
                    $country_option .= "<option value='" . esc_attr($code3) . "' selected>" . esc_html($info['name']) . "</option>";
                    $states = $info['states'];
                    // Sort states alphabetically by name
                    usort($states, function($a, $b) {
                        return strcasecmp($a[1], $b[1]); // Compare by state name (index 1)
                    });
                    foreach($states as $state){
                        $abbr = $state[0];
                        $name = $state[1];
                        $value = $abbr !== '' ? $abbr : $name;
                        $label = $name;
                        if($value == $defaultstate){
                            $states_option .= "<option value='" . esc_attr($value) . "' selected>" . esc_html($label) . "</option>";
                        } else {
                            $states_option .= "<option value='" . esc_attr($value) . "'>" . esc_html($label) . "</option>";
                        }
                    }
                    continue;
                }
                $country_option .= "<option value='" . esc_attr($code3) . "'>" . esc_html($info['name']) . "</option>";
            }
        } else {
            foreach($countryMap as $code3 => $info){
                $country_option .= "<option value='" . esc_attr($code3) . "'>" . esc_html($info['name']) . "</option>";
                $states = $info['states'];
                // Sort states alphabetically by name
                usort($states, function($a, $b) {
                    return strcasecmp($a[1], $b[1]); // Compare by state name (index 1)
                });
                foreach($states as $state){
                    $abbr = $state[0];
                    $name = $state[1];
                    $value = $abbr !== '' ? $abbr : $name;
                    $label = $name;
                    $states_option .= "<option value='" . esc_attr($value) . "'>" . esc_html($label) . "</option>";
                }
            }
        }
        $country_field = self::gfcws_get_country_field( $country_input, $id, $field_id, $country, $disabled_select, $country_option, $logic_event, $tabindex, $required_attribute);
        // Use original states value, not the overwritten array
        $states_field = self::gfcws_get_states_field( $states_input, $id, $form_id, $field_id, $original_states_value, $disabled_select, $states_option, $logic_event, $tabindex, $required_attribute);
        // Country field.
        if ( $is_admin || ! $hide_country ) {
            $style    = $hide_country ? "style='display:none;'" : '';
            if ( $is_sub_label_above ) {
                $countryinput = "<span class='ginput_left{$class_suffix} address_country ginput_address_country gf_left_half gform-grid-col' id='{$field_id}_1_container' {$style}><label for='{$field_id}_1' id='{$field_id}_1_label' {$sub_label_class_attribute}>{$country_sub_label}</label>{$country_field}</span>";
            } else {
                $countryinput = "<span class='ginput_left{$class_suffix} address_country ginput_address_country gf_left_half gform-grid-col' id='{$field_id}_1_container' {$style}>{$country_field}<label for='{$field_id}_1' id='{$field_id}_1_label' {$sub_label_class_attribute}>{$country_sub_label}</label></span>";
            }
        } else {
            $countryinput = sprintf( "<input type='hidden' class='gform_hidden' name='input_%d.1' id='%s_1' value='%s'/>", $id, $field_id, esc_attr($defaultValue) );
        }
        // State field.
        $style = ( $is_admin && ( isset($this->hideState) && $this->hideState || rgar( $states_input, 'isHidden' ) ) ) ? "style='display:none;'" : '';
        if ( $is_admin || ( !(isset($this->hideState) && $this->hideState) && ! rgar( $states_input, 'isHidden' ) ) ) {
            if ( $is_sub_label_above ) {
                $stateinput = "<span class='ginput_right{$class_suffix} gfcws_stateload address_state ginput_address_state gf_right_half gform-grid-col' id='{$field_id}_2_container' {$style}><label for='{$field_id}_2' id='{$field_id}_2_label' {$sub_label_class_attribute}>{$states_sub_label}</label>{$states_field}</span>";
            } else {
                $stateinput = "<span class='ginput_right{$class_suffix} gfcws_stateload address_state ginput_address_state gf_right_half gform-grid-col' id='{$field_id}_2_container' {$style}>{$states_field}<label for='{$field_id}_2' id='{$field_id}_2_label' {$sub_label_class_attribute}>{$states_sub_label}</label></span>";
            }
        } else {
            $stateinput = sprintf( "<input type='hidden' class='gform_hidden' name='input_%d.2' id='%s_2' value='%s'/>", $id, $field_id, esc_attr($original_states_value) );
        }
        $input = $countryinput . $stateinput;
        $show = "<div class='ginput_complex{$class_suffix} ginput_container {$css_class}' name='country_state_fliter' id='$field_id'>{$input}<div class='gf_clear gf_clear_complex'></div></div>";
        return $show;
    }
    /**
     * Returns a country select field.
     */
    public function gfcws_get_country_field($input, $id, $field_id, $country, $disabled_select, $country_option, $logic_event, $tabindex, $required_attribute){
        $placeholder_value_country = GFCommon::get_input_placeholder_value( $input );
        $options_country = "";
        $style_width='';
        $autocomplete_country = 'large';
        if ($placeholder_value_country) {
            $options_country .= "<option name='country_input_placeholders' value='{$placeholder_value_country}'>{$placeholder_value_country}</option>";
        }else{
            $options_country .= '<option value="">Select Country</option>';
        }
        $options_country .= $country_option;
        $markup = '';
        $markup .= "<select class='{$autocomplete_country}' data-show-subtext='true' data-live-search='true' name='input_{$id}.1' id='{$field_id}_1' {$logic_event} {$disabled_select} {$style_width} {$tabindex} {$required_attribute}>";
        $markup .= "{$options_country}";
        $markup .= "</select>";
        return $markup;
    }
    /**
     * Returns a state select field.
     */
    public function gfcws_get_states_field($input, $id, $form_id, $field_id, $states, $disabled_select, $states_option, $logic_event, $tabindex,  $required_attribute){
        $placeholder_value_states = GFCommon::get_input_placeholder_value( $input );
        $field = GFFormsModel::get_field( $form_id, $id );
        $options_states = "";
        $customInput = "";
        $autocomplete_states = 'large';
        if ($placeholder_value_states) {
            $options_states .= "<option name='states_input_placeholders' value='{$placeholder_value_states}'>{$placeholder_value_states}</option>";
        }else{
            $options_states .= '<option value="">Select State</option>';
        }
        $options_states .= $states_option;
        // Render both select and text input, hide text input by default
        // Convert states to string if it's an array
        $states_value = is_array( $states ) ? implode( ', ', $states ) : $states;
        $markup = "<select class='{$autocomplete_states}' data-custom-input='{$customInput}' data-default-state='" . esc_attr( $states_value ) . "' name='input_{$id}.2' id='{$field_id}_2' {$logic_event} {$disabled_select} {$tabindex} {$required_attribute}>{$options_states}</select>";
        $markup .= "<input type='text' class='gfcws_state_text_input' name='input_{$id}.2' id='{$field_id}_2_text' placeholder='Enter State/Region' value='" . esc_attr($states_value) . "' />";
        return $markup;
    }

    /**
     * Returns a entry detail.
     */
    public function get_value_entry_detail( $value, $currency = '', $use_text = false, $format = 'html', $media = 'screen' ) {
        if ( is_array( $value ) ) {
            $country_entry_raw = rgget( $this->id . '.1', $value );
            $states_entry_raw = rgget( $this->id . '.2', $value );
            
            // Convert arrays to strings
            if ( is_array( $country_entry_raw ) ) {
                $country_entry = trim( implode( ', ', $country_entry_raw ) );
            } else {
                $country_entry = trim( $country_entry_raw );
            }
            
            if ( is_array( $states_entry_raw ) ) {
                $states_entry = trim( implode( ', ', $states_entry_raw ) );
            } else {
                $states_entry = trim( $states_entry_raw );
            }

            $line_break = $format == 'html' ? '<br />' : "\n";

            $country_entry_ct = '';
            $states_entry_ct = '';
            if(!empty($states_entry ) ){
                $states_entry_ct = '<strong>State: </strong>'.$states_entry;
            }
            if(!empty($country_entry) ){
                $country_entry_ct = '<strong>Country: </strong>'.$country_entry .$line_break;
            }
            $address = $country_entry_ct . $states_entry_ct;
            return $address;
        } else {
            return '';
        }
    }


    /**
     * Returns a options of countries.
     *
     * @since Unknown
     *
     * @return array
     */
    public function get_country_dropdown( $selected_country = '', $placeholder = '' ) {
        $str       = '';
        $selected_country = strtolower( $selected_country );
        $countries = array_merge( array( '' ), $this->get_countries() );
        foreach ( $countries as $code => $country ) {
            if ( is_numeric( $code ) ) {
                $code = $country;
            }
            if ( empty( $country ) ) {
                $country = $placeholder;
            }


            $selected = strtolower( esc_attr( $code ) ) == $selected_country ? "selected='selected'" : '';
            $str .= "<option value='" . esc_attr( $code ) . "' $selected>" . esc_html( $country ) . '</option>';
        }

        return $str;
    }


    /**
     * Returns a list of countries.
     *
     * @since Unknown
     *
     * @return array
     */

    public function get_countries() {

        $countries = array_values( $this->get_default_countries() );
        sort( $countries );

        /**
         * A list of countries displayed in the Lookup field country drop down.
         *
         * @since Unknown
         *
         * @param array $countries ISO 3166-1 list of countries.
         */
        return apply_filters( 'gform_countries', $countries );

    }

    /**
     * Returns the default array of countries using the ISO 3166-1 alpha-2 code as the key to the country name.
     *
     * @return array
     *
     */

    public function get_default_countries() {

        $csvFile = file(plugin_dir_path( __DIR__ ) . 'assets/data/states.csv');
        $datas = [];
        foreach ($csvFile as $line) {
            $datas[] = str_getcsv($line);
        }
        $newcountry = array();
        foreach ($datas as $values) {
            $countrycode = $values[2];
            $country = $values[3];
            $newcountry[$countrycode] = $country;
        }

        $newcountrys = array_shift($newcountry);
        ksort($newcountry);
        return $newcountry;
    }
}
GF_Fields::register( new GF_ADMIN_FIELDS_MODULE() );