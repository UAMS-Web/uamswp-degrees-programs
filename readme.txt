=== UAMSWP Filtered List ===
Contributors: uams
Tags: tablepress, filter, search, block, accessibility
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.3.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A block that shows any TablePress table as a searchable, filterable list, in UAMS branding.

== Description ==

Adds a Filtered List block. Editors import a spreadsheet into TablePress (the Filtered List Excel template, or their own), add the block, and choose the table, a display style and what one row is called: program, medication, provider. The block settings set what each column does. Visitors can search the list and filter it by group, level, format or any other column; each item opens a details window with its description and a link to its page.

The block is built to meet WCAG 2.1 AA, and works without JavaScript.

Requires TablePress.

== Installation ==

1. Deploy the plugin folder to `/wp-content/plugins/`, or upload the release ZIP on the Plugins screen.
2. Install and activate TablePress.
3. Activate the plugin on the Plugins screen. On a multisite network, activate it for the network or for a single site.

== Changelog ==

= 0.3.0 =
* The block offers three backgrounds (White, Gray, Auto) and three display styles (cards, compact list, sortable table), and always shows outlines. The vivid colors, panel styles, outlines setting, grouped list and A to Z index are removed; a block saved with one shows on Auto, as cards, or with outlines.

= 0.2.1 =
* The editor preview shows the background color behind the block on vivid colors, so the heading and description are readable while editing.

= 0.2.0 =
* The block renders as a UAMS 2020 module: background colors, panel styles on vivid colors, an outlines setting, a description, a hidden-heading option and a link to more.

= 0.1.0 =
* First version: the Degrees and Programs block with the cards display style.
