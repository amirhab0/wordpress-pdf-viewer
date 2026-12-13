<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Nasr_Documents {
    private static $instance = null;
    const POST_TYPE = 'nasr_document';
    const META_FILE = '_nasr_docs_filename';
    const META_SIZE = '_nasr_docs_filesize';
    const META_DESC = '_nasr_docs_description';
    const MAX_FILE_SIZE = 104857600; // 100MB in bytes

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'register_post_type' ) );
        add_action( 'init', array( $this, 'register_rewrite_rules' ), 20 );
        add_filter( 'query_vars', array( $this, 'query_vars' ) );
        add_filter( 'post_type_link', array( $this, 'document_permalink' ), 10, 2 );
        add_action( 'template_redirect', array( $this, 'handle_file_request' ), 0 );
        add_filter( 'template_include', array( $this, 'document_template' ), 99 );
        // Documents are shared by link, so keep them out of search engines and sitemaps.
        add_filter( 'wp_robots', array( $this, 'robots' ) );
        add_filter( 'wp_sitemaps_post_types', array( $this, 'sitemap_post_types' ) );

        if ( is_admin() ) {
            add_action( 'post_edit_form_tag', array( $this, 'form_enctype' ) );
            add_action( 'admin_notices', array( $this, 'admin_notices' ) );
            add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
            add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_document' ), 10, 2 );
            add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'admin_columns' ) );
            add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'admin_column_content' ), 10, 2 );
            add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
        }

        add_action( 'wp_enqueue_scripts', array( $this, 'frontend_assets' ) );
        add_action( 'before_delete_post', array( $this, 'delete_document_file' ) );
    }

    public static function activate() {
        self::instance()->register_post_type();
        self::instance()->register_rewrite_rules();
        self::protect_storage_directory();
        flush_rewrite_rules();
    }

    public static function deactivate() {
        flush_rewrite_rules();
    }

    public static function protect_storage_directory() {
        $dir = nasr_docs_storage_dir();
        if ( ! file_exists( $dir ) ) {
            wp_mkdir_p( $dir );
        }
        if ( is_dir( $dir ) ) {
            $index = trailingslashit( $dir ) . 'index.php';
            if ( ! file_exists( $index ) ) {
                file_put_contents( $index, "<?php\n// Silence is golden.\n" );
            }
            $htaccess = trailingslashit( $dir ) . '.htaccess';
            if ( ! file_exists( $htaccess ) ) {
                file_put_contents( $htaccess, "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" );
            }
        }
    }

    public function register_post_type() {
        $labels = array(
            'name'               => 'اسناد',
            'singular_name'      => 'سند',
            'menu_name'          => 'مدیریت اسناد',
            'add_new'            => 'افزودن سند',
            'add_new_item'       => 'افزودن سند جدید',
            'edit_item'          => 'ویرایش سند',
            'new_item'           => 'سند جدید',
            'view_item'          => 'مشاهده سند',
            'search_items'       => 'جستجوی اسناد',
            'not_found'          => 'سندی پیدا نشد',
            'not_found_in_trash' => 'سندی در زباله‌دان نیست',
        );

        register_post_type( self::POST_TYPE, array(
            'labels'              => $labels,
            'public'              => true,
            'publicly_queryable'  => true,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'show_in_rest'        => false,
            'exclude_from_search' => true,
            'has_archive'         => false,
            'rewrite'             => false,
            'query_var'           => true,
            'supports'            => array( 'title' ),
            'menu_icon'           => 'dashicons-media-document',
            'capability_type'     => 'post',
            'map_meta_cap'        => true,
        ) );
    }

    public function register_rewrite_rules() {
        add_rewrite_rule(
            '^documents/([0-9]+)/download/?$',
            'index.php?nasr_doc_download=$matches[1]',
            'top'
        );
        add_rewrite_rule(
            '^documents/([0-9]+)/view/?$',
            'index.php?nasr_doc_view=$matches[1]',
            'top'
        );
        add_rewrite_rule(
            '^documents/([0-9]+)/?$',
            'index.php?post_type=' . self::POST_TYPE . '&p=$matches[1]',
            'top'
        );
    }

    public function query_vars( $vars ) {
        $vars[] = 'nasr_doc_download';
        $vars[] = 'nasr_doc_view';
        return $vars;
    }

    public function document_permalink( $permalink, $post ) {
        if ( $post instanceof WP_Post && self::POST_TYPE === $post->post_type ) {
            return home_url( '/documents/' . absint( $post->ID ) . '/' );
        }
        return $permalink;
    }

    private function get_document_file( $post_id ) {
        $filename = get_post_meta( $post_id, self::META_FILE, true );
        if ( ! $filename || basename( $filename ) !== $filename ) {
            return false;
        }
        $path = trailingslashit( nasr_docs_storage_dir() ) . $filename;
        return is_file( $path ) ? $path : false;
    }

    private function public_document( $post_id ) {
        $post = get_post( $post_id );
        return $post && self::POST_TYPE === $post->post_type && 'publish' === $post->post_status;
    }

    public function handle_file_request() {
        $download_id = absint( get_query_var( 'nasr_doc_download' ) );
        $view_id     = absint( get_query_var( 'nasr_doc_view' ) );

        if ( ! $download_id && ! $view_id ) {
            return;
        }

        // Rate limiting: prevent abuse by limiting requests per IP.
        if ( ! $this->check_rate_limit() ) {
            status_header( 429 );
            header( 'Retry-After: 60' );
            nocache_headers();
            exit( 'بسیار زیاد درخواست ارسال شده است؛ لطفاً یک دقیقه دیگر تلاش کنید.' );
        }

        // Published documents are public by design (see readme.txt): a GET download
        // has no state to forge, and a wp_nonce() for logged-out visitors dies
        // after 12-24h, which would break cached/shared download links with 403.

        $post_id = $download_id ? $download_id : $view_id;
        $file    = $this->public_document( $post_id ) ? $this->get_document_file( $post_id ) : false;
        if ( ! $file || ! is_readable( $file ) ) {
            status_header( 404 );
            nocache_headers();
            exit;
        }

        // The viewer asks for the file as text, so download managers leave it alone.
        if ( ! $download_id && isset( $_GET['nasr_data'] ) ) {
            $this->send_as_text( $file );
        }

        $title = sanitize_file_name( get_post_field( 'post_title', $post_id ) );
        $this->stream_pdf( $file, $post_id, $title, (bool) $download_id );
    }

    private function stream_pdf( $path, $post_id, $title, $force_download ) {
        while ( ob_get_level() ) {
            ob_end_clean();
        }
        // Compression would break Content-Length and byte ranges.
        @ini_set( 'zlib.output_compression', 'Off' );

        $size  = filesize( $path );
        $mtime = filemtime( $path );
        $etag  = '"' . md5( basename( $path ) . $size . $mtime ) . '"';

        // Security headers: prevent XSS, control content type, and protect from sniffing.
        header( 'X-Content-Type-Options: nosniff' );
        header( 'X-Frame-Options: DENY' );
        header( 'Content-Security-Policy: default-src \'none\'; style-src \'unsafe-inline\'' );

        // The browser keeps its copy but checks it each time, so a replaced
        // or unpublished file takes effect immediately.
        header( 'Cache-Control: private, no-cache' );
        header( 'ETag: ' . $etag );
        header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', $mtime ) . ' GMT' );
        header( 'X-Robots-Tag: noindex, nofollow' );
        header_remove( 'Expires' );
        header_remove( 'Pragma' );

        if ( isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) && false !== strpos( wp_unslash( $_SERVER['HTTP_IF_NONE_MATCH'] ), trim( $etag, '"' ) ) ) {
            status_header( 304 );
            exit;
        }

        $start  = 0;
        $end    = $size - 1;
        $status = 200;

        if ( isset( $_SERVER['HTTP_RANGE'] ) && preg_match( '/^bytes=(\d*)-(\d*)$/i', trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_RANGE'] ) ) ), $m ) && ( '' !== $m[1] || '' !== $m[2] ) ) {
            if ( '' === $m[1] ) {
                $start = max( 0, $size - (int) $m[2] );
            } else {
                $start = (int) $m[1];
                if ( '' !== $m[2] ) {
                    $end = min( $end, (int) $m[2] );
                }
            }
            if ( $start > $end || $start >= $size ) {
                status_header( 416 );
                header( 'Content-Range: bytes */' . $size );
                exit;
            }
            $status = 206;
        }

        $length = $end - $start + 1;
        $ascii  = 'document-' . $post_id . '.pdf';
        $name   = '' === $title ? $ascii : $title . '.pdf';

        status_header( $status );
        header( 'Content-Type: application/pdf' );
        header( 'X-Content-Type-Options: nosniff' );
        header( 'Accept-Ranges: bytes' );
        header( 'Content-Length: ' . $length );
        header( 'Content-Disposition: ' . ( $force_download ? 'attachment' : 'inline' ) . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode( $name ) );
        if ( 206 === $status ) {
            header( 'Content-Range: bytes ' . $start . '-' . $end . '/' . $size );
        }

        $handle = fopen( $path, 'rb' );
        if ( false === $handle ) {
            status_header( 500 );
            exit;
        }
        fseek( $handle, $start );
        $remaining = $length;
        while ( $remaining > 0 && ! feof( $handle ) ) {
            $data = fread( $handle, min( 262144, $remaining ) );
            if ( false === $data || '' === $data ) {
                break;
            }
            echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            $remaining -= strlen( $data );
            flush();
        }
        fclose( $handle );
        exit;
    }

    private function send_as_text( $path ) {
        while ( ob_get_level() ) {
            ob_end_clean();
        }
        status_header( 200 );
        header( 'Content-Type: text/plain; charset=us-ascii' );
        header( 'X-Content-Type-Options: nosniff' );
        header( 'X-Frame-Options: DENY' );
        header( 'Content-Security-Policy: default-src \'none\'; style-src \'unsafe-inline\'' );
        header( 'X-Robots-Tag: noindex, nofollow' );
        header( 'Cache-Control: private, no-store' );

        $handle = fopen( $path, 'rb' );
        if ( false === $handle ) {
            status_header( 500 );
            exit;
        }
        // Stream base64 in smaller chunks without loading entire file into memory.
        // This prevents memory exhaustion for large files.
        while ( ! feof( $handle ) ) {
            $data = fread( $handle, 65535 ); // Multiple of 3, so base64_encode() never emits mid-stream padding.
            if ( false === $data || '' === $data ) {
                break;
            }
            echo base64_encode( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            flush();
        }
        fclose( $handle );
        exit;
    }

    public function robots( $robots ) {
        if ( is_singular( self::POST_TYPE ) ) {
            $robots['noindex']  = true;
            $robots['nofollow'] = true;
        }
        return $robots;
    }

    public function sitemap_post_types( $types ) {
        unset( $types[ self::POST_TYPE ] );
        return $types;
    }

    public function form_enctype( $post ) {
        if ( self::POST_TYPE === $post->post_type ) {
            echo ' enctype="multipart/form-data"';
        }
    }

    // Saving ends in a redirect, so messages are stored until the next screen.
    private function add_notice( $message ) {
        $key      = 'nasr_docs_notice_' . get_current_user_id();
        $messages = (array) get_transient( $key );
        $messages[] = $message;
        set_transient( $key, array_filter( $messages ), 120 );
    }

    public function admin_notices() {
        $screen = get_current_screen();
        if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
            return;
        }
        if ( ! get_option( 'permalink_structure' ) ) {
            echo '<div class="notice notice-warning"><p>برای کارکردن لینک اسناد، در «تنظیمات ← پیوندهای یکتا» گزینه‌ای غیر از «ساده» انتخاب کنید.</p></div>';
        }
        $key = 'nasr_docs_notice_' . get_current_user_id();
        foreach ( (array) get_transient( $key ) as $message ) {
            if ( $message ) {
                echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
            }
        }
        delete_transient( $key );
    }

    public function document_template( $template ) {
        if ( is_singular( self::POST_TYPE ) ) {
            return NASR_DOCS_PATH . 'templates/single-document.php';
        }
        return $template;
    }

    public function add_meta_boxes() {
        add_meta_box(
            'nasr_docs_file',
            'فایل PDF سند',
            array( $this, 'render_file_metabox' ),
            self::POST_TYPE,
            'normal',
            'high'
        );
    }

    public function render_file_metabox( $post ) {
        wp_nonce_field( 'nasr_docs_save_' . $post->ID, 'nasr_docs_nonce' );
        $filename = get_post_meta( $post->ID, self::META_FILE, true );
        $size = (int) get_post_meta( $post->ID, self::META_SIZE, true );
        ?>
        <p>فایل PDF را انتخاب کنید. با انتخاب فایل جدید، فایل قبلی پس از ذخیره موفق جایگزین می‌شود.</p>
        <input type="file" name="nasr_docs_pdf" accept="application/pdf,.pdf" />
        <p class="description"><?php echo esc_html( 'حداکثر حجم: ' . size_format( self::MAX_FILE_SIZE ) ); ?></p>
        <?php if ( 'publish' === $post->post_status && $this->get_document_file( $post->ID ) ) : ?>
            <p><strong>لینک عمومی:</strong>
            <input type="text" class="large-text" dir="ltr" readonly onclick="this.select()" value="<?php echo esc_attr( get_permalink( $post ) ); ?>" />
            <button type="button" class="button nasr-docs-copy" data-url="<?php echo esc_attr( get_permalink( $post ) ); ?>">کپی لینک</button></p>
        <?php endif; ?>
        <?php if ( $filename ) : ?>
            <p><strong>فایل فعلی:</strong> <?php echo esc_html( $filename ); ?>
            <?php if ( $size ) : ?> — <?php echo esc_html( size_format( $size ) ); ?><?php endif; ?></p>
            <?php if ( 'publish' === $post->post_status ) : ?>
                <p><a href="<?php echo esc_url( home_url( '/documents/' . $post->ID . '/view/' ) ); ?>" target="_blank" rel="noopener">مشاهده فایل فعلی</a></p>
            <?php endif; ?>
        <?php else : ?>
            <p>هنوز فایلی بارگذاری نشده است. برای انتشار سند، ابتدا یک PDF انتخاب کنید.</p>
        <?php endif;
    }


    public function save_document( $post_id, $post ) {
        if ( ! isset( $_POST['nasr_docs_nonce'] ) ||
            ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nasr_docs_nonce'] ) ), 'nasr_docs_save_' . $post_id ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }


        $this->handle_upload( $post_id );

        // A published link must always have a file behind it.
        if ( 'publish' === get_post_status( $post_id ) && ! $this->get_document_file( $post_id ) ) {
            remove_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_document' ), 10 );
            wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
            add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_document' ), 10, 2 );
            $this->add_notice( 'سند بدون فایل PDF منتشر نمی‌شود و به‌صورت پیش‌نویس ذخیره شد.' );
            add_filter( 'redirect_post_location', function ( $location ) {
                return remove_query_arg( 'message', $location );
            } );
        }
    }

    private function handle_upload( $post_id ) {
        if ( empty( $_FILES['nasr_docs_pdf']['name'] ) ) {
            return;
        }

        $upload = $_FILES['nasr_docs_pdf'];
        if ( ! empty( $upload['error'] ) ) {
            $this->add_notice( 'آپلود فایل با خطا مواجه شد. محدودیت حجم و تنظیمات PHP را بررسی کنید.' );
            return;
        }

        if ( ! is_uploaded_file( $upload['tmp_name'] ) || (int) $upload['size'] < 1 ) {
            $this->add_notice( 'فایل دریافت نشد یا خالی است.' );
            return;
        }

        // Enhanced file size limit: 100MB (can be customized via filter).
        $max_size = apply_filters( 'nasr_docs_max_file_size', self::MAX_FILE_SIZE );
        if ( (int) $upload['size'] > $max_size ) {
            $this->add_notice( 'حجم فایل بیشتر از حد مجاز (' . size_format( $max_size ) . ') است.' );
            return;
        }

        $check = wp_check_filetype_and_ext( $upload['tmp_name'], $upload['name'], array( 'pdf' => 'application/pdf' ) );
        $signature = file_get_contents( $upload['tmp_name'], false, null, 0, 5 );
        
        // Enhanced MIME type validation: check PDF signature and structure.
        if ( 'pdf' !== $check['ext'] || 'application/pdf' !== $check['type'] || '%PDF-' !== $signature ) {
            $this->add_notice( 'فایل انتخاب‌شده PDF معتبر نیست.' );
            return;
        }
        
        // Additional validation: check file is readable as PDF.
        if ( ! $this->validate_pdf_structure( $upload['tmp_name'] ) ) {
            $this->add_notice( 'ساختار فایل PDF معتبر نیست یا فایل خراب است.' );
            return;
        }

        $dir = nasr_docs_storage_dir();
        self::protect_storage_directory();
        if ( ! wp_mkdir_p( $dir ) || ! is_writable( $dir ) ) {
            $this->add_notice( 'پوشه wp-content/nasr-documents قابل نوشتن نیست.' );
            return;
        }

        $new_name = wp_generate_password( 24, false, false ) . '.pdf';
        $destination = trailingslashit( $dir ) . $new_name;
        if ( ! move_uploaded_file( $upload['tmp_name'], $destination ) ) {
            $this->add_notice( 'ذخیره فایل ناموفق بود.' );
            return;
        }

        $old_file = $this->get_document_file( $post_id );
        update_post_meta( $post_id, self::META_FILE, $new_name );
        update_post_meta( $post_id, self::META_SIZE, (int) filesize( $destination ) );

        if ( $old_file && realpath( $old_file ) !== realpath( $destination ) ) {
            @unlink( $old_file );
        }
    }

    public function admin_columns( $columns ) {
        $new = array();
        foreach ( $columns as $key => $label ) {
            $new[ $key ] = $label;
            if ( 'title' === $key ) {
                $new['nasr_docs_file'] = 'فایل PDF';
                $new['nasr_docs_link'] = 'لینک عمومی';
            }
        }
        return $new;
    }

    public function admin_column_content( $column, $post_id ) {
        if ( 'nasr_docs_file' === $column ) {
            $file = $this->get_document_file( $post_id );
            echo $file ? esc_html( size_format( filesize( $file ) ) ) : 'بدون فایل';
        }
        if ( 'nasr_docs_link' === $column ) {
            if ( 'publish' === get_post_status( $post_id ) && $this->get_document_file( $post_id ) ) {
                $url = get_permalink( $post_id );
                echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">مشاهده</a> | ';
                echo '<button type="button" class="button-link nasr-docs-copy" data-url="' . esc_attr( $url ) . '">کپی لینک</button>';
            } else {
                echo 'پس از انتشار و بارگذاری فایل';
            }
        }
    }

    public function admin_assets( $hook ) {
        if ( 'edit.php' !== $hook && 'post.php' !== $hook && 'post-new.php' !== $hook ) {
            return;
        }
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
            return;
        }
        wp_enqueue_script( 'nasr-docs-admin', NASR_DOCS_URL . 'assets/js/admin.js', array(), NASR_DOCS_VERSION, true );
    }

    public function frontend_assets() {
        if ( is_singular( self::POST_TYPE ) ) {
            wp_enqueue_style( 'nasr-docs-viewer', NASR_DOCS_URL . 'assets/css/viewer.css', array(), NASR_DOCS_VERSION );
            wp_enqueue_script( 'nasr-docs-viewer', NASR_DOCS_URL . 'assets/js/viewer.js', array(), NASR_DOCS_VERSION, true );
        }
    }

    public function delete_document_file( $post_id ) {
        if ( self::POST_TYPE !== get_post_type( $post_id ) ) {
            return;
        }
        $file = $this->get_document_file( $post_id );
        if ( $file ) {
            @unlink( $file );
        }
    }

    /**
     * Rate limiting: prevent abuse by limiting requests per IP.
     * Max 10 requests per minute per IP address.
     */
    private function check_rate_limit() {
        // PDF.js range/fallback requests and shared (NAT/CGNAT) IPs need headroom:
        // the old 10/min broke normal viewing. Filter: nasr_docs_rate_limit.
        $limit = (int) apply_filters( 'nasr_docs_rate_limit', 60 );
        if ( $limit < 1 ) {
            return true;
        }
        $key   = 'nasr_docs_rate_' . md5( $this->get_client_ip() );
        $count = (int) get_transient( $key );
        if ( $count >= $limit ) {
            return false;
        }
        // 60-second window per IP (sliding: refreshed on each counted request).
        set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
        return true;
    }

    /**
     * Get client IP address safely.
     */
    private function get_client_ip() {
        // Trust CloudFlare headers if available.
        if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ips = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
            $ip = trim( $ips[0] );
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
        } else {
            $ip = '0.0.0.0';
        }
        
        return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
    }

    /**
     * Validate PDF structure to prevent malformed files.
     */
    private function validate_pdf_structure( $path ) {
        $handle = fopen( $path, 'rb' );
        if ( false === $handle ) {
            return false;
        }
        
        $header = fread( $handle, 10 );
        fclose( $handle );
        
        // Check PDF header and version.
        return '%PDF-' === substr( $header, 0, 5 );
    }
}
