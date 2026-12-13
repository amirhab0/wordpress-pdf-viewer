<?php
/**
 * Plugin Name: PDF Document Manager
 * Description: مدیریت و نمایش اسناد PDF در وردپرس
 * Version: 1.2.2
 * Author: Nasr Industries
 * Text Domain: nasr-documents
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'NASR_DOCS_VERSION', '1.2.2' );
define( 'NASR_DOCS_FILE', __FILE__ );
define( 'NASR_DOCS_PATH', plugin_dir_path( __FILE__ ) );
define( 'NASR_DOCS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Storage location. Files are stored outside the public uploads directory.
 * On Nginx, add the deny rule documented in readme.txt as an extra safeguard.
 */
function nasr_docs_storage_dir() {
    return trailingslashit( WP_CONTENT_DIR ) . 'nasr-documents';
}

require_once NASR_DOCS_PATH . 'includes/class-nasr-documents.php';

register_activation_hook( __FILE__, array( 'Nasr_Documents', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Nasr_Documents', 'deactivate' ) );

add_action( 'plugins_loaded', function () {
    Nasr_Documents::instance();
} );
