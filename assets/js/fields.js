/* Frontend Country / State field handling. */
window.gfcws = window.gfcws || {};
(function ($, gfcws) {
    'use strict';

    function findFieldParts($wrapper) {
        var fieldId = $wrapper.attr('id');
        return {
            id: fieldId,
            $country: $wrapper.find('select[id="' + fieldId + '_1"]'),
            $state: $wrapper.find('select[id="' + fieldId + '_2"]'),
            $stateText: $wrapper.find('input.gfcws_state_text_input, input[id="' + fieldId + '_2_text"]'),
            $stateContainer: $wrapper.find('#' + fieldId + '_2_container')
        };
    }

    function normalize(value) {
        return $.trim(String(value == null ? '' : value)).toLowerCase();
    }

    function selectDefaultState($state, defaultState) {
        if (!defaultState) return;
        var wanted = normalize(defaultState);
        var $match = $state.find('option').filter(function () {
            return normalize(this.value) === wanted || normalize($(this).text()) === wanted;
        }).first();
        if ($match.length) {
            $state.val($match.val());
        }
    }

    function setStateMode(parts, hasStates) {
        var $state = parts.$state;
        var $text = parts.$stateText;
        var originalName = $state.data('gfcws-original-name') || $state.attr('name') || $text.attr('name');

        if (originalName) {
            $state.data('gfcws-original-name', originalName);
        }

        if (hasStates) {
            $state.removeClass('gfcws-force-hide').prop('disabled', false).show();
            if (originalName) $state.attr('name', originalName);
            $text.hide().removeAttr('name');
        } else {
            $state.addClass('gfcws-force-hide').hide().prop('disabled', true).removeAttr('name');
            $text.show();
            if (originalName) $text.attr('name', originalName);
        }
        if (parts.$stateContainer.length) parts.$stateContainer.show();
    }

    function loadStates(parts, country, defaultState) {
        var ajaxObject = window.ajax_object || {};
        var $state = parts.$state;

        // The legacy admin.js handler used this class for a left-aligned GIF.
        // It is not needed by the current frontend loader and must not persist.
        $state.removeClass('stateselection').css({ 'background-image': 'none', 'background-position': 'right center' });

        if (!country || !ajaxObject.ajaxurl) {
            $state.html('<option value="">Select State</option>');
            setStateMode(parts, false);
            return;
        }

        $state.prop('disabled', true).removeClass('gfcws-force-hide').show();
        if (parts.$stateContainer.length) parts.$stateContainer.show();
        parts.$stateText.hide();

        $.ajax({
            type: 'GET',
            url: ajaxObject.ajaxurl,
            data: {
                action: 'Ajax_GFCWS_Filter_Record',
                country: country,
                state: defaultState || ''
            },
            dataType: 'html',
            cache: false
        }).done(function (html) {
            // Replace options only; do not initialize/destroy Select2 on this field.
            $state.html(html);
            selectDefaultState($state, defaultState);

            var stateCount = $state.find('option').filter(function () {
                return $.trim($(this).val()) !== '';
            }).length;
            setStateMode(parts, stateCount > 0);
        }).fail(function () {
            // Keep the control usable if the lookup request fails.
            $state.prop('disabled', false).show();
            if (parts.$stateContainer.length) parts.$stateContainer.show();
        }).always(function () {
            $state.removeClass('stateselection').css({ 'background-image': 'none', 'background-position': 'right center' });
            $state.prop('disabled', false);
        });
    }

    gfcws.initCountryStateFilterFrontend = function () {
        $('div[name="country_state_fliter"]').each(function () {
            var $wrapper = $(this);
            var parts = findFieldParts($wrapper);
            if (!parts.id || !parts.$country.length || !parts.$state.length) return;

            var eventNamespace = '.gfcws' + String(parts.id).replace(/[^a-zA-Z0-9]/g, '');
            var countrySelector = '#' + parts.id + ' select[id="' + parts.id + '_1"]';

            // Preserve the original submitted field name while switching controls.
            if (!parts.$state.data('gfcws-original-name')) {
                parts.$state.data('gfcws-original-name', parts.$state.attr('name') || parts.$stateText.attr('name'));
            }

            // Remove only this field's handlers before rebinding (Gravity Forms can re-render pages).
            $(document).off('change' + eventNamespace, countrySelector);
            $(document).on('change' + eventNamespace, countrySelector, function () {
                loadStates(parts, $(this).val(), '');
            });

            // Keep Select2, if present, limited to the country control.
            if ($.fn.select2 && !parts.$country.hasClass('select2-hidden-accessible')) {
                try {
                    parts.$country.select2({ width: '100%' });
                } catch (e) {
                    // Native select remains fully functional if Select2 cannot initialize.
                }
            }

            var country = parts.$country.val();
            var defaultState = parts.$state.attr('data-default-state') || parts.$state.val() || parts.$stateText.val() || '';
            if (country) {
                loadStates(parts, country, defaultState);
            } else {
                setStateMode(parts, parts.$state.find('option').filter(function () {
                    return $.trim($(this).val()) !== '';
                }).length > 0);
            }

            var $form = $wrapper.closest('form');
            $form.off('submit' + eventNamespace).on('submit' + eventNamespace, function () {
                var originalName = parts.$state.data('gfcws-original-name');
                if (parts.$state.is(':visible') && !parts.$state.prop('disabled')) {
                    if (originalName) parts.$state.attr('name', originalName);
                    parts.$stateText.removeAttr('name');
                } else {
                    if (originalName) parts.$stateText.attr('name', originalName);
                    parts.$state.removeAttr('name');
                }
            });
        });
    };

    $(function () {
        gfcws.initCountryStateFilterFrontend();
    });

    // Re-initialize when Gravity Forms renders an AJAX/ multi-page form.
    $(document).on('gform_post_render gform/postRender', function () {
        gfcws.initCountryStateFilterFrontend();
    });
})(jQuery, window.gfcws);
