<?php
/**
 * Design Data Handler Class
 * 
 * Handles extraction and processing of TShirt eCommerce design data
 * from WooCommerce order items
 */

// Prevent direct access
defined('ABSPATH') || exit;

class TShirtEcommerce_Design_Data_Handler {
    
    /**
     * Get design data from order item
     * 
     * @param object $item WooCommerce order item
     * @return array Design data array
     */
    public function get_item_design_data($item) {
        $design_data = array();
        try {
            // Get custom_designer meta data (similar to tshirt-export-order-csv plugin)
            $custom_designer = $item['item']->get_meta('custom_designer', true);
            // echo '<pre>';print_r($custom_designer);echo '</pre>';exit;
            if (!empty($custom_designer)) {
                // Debug: log the structure to help with troubleshooting
                $this->debug_custom_designer_structure($custom_designer);
                
                $design_data = $this->process_custom_designer_data($custom_designer);
            }
            
        } catch (Exception $e) {
            error_log('TShirtEcommerce Design Data Handler Error: ' . $e->getMessage());
        }
        
        return $design_data;
    }
    
    /**
     * Process custom_designer data (from tshirt-export-order-csv plugin pattern)
     * 
     * @param mixed $custom_designer Raw custom_designer data
     * @return array Processed design data
     */
    private function process_custom_designer_data($custom_designer) {
        $processed_data = array();
        
        if (is_array($custom_designer)) {
            // Extract color information
            if (!empty($custom_designer['color_title'])) {
                $processed_data['color_title'] = $custom_designer['color_title'];
            } elseif (!empty($custom_designer['color_hex'])) {
                $processed_data['color_hex'] = $custom_designer['color_hex'];
            }
            
            // Extract options data (sizes, attributes, etc.)
            if (!empty($custom_designer['options']) && is_array($custom_designer['options'])) {
                $processed_data['options'] = array();
                $processed_data['attributes'] = array();
                
                foreach ($custom_designer['options'] as $option) {
                    // Skip printing type options
                    if (isset($option['type']) && $option['type'] == 'printing') {
                        continue;
                    }
                    
                    // Process option values
                    if (is_array($option['value'])) {
                        foreach ($option['value'] as $key => $value) {
                            $processed_data['attributes'][$key] = $value;
                        }
                    } else {
                        if (isset($option['name']) && isset($option['value'])) {
                            $processed_data['attributes'][$option['name']] = $option['value'];
                        }
                    }
                    
                    // Store the full option for reference
                    $processed_data['options'][] = $option;
                }
            }
            
            // Extract design images/previews
            if (!empty($custom_designer['images'])) {
                $images = json_decode($custom_designer['images'], true);
                if (is_array($images)) {
                    $processed_data['images'] = $images;
                }
            }
        }
        
        return $processed_data;
    }
    
    /**
     * Get design preview image URL
     * 
     * @param array $design_data Design data
     * @return string|false Image URL or false if not found
     */
    public function get_design_preview_url($design_data) {
        // First check if we have direct image URLs
        if (!empty($design_data['images'])) {
            foreach ($design_data['images'] as $view => $image_url) {
                if (!empty($image_url)) {
                    return $this->normalize_image_url($image_url);
                }
            }
        }
        
        // Check for thumbnails as fallback
        if (!empty($design_data['thumbs'])) {
            foreach ($design_data['thumbs'] as $view => $thumb_url) {
                if (!empty($thumb_url)) {
                    return $this->normalize_image_url($thumb_url);
                }
            }
        }
        
        // If we have a design_id, try to generate a preview URL
        if (!empty($design_data['design_id'])) {
            // Generate preview URL using TShirt eCommerce design system
            $preview_url = network_site_url('tshirtecommerce/design.php?key=' . $design_data['design_id'] . '&view=front&type=png');
            return $preview_url;
        }
        
        return false;
    }
    

    
    /**
     * Get uploaded images data
     * 
     * @param array $design_data Design data
     * @return array Uploaded images data
     */
    public function get_uploaded_images($design_data) {
        $images = array();
        // Extract images from design data
        if (!empty($design_data['images']) && is_array($design_data['images'])) {
            foreach ($design_data['images'] as $view => $image_url) {
                if (!empty($image_url)) {
                    $images[] = array(
                        'view' => $view,
                        'url' => $this->normalize_image_url($image_url),
                        'type' => 'design_image'
                    );
                }
            }
        }
        
        return $images;
    }
    
    /**
     * Normalize image URL to ensure it's accessible
     * 
     * @param string $image_url Image URL or path
     * @return string Normalized image URL
     */
    private function normalize_image_url($image_url) {
        // If already a full URL, return as is
        if (strpos($image_url, 'http') === 0) {
            return $image_url;
        }
        
        // If it's a relative path from tshirtecommerce, prepend site URL
        if (strpos($image_url, 'tshirtecommerce/') === 0 || strpos($image_url, '/tshirtecommerce/') === 0) {
            $image_url = ltrim($image_url, '/');
            return network_site_url($image_url);
        }
        
        // If it's a path without leading slash, assume it's relative to tshirtecommerce
        if (strpos($image_url, '/') !== 0) {
            return network_site_url('tshirtecommerce/' . $image_url);
        }
        
        // For other cases, prepend site URL
        return network_site_url($image_url);
    }
    

    
    /**
     * Debug method to log custom_designer data structure
     * 
     * @param mixed $custom_designer Raw custom_designer data
     */
    public function debug_custom_designer_structure($custom_designer) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('TShirtEcommerce Custom Designer Debug: ' . print_r($custom_designer, true));
        }
    }
}
