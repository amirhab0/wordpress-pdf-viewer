<?php
/**
 * Plugin Name: PDF Document Manager
 * Description: مدیریت و نمایش اسناد PDF در وردپرس
 * Version: 2.1.0
 * Author: amirhab
 * Text Domain: pdf-document-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PDFDM_VERSION', '2.1.0' );
define( 'PDFDM_FILE', __FILE__ );
define( 'PDFDM_PATH', plugin_dir_path( __FILE__ ) );
define( 'PDFDM_URL', plugin_dir_url( __FILE__ ) );

/**
 * Storage location. Files are stored outside the public uploads directory.
 * On Nginx, add the deny rule documented in readme.txt as an extra safeguard.
 */
function pdfdm_storage_dir() {
    return trailingslashit( WP_CONTENT_DIR ) . 'pdf-document-manager';
}

require_once PDFDM_PATH . 'includes/class-pdf-document-manager.php';

register_activation_hook( __FILE__, array( 'PDF_Document_Manager', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PDF_Document_Manager', 'deactivate' ) );

add_action( 'plugins_loaded', function () {
    PDF_Document_Manager::instance();
} );
