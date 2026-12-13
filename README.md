# PDF Document Manager

A WordPress plugin for managing PDF documents and displaying published documents on a reader page that uses the site's theme.

**Current plugin version:** 2.0.0

## Features

- Add documents from the WordPress admin with a title, description, and PDF file.
- Give each published document a stable public URL, such as `/documents/2/`.
- Replace a PDF without changing the document's ID or URL.
- Read PDFs in the browser with the bundled PDF.js viewer, or download and print them.
- Store PDFs in `wp-content/pdf-document-manager` instead of the public uploads directory.
- Support PDF.js page navigation, zoom, search, thumbnails, rotation, and dark mode.

## Requirements

- WordPress
- PHP 7.4 or newer (PHP 8.1 or newer is recommended)
- A web server configured to block direct access to the document storage directory

## Install

1. Download or clone this repository.
2. Copy the project folder into `wp-content/plugins/` and name it `pdf-document-manager`.
3. Activate **PDF Document Manager** from **Plugins** in the WordPress admin.
4. Go to **Settings → Permalinks** and save once to refresh rewrite rules.
5. Open **Document Management**, add a document, upload a PDF, and publish it.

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

In the WordPress admin, use **Document Management → Add Document**. Enter a title and optional description, upload a PDF, and set its status to **Published**. Copy the public URL from the document list to share it.

Draft documents are not publicly viewable. Document URLs use sequential IDs, so they should not be treated as secret links or access control.

## Updating

Back up the site and database before updating. Install the new plugin files and replace the existing plugin version. The documents are stored under `wp-content/pdf-document-manager`, outside this repository, so replacing plugin files does not include those uploaded PDFs.

## Development and releases

The plugin's version appears in the header and `PDFDM_VERSION` constant in `pdf-document-manager.php`, and in the version information in `readme.txt`. Keep these values aligned when preparing a release. Use version tags in `vMAJOR.MINOR.PATCH` form, for example `v2.0.1` for a patch release, then publish the tag from the repository's **Releases** page with notes describing the changes.

See [QUICK_START.md](QUICK_START.md) for additional setup notes and [SECURITY_IMPROVEMENTS.md](SECURITY_IMPROVEMENTS.md) for security-related implementation notes.

## Included third-party software

The PDF viewer bundles PDF.js and its standard fonts. Their license notices are included under `assets/vendor/pdfjs/`.
