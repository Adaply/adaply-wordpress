jQuery(document).ready(function($) {
    $('#connect-button').on('click', function(e) {
        e.preventDefault();
        
        var siteKey = $('#adaply_site_key').val().trim();
        
        if (!siteKey) {
            show_error(adaply_admin.strings.invalid_key);
            $('#adaply_site_key').focus();
            return;
        }
        
        var $button = $(this);
        var originalText = $button.text();

        $button.prop('disabled', true).text(adaply_admin.strings.connecting);

        $.post(adaply_admin.ajax_url, {
            action: 'adaply_connect',
            nonce: adaply_admin.nonce,
            site_key: siteKey
        })
        .done(function(response) {
            if (response.success) {
                location.reload();
            } else {
                if (response.data && response.data.errors) {
                    show_validation_errors(response.data.errors);
                } else {
                    show_error(response.data.message || adaply_admin.strings.error);
                }
                $button.prop('disabled', false).text(originalText);
            }
        })
        .fail(function(xhr) {
            if (xhr.status === 422) {
                var response = JSON.parse(xhr.responseText);
                if (response.errors) {
                    show_validation_errors(response.errors);
                } else {
                    show_error(adaply_admin.strings.validation_error);
                }
            } else {
                show_error(adaply_admin.strings.error);
            }
            $button.prop('disabled', false).text(originalText);
        });
    });
    
    // Disconnect button handler
    $('#disconnect-button').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm(adaply_admin.strings.disconnect_confirm)) {
            return;
        }
        
        var $button = $(this);
        var originalText = $button.text();
        
        $button.prop('disabled', true).text(adaply_admin.strings.disconnecting);
        
        $.post(adaply_admin.ajax_url, {
            action: 'adaply_disconnect',
            nonce: adaply_admin.nonce
        })
        .done(function(response) {
            if (response.success) {
                location.reload();
            } else {
                show_error(response.data.message || adaply_admin.strings.error);
                $button.prop('disabled', false).text(originalText);
            }
        })
        .fail(function() {
            show_error(adaply_admin.strings.error);
            $button.prop('disabled', false).text(originalText);
        });
    });

    $('#disconnect-button').on('click', function() {
        $('#adaply_site_key').val('');
    });

    function show_validation_errors(errors) {
        clear_errors();

        for (var field in errors) {
            if (errors.hasOwnProperty(field)) {
                var $input = $('#adaply_site_key');
                var error_message = Array.isArray(errors[field]) ? errors[field][0] : errors[field];
                
                $input.addClass('error');
                
                var $error = $('<div class="adaply-error-message" style="color: #d63638; font-size: 12px; margin-top: 5px;">' + error_message + '</div>');
                $input.after($error);
            }
        }
    }
    
    function show_error(message) {
        clear_errors();
        
        var $input = $('#adaply_site_key');
        $input.addClass('error');
        
        var $error = $('<div class="adaply-error-message" style="color: #d63638; font-size: 12px; margin-top: 5px;">' + message + '</div>');
        $input.after($error);
    }
    
    function clear_errors() {
        $('#adaply_site_key').removeClass('error');
        $('.adaply-error-message').remove();
    }
    
    $('#adaply_site_key').on('input', function() {
        clear_errors();
    });
});
