=== DocuKnow ===
Contributors: docuknow
Tags: documentation, knowledge base, changelog, pricing table, docs
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.0.3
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

= Does it use any outside service? =

The plugin itself makes no outside requests. Two optional features give the visitor or you a link to a third party, and nothing is sent until someone clicks:

* "Open with" buttons on doc pages link to ChatGPT, Claude, Google AI Studio, Perplexity or Grok with the doc address in the prompt. They are normal links opened by the reader. Each one can be switched off in DocuKnow > Settings > Features.
* The MCP server (off by default) lets an AI app that you connect read your public docs with a private token. It runs on your own site.

= What do the daily counters store? =

Only totals per day: doc views, searches, helpful votes and visits from AI apps. No IP address, cookie or user id is saved. You can switch counting off in Features.

== Changelog ==

= 1.0.3 =
* Front-end polish: search results page, dark mode, changelog timeline, product cards, pricing highlight

= 1.0.2 =
* New Templates screen: pick a ready-made layout for Documentation, Knowledge base, Changelog and Pricing, with live previews. Two free layouts per module.
* Products: one shared product list now scopes docs, knowledge bases, changelog and pricing plans. Existing pricing plan groups are moved over automatically.
* Product control added to the Gutenberg blocks and Elementor widgets.
* Pricing plan limit on the free version is now counted per product.
* New Settings > Features tab: switch each doc page feature on or off (breadcrumbs, read time, print, updated date, share, related docs, table of contents options, search length).
* AI-ready docs (all optional): add .md to a doc address to get it as Markdown, a /llms.txt index, and "Open with" buttons for ChatGPT, Claude, Google AI Studio, Perplexity and Grok.
* MCP server (off by default): lets an AI app you connect read your public docs with a private token. Internal docs are never served.
* FAQ post type with a block and shortcode: accordion layout plus FAQPage structured data.
* Daily counters for views, searches, searches with no result, helpful votes and visits from AI apps. Totals only, no IP address or cookie. Can be switched off. Pages served from a page cache are not counted.
* Access roles for docs, settings and analytics (used when DocuKnow Pro is active).
* Search hook for analytics add-ons (fires after a visitor stops typing).

= 1.0.1 =
* First Version
