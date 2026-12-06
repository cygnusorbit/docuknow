=== DocuKnow ===
Contributors: docuknow
Tags: documentation, knowledge base, changelog, pricing table, docs
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Documentation, knowledge base, changelog and pricing tables in one plugin, with one consistent look.

== Description ==

DocuKnow gives site owners one plugin for the pages that explain their product: documentation, a knowledge base, a changelog and pricing tables. All four share one theme, so they look like one site.

**Docs**

* Nested categories, a live search box, a table of contents, reading time and related docs on every doc.
* Copy buttons on code blocks, a "Was this helpful?" vote, an owner and review date with a list of stale docs.
* A glossary with tooltips, and downloads attached to a doc.

**Knowledge base** - a landing page with a card for each knowledge base.

**Changelog** - releases with a version, a date and a typed change list (new, improved, fixed, security, removed), a timeline, a what's-new box and an RSS feed.

**Pricing** - plans side by side with a monthly and yearly switch. The free version publishes up to three plans and keeps one knowledge base; DocuKnow Pro lifts both limits.

**Theme** - a design system you can edit: template packs, light or dark, density, font, colors with a contrast check, a live preview and a simple layout editor.

**Everything else** - blocks and shortcodes for every module, block patterns and Site Editor templates (block themes), a "What's new" widget, an optional light and dark switch for visitors, a choice of icon source, an Elementor widget, and CSV and XML import and export.

Shortcodes: `[docuknow_docs kb=""]`, `[docuknow_kb]`, `[docuknow_changelog limit="10"]`, `[docuknow_pricing]`.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/docuknow` or install it from the Plugins screen.
2. Activate it.
3. Open DocuKnow, then Theme, to choose a template pack and colors.
4. Add docs under DocuKnow, then add the Docs block or `[docuknow_docs]` to a page.

== Frequently Asked Questions ==

= Does it work with multisite? =

Not yet. Activate it on a single site.

= Does it send data anywhere? =

No. The plugin makes no external requests and sends no data. Helpful votes are counted on your own site; a visitor is recognised only by a one-way hash that expires after a day.

== Changelog ==

= 1.0.1 =
* First Version
