=== DocuKnow ===
Contributors: 1hotdesigns
Tags: documentation, knowledge base, changelog, pricing table, docs
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.23
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Docs, changelog and pricing tables for people who sell a product. Each doc has an owner and review date, with email reminders when overdue.

== Description ==

DocuKnow is for people who sell software, plugins, themes or other digital products. It keeps everything that explains a product in one place: its documentation, knowledge base, FAQ, glossary, changelog and prices.

= What makes DocuKnow different =

DocuKnow does more than publish docs. All of this is in the free plugin:

1. **Pricing tables.** Show your plans side by side, with a switch between monthly and yearly prices. No second plugin needed.
2. **Docs that stay correct.** Give each doc an owner and a review date. DocuKnow lists the docs that are overdue, and can email the owner a weekly reminder.
3. **A public changelog.** List each release with its version, date and changes (new, improved, fixed, security, removed), with an RSS feed.
4. **Everything belongs to a product.** Sell more than one? Each product has its own docs, FAQ, glossary, changelog and prices, and the admin screens switch between products.
5. **A chatbot that works without AI.** It answers from your own docs, FAQ, glossary, changelog and prices. No API key, no account, and nothing leaves your site.

Nothing in this plugin is locked or limited: add as many products, knowledge bases, docs and plans as you like.

= All features =

**Docs**

* Nested categories, a live search box with a full search results page, a table of contents, reading time and related docs on every doc.
* Copy buttons on code blocks, a "Was this helpful?" vote, and an owner and review date for each doc.
* Stale docs: by review date, or (optional) when a doc was not updated or reviewed for a number of days. "Mark as reviewed" per doc or in bulk, and an optional weekly reminder email to each doc's owner.
* A glossary with tooltips. A term can belong to one knowledge base, so its tooltip only shows there.
* FAQ groups with accordion, list and column layouts and FAQ schema.
* AI-ready docs: copy a page as Markdown, open it in an AI assistant, an llms.txt file, and an optional MCP server so AI apps can read your public docs. Nothing is sent anywhere unless you use these.
* Downloads attached to a doc.

**Chatbot** - answers visitors from your published content without AI, on a page or as a floating button. You choose what it searches.

**Knowledge base** - a landing page with a card for each knowledge base.

**Changelog** - releases with a version, a date and a typed change list (new, improved, fixed, security, removed), a timeline, a what's-new box and an RSS feed.

**Pricing** - plans side by side with a monthly and yearly switch. Publish as many plans as you like.

**Series** - the free Grape series gives every module (docs, knowledge base, changelog, pricing) its own layout, icons and colours, with slide toggles such as Show Recently updated and one brand colour you can change.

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

The plugin itself makes no outside requests. Three features give the visitor or you a link to a third party, and nothing is sent until someone clicks:

* "Open with" buttons on doc pages link to ChatGPT, Claude, Google AI Studio, Perplexity or Grok with the doc address in the prompt. They are normal links opened by the reader. Each one can be switched off in DocuKnow > Settings > Features.
* "Share this article" links on doc pages open Facebook, X or LinkedIn with the page address, only when a visitor clicks one. They are plain links with no scripts or trackers. Switch them off in DocuKnow > Settings > Features.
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

= 1.0.23 =
* New: several products in the free plugin. Add, edit and delete products on the Products screen, and pick the one you work in. The DocuKnow Products add-on is no longer needed.
* Changed: the DocuKnow Pro promotion is removed from the plugin.
* Changed: users who may not publish posts now send plans, releases, FAQs and glossary terms for review, and see only their own drafts in the DocuKnow lists.
* Changed: old "dk_" data is only moved on sites that used an older DocuKnow.
* Fixed: content protected with a password stays hidden in FAQ groups, the glossary, the changelog, price tables, search results, the chatbot and the REST API.
* Fixed: MCP: "Revoke" and "Rotate token" work again, and the token is accepted on sites with Plain permalinks. If you removed a connected app before, please check the MCP screen.
* Fixed: the category filter and the Find and replace box say "All Categories" when a product has no categories.
* Fixed: the warning before deleting a product also names its price plans.
* Improved: form values are cleaned when they are read, styles are added the WordPress way, and script names use the full "docuknow" prefix.

= 1.0.22 =
* Changed: the free series is now called Grape (it was Mint). Shortcodes with series="mint" keep working.
* Changed: the plugin icon files no longer carry hidden embedded metadata.
* Fixed: Settings > Import / Export: the "Open the demo pages" and "Update demo content" buttons now line up.

= 1.0.21 =
* Changed: all internal names now start with "docuknow_" instead of "dk_" (post types, settings, hooks, stored data). Your existing docs, releases, plans, FAQs, glossary and statistics are moved automatically on the first load after the update. Please save Settings > Permalinks once afterwards.
* Changed: old links that use ?dk_md or ?dk_product no longer work. Use ?docuknow_md.
* Changed: writing to your docs from AI tools (MCP) moved to DocuKnow Pro. The MCP connection in the core plugin is read-only.
* Fixed: browser script error on the docs, category, knowledge base and changelog pages of block themes.
* Fixed: on phones, a glossary term near the edge no longer makes the page scroll sideways.
* Fixed: logged-out visitors can no longer find internal docs through search when DocuKnow Pro marks them internal.
* Fixed: the import screens check that the file uploaded without errors.

= 1.0.20 =
* New: Quick Setup creates a page for each module, shows live design previews and adds your first doc without leaving the setup.
* Fixed: Quick Setup no longer creates a second Documentation page, and "Proceed to Next Step" saves the current step.
* New: a visitor's chat is kept while they move between pages in the same tab.
* Changed: no limits on price plans or knowledge bases. Per-module themes and layouts, the Font Awesome Kit and all role choices are free.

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

Older versions: see changelog.txt in the plugin folder.
