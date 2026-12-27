=== DocuKnow ===
Contributors: docuknow
Tags: documentation, knowledge base, changelog, pricing table, docs
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.20
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Documentation, knowledge base, changelog and pricing tables in one plugin, with one consistent look.

== Description ==

DocuKnow gives site owners one plugin for the pages that explain their product: documentation, a knowledge base, a changelog and pricing tables. All four share one theme, so they look like one site.

**Docs**

* Nested categories, a live search box with a full search results page, a table of contents, reading time and related docs on every doc.
* Copy buttons on code blocks, a "Was this helpful?" vote, and an owner and review date for each doc.
* Stale docs: by review date, or (optional) when a doc was not updated or reviewed for a number of days. "Mark as reviewed" per doc or in bulk, and an optional weekly reminder email to each doc's owner.
* A glossary with tooltips. A term can belong to one knowledge base, so its tooltip only shows there.
* FAQ groups with accordion, list and column layouts and FAQ schema.
* AI-ready docs: copy a page as Markdown, open it in an AI assistant, an llms.txt file, and an optional MCP server so AI apps can read your public docs. Nothing is sent anywhere unless you use these.
* Downloads attached to a doc.

**Knowledge base** - a landing page with a card for each knowledge base.

**Changelog** - releases with a version, a date and a typed change list (new, improved, fixed, security, removed), a timeline, a what's-new box and an RSS feed.

**Pricing** - plans side by side with a monthly and yearly switch. Publish as many plans as you like.

**Series** - the free Mint series gives every module (docs, knowledge base, changelog, pricing) its own layout, icons and colours, with slide toggles such as Show Recently updated and one brand colour you can change.

**Theme** - a design system you can edit: density, font, colors with a contrast check, a live preview and a simple layout editor.

**Everything else** - blocks and shortcodes for every module, block patterns and Site Editor templates (block themes), a "What's new" widget, light or dark that follows your theme (with an optional switch for visitors), a choice of icon source, Elementor widgets (including a FAQ widget), and CSV and XML import and export.

Shortcodes: `[docuknow_docs kb=""]`, `[docuknow_kb]`, `[docuknow_glossary kb=""]`, `[docuknow_faq id="" layout="accordion"]`, `[docuknow_changelog limit="10"]`, `[docuknow_pricing]`. Each also takes a product: `[docuknow_docs="my-product"]`.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/docuknow` or install it from the Plugins screen.
2. Activate it.
3. Open DocuKnow, then Templates, to pick a series per module and its colour.
4. Optional: open DocuKnow, Import / Export, and press Load demo content to see every series with a complete sample product.
5. Add docs under DocuKnow, then add the Docs block or `[docuknow_docs]` to a page.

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

== Screenshots ==

1. A doc page: category sidebar, breadcrumb, reading time, AI-ready actions and a sticky table of contents.
2. Search results page with the category, title and a short excerpt of each doc.
3. Changelog timeline with typed changes (new, fixed, security).
4. Pricing table with a monthly and yearly switch and a highlighted plan.
5. The Documentation screen: products, shortcodes, filters, find and replace.
6. Settings, Frontend Design: fonts, category boxes and colors in one place.

== Changelog ==

= 1.0.20 =
* New: Quick Setup creates a page for each module, shows live design previews and adds your first doc without leaving the setup.
* Fixed: Quick Setup no longer creates a second Documentation page, and "Proceed to Next Step" saves the current step.
* New: a visitor's chat is kept while they move between pages in the same tab.
* Changed: no limits on price plans or knowledge bases. Per-module themes and layouts, the Font Awesome Kit and all role choices are free.
* Changed: managing several products is now in the DocuKnow Products add-on for DocuKnow Pro. Pages that already show a product keep working. If you have more than one product, install the add-on to edit the others.
* New: a dismissible DocuKnow Pro notice on DocuKnow screens, shown only while Pro is not active.

= 1.0.19 =
* New: floating chat button with a slide-out chat panel and an animated speech bubble (Chatbot, Floating Button).
* New: the chatbot can answer from the Glossary, Changelog and Price tables. Choose what it searches. Published price plans can be quoted.
* New: default quick questions for the chatbot.
* New: light and dark button on every DocuKnow screen, remembered for you.
* New: choose whether images without an alignment sit left or centred (Doc Page).
* New: shortcodes open in a popup from a button on the product lists.
* Changed: settings menu tidied. Doc Page, AI-ready docs, Chatbot Settings and Floating Button have their own tabs, and several screens moved under General, Theme, Pro tools, Analytics and Import / Export.
* Changed: the Masonry grid switch is on the Theme screen.
* Changed: Save buttons are on the right, with more room above them.
* Changed: chatbot boxes follow the theme's content width.
* Fixed: images in documentations follow the alignment chosen in the editor.
* Fixed: light boxes, controls and hovered list rows in dark mode.
* Fixed: a double line under the Search heading in Module Settings.

= 1.0.18 =
* New: Masonry grid switch for the documentation category boxes, under Settings, General.

= 1.0.17 =
* Fixed: the product name beside "All products" is the same size as the release titles.

= 1.0.16 =
* Fixed: the changelog timeline aligns to the left edge of the page.

= 1.0.15 =
* With two or more products, the documentation, knowledge base, changelog, price table, FAQ and glossary start with a product choice. Switch it off under Settings, Features.
* Changelog: every release on one timeline, with the date beside the line and one card per version. Version numbers are no longer links.
* The changelog block and shortcode show every release unless you set a limit.

= 1.0.14 =
* New: chatbot that answers from your docs, knowledge bases and FAQs without AI (shortcode [docuknow_chatbot], Settings > Chatbot).
* New: pick a theme per product.
* New: FAQs are grouped by product, with a [docuknow_faq="product"] shortcode.
* New: reword visitor-facing text under Settings > Titles & Text.
* New: pages for Recently updated (5 per page by default).
* New setting: underline text links on hover (off by default).
* Changed: the visitor "List view" switch was removed.
* Changed: tidier admin menu and Settings tabs; "Pricing" is now "Price Table" in the admin.
* Changed: top categories without sub-categories stay open.
* Fix: the /changelog/ page uses the DocuKnow changelog layout and title.
* Fix: built-in pages follow the chosen series.
* Fix: category counters, arrows, product cards and template previews.

= 1.0.13 =
* New setting: open sub-categories by default (Settings > General), off by default.

= 1.0.12 =
* Docs index: sub-categories start closed. Top categories stay open.

= 1.0.11 =
* Docs index: every category starts open. Click a title to close it.

= 1.0.10 =
* Docs index: category titles open and close; only the first starts open.
* Docs pages: added space above the footer.
* New setting, on by default: use the theme's fonts, heading styles and text colour.
* Doc pages: related documentations shown as cards.
* Doc pages: sidebars stay in place on scroll with the Kallyas theme.

= 1.0.9 =
* Fix: page caches are cleared when a series, colour, setting or category order changes.

= 1.0.8 =
* Docs pages follow the Kallyas page layout.
* Categories show in their saved order.

= 1.0.7 =
* Old BetterDocs addresses redirect to the imported DocuKnow docs once BetterDocs is off.

= 1.0.6 =
* New: Import from BetterDocs (Import / Export). Copies docs, nested categories, knowledge bases, featured images and their order. Running it again adds only new docs.
* Fixed: imports keep backslashes in code samples.

= 1.0.5 =
* New: Series. Every module (docs, knowledge base, changelog, pricing) gets its own layout, category icon and colour from the series you pick on the Templates screen. Mint is free.
* New: one brand colour per series; hover, soft tints and readable text shades are made from it.
* New: slide-toggle options per series: Show Recently updated, Show releases as cards, Outlined plans.
* New: Demo content (Import / Export): a complete Orbit CRM sample with 18 docs, releases, plans, FAQ and glossary, plus a demo page for every series. Load, update or remove it in one click.
* New: `series` and `recent` attributes on the docs, knowledge base, changelog and pricing shortcodes.
* Improved: every template has its own look, inspired by popular help centres, changelogs and pricing pages.
* Improved: phones and tablets: icon search button on small screens, side lists below the content, aligned changelog badges, scrollable doc tables, Copy button clear of code.
* Changed: the Mono look moved to DocuKnow Pro. "Template pack" in Settings is now "Default series".

= 1.0.4 =
* New: configurable stale rule (review date, or not updated or reviewed for a number of days), "Mark as reviewed" per doc, in bulk and from the editor, and an optional weekly reminder email to doc owners.
* New: glossary terms per knowledge base, and `[docuknow_glossary kb="slug"]`.
* New: Elementor FAQ widget.
* Improved: headings inside docs keep DocuKnow's sizes in every theme.
* Improved: live search shows plain text (no more `&gt;`).
* Improved: old docs addresses redirect when the docs base changes (for example after removing another docs plugin).
* Fixed: escaping, database placeholders and other Plugin Check findings.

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
