<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Block themes have no header.php, so their header and footer parts are rendered directly.
$pdfdm_block = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
if ( $pdfdm_block ) {
    ob_start();
    block_template_part( 'header' );
    $pdfdm_header = ob_get_clean();
    ob_start();
    block_template_part( 'footer' );
    $pdfdm_footer = ob_get_clean();
    ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
    wp_body_open();
    echo '<div class="wp-site-blocks"><header class="wp-block-template-part">' . $pdfdm_header . '</header>';
} else {
    get_header();
}

$post_id      = get_queried_object_id();
$has_file     = (bool) get_post_meta( $post_id, PDF_Document_Manager::META_FILE, true );
$description  = get_post_meta( $post_id, PDF_Document_Manager::META_DESC, true );
$download_url = home_url( '/documents/' . $post_id . '/download/' );
?>
<main class="pdfdm-page">
    <div class="pdfdm-container">
        <header class="pdfdm-heading">
            <div>
                <p class="pdfdm-eyebrow">مرکز اسناد</p>
                <h1><?php echo esc_html( get_post_field( 'post_title', $post_id ) ); ?></h1>
                <?php if ( $description ) : ?>
                    <div class="pdfdm-description"><?php echo wp_kses_post( wpautop( $description ) ); ?></div>
                <?php endif; ?>
            </div>
            <?php if ( $has_file ) : ?>
                <a class="pdfdm-download" href="<?php echo esc_url( $download_url ); ?>" download><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11m-5-5 5 5 5-5M5 20h14"/></svg><span>دانلود PDF</span></a>
            <?php endif; ?>
        </header>

        <?php if ( $has_file ) : ?>
            <?php include PDFDM_PATH . 'templates/pdf-viewer.php'; ?>
        <?php else : ?>
            <p class="pdfdm-missing">فایل این سند در حال حاضر در دسترس نیست.</p>
        <?php endif; ?>
    </div>
</main>
<?php
if ( $pdfdm_block ) {
    echo '<footer class="wp-block-template-part">' . $pdfdm_footer . '</footer></div>';
    wp_footer();
    echo '</body></html>';
} else {
    get_footer();
}
