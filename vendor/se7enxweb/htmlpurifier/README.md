HTML Purifier [![Build Status](https://github.com/se7enxweb/htmlpurifier/actions/workflows/ci.yml/badge.svg?branch=4.19.x)](https://github.com/se7enxweb/htmlpurifier/actions/workflows/ci.yml)
=============

This is se7enxweb/htmlpurifier, a fork of
[ezyang/htmlpurifier](https://github.com/ezyang/htmlpurifier) 4.19 that
installs on PHP 5.6 to 8.7. It replaces `ezyang/htmlpurifier` at its own
version, so packages that require `ezyang/htmlpurifier` accept it:

    $ composer require se7enxweb/htmlpurifier:~4.19.2

The 4.19.x branch carries upstream 4.19.1 and the fixes listed in NEWS.

HTML Purifier is an HTML filtering solution that uses a unique combination
of robust whitelists and aggressive parsing to ensure that not only are
XSS attacks thwarted, but the resulting HTML is standards compliant.

HTML Purifier is oriented towards richly formatted documents from
untrusted sources that require CSS and a full tag-set.  This library can
be configured to accept a more restrictive set of tags, but it won't be
as efficient as more bare-bones parsers. It will, however, do the job
right, which may be more important.

Places to go:

* See INSTALL for a quick installation guide
* See docs/ for developer-oriented documentation, code examples and
  an in-depth installation guide.
* See WYSIWYG for information on editors like TinyMCE and FCKeditor

HTML Purifier can be found on the web at: [http://htmlpurifier.org/](http://htmlpurifier.org/)

## Installation

Package available on [Composer](https://packagist.org/packages/ezyang/htmlpurifier).

If you're using Composer to manage dependencies, you can use

    $ composer require ezyang/htmlpurifier
