<?php
/**
 * Transform Figma variables to theme.json format
 */

if (!defined('ABSPATH')) {
    exit;
}

class Theme_Json_Transformer {
    
    /**
     * Transform Figma variables to theme.json custom settings format
     *
     * @param array $figma_data Raw Figma API response
     * @return array
     */
    public function transform($figma_data) {
        $custom_settings = array();
        
        if (!isset($figma_data['meta']['variableCollections']) || !isset($figma_data['meta']['variables'])) {
            return $custom_settings;
        }
        
        $collections = $figma_data['meta']['variableCollections'];
        $variables = $figma_data['meta']['variables'];
        
        foreach ($variables as $variable_id => $variable) {
            $name = $variable['name'];
            $type = $variable['resolvedType'];
            $value_by_mode = $variable['valuesByMode'];
            
            // Get the first mode's value (you can extend this to handle multiple modes)
            $value = reset($value_by_mode);
            
            // Parse the variable name to create nested structure
            // Example: "color/primary/500" becomes ["color"]["primary"]["500"]
            $path_parts = $this->parse_variable_name($name);
            
            // Convert the value based on type
            $converted_value = $this->convert_value($value, $type, $variables);
            
            // Build nested array structure
            $this->set_nested_value($custom_settings, $path_parts, $converted_value);
        }
        
        return $custom_settings;
    }
    
    /**
     * Parse variable name into path parts
     * Supports both slash and dot notation
     *
     * @param string $name Variable name
     * @return array
     */
    private function parse_variable_name($name) {
        // Replace slashes with dots for consistent parsing
        $name = str_replace('/', '.', $name);
        
        // Split by dots
        $parts = explode('.', $name);
        
        // Clean up parts (remove empty strings, trim whitespace)
        $parts = array_filter(array_map('trim', $parts));
        
        // Convert to kebab-case for consistency
        $parts = array_map(function($part) {
            return $this->to_kebab_case($part);
        }, $parts);
        
        return array_values($parts);
    }
    
    /**
     * Convert string to kebab-case
     *
     * @param string $string
     * @return string
     */
    private function to_kebab_case($string) {
        // Convert spaces and underscores to hyphens
        $string = str_replace(array(' ', '_'), '-', $string);
        
        // Convert camelCase to kebab-case
        $string = preg_replace('/([a-z])([A-Z])/', '$1-$2', $string);
        
        // Convert to lowercase
        $string = strtolower($string);
        
        // Remove multiple consecutive hyphens
        $string = preg_replace('/-+/', '-', $string);
        
        return trim($string, '-');
    }
    
    /**
     * Convert Figma value to theme.json compatible value
     *
     * @param mixed $value Figma value
     * @param string $type Variable type (COLOR, FLOAT, STRING, BOOLEAN)
     * @param array $all_variables All variables (for resolving aliases)
     * @return mixed
     */
    private function convert_value($value, $type, $all_variables) {
        // Handle alias references
        if (is_array($value) && isset($value['type']) && $value['type'] === 'VARIABLE_ALIAS') {
            $alias_id = $value['id'];
            if (isset($all_variables[$alias_id])) {
                $alias_variable = $all_variables[$alias_id];
                $alias_value = reset($alias_variable['valuesByMode']);
                return $this->convert_value($alias_value, $alias_variable['resolvedType'], $all_variables);
            }
        }
        
        switch ($type) {
            case 'COLOR':
                return $this->convert_color($value);
            
            case 'FLOAT':
                return $this->convert_float($value);
            
            case 'STRING':
                return (string) $value;
            
            case 'BOOLEAN':
                return (bool) $value;
            
            default:
                return $value;
        }
    }
    
    /**
     * Convert Figma color to CSS color
     *
     * @param array $color Figma color object with r, g, b, a properties
     * @return string
     */
    private function convert_color($color) {
        if (!is_array($color)) {
            return $color;
        }
        
        $r = isset($color['r']) ? round($color['r'] * 255) : 0;
        $g = isset($color['g']) ? round($color['g'] * 255) : 0;
        $b = isset($color['b']) ? round($color['b'] * 255) : 0;
        $a = isset($color['a']) ? $color['a'] : 1;
        
        if ($a < 1) {
            return sprintf('rgba(%d, %d, %d, %.2f)', $r, $g, $b, $a);
        }
        
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }
    
    /**
     * Convert Figma float value
     *
     * @param float $value
     * @return float|string
     */
    private function convert_float($value) {
        // Check if it's a pixel value (common for spacing)
        if ($value >= 1) {
            return $value . 'px';
        }
        
        // Return as decimal for line-height, opacity, etc.
        return (float) $value;
    }
    
    /**
     * Set nested value in array using path parts
     *
     * @param array &$array Target array
     * @param array $path Path parts
     * @param mixed $value Value to set
     */
    private function set_nested_value(&$array, $path, $value) {
        $current = &$array;
        
        foreach ($path as $key) {
            if (!isset($current[$key])) {
                $current[$key] = array();
            }
            $current = &$current[$key];
        }
        
        $current = $value;
    }
    
    /**
     * Format output as complete theme.json structure
     *
     * @param array $custom_settings Custom settings array
     * @return array
     */
    public function format_as_theme_json($custom_settings) {
        return array(
            'version' => 2,
            'settings' => array(
                'custom' => $custom_settings
            )
        );
    }
}
