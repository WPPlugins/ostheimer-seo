=== Ostheimer SEO – Lightweight SEO, Schema & AI Visibility ===
Contributors: helpstring
Tags: seo, schema, yoast import, rank math import, indexnow
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight SEO: titles, schema, sitemaps, social tags, IndexNow. Import from Yoast SEO and Rank Math. No account, no cloud, no tracking.

== Description ==

Every page of a website needs a few things that search engines and AI systems read first: a clear title, a meta description, a canonical URL, indexing rules, social preview tags and structured data that says who runs the site. Ostheimer SEO fills these in automatically from templates and lets you adjust single pages in the editor. Everything else stays out of the way: one settings page, no account, no cloud service, no tracking, no SEO scores and no Pro version.

It builds on what WordPress already has, such as the core XML sitemap, the site logo and the block editor, instead of replacing it. It imports your titles, descriptions and settings from Yoast SEO or Rank Math SEO in one step and leaves the other plugin's data untouched, and it can notify search engines of new and updated pages through IndexNow, which stays off until you enable it.

= Who it is for =

* Site owners who want correct technical SEO without learning a large SEO suite.
* Agencies and developers who look after many sites and want the same predictable output everywhere, with a filter for every tag.
* Local businesses that want their address, contact details and opening hours in structured data.
* Sites moving away from Yoast SEO or Rank Math SEO that want to keep their titles, descriptions and settings.

= Titles and descriptions =

* Title and description templates for posts, pages, public content types, taxonomy archives and special pages, with {title}-style placeholders and a live example under each template.
* The default templates produce the titles WordPress builds on its own, so nothing changes until you edit one.
* SEO title, description, canonical URL and robots directives for categories, tags and other taxonomy terms.

= Structured data (schema.org JSON-LD) =

* One connected JSON-LD graph per page: Organization, LocalBusiness or Person, WebSite, WebPage, Article for posts, the featured image, the author and BreadcrumbList.
* LocalBusiness or one of 30 direct schema.org subtypes, with telephone, email, postal address, service area and opening hours (up to two time windows per day).
* The logo comes from the WordPress site logo or site icon; social profiles become sameAs links.
* One checkbox switches structured data off, and developers can change or remove any node through filters.

= Indexing and sitemaps =

* Exactly one canonical URL per page. Error pages and pages set to noindex get none.
* Robots directives per page (noindex, nofollow, noarchive, noimageindex, nosnippet) and site-wide rules for author, date, search, paged and attachment archives, content types and taxonomies.
* By default, attachment pages redirect permanently to the post they belong to, or to the file itself.
* The WordPress core XML sitemap, without noindex and password-protected content and with modification dates.
* Permanent redirects from the old Yoast SEO and Rank Math SEO sitemap URLs, such as sitemap_index.xml and post-sitemap.xml, to the WordPress sitemap index. Both imports switch them on.
* Optional IndexNow notifications for new and updated pages, disabled by default.

= Social previews =

* Open Graph and X cards, with per-post images and a fallback image.
* Image order: the image chosen for the post, then the featured image, the fallback image and the site logo.

= Editor and settings =

* One settings page with a status line (whether search engines may index the site and where the sitemap is), numbered sections and an at-a-glance summary of the saved settings: facts, no scores.
* Per-post SEO fields in the block editor and classic editor, with a server-rendered search preview.
* Social image, canonical URL and robots directives per post, page or other public content.
* A primary category for each post, used in breadcrumbs, category placeholders and category permalinks.

= Breadcrumbs =

* An accessible breadcrumbs block, the [native_seo_breadcrumbs] shortcode and a theme template function, all showing the same trail as the BreadcrumbList structured data.

= Optional AI drafts for titles and descriptions =

* Suggests an SEO title and a meta description from the content of a post or page, in the language of that content. You review the suggestions and save the post to use them.
* Drafts come from the AI provider set up in WordPress (WordPress 7.0 or later, Settings → Connectors) or from a model you choose through your own OpenRouter key.
* Off until an administrator enables it. Requests happen when an editor clicks "Suggest title and description", or, with a second opt-in, when an open editor finds missing SEO text. Existing SEO text is kept unless the editor chooses to replace it.
* What leaves the site: the post title and up to 16,000 characters of its plain text, including drafts. Password-protected posts are never sent, and no visitor data is sent. Usage is billed by the AI provider; Ostheimer SEO includes no key and sells no credit.

= What it deliberately does not do =

* No keyword density, readability score, SEO score or traffic lights.
* No redirect manager, 404 monitor, onboarding wizard or social autoposting.
* No llms.txt file, no Markdown copies of pages and no crawler statistics.
* No admin notices outside its own settings page, no dashboard widget, no nag banners and no upsell. The settings page ends with one quiet line that links to the review form on WordPress.org.
* No custom database tables, no scheduled tasks and no stylesheet or script on the front end.
* No promise of rankings, rich results or citations in AI answers. Search engines and AI services decide how they use the information.

= Yoast SEO import and Rank Math SEO import =

Ostheimer SEO pauses its frontend metadata output when Yoast SEO, Rank Math, All in One SEO or SEOPress is detected. This helps prevent duplicate tags while migrating. Import first, then deactivate the other SEO plugin and verify your pages. Other plugins or themes may also output metadata; check the rendered page when switching.

The Yoast SEO and Rank Math SEO imports copy the SEO titles, descriptions, canonical URLs and robots settings of posts, pages and terms, social images, primary categories and the supported site settings. They read the source plugin's data and never change or delete it. The steps are in the FAQ below.

= Privacy =

The plugin does not collect visitor analytics, store IP addresses, set tracking cookies, load CDN assets or require an external account. IndexNow and OpenRouter are optional external services, each disabled until explicitly enabled. With AI enabled, article titles and text (including drafts) are sent when generating SEO text: either to OpenRouter and the selected model provider, or through WordPress's own AI Client to the AI provider set up under Settings → Connectors. No visitor data is sent.

= More information and support =

* Plugin information: https://www.ostheimer.at/leistungen/wordpress-plugins/ostheimer-seo
* Questions and bug reports: https://wordpress.org/support/plugin/ostheimer-seo/

= For developers =

All runtime PHP and JavaScript source is included in the plugin download.

Readable JavaScript uses WordPress-provided packages directly. There is no JavaScript compilation step. Composer is needed for development tools only, not at runtime.

Filters include native_seo_title, native_seo_description, native_seo_canonical, native_seo_robots, native_seo_open_graph, native_seo_schema_graph, native_seo_breadcrumbs_markup and native_seo_sitemap_exclude.

== External services ==

IndexNow is disabled by default. Enabling it in Ostheimer SEO sends published or updated public URLs, the site hostname and a verification key to https://api.indexnow.org/indexnow. No post content or visitor data is sent. Search engines decide whether to crawl or index the URLs. A notification is not confirmation of indexing.

* Documentation: https://www.indexnow.org/documentation
* Terms: https://www.indexnow.org/terms
* Microsoft privacy statement: https://privacy.microsoft.com/privacystatement

OpenRouter AI writing is disabled by default. Enabling it in Ostheimer SEO → AI assistance allows article titles and up to 16,000 characters of plain article text, including drafts, to be sent to https://openrouter.ai/api/v1/chat/completions and the selected model provider. Password-protected posts are excluded. Requests happen when an editor clicks Generate, or when the explicitly enabled autofill mode finds missing SEO text in an open editor. Generated text is a draft until the post is saved. Existing custom SEO text is preserved unless the editor explicitly selects replacement. Provider usage costs are billed by OpenRouter. No key is included with this plugin and no credit is sold by Ostheimer SEO.

Administrators can explicitly click “Load current models from OpenRouter” to fetch the public catalogue from https://openrouter.ai/api/v1/models. This sends no API key or article content and does not enable AI writing. The searchable list shows text models advertising JSON response-format support and input/output prices in USD per million tokens. The catalogue is not loaded in the background or stored. Account/provider restrictions can still affect availability. Existing selections are preserved, and model IDs can also be entered manually.

Administrators can explicitly click “Test API key” to check an entered or configured key at https://openrouter.ai/api/v1/key. The key is sent to OpenRouter for authentication, with no article content or text generation. Testing does not save a newly entered key, enable AI suggestions or verify model availability and generation credit.

The API key is encrypted with the site's WordPress authentication salt in a non-autoloaded option, never returned to the browser. Changing that salt requires reconnecting the key. Server administrators can instead define NATIVE_SEO_OPENROUTER_KEY in wp-config.php. A separate short-lived database lock limits generation to one request per editor per minute; it is reclaimed on demand and removed on uninstall. There are no scheduled AI jobs.

* OpenRouter documentation: https://openrouter.ai/docs/quickstart
* Terms: https://openrouter.ai/terms
* Privacy policy: https://openrouter.ai/privacy

AI writing through WordPress is offered on WordPress 7.0 or later when an AI provider is set up under Settings → Connectors. It is disabled by default and uses the same switch in Ostheimer SEO → AI assistance. With this choice, Ostheimer SEO itself sends nothing to an external endpoint: it hands the article title and up to 16,000 characters of plain article text, including drafts, to WordPress's AI Client (wp_ai_client_prompt()), and WordPress sends them to the provider configured there, under that provider's terms and privacy policy. Which provider and model WordPress uses, and what it costs, is set up and billed outside this plugin. Showing this choice on the settings page sends no request. Password-protected posts are excluded, generated text is a draft until the post is saved, and existing custom SEO text is preserved unless the editor explicitly selects replacement.

== Installation ==

1. Upload the ostheimer-seo folder to /wp-content/plugins/ and activate Ostheimer SEO.
2. Open Ostheimer SEO and configure your site identity and templates.
3. When migrating from Yoast SEO or Rank Math SEO, run the import, then deactivate the other plugin.
4. Edit a post or page to set an individual SEO title, description, canonical URL or social image.
5. Check the rendered page and wp-sitemap.xml. Enable IndexNow only if you want URL notifications sent to that service.

== Frequently Asked Questions ==

= Does it guarantee search rankings or AI citations? =

No. It supplies technical metadata and indexing controls. Search engines and AI services determine how they use that information.

= How is it different from Yoast SEO, Rank Math or Slim SEO? =

All of them print titles, descriptions, canonical URLs, social tags, sitemaps and structured data. Yoast SEO and Rank Math are large suites that also analyse your content and offer many more modules, some of them in paid versions. Slim SEO also aims to be lightweight and automatic. Ostheimer SEO stays with the technical foundation. Its particular points are one connected JSON-LD graph per page, LocalBusiness details with opening hours, read-only imports from Yoast SEO and Rank Math SEO with redirects for their old sitemap URLs, and AI drafts that stay off until you enable them. Choose by the features you actually need.

= Is there a Pro version or a paid plan? =

No. Every feature is in the free plugin from the WordPress plugin directory. There is no Pro version, no licence key and no account. The only costs can come from the optional AI drafts, which the AI provider you choose bills directly.

= Will my titles change when I activate it? =

No. The default title templates produce the titles WordPress builds on its own, so the title element stays the same until you edit a template. Posts, pages and other single content get a meta description from the excerpt or the first 30 words of the content; archives and the front page get none until you write one.

= Can I use it alongside another SEO plugin? =

Use one plugin for the SEO output on the front end. While Yoast SEO, Rank Math, All in One SEO or SEOPress is active, Ostheimer SEO prints none of its tags, to prevent duplicates, and its settings page says so. The settings, the editor fields and the import keep working, so you can prepare everything before you switch.

= How do I switch from Yoast SEO? =

1. Back up your site.
2. Install and activate Ostheimer SEO. Yoast SEO can stay active for now; Ostheimer SEO keeps its own output paused.
3. Open Ostheimer SEO, go to Import and click "Import from Yoast SEO". Large sites are imported in batches.
4. Deactivate Yoast SEO, then check a few pages, their source code and wp-sitemap.xml. The old Yoast sitemap URLs now redirect permanently to the WordPress sitemap.

The import reads Yoast's data from the database, so it also works after Yoast SEO has been deactivated, as long as that data is still there. You can run it again at any time.

= Does importing change Yoast or Rank Math data? =

No. The importers read the data of Yoast SEO or Rank Math SEO and write Ostheimer SEO data. Existing Ostheimer SEO values are protected unless you choose Overwrite. Unsupported features are not imported.

= What does the Yoast import cover? =

For posts and pages: SEO title, meta description, canonical URL, robots settings, social image and primary categories. For categories, tags and other terms: SEO title, description, canonical URL and noindex. For the site: title and description templates, the separator, the organization or person name and logo, social profiles, the default social image, the indexing of author and date archives, and the attachment page setting. Yoast variables without an equivalent, such as custom fields or term descriptions, are left out of imported templates. Focus keyphrases and analysis results are not imported, because Ostheimer SEO has no such features.

= Can I switch from Rank Math, All in One SEO or SEOPress? =

From Rank Math SEO, yes, with an import. Open Ostheimer SEO, go to Import and click "Import from Rank Math SEO", then deactivate Rank Math and check a few pages, their source code and wp-sitemap.xml. Rank Math's data is only read, never changed, and the import can be run again at any time.

The Rank Math import copies the SEO title, description, canonical URL and robots settings of posts, pages and terms, and for posts and pages also the social image and the primary categories. For the site it copies the title and description templates, the separator, the organization, person or local business details with address, contact details and opening hours, social profiles, the default social image and the indexing rules, and it switches on the redirects for Rank Math's old sitemap URLs. Not imported: Rank Math's redirections and 404 monitor, focus keywords, SEO scores, separate social titles and descriptions, advanced robots settings, schema per post and analytics.

From All in One SEO or SEOPress there is no importer: while one of them is active, Ostheimer SEO keeps its output paused. Set up the site identity and templates in Ostheimer SEO, add titles and descriptions to the pages that need them, then deactivate the other plugin and check your pages.

= Does it create an llms.txt file? =

No. Ostheimer SEO does not create an llms.txt file, Markdown copies of pages or crawler statistics. For AI systems it provides the same as for search engines: clear titles and descriptions, indexing rules and connected structured data.

= What does "AI visibility" mean here? =

Machine-readable facts: structured data that describes your site, who runs it and each page, plus titles, descriptions and indexing rules that any system reading the page can use. It does not mean that AI services will show or cite your site; they decide that themselves. The optional AI drafts are a separate writing aid for SEO titles and descriptions.

= Do I need the AI drafts, and what do they cost? =

You do not need them: every other feature works without AI. If you enable them, the AI provider bills the usage, either OpenRouter through your own account and credit or the provider set up in WordPress under Settings → Connectors through that provider's account. Each editor can request one draft per minute.

= Does the plugin contact an external service? =

Only after explicit opt-in. IndexNow receives public URLs, the site hostname and a verification key. AI writing sends article titles and text either through WordPress to the AI provider set up under Settings → Connectors, or to OpenRouter and its selected model provider, which requires your own OpenRouter account, key and credit. Ordinary SEO works without an account.

= What is IndexNow, and should I enable it? =

IndexNow lets a site tell participating search engines that a URL was published, updated or removed. When you enable it, Ostheimer SEO sends the URL of public, indexable content when its status changes, together with the site hostname and a verification key, to api.indexnow.org. It does nothing while WordPress discourages search engines from indexing the site. A notification does not guarantee crawling or indexing; leave it off if you prefer not to use an external service.

= Does it work with WooCommerce? =

Products are a public content type, so they get title and description templates, the SEO fields in the editor and their place in the WordPress sitemap like any other content. Ostheimer SEO has no WooCommerce-specific features: it adds no Product schema and does not change structured data that WooCommerce prints itself. WooCommerce is not part of the automated tests.

= Does it work with WPML, Polylang or other multilingual plugins? =

There is no specific integration. Ostheimer SEO prints no hreflang tags and has one set of templates, not one per language. The SEO fields are stored with each post. Multilingual plugins are not part of the automated tests, so check the output in every language before you rely on it.

= Does it work with page builders such as Avada or Elementor? =

The tags in the page head do not depend on how a page was built. Automatic descriptions and AI drafts read the post content: since version 1.6.1, pages from shortcode page builders such as Avada are read correctly. Elementor has not been tested. If a builder keeps the page text outside the post content, the automatic description can stay empty; write the description in the SEO field instead.

= Does it work on multisite? =

Each site in a network has its own settings, set on that site; there is no network settings screen. Deleting the plugin removes its data from every site in the network. Multisite is not part of the automated tests.

= Will it slow down my site? =

It loads no stylesheet or script on the front end, creates no database tables and schedules no background tasks. Its tags are built while WordPress renders the page head. Page views cause no external request of their own; IndexNow and AI requests happen only after you enable them, when content is published or an editor asks for a draft.

= Where does it store its data? =

In one settings row (native_seo_settings), a separate AI settings row that is not loaded on every request (native_seo_ai, with the OpenRouter key encrypted), short-lived rows that limit AI requests, and post and term metadata whose keys start with `_native_seo_`. There are no custom tables and no cookies.

= What is removed on uninstall? =

Deleting the plugin removes its settings, the AI settings and key, the request limits and all of its post and term metadata, including data imported into Ostheimer SEO. Source data belonging to other plugins stays intact. Export or back up Ostheimer SEO data before uninstalling if you need it later.

= Where does the structured-data logo come from? =

From a logo imported from Yoast SEO or Rank Math SEO, or the WordPress site logo, falling back to the site icon. Social preview images are configured separately.

= How do I show breadcrumbs? =

Add the Breadcrumbs block, use the [native_seo_breadcrumbs] shortcode, or call native_seo_breadcrumbs() in a theme template. All three print an accessible navigation list with the same trail as the BreadcrumbList structured data. The plugin adds no styling, so the breadcrumbs take the look of your theme.

= Does it work with the classic editor? =

Yes. Without the block editor, the same fields and the search preview appear in an "Ostheimer SEO" box below the content.

= How are translations installed? =

WordPress.org distributes available translations as language packs through WordPress updates. Translation files are not bundled with this plugin. German translation sources are maintained for contribution to translate.wordpress.org; availability depends on language-pack publication.

== Screenshots ==

1. The settings page: status line, section navigation, numbered sections and an at-a-glance summary of the saved settings.
2. SEO fields and search preview in the block editor.
3. AI assistance: drafts created by the AI provider set up in WordPress or through your own OpenRouter key.
4. Title and description templates for every kind of page, with placeholders and a live example under each template.
5. Local business details for the structured data: business type, contact details, address, service area and opening hours.
6. Output and indexing settings: IndexNow (off by default), structured data, a fallback social image and the content types kept out of search results and the sitemap.
7. The import card with data from Yoast SEO and Rank Math SEO, and what the Rank Math import leaves out. The source data stays untouched.
8. Social image, canonical URL and robots directives for a single post in the block editor.

== Changelog ==

= 1.7.0 =

* New: import from Rank Math SEO. It copies the SEO titles, descriptions, canonical URLs and robots settings of posts, pages and terms, social images, primary categories and the supported site settings, and it redirects Rank Math's old sitemap URLs to the WordPress sitemap. Rank Math's data is only read, never changed.
* When Yoast SEO, Rank Math, All in One SEO or SEOPress is deactivated, Ostheimer SEO has WordPress rebuild its rewrite rules. Sitemap rules that Rank Math left behind had made wp-sitemap.xml and the old sitemap URLs answer 404.
* The setting "Yoast SEO sitemap URLs" is now called "Old sitemap URLs" and covers both imports.
* Yoast import: a post's social image is treated as one value, whether Yoast stores it as an attachment or as a URL. With Overwrite, Yoast settings that are empty there, such as description templates, the company name, social profiles, the default image or the logo, now replace the old value.
* The settings page ends with one quiet line that links to the review form on WordPress.org. Nothing appears on other screens.
* New directory listing: the display name "Ostheimer SEO – Lightweight SEO, Schema & AI Visibility", a rewritten description, more questions in the FAQ and eight screenshots. Inside WordPress the plugin is still called Ostheimer SEO.

= 1.6.2 =

* Special characters such as & and < in an SEO title are now written correctly into the page's title element. Open Graph titles and structured data were already correct.

= 1.6.1 =

* Pages built with a shortcode page builder such as Avada are now read correctly: AI suggestions no longer ask for more content there, and the automatic description from the page text works on these pages. WordPress's own media shortcodes, such as image captions, are still left out.

= 1.6.0 =

* AI suggestions can now use the AI provider set up in WordPress (WordPress 7.0 or later, Settings → Connectors) through the WordPress AI Client, without an OpenRouter key. OpenRouter keeps working as before.
* Existing AI settings are kept: a site that already uses OpenRouter stays on OpenRouter, AI stays off until it is enabled, and a WordPress choice whose provider disappears pauses AI drafts instead of switching to OpenRouter.

= 1.5.0 =

* Redesign the settings page: a compact header, a status line that shows whether search engines may index the site and where the sitemap is, numbered sections and an "At a glance" summary of the saved settings.
* The section navigation, the summary column and the save button stay in view while scrolling on wide screens.
* No setting, stored value or frontend output changes.

= 1.4.1 =

* Clearly show whether an API key is saved, even when AI suggestions are disabled, and confirm when the AI settings have been saved.
* Test a saved or newly entered OpenRouter API key without generating text or saving changes.

= 1.4.0 =

* Make the AI settings and editor explanations easier to understand, with clear steps for setting up and using AI suggestions.
* Choose an AI model from the current OpenRouter catalogue, complete with prices, loaded only when an administrator clicks to fetch it — no key or article content is sent.
* Raise the AI response limit so modern models have enough room to answer.
* Point the plugin information links to the new overview page on ostheimer.at.

= 1.3.0 =

* Add opening hours to the LocalBusiness identity: up to two time windows per weekday, emitted as openingHoursSpecification on the existing organization node.
* Redirect the sitemap URLs a site had under Yoast SEO (sitemap_index.xml and the per-type sitemaps) permanently to wp-sitemap.xml instead of answering 404. The Yoast import turns this on; sites migrated earlier enable it once under Indexing.
* Add a native_seo_legacy_sitemap_redirect filter to change or veto that redirect target.

= 1.2.1 =

* Fix static front pages so their individual social image takes precedence over the global fallback while their Open Graph type remains website.

= 1.2.0 =

* Add an optional LocalBusiness identity with telephone, email, postal address and service area.
* Import and edit Yoast taxonomy metadata, primary terms and post-type archive templates without modifying Yoast data.
* Improve settings navigation and indexing controls, including persistent post-format exclusions and a direct sitemap link.
* Avoid duplicate blog and category labels in post breadcrumbs.

= 1.1.2 =

* Renamed to Ostheimer SEO, with the slug and text domain ostheimer-seo, at the plugin directory's request. No functional change.

= 1.1.1 =

* Renamed to Plain SEO, with the slug and text domain plain-seo. Settings, per-post SEO data, the breadcrumbs block and the [native_seo_breadcrumbs] shortcode are unchanged and keep working.
* Sanitize filtered breadcrumb HTML before rendering blocks, shortcodes and template output.
* Use WordPress.org language packs without a custom translation loader or bundled locale files.
* Correct the contributor username to helpstring.

= 1.1.0 =

* Find Native SEO directly in the main admin menu.
* See resolved template examples and live previews in both editors.
* Select social images from the media library and use explained advanced settings.
* Optionally generate SEO text using your own OpenRouter key, with explicit consent and autofill.
* Include English and complete bundled German translations.

= 1.0.2 =

* Preserve Yoast's generated homepage and content descriptions when its stored templates are empty.

= 1.0.1 =

* Prevent duplicate canonical, social and structured-data output with the AdSimple Magazine theme.

= 1.0.0 =

* First complete technical SEO release: metadata, connected schema, core sitemap integration, editor controls, breadcrumbs, Yoast migration, optional IndexNow and German translations.

== Upgrade Notice ==

= 1.7.0 =

Adds an import from Rank Math SEO and fixes the social image and empty settings in the Yoast import. If wp-sitemap.xml answers 404 after switching from Rank Math, save the Ostheimer SEO settings once. Your settings and SEO data are kept.

= 1.6.2 =

Fixes how special characters such as & are written into the page title.

= 1.6.1 =

Fixes AI suggestions and automatic descriptions on pages built with a shortcode page builder such as Avada.

= 1.6.0 =

AI suggestions can now use the AI provider set up in WordPress 7.0 or later. Existing AI settings, including OpenRouter, are kept.

= 1.5.0 =

The settings page has a new design. Your settings and the output on your site stay exactly as they are.

= 1.4.1 =

The AI settings now show the saved API-key status and offer an explicit key test. Existing keys and settings are preserved.

= 1.4.0 =

AI suggestions can use more OpenRouter credit per request: the maximum response length rose from 400 to 2,048 tokens to support modern models.

= 1.3.0 =

Sites migrated from Yoast SEO before this version: tick "Redirect the old Yoast SEO sitemap URLs to the WordPress sitemap" under Indexing once, so search consoles that still request sitemap_index.xml get a permanent redirect. Local businesses can now enter opening hours.

= 1.2.1 =

Static front pages now honor their own social image. After updating, remove any temporary theme workaround and verify the home-page preview.

= 1.2.0 =

Local sites can add LocalBusiness details. Sites migrated from Yoast can rerun the importer for taxonomy metadata, primary terms and archive templates; existing Ostheimer SEO values stay protected unless Overwrite is selected.

= 1.1.2 =

Renamed to Ostheimer SEO; settings and SEO data are kept. Moving from a copy in another folder: deactivate it and remove its folder on the server. Never use Delete in the plugins list, which runs its uninstall routine and removes the shared data.

= 1.1.1 =

Renamed from Native SEO; your settings and per-post SEO data are kept. Deactivate the old plugin, then activate the renamed plugin. Delete the old native-seo folder on the server, never with Delete in the plugins list: that runs its uninstall routine and removes the shared data.

= 1.0.2 =

Re-run the Yoast importer after updating if an earlier migration produced empty description templates.

= 1.0.1 =

Recommended for sites using the AdSimple Magazine theme.

= 1.0.0 =

Back up your site before migrating SEO data. Verify titles, indexing directives and sitemap output after switching plugins.
