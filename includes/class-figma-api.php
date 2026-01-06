<?php
/**
 * Figma API Integration
 */

if (!defined('ABSPATH')) {
    exit;
}

class Figma_API {
    
    private $token;
    private $api_base = 'https://api.figma.com/v1';
    
    public function __construct($token) {
        $this->token = $token;
    }
    
    /**
     * Fetch variables from a Figma file
     *
     * @param string $file_key The Figma file key
     * @return array|WP_Error
     */
    public function fetch_variables($file_key) {
        $url = $this->api_base . '/files/' . $file_key . '/variables/local';
        
        $response = wp_remote_get($url, array(
            'headers' => array(
                'X-Figma-Token' => $this->token,
            ),
            'timeout' => 30,
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($status_code !== 200) {
            return $this->handle_api_error($status_code, $body);
        }
        
        $data = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('json_decode_error', 'Failed to decode JSON response');
        }
        
        return $data;
    }
    
    /**
     * Fetch file metadata
     *
     * @param string $file_key The Figma file key
     * @return array|WP_Error
     */
    public function fetch_file_metadata($file_key) {
        $url = $this->api_base . '/files/' . $file_key;
        
        $response = wp_remote_get($url, array(
            'headers' => array(
                'X-Figma-Token' => $this->token,
            ),
            'timeout' => 30,
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($status_code !== 200) {
            return $this->handle_api_error($status_code, $body);
        }
        
        $data = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('json_decode_error', 'Failed to decode JSON response');
        }
        
        return $data;
    }
    
    /**
     * Handle Figma API errors with specific messages
     *
     * @param int $status_code HTTP status code
     * @param string $body Response body
     * @return WP_Error
     */
    private function handle_api_error($status_code, $body) {
        $error_data = json_decode($body, true);
        
        // Check for different error message formats
        $error_message = 'Unknown error';
        
        if (isset($error_data['message'])) {
            $error_message = $error_data['message'];
        } elseif (isset($error_data['err'])) {
            $error_message = $error_data['err'];
        } elseif (isset($error_data['error'])) {
            $error_message = is_string($error_data['error']) ? $error_data['error'] : 'API error occurred';
        }
        
        // Handle specific error codes with helpful messages
        switch ($status_code) {
            case 403:
                // Check if it's a scope error
                if (strpos($error_message, 'file_variables:read') !== false) {
                    return new WP_Error(
                        'figma_scope_error',
                        '<strong>Invalid Access Token Scope</strong><br>' .
                        'Your Figma access token does not have the required <code>file_variables:read</code> scope.<br><br>' .
                        '<strong>To fix this:</strong><br>' .
                        '1. Go to <a href="https://www.figma.com/settings" target="_blank">Figma Settings</a><br>' .
                        '2. Delete your current access token<br>' .
                        '3. Create a new token with the <strong>"Read variables"</strong> permission enabled<br>' .
                        '4. Update the token in the plugin settings'
                    );
                }
                return new WP_Error(
                    'figma_forbidden',
                    '<strong>Access Forbidden (403)</strong><br>' . esc_html($error_message) . '<br><br>' .
                    'Please check that your access token is valid and has the necessary permissions.'
                );
            
            case 401:
                return new WP_Error(
                    'figma_unauthorized',
                    '<strong>Unauthorized (401)</strong><br>' .
                    'Your Figma access token is invalid or has expired.<br><br>' .
                    'Please generate a new token from <a href="https://www.figma.com/settings" target="_blank">Figma Settings</a>.'
                );
            
            case 404:
                return new WP_Error(
                    'figma_not_found',
                    '<strong>File Not Found (404)</strong><br>' .
                    'The Figma file could not be found.<br><br>' .
                    'Please verify:<br>' .
                    '• The file key is correct<br>' .
                    '• You have access to the file<br>' .
                    '• The file has not been deleted'
                );
            
            case 429:
                return new WP_Error(
                    'figma_rate_limit',
                    '<strong>Rate Limit Exceeded (429)</strong><br>' .
                    'Too many requests to the Figma API.<br><br>' .
                    'Please wait a few minutes before trying again.'
                );
            
            case 500:
            case 502:
            case 503:
                return new WP_Error(
                    'figma_server_error',
                    '<strong>Figma Server Error (' . $status_code . ')</strong><br>' .
                    'Figma\'s servers are experiencing issues.<br><br>' .
                    'Please try again later.'
                );
            
            default:
                return new WP_Error(
                    'figma_api_error',
                    '<strong>Figma API Error (' . $status_code . ')</strong><br>' . esc_html($error_message)
                );
        }
    }
}
