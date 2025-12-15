<?php
/**
 * PDF Customizer Class
 *
 * Adds TShirt eCommerce design data to WPO/WCPDF documents.
 */

defined('ABSPATH') || exit;

class TShirtEcommerce_PDF_Customizer {

    /** @var TShirtEcommerce_Design_Data_Handler */
    private $design_handler;

    /** Track items we’ve rendered to avoid duplicate injection */
    private $rendered_item_ids = array();

    public function __construct() {
        $this->design_handler = new TShirtEcommerce_Design_Data_Handler();
        $this->init_hooks();
    }

    private function init_hooks() {
        // Add our block after each line item’s meta
        add_action('wpo_wcpdf_after_item_meta', array($this, 'add_design_data_to_pdf'), 10, 3);

        // Inject CSS once per document (style product bar, title, and remove separators)
        add_action('wpo_wcpdf_before_document', array($this, 'inject_css_overrides'));
    }

    /**
     * CSS overrides:
     *  - Style the template’s existing “Product” header bar (black w/ white text)
     *  - Make the item title larger & bold
     *  - Remove grey separators/borders between products
     */
    public function inject_css_overrides() {
    echo '<style>
        /* 1) Make the template’s PRODUCT header bar the black bar */
        .wcpdf .order-items .product,
        .wcpdf table.order-items .product {
            background:#000 !important;
            color:#fff !important;
            font-weight:700 !important;
            font-size:13px !important;
            padding:6px 10px !important;
        }

        /* 2) Force the item title to be big & bold (cover common + generic cases) */
        .wcpdf table.order-items .description .item-name,
        .wcpdf table.order-items .description .product-name,
        .wcpdf table.order-items .description .product,
        .wcpdf .order-items .description .item-name,
        .wcpdf .order-items .description .product-name,
        .wcpdf .order-items .description .product,
        /* very generic catch-all: first element inside description cell */
        .wcpdf table.order-items td.description > *:first-child {
            font-size:18px !important;
            font-weight:700 !important;
            margin:6px 0 4px 0 !important;
        }

        /* 3) Remove *all* thin grey rules/borders the template draws */
        .wcpdf hr { display:none !important; height:0 !important; border:0 !important; }
        .wcpdf .order-items .head-separator,
        .wcpdf .order-items .item-separator,
        .wcpdf table.order-items tr.head-separator,
        .wcpdf table.order-items tr.item-separator { display:none !important; height:0 !important; border:0 !important; }
        /* remove borders everywhere in the order-items table (thead, tbody, tfoot) */
        .wcpdf table.order-items tr,
        .wcpdf table.order-items td,
        .wcpdf table.order-items th {
            border:none !important;
            border-top:none !important;
            border-bottom:none !important;
        }
    </style>';
}


    /**
     * Hook: add our per-item block once per order item
     */
    public function add_design_data_to_pdf( $document_type, $item, $document_order ) {
        try {
            // Determine a stable per-item ID
            if (is_object($item) && method_exists($item, 'get_id')) {
                $item_id = (int) $item->get_id();
            } elseif (is_array($item) && isset($item['order_item_id'])) {
                $item_id = (int) $item['order_item_id'];
            } else {
                $item_id = is_object($item) ? spl_object_hash($item) : md5(json_encode($item));
            }

            // Prevent duplicate renders for the same line item
            if (isset($this->rendered_item_ids[$item_id])) {
                return;
            }
            $this->rendered_item_ids[$item_id] = true;

            // Get design data and render
            $design_data = $this->design_handler->get_item_design_data($item);
            if (!empty($design_data)) {
                $this->render_design_data($design_data, $document_type);
            }
        } catch (Exception $e) {
            error_log('TShirtEcommerce PDF IPS Error: ' . $e->getMessage());
        }
    }

    /**
     * Output our content for a single order item.
     * NOTE: We do NOT print a black "Product" bar here — the template already does.
     */
    private function render_design_data($design_data, $document_type) {
        echo '<div style="clear:both;">';

        /* --- Color --- */
        if (isset($design_data['color_title'])) {
            echo '<p style="font-size:12px; margin:0 0 4px 0;"><strong>' .
                 esc_html__('Colour:', 'tshirtecommerce-pdf-invoices-packing-slips') .
                 '</strong> ' . esc_html($design_data['color_title']) . '</p>';
        } elseif (isset($design_data['color_hex'])) {
            echo '<p style="font-size:12px; margin:0 0 4px 0;"><strong>' .
                 esc_html__('Colour:', 'tshirtecommerce-pdf-invoices-packing-slips') .
                 '</strong> ' . esc_html($design_data['color_hex']) . '</p>';
        }

        /* --- Sizes (attributes) --- */
        if (!empty($design_data['attributes'])) {
            $size_parts = array();
            foreach ($design_data['attributes'] as $key => $value) {
                if (!empty($value)) {
                    $size_parts[] = esc_html(strtoupper($key)) . ' x ' . esc_html($value);
                }
            }
            if (!empty($size_parts)) {
                echo '<p style="font-size:12px; margin:0 0 8px 0;"><strong>' .
                     esc_html__('Sizes:', 'tshirtecommerce-pdf-invoices-packing-slips') .
                     '</strong> ' . implode(', ', $size_parts) . '</p>';
            }
        }

        /* --- Thumbnails: 2 per row @ 300x300; start below previous content --- */
        $design_images = $this->design_handler->get_uploaded_images($design_data);
        if (!empty($design_images)) {
            // Hard clear to avoid overlap with any floats above
            echo '<div style="clear:both; height:0; line-height:0; font-size:0;"></div>';

            // Table grid (PDF-safe)
            echo '<div style="clear:both; display:block;">';
            echo '<table style="border-collapse:collapse; width:100%;"><tbody>';

            $col = 0;
            foreach ($design_images as $image_data) {
                if (empty($image_data['url'])) {
                    continue;
                }
                if ($col % 2 === 0) {
                    echo '<tr>';
                }

                $img = esc_url($image_data['url']);
                // check if $img contains drive.google.com -> convert to base64
                if (strpos($img, 'drive.google.com') !== false) {
                    $img = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($img));
                }

                // check if $img is a valid url
                $upload_dir = wp_upload_dir();
                $img_src = $image_data['url'];
                $basedir = $upload_dir['basedir'];
                $baseurl = $upload_dir['baseurl'];
                $image = str_replace($baseurl, '', $img_src);
                $image_path = $basedir . $image;
                if (!file_exists($image_path)) {
                    // $pos = strpos($img_src, $upload_dir['baseurl']);
                    // $img_src_sv = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $img_src);
                    $cloud_url = get_option('tshirt_cloud_server_url', '');
                    if (!empty($cloud_url)) {
                        if (substr($cloud_url, -1) !== '/') {
                            $cloud_url .= '/';
                        }

                        $img_src = str_replace($upload_dir['baseurl'], $cloud_url . 'wp-content/uploads/', $img_src);
                        // replace // with / but not https://
                        $img_src = preg_replace('#(?<!:)//+#', '/', $img_src);
                        $img = esc_url($img_src);
                    }
                }
                
                

                echo '<td style="width:300px; height:300px; padding:0 10px 10px 0; vertical-align:top;">'
                   . '<img src="' . $img . '" '
                   . 'alt="' . esc_attr(__('Design Preview', 'tshirtecommerce-pdf-invoices-packing-slips')) . '" '
                   . 'style="display:block; width:300px; height:300px; object-fit:contain;" />'
                   . '</td>';

                $col++;
                if ($col % 2 === 0) {
                    echo '</tr>';
                }
            }

            // If odd number of images, close the row
            if ($col % 2 !== 0) {
                echo '<td style="width:300px; height:300px; padding:0 10px 10px 0;"></td></tr>';
            }

            echo '</tbody></table>';
            echo '</div>';
        }

        echo '</div>'; // wrapper
    }
}
