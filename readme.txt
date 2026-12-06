=== Gitysoft SEO Premium ===
Contributors: gitysoft, gitysofttechnologies
Tags: seo, on-page seo, off-page seo, schema, ai seo
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

All-in-one AI WordPress SEO platform with on-page SEO, Google SERP previews, JSON-LD schema builder, fast redirects, and multi-LLM connectivity.

== Description ==

**Gitysoft SEO Premium** is a lightweight, unified WordPress SEO platform built by Gitysoft Technologies to deliver comprehensive **On-Page SEO**, **Technical SEO**, and **Off-Page SEO** tools inside a clean admin interface.

### Complete On-Page SEO Capabilities
* **Multiple Focus Keyphrases:** Optimize each post, page, or custom post type for a primary focus keyphrase alongside unlimited secondary keyphrases.
* **Live Google SERP Preview:** Real-time Mobile and Desktop SERP simulation directly inside the post/page editor.
* **Smart Character Limit Progress Bars:** Live visual feedback (Orange for short, Green for optimal, Red for over-limit) for SEO Titles and Meta Descriptions.
* **Real-Time Content Assessment:** Checks keyphrase presence in SEO Title, Meta Description, and length thresholds with traffic-light scoring.
* **Unified JSON-LD Schema Graph:** Automatic structured data output for Organization/Person, WebSite, WebPage, Article/BlogPosting/NewsArticle, BreadcrumbList, LocalBusiness, and WooCommerce Products.
* **Social Media Cards:** Built-in Open Graph and Twitter/X card metadata customization per post or page.

### Technical & Off-Page SEO Capabilities
* **XML Sitemap Index:** Automatic `/sitemap_index.xml` and post-type/taxonomy sitemaps with image attachment metadata.
* **High-Speed Redirect Manager & 404 Monitor:** Create 301, 302, 307, 410, and 451 redirects (exact, regex, and wildcard matching), auto-detect slug changes, and convert logged 404 URLs to redirects in one click.
* **Internal Link Intelligence:** Scan for orphaned pages lacking incoming internal links and discover contextual internal link suggestions.
* **Image SEO:** Identify Media Library images missing `alt` attributes and update them inline.
* **Answer Engine Optimization (AEO / GEO):** Configure `llms.txt`, `llms-full.txt`, and AI crawler rules in `robots.txt`.
* **Google Disavow Manager & RSS Backlink Guard:** Manage `disavow.txt` rules and optionally append canonical source links to outgoing RSS feed items.
* **Full-Site SEO Audit:** Scan posts, pages, titles, meta descriptions, thin content, missing ALT attributes, orphan pages, and HTTPS status.
* **1-Click Migration Center:** Safely import SEO titles, descriptions, canonical URLs, focus keywords, robots directives, and redirects from Yoast SEO, Rank Math, All in One SEO (AIOSEO), and SEOPress without deleting source data.

### AI-Assisted SEO Studio
* **WordPress Core AI Client (WordPress 7.0+):** Seamlessly uses the native `wp_ai_client_prompt()` integration configured in your WordPress Settings > Connectors screen when available.
* **Optional Multi-Provider Support (BYOK):** Optionally connect your own API keys for OpenAI, Google Gemini, Anthropic Claude, DeepSeek, Mistral AI, or a custom OpenAI-compatible endpoint.
* **Human-Approved Previews:** Generates SEO title, meta description, keyword cluster, FAQ, and content outline suggestions for your review before applying any edits.

== Installation ==

1. Install **Gitysoft SEO Premium** from the WordPress Plugin Directory or upload the `gitysoft-seo-premium` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Open **Gitysoft SEO** in the WordPress admin sidebar to review your Site Overview and General Settings.
4. **Configure Post/Page SEO:** Edit any Post or Page and scroll to the **Gitysoft SEO Premium - Optimization & Snippet Preview** metabox (or use the Gutenberg Document Settings sidebar panel) to set focus keyphrases, SEO titles, meta descriptions, canonical URLs, robots directives, and schema types.
5. **Configure Sitemaps & Schema:** Navigate to **Gitysoft SEO -> XML Sitemaps** and **Schema Graph** to set your organization name, logo, and entity type.
6. **Configure AI Studio (Optional):** Navigate to **Gitysoft SEO -> AI SEO Studio**, select WordPress Core AI Client (WordPress 7.0+) or your preferred AI provider, enter your API key if using a third-party key, and click **Save AI Provider Settings**.
7. **Configure IndexNow (Optional Opt-In):** IndexNow auto-submission is **disabled by default**. To enable it, visit **Gitysoft SEO -> Integrations**, check the opt-in consent box, generate or enter an IndexNow API key, and click **Save Integrations**.

== External services ==

This plugin does not transmit site data or user tracking telemetry automatically in the background. External API requests only occur when explicitly triggered by a site administrator or when the administrator explicitly opts in to a feature:

1. **OpenAI API** (`https://api.openai.com/v1/chat/completions`)
   * *Purpose:* Optional AI generation of SEO titles, meta descriptions, keyword clusters, FAQs, and content outlines when selected as the active AI provider with a user-supplied API key.
   * *Data Sent & When:* Only the user-entered prompt/topic and configured generation parameters are sent when an administrator explicitly clicks **Generate AI Copy** inside AI SEO Studio.
   * *Terms & Privacy:* [OpenAI Terms of Use](https://openai.com/policies/terms-of-use/), [OpenAI Privacy Policy](https://openai.com/policies/privacy-policy/).

2. **Google Gemini API** (`https://generativelanguage.googleapis.com/`)
   * *Purpose:* Optional AI SEO text generation when Google Gemini is selected with a user-supplied API key.
   * *Data Sent & When:* Only the user-entered prompt/topic is sent when an administrator explicitly clicks **Generate AI Copy**.
   * *Terms & Privacy:* [Gemini API Terms of Service](https://ai.google.dev/gemini-api/terms), [Google Privacy Policy](https://policies.google.com/privacy).

3. **Anthropic Claude API** (`https://api.anthropic.com/v1/messages`)
   * *Purpose:* Optional AI SEO text generation when Anthropic Claude is selected with a user-supplied API key.
   * *Data Sent & When:* Only the user-entered prompt/topic is sent when an administrator explicitly clicks **Generate AI Copy**.
   * *Terms & Privacy:* [Anthropic Commercial Terms of Service](https://www.anthropic.com/legal/commercial-terms), [Anthropic Privacy Policy](https://www.anthropic.com/legal/privacy).

4. **DeepSeek API** (`https://api.deepseek.com/chat/completions`)
   * *Purpose:* Optional AI SEO text generation when DeepSeek is selected with a user-supplied API key.
   * *Data Sent & When:* Only the user-entered prompt/topic is sent when an administrator explicitly clicks **Generate AI Copy**.
   * *Terms & Privacy:* [DeepSeek Terms of Use](https://cdn.deepseek.com/policies/en-US/deepseek-terms-of-use.html), [DeepSeek Privacy Policy](https://cdn.deepseek.com/policies/en-US/deepseek-privacy-policy.html).

5. **Mistral AI API** (`https://api.mistral.ai/v1/chat/completions`)
   * *Purpose:* Optional AI SEO text generation when Mistral AI is selected with a user-supplied API key.
   * *Data Sent & When:* Only the user-entered prompt/topic is sent when an administrator explicitly clicks **Generate AI Copy**.
   * *Terms & Privacy:* [Mistral AI Legal Terms](https://legal.mistral.ai/), [Mistral AI Privacy Policy](https://legal.mistral.ai/terms/privacy-policy).

6. **Google PageSpeed Insights API** (`https://www.googleapis.com/pagespeedonline/v5/runPagespeed`)
   * *Purpose:* Retrieves Core Web Vitals (LCP, CLS, Speed Index) and performance scores on demand.
   * *Data Sent & When:* Only the target website URL (and optional user-supplied API key) is sent when an administrator manually initiates a PageSpeed Insights check via the REST endpoint.
   * *Terms & Privacy:* [Google Terms of Service](https://policies.google.com/terms), [Google Privacy Policy](https://policies.google.com/privacy).

7. **IndexNow API** (`https://api.indexnow.org/indexnow`)
   * *Purpose:* Optional instant URL indexing notification for IndexNow-compatible search engines (such as Bing and Yandex).
   * *Data Sent & When:* Disabled by default. Only sends your site hostname, administrator-configured IndexNow key, key location URL, and published/updated post URLs if an administrator explicitly checks the opt-in setting under **Integrations** or clicks **Ping Search Engines**.
   * *Terms & Privacy:* [IndexNow Terms of Use](https://www.indexnow.org/terms), [Microsoft Privacy Statement](https://www.microsoft.com/en-us/privacy/privacystatement).

8. **Custom OpenAI-Compatible Endpoints**
   * *Purpose:* Connects to a self-hosted or custom endpoint URL only if manually configured by the administrator under AI Provider Settings.

== Source Code & Build Instructions ==

The human-readable TypeScript/React source code for the compiled admin application (`admin/build/assets/main.js`) is included directly within this plugin package inside the `admin/src/` directory, along with the build configuration files (`package.json`, `tsconfig.json`, and `vite.config.ts`).

The admin interface uses WordPress's built-in `wp.element` runtime (externalizing `react`, `react-dom`, and `react/jsx-runtime`) and `lucide-react` icons.

To rebuild the compiled bundle from source:

1. Navigate to the plugin root directory (`gitysoft-seo-premium/`).
2. Install build dependencies: `npm install`
3. Compile the production bundle: `npm run build`
4. The compiled script is output to `admin/build/assets/main.js`.

== Frequently Asked Questions ==

= Does Gitysoft SEO require a monthly subscription for AI features? =
No. On WordPress 7.0+, Gitysoft SEO integrates with the core WordPress AI Client configured under Settings > Connectors. You can also connect your own OpenAI, Google Gemini, Anthropic Claude, DeepSeek, Mistral, or custom API keys directly.

= Can I migrate my metadata from Yoast, Rank Math, All in One SEO, or SEOPress? =
Yes. Navigate to Gitysoft SEO > Migration Center and click the import button next to your detected plugin. Post titles, meta descriptions, focus keywords, canonical URLs, robots directives, and supported redirect rules will be converted without deleting original plugin data.

= Does Gitysoft SEO load scripts on my public frontend? =
No. Public frontend pages only receive clean metadata tags and JSON-LD Schema markup in `<head>`, with zero frontend JavaScript or CSS stylesheets loaded by the plugin.

= Does Gitysoft SEO support WooCommerce? =
Yes. WooCommerce product pages receive GTIN, MPN, and Brand metadata fields in the product editor along with Product JSON-LD Schema output (price, currency, availability, SKU, and aggregate rating).

== Screenshots ==

1. Master SEO Health Dashboard & Real-Time Scoring
2. Multi-Provider AI SEO Studio with preview before apply
3. Visual JSON-LD Schema Graph Builder
4. Redirect Manager & 404 Monitor
5. Comprehensive Site Audit Diagnostics

== Changelog ==

= 1.0.0 =
* Initial release of Gitysoft SEO Premium.
* WordPress Core AI Client support plus optional OpenAI, Gemini, Claude, DeepSeek, Mistral, and custom connectors.
* JSON-LD Schema.org graph builder with safe `wp_print_inline_script_tag()` output.
* Redirect Manager and 404 Monitor with slug-change tracking.
* XML Sitemap Index and type sitemaps with image support.
* Answer Engine Optimization (`llms.txt` generator & AI crawler rules).
* Opt-in IndexNow notifications (disabled by default).
* 1-Click Migration assistant for Yoast SEO, Rank Math, All in One SEO, and SEOPress.
