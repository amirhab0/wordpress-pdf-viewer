<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Block themes have no header.php, so their header and footer parts are rendered directly.
$nasr_block = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
if ( $nasr_block ) {
    ob_start();
    block_template_part( 'header' );
    $nasr_header = ob_get_clean();
    ob_start();
    block_template_part( 'footer' );
    $nasr_footer = ob_get_clean();
    ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
    wp_body_open();
    echo '<div class="wp-site-blocks"><header class="wp-block-template-part">' . $nasr_header . '</header>';
} else {
    get_header();
}

$post_id      = get_queried_object_id();
$has_file     = (bool) get_post_meta( $post_id, Nasr_Documents::META_FILE, true );
$description  = get_post_meta( $post_id, Nasr_Documents::META_DESC, true );
$view_url     = home_url( '/documents/' . $post_id . '/view/' );
$download_url = home_url( '/documents/' . $post_id . '/download/' );
$pdfjs        = NASR_DOCS_URL . 'assets/vendor/pdfjs/';
?>
<main class="nasr-docs-page">
    <div class="nasr-docs-container">
        <header class="nasr-docs-heading">
            <div>
                <p class="nasr-docs-eyebrow">مرکز اسناد نصر</p>
                <h1><?php echo esc_html( get_post_field( 'post_title', $post_id ) ); ?></h1>
                <?php if ( $description ) : ?>
                    <div class="nasr-docs-description"><?php echo wp_kses_post( wpautop( $description ) ); ?></div>
                <?php endif; ?>
            </div>
            <?php if ( $has_file ) : ?>
                <a class="nasr-docs-download" href="<?php echo esc_url( $download_url ); ?>" download><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11m-5-5 5 5 5-5M5 20h14"/></svg><span>دانلود PDF</span></a>
            <?php endif; ?>
        </header>

        <?php if ( $has_file ) : ?>
            <section class="nasr-docs-viewer" aria-label="نمایش سند PDF"
                data-src="<?php echo esc_url( $view_url ); ?>"
                data-lib="<?php echo esc_url( $pdfjs . 'pdf.min.js?ver=' . NASR_DOCS_VERSION ); ?>"
                data-worker="<?php echo esc_url( $pdfjs . 'pdf.worker.min.js?ver=' . NASR_DOCS_VERSION ); ?>"
                data-fonts="<?php echo esc_url( $pdfjs . 'standard_fonts/' ); ?>">
                <div class="nasr-docs-toolbar" aria-label="ابزارهای نمایش سند">
                    <div class="nasr-docs-group">
                        <button type="button" data-thumbs aria-label="فهرست صفحات" title="فهرست صفحات"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h6v7H4zM14 4h6v7h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></svg></button>
                        <button type="button" data-search-toggle aria-label="جستجوی متن" title="جستجوی متن"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14m5 12 4 4"/></svg></button>
                    </div>
                    <div class="nasr-docs-group" dir="ltr">
                        <button type="button" data-page="-1" aria-label="صفحه قبل" title="صفحه قبل"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg></button>
                        <span class="nasr-docs-counter"><input type="number" data-page-input min="1" value="1" aria-label="شماره صفحه"><i>/</i><b data-page-total>…</b></span>
                        <button type="button" data-page="1" aria-label="صفحه بعد" title="صفحه بعد"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></button>
                    </div>
                    <div class="nasr-docs-group" dir="ltr">
                        <button type="button" data-zoom="-1" aria-label="کوچک‌نمایی" title="کوچک‌نمایی"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/></svg></button>
                        <button type="button" class="nasr-docs-zoom" data-fit data-zoom-label title="تنظیم به عرض صفحه">عرض صفحه</button>
                        <button type="button" data-zoom="1" aria-label="بزرگ‌نمایی" title="بزرگ‌نمایی"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg></button>
                    </div>
                    <div class="nasr-docs-group">
                        <button type="button" data-rotate class="nasr-docs-extra" aria-label="چرخاندن صفحه" title="چرخاندن صفحه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12a7 7 0 1 1-2-5m2-3v4h-4"/></svg></button>
                        <button type="button" data-dark aria-label="حالت تاریک" title="حالت تاریک"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14A8 8 0 0 1 10 4a8 8 0 1 0 10 10z"/></svg></button>
                        <button type="button" data-print class="nasr-docs-extra" aria-label="چاپ" title="چاپ"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V4h10v4M7 17H4V9h16v8h-3M7 14h10v6H7z"/></svg></button>
                        <button type="button" data-fullscreen aria-label="تمام‌صفحه" title="تمام‌صفحه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"/></svg></button>
                    </div>
                </div>
                <span class="nasr-docs-status" role="status">در حال بارگذاری…</span>
                <div class="nasr-docs-search" hidden><input type="search" data-search-input placeholder="عبارت موردنظر را بنویسید…" aria-label="جستجو در سند"><button type="button" data-search-prev>↑</button><button type="button" data-search-next>↓</button><span data-search-count></span></div>
                <div class="nasr-docs-progress" aria-hidden="true"><span></span></div>
                <div class="nasr-docs-workspace"><aside class="nasr-docs-thumbnails" data-thumbnails hidden aria-label="فهرست صفحات"></aside><div class="nasr-docs-pages" dir="ltr"></div></div>
                <noscript><p><a href="<?php echo esc_url( $view_url ); ?>">مشاهده فایل PDF</a></p></noscript>
            </section>
        <?php else : ?>
            <p class="nasr-docs-missing">فایل این سند در حال حاضر در دسترس نیست.</p>
        <?php endif; ?>
    </div>
</main>
<?php
if ( $nasr_block ) {
    echo '<footer class="wp-block-template-part">' . $nasr_footer . '</footer></div>';
    wp_footer();
    echo '</body></html>';
} else {
    get_footer();
}
