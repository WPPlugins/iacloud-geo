=== iacloud GEO – AI Crawler Checker, AI SEO & AI Visitors ===
Contributors: iacloud
Tags: ai seo, geo, ai search, ai crawlers, chatgpt
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI SEO and GEO for WordPress: see your pages as AI crawlers read them, find blocked AI bots, ask ChatGPT in one click and count AI visitors.

== Description ==

More and more customers ask ChatGPT, Gemini or Perplexity instead of searching on Google. **iacloud GEO** tells you, honestly and in plain words, whether those assistants can read and recommend your website, and what to fix. Made for small businesses and freelancers, not only for SEO experts.

There is no magic trick to "rank in AI" (and no, an llms.txt file will not do it). AI assistants read your pages like any crawler and rely on search engines. So this plugin checks what really matters: SEO basics plus the few things that are new with AI.

**How AI sees you**

* Downloads any page of your website the way the ChatGPT, Claude or Perplexity crawlers do: plain HTML, **without JavaScript**.
* Compares it with what a person sees and lists **the text the AI cannot see** (tabs, sliders, accordions or page builder effects that load text with JavaScript).
* Detects if your firewall, CDN or security plugin is **blocking AI crawlers**, or if your robots.txt or a "noindex" keeps them out.
* SEO + GEO traffic light with a concrete tip for each point: title, description, headings, amount of text, images, links, a direct answer at the start, questions and answers, business data, update date.

**Ask the AI yourself**

* Ready-made questions your customers would ask ("Which electrician would you recommend in…?"), created from your business card.
* One click opens ChatGPT, Perplexity, Gemini or Copilot with the question. The plugin does not connect to any AI: you see the answer with your own eyes.
* Note whether you appear, others appear or nobody is named, and follow it month by month.

**Business card for Google and AI**

* Name, activity, address, area served, opening hours, phone, services and profiles, published as schema.org structured data on your home page.
* Works with Yoast SEO and Rank Math: the card is added to their data, never repeated.
* `[iacaiv_business_card]` shortcode to show the same data as text.

**AI crawlers**

* Let in the crawlers that bring customers (AI search) and, if you want, block the ones that only collect text to train models. Each one explained in plain words.

**Visitors sent by AI**

* Counts the people who arrive from ChatGPT, Perplexity, Gemini, Copilot, Claude and others, by page and by month.
* No cookies, no IP addresses, no personal data, no external services. Everything stays in your database.

**Editor box**

* Quick SEO + AI checks of each page or post while you write.

**Lightweight and private**

* The free version does not connect to any external service unless you choose to opt in (see "External services"). On public pages it only adds a script of under 1 KB (and only if visitor counting is on) and the structured data.
* Nothing runs in the background: every check is done when you click.
* In English and Spanish.

**With iacloud GEO Pro**

* Check all your pages at once, worst first.
* "SEO + GEO" report for your clients, ready to save as PDF, with your agency logo.
* History of "Ask the AI" with a month-by-month chart.
* CSV export of the visits from AI.
* Which AI crawlers visit you and whether they are real or fake.
* Export and import the settings between websites.

The Pro version is sold separately at [iacloud.es/plugins](https://iacloud.es/plugins/).

= Support =

Our team answers questions in the [support forum](https://wordpress.org/support/plugin/iacloud-geo/). For the Pro version, write to plugins@iacloud.es.

== Installation ==

1. Install and activate the plugin from Plugins > Add New.
2. Open **iacloud GEO** in the admin menu.
3. Fill in the **Business card** tab, then click **Check my home page**.

== Frequently Asked Questions ==

= Does this guarantee that ChatGPT will recommend me? =

No, and nobody can promise that. It shows you, with real data from your website, whether AI assistants can read you and what to improve. The rest depends on your content and reputation.

= Does it add an llms.txt file? =

No. Studies with millions of crawler visits show that AI assistants almost never ask for it, and Google says it does not use it. We prefer to spend your time on what works.

= "How AI sees you" says the website cannot download its own page =

Some hosting providers block a website from calling itself ("loopback requests"). Ask them to allow it; WordPress's own Site Health tool needs the same.

= Is the visitor counter GDPR friendly? =

It stores only "1 visit from ChatGPT to this page on this day". No cookies, no IP address and nothing that identifies a person. Some assistants hide where visits come from, so the real number can be higher.

= Will it slow down my website? =

No. The checks run in the admin when you click. On public pages there is only a tiny script and the structured data.

== External services ==

The free version does not send any data about your website or your visitors to external services by itself. Each service below is used only as described.

= Freemius (optional, asks first) =

* What it is: the service that handles opt-in usage data, licenses and payments for this plugin.
* What is sent and when: only if you click "Allow & Continue" on the screen shown after activation. Then it sends your site URL, WordPress and PHP versions, plugin version, admin name and email. If you click "Skip", nothing is sent.
* Provider: Freemius, Inc. [Terms of service](https://freemius.com/terms/), [privacy policy](https://freemius.com/privacy/).

= AI assistants in "Ask the AI" (only when you click) =

* What it is: buttons that open ChatGPT, Perplexity, Gemini or Copilot in a new tab of your own browser, so you can ask what your customers would ask.
* What is sent and when: only when you click a button. For ChatGPT and Perplexity the question you see on screen is in the link. For Gemini and Copilot the question is copied to your clipboard and the website opens empty. The plugin itself does not connect to these services; your browser does.
* Providers: OpenAI ([terms](https://openai.com/policies/terms-of-use/), [privacy](https://openai.com/policies/privacy-policy/)), Perplexity AI ([terms](https://www.perplexity.ai/hub/legal/terms-of-service), [privacy](https://www.perplexity.ai/hub/legal/privacy-policy)), Google ([terms](https://policies.google.com/terms), [privacy](https://policies.google.com/privacy)), Microsoft ([terms](https://www.microsoft.com/servicesagreement), [privacy](https://privacy.microsoft.com/privacystatement)).

= Web addresses in the list of AI crawlers =

The list of AI crawlers (`includes/class-bots.php`) contains the "user agent" text of each crawler, and some of those texts include a web address (for example `https://developer.amazon.com/support/amazonbot`). They are only text used to recognise the crawler and to imitate it when your website downloads its own page. The plugin never connects to those addresses.

= Your own website =

"How AI sees you" downloads pages of your own website (never other sites) when you click the button. Nothing leaves your server.

== Screenshots ==

1. Overview: the score of your home page as AI reads it, visitors sent by AI and how complete your business card is (sample data).
2. How AI sees you: your page downloaded the way an AI crawler reads it, compared with what a person sees.
3. Ask the AI: ask ChatGPT, Perplexity, Gemini or Copilot what your customers would ask, and note if you appear.
4. Business card: your business details as schema.org structured data (works with Yoast SEO and Rank Math).
5. AI crawlers: let in the crawlers that bring you customers and block the ones that only train models.
6. Visits from AI: visitors who arrive from an AI assistant, by assistant, page and month. No cookies (sample data).
7. Pro: check all your pages at once, the worst ones first.
8. Pro: a printable report for your client, with your brand (sample data).

== Changelog ==

= 0.1.1 =
* Translation files removed from the package (translations come from translate.wordpress.org).
* The Pro version no longer deactivates the free one by itself.

= 0.1.0 =
* First version.
