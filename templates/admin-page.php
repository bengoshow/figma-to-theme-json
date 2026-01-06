<?php
/**
 * Admin page template
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap figma-to-theme-json-wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="figma-to-theme-json-container">
        
        <!-- Settings Section -->
        <div class="figma-settings-section">
            <h2>Figma API Configuration</h2>
            <p>Configure your Figma API credentials to fetch design variables.</p>
            
            <form id="figma-settings-form">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="figma-token">Figma Access Token</label>
                        </th>
                        <td>
                            <input 
                                type="password" 
                                id="figma-token" 
                                name="figma_token" 
                                value="<?php echo esc_attr($figma_token); ?>" 
                                class="regular-text"
                                placeholder="figd_..."
                            >
                            <p class="description">
                                Generate a personal access token from 
                                <a href="https://www.figma.com/developers/api#access-tokens" target="_blank">Figma Settings</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="figma-file-key">Figma File Key</label>
                        </th>
                        <td>
                            <input 
                                type="text" 
                                id="figma-file-key" 
                                name="figma_file_key" 
                                value="<?php echo esc_attr($figma_file_key); ?>" 
                                class="regular-text"
                                placeholder="abc123def456"
                            >
                            <p class="description">
                                The file key from your Figma URL: 
                                <code>https://www.figma.com/design/<strong>[FILE_KEY]</strong>/...</code>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary" id="save-settings-btn">
                        Save Settings
                    </button>
                </p>
            </form>
            
            <div id="settings-message" class="notice" style="display: none;"></div>
        </div>
        
        <!-- Fetch Variables Section -->
        <div class="figma-fetch-section">
            <h2>Fetch Variables</h2>
            <p>Fetch design variables from your Figma file and convert them to theme.json format.</p>
            
            <p>
                <button type="button" class="button button-primary" id="fetch-variables-btn">
                    <span class="dashicons dashicons-download"></span>
                    Fetch Variables from Figma
                </button>
            </p>
            
            <div id="fetch-message" class="notice" style="display: none;"></div>
            <div id="loading-spinner" class="spinner" style="display: none; float: none; margin: 20px auto;"></div>
        </div>
        
        <!-- Results Section -->
        <div class="figma-results-section" id="results-section" style="display: none;">
            <h2>Results</h2>
            
            <div class="results-tabs">
                <button class="tab-button active" data-tab="theme-json">theme.json Format</button>
                <button class="tab-button" data-tab="raw">Raw Figma Data</button>
            </div>
            
            <div class="tab-content active" id="theme-json-tab">
                <div class="result-header">
                    <h3>Custom Settings for theme.json</h3>
                    <button type="button" class="button" id="copy-theme-json-btn">
                        <span class="dashicons dashicons-clipboard"></span>
                        Copy to Clipboard
                    </button>
                    <button type="button" class="button" id="download-theme-json-btn">
                        <span class="dashicons dashicons-download"></span>
                        Download JSON
                    </button>
                </div>
                <pre id="theme-json-output" class="code-output"></pre>
            </div>
            
            <div class="tab-content" id="raw-tab">
                <div class="result-header">
                    <h3>Raw Figma API Response</h3>
                    <button type="button" class="button" id="copy-raw-btn">
                        <span class="dashicons dashicons-clipboard"></span>
                        Copy to Clipboard
                    </button>
                </div>
                <pre id="raw-output" class="code-output"></pre>
            </div>
            
            <div class="usage-instructions">
                <h3>How to Use</h3>
                <ol>
                    <li>Copy the JSON output from the "theme.json Format" tab</li>
                    <li>Open your theme's <code>theme.json</code> file</li>
                    <li>Paste the custom settings into <code>settings.custom</code></li>
                    <li>Access variables in your theme using <code>var(--wp--custom--[path])</code></li>
                </ol>
                <p><strong>Example:</strong> A variable at <code>color.primary</code> becomes <code>var(--wp--custom--color--primary)</code></p>
            </div>
        </div>
        
    </div>
</div>
