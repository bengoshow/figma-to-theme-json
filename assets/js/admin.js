(function($) {
    'use strict';
    
    let rawData = null;
    let transformedData = null;
    
    $(document).ready(function() {
        
        // Save settings
        $('#figma-settings-form').on('submit', function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const $btn = $('#save-settings-btn');
            const $message = $('#settings-message');
            
            $btn.prop('disabled', true).text('Saving...');
            $message.hide();
            
            $.ajax({
                url: figmaToThemeJson.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'figma_save_settings',
                    nonce: figmaToThemeJson.nonce,
                    token: $('#figma-token').val(),
                    file_key: $('#figma-file-key').val()
                },
                success: function(response) {
                    if (response.success) {
                        showMessage($message, 'success', response.data.message);
                    } else {
                        showMessage($message, 'error', response.data.message);
                    }
                },
                error: function() {
                    showMessage($message, 'error', 'An error occurred while saving settings.');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('Save Settings');
                }
            });
        });
        
        // Fetch variables
        $('#fetch-variables-btn').on('click', function() {
            const $btn = $(this);
            const $message = $('#fetch-message');
            const $spinner = $('#loading-spinner');
            const $results = $('#results-section');
            
            $btn.prop('disabled', true);
            $message.hide();
            $spinner.addClass('is-active').show();
            $results.hide();
            
            $.ajax({
                url: figmaToThemeJson.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'figma_fetch_variables',
                    nonce: figmaToThemeJson.nonce
                },
                success: function(response) {
                    if (response.success) {
                        rawData = response.data.raw;
                        transformedData = response.data.transformed;
                        
                        displayResults();
                        showMessage($message, 'success', 'Variables fetched successfully!');
                        $results.show();
                    } else {
                        showMessage($message, 'error', response.data.message);
                    }
                },
                error: function(xhr) {
                    let errorMsg = 'An error occurred while fetching variables.';
                    if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                        errorMsg = xhr.responseJSON.data.message;
                    }
                    showMessage($message, 'error', errorMsg);
                },
                complete: function() {
                    $btn.prop('disabled', false);
                    $spinner.removeClass('is-active').hide();
                }
            });
        });
        
        // Tab switching
        $('.tab-button').on('click', function() {
            const $btn = $(this);
            const tab = $btn.data('tab');
            
            $('.tab-button').removeClass('active');
            $btn.addClass('active');
            
            $('.tab-content').removeClass('active');
            $('#' + tab + '-tab').addClass('active');
        });
        
        // Copy theme.json
        $('#copy-theme-json-btn').on('click', function() {
            const text = $('#theme-json-output').text();
            copyToClipboard(text, $(this));
        });
        
        // Copy raw data
        $('#copy-raw-btn').on('click', function() {
            const text = $('#raw-output').text();
            copyToClipboard(text, $(this));
        });
        
        // Download theme.json
        $('#download-theme-json-btn').on('click', function() {
            if (!transformedData) return;
            
            const dataStr = JSON.stringify(transformedData, null, 2);
            const dataBlob = new Blob([dataStr], { type: 'application/json' });
            const url = URL.createObjectURL(dataBlob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'figma-variables-theme-json.json';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        });
        
    });
    
    function displayResults() {
        if (transformedData) {
            $('#theme-json-output').text(JSON.stringify(transformedData, null, 2));
        }
        
        if (rawData) {
            $('#raw-output').text(JSON.stringify(rawData, null, 2));
        }
    }
    
    function showMessage($element, type, message) {
        $element
            .removeClass('notice-success notice-error')
            .addClass('notice notice-' + type)
            .html('<p>' + message + '</p>')
            .show();
    }
    
    function copyToClipboard(text, $button) {
        const originalText = $button.html();
        
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function() {
                $button.html('<span class="dashicons dashicons-yes"></span> Copied!');
                setTimeout(function() {
                    $button.html(originalText);
                }, 2000);
            }).catch(function() {
                fallbackCopy(text, $button, originalText);
            });
        } else {
            fallbackCopy(text, $button, originalText);
        }
    }
    
    function fallbackCopy(text, $button, originalText) {
        const $temp = $('<textarea>');
        $('body').append($temp);
        $temp.val(text).select();
        
        try {
            document.execCommand('copy');
            $button.html('<span class="dashicons dashicons-yes"></span> Copied!');
            setTimeout(function() {
                $button.html(originalText);
            }, 2000);
        } catch (err) {
            alert('Failed to copy to clipboard. Please copy manually.');
        }
        
        $temp.remove();
    }
    
})(jQuery);
