# PDF Document Manager

A WordPress plugin for managing PDF documents and displaying published documents on a reader page that uses the site's theme.

**Current plugin version:** 2.1.0

## Features

- Add documents from the WordPress admin with a title, description, and PDF file.
- Give each published document a stable public URL, such as `/documents/2/`.
- Organize documents into categories and publish a searchable, paginated document library.
- Embed the library or an individual PDF with Gutenberg blocks or shortcodes.
- Search Persian titles and descriptions with Arabic/Persian letter and numeral normalization.
- Replace a PDF without changing the document's ID or URL.
- Read PDFs in the browser with the bundled PDF.js viewer, or download and print them.
- Store PDFs in `wp-content/pdf-document-manager` instead of the public uploads directory.
- Support PDF.js page navigation, zoom, search, thumbnails, rotation, and dark mode.

## Requirements

- WordPress
- PHP 7.4 or newer (PHP 8.1 or newer is recommended)
- A web server configured to block direct access to the document storage directory

## Install

1. Download the installable plugin ZIP from the project's **Releases** page. Use the packaged release ZIP, not GitHub's automatically generated **Source code** ZIP.
2. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**, choose the ZIP, and select **Install Now**.
3. Activate **PDF Document Manager** from the Plugins page.
4. Go to **Settings → Permalinks** and save once to refresh rewrite rules.
5. Open **Document Management**, add a document, upload a PDF, and publish it.

The installable ZIP must preserve the plugin directory name used by the existing 2.0.0 installation. Keep that directory name and the main file name `pdf-document-manager.php` unchanged in every release package so WordPress can identify the installed plugin.

Published documents are public. Do not publish confidential PDFs.

### Nginx configuration

The plugin writes an `.htaccess` rule for Apache. Nginx does not read `.htaccess`; add this rule to the site's `server` block and reload Nginx:

```nginx
location ^~ /wp-content/pdf-document-manager/ {
    deny all;
    return 403;
}
```

Adjust the path if WordPress is installed in a subdirectory. The plugin serves published PDFs through its document endpoint, so blocking direct access to the storage directory does not disable the reader.

## Usage

In the WordPress admin, use **Document Management → Add Document**. Enter a title and optional description, upload a PDF, choose one or more categories, and set its status to **Published**. Copy the public URL from the document list to share it.

To add a searchable document library to a page, insert the **PDF Document Library** block or use:

```text
[pdf_document_library per_page="12"]
```

To embed one published document's viewer, insert the **PDF Viewer** block and enter its document ID, or use:

```text
[pdf_document id="123"]
```

The library shortcode accepts `per_page`, `show_search`, `show_categories`, and `show_description`. The viewer shortcode accepts `show_title`. Set a display option to `false` to hide that element.

Draft documents are not publicly viewable. Document URLs use sequential IDs, so they should not be treated as secret links or access control.

## Updating

Back up the site and database before updating. Download the installable ZIP from **Releases**, then use **Plugins → Add New Plugin → Upload Plugin**. After WordPress checks the ZIP, choose **Replace current with uploaded** for the existing PDF Document Manager installation. If WordPress only offers a separate installation, stop; the package directory name must exactly match the directory used by the installed 2.0.0 copy. Do not activate a duplicate copy. Keep that directory name unchanged in all later versions.

The documents are stored under `wp-content/pdf-document-manager`, outside the plugin directory, so replacing plugin files does not include those uploaded PDFs. Upgrades from versions before 2.0.0 do not migrate the old document records or storage directory.

## Development and releases

The plugin's version appears in the header and `PDFDM_VERSION` constant in `pdf-document-manager.php`, and in the version information in `readme.txt`. Keep these values aligned when preparing a release. Use version tags in `vMAJOR.MINOR.PATCH` form, for example `v2.1.1` for a patch release, then publish the tag from the repository's **Releases** page with notes describing the changes.

See [QUICK_START.md](QUICK_START.md) for a Persian setup guide. [SECURITY_IMPROVEMENTS.md](SECURITY_IMPROVEMENTS.md) records historical security changes from version 1.1.6.

## Included third-party software

The PDF viewer bundles PDF.js and its standard fonts. Their license notices are included under `assets/vendor/pdfjs/`.
