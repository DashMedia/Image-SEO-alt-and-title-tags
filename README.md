# Image SEO (alt and title tags)

Gives every image without alt text or title text the text of the nearest heading.

It runs on each HTML page just before the page is sent, and only changes what is sent. Your content and templates are not touched.

- An image with both alt and title is left as it is.
- An image with no alt text is given the heading as its alt text.
- An image with no title is then given its alt text as the title.
- An empty `alt=""` counts as missing.

The heading is the first one in the image's parent element. If there is none, it is the first one in the closest container around the image, then the next container out, and so on. If no container has a heading, the page's long title is used, or its page title.

Only whole pages are changed: a resource with the HTML content type whose output has an `<html>` or `<body>` tag. Anything else, such as a sitemap or an AJAX reply, is sent exactly as it is.

A whole page is read and written out again, so its HTML is tidied on the way: tag names in lower case, quotes around attributes, missing end tags added.

## Installation

Install it from Extras > Installer in the MODX manager.

Needs MODX 2.8.10 or newer, or MODX 3, and PHP 7.4 or newer, with the PHP extensions `dom` and `mbstring`.

## Settings

- `imageseo.headings`: the headings to look for, the preferred one first
	- default: `h1,h2,h3,h4,h5,h6`
- `imageseo.containers`: the elements around an image to look for a heading in
	- default: `article, section, header, footer, aside`

Spaces around the commas make no difference.

## Building a package

GitHub Actions builds the package and tests it on MODX 2.8 and 3, on every pull request and every push to `master`. Download `package` from the run's page and unzip it to get the `.transport.zip`. To install it, upload that file in the MODX manager under Extras > Installer.

To build one by hand, with Composer and any MODX 2.8 site:

```
composer install --no-dev --optimize-autoloader
php _build/build.php /path/to/modx
```

The version number is in `_build/build.config.php`.

Author: Jason Carney <jason@dashmedia.com.au>

HTML is read and written with [Masterminds/html5-php](https://github.com/Masterminds/html5-php).
