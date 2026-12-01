# GEO + SEO audit: www.catericecream.com

Date: 2026-12-01 · Tool: geo-seo-claude (`/geo audit`), 5 parallel specialist checks · Business type: Local Service (staffed ice cream catering, LA / Ventura / Santa Barbara counties).
Method: read-only fetches of the live site (about 90 requests, 1 s apart) plus web searches. Nothing on the site or in the database was changed. Key claims (venues live, "a Azusa", legal-name spelling, bot blocking) were re-checked by hand.

## Overall GEO score: 45 / 100 (Fair)

| Category | Weight | Score | Weighted |
| --- | --- | --- | --- |
| AI citability & visibility | 25% | 44 | 11.0 |
| Brand authority (off-site) | 20% | 2 | 0.4 |
| Content quality & E-E-A-T | 20% | 52 | 10.4 |
| Technical foundations | 15% | 87 | 13.1 |
| Structured data | 10% | 52 | 5.2 |
| Platform optimization | 10% | 45 | 4.5 |
| **Total** | | | **44.6 ≈ 45** |

Per platform: Google AI Overviews 52 · ChatGPT search 50 · Perplexity 44 · Bing Copilot 44 · Gemini 33.

**Summary.** The website itself is technically solid: content is in the HTML, it's fast enough, AI bots are allowed, and there's one clean Yoast schema graph. The score is held down by two things:

1. **The business doesn't exist anywhere outside its own site.** There is no Google Business Profile, Yelp, Reddit, LinkedIn, press or directory listing that searches could find, and no `sameAs` links. AI tools cite businesses that other sources confirm.
2. **The sales pages are written as slogans, not answers.** Examples: "Little beads. Big smiles.", "A dessert stop that fits the big night." AI tools quote clear factual sentences. The blog guides are the most quotable content on the site.

---

## Needs the owner's attention first

| # | Issue | Evidence | Why it matters |
| --- | --- | --- | --- |
| A | **Unverified venue names are live.** | The Wedding page shows "Popular Event Venues" (e.g. The Millennium Biltmore, Ritz-Carlton Bacara, Terranea); Birthday shows Six Flags Magic Mountain, Universal Studios Hollywood. | The starter venue list was drafted from general knowledge and is not verified; the project rule is approval venue by venue. AI tools may read it as past clients or partnerships. Check Service Areas → Venues on live: hide any you haven't confirmed. |
| B | **Blog author shows as the login "anur.v".** | All 4 posts: Article/Person schema, `meta name="author"`, "Written by" tag. | It exposes a WordPress username and gives no credibility. Fix: Users → Profile → "Display name publicly as" (e.g. Alex Frost, if you agree to them being the public author), or a "CaterIceCream.com team" author. |
| C | **The public email on live is still the Gmail address.** | The Contact page shows `ceo.frostyyummy@gmail.com`. | Already fixed locally (support@catericecream.com); on live, update Header, Footer & Contact → Public email after deploying. |
| D | **"We distribute Dippin' Dots" (About page).** | Quoted text. | AI tools repeat this as fact. Confirm the exact relationship and wording. |

---

## Prioritized action plan

### Quick wins (this week, no new content needed)

1. **Venues (A) and author (B)**: settings only.
2. **Create a Google Business Profile as a service-area business with the address hidden.** Google needs an address to verify you, but it is not shown publicly or on the site. Use the same name, phone 424-235-4942 and counties. This is the biggest single step for Gemini and Google AI Overviews.
3. **Bing Webmaster Tools**: import from Google Search Console and submit `sitemap_index.xml` (this helps ChatGPT search and Copilot, which use Bing).
4. **Add featured images to the 4 blog posts**, from real photos when you have them. Article schema has no `image` without one.
5. **Legal-name spelling**: the schema says "Frosty Yummy, LLC" and the footer "Frosty Yummy LLC". Choose one in Header, Footer & Contact.
6. **Fix 12 "a/an" grammar errors on city pages** ("a Azusa", "a Oak Park", "a El Monte", "a Isla Vista", "a Avalon" ...). They all come from `dev/tools/content/data/city-content-20261116.json`; one reviewed fix covers all of them.

### Next 2–4 weeks (developer work, after owner approval)

7. **Organization `sameAs`** (Instagram/Facebook already linked in the footer, Google Business Profile, LinkedIn), through the existing Yoast `wpseo_schema_organization` filter, never a second JSON-LD block.
8. **Safe schema additions:** Organization `description` and `contactPoint` (phone already visible); a `description` on city Service pieces from their reviewed meta description; decode the `Dippin&#8217; Dots` breadcrumb entity.
9. **`llms.txt`**: list only approved pages (home, treats, events, service areas hub, about, contact, the 4 guides). No venues, and no coverage claims beyond "selected ZIP codes in LA, Ventura and Santa Barbara counties".
10. **Security headers** (none at the moment): HSTS and `X-Content-Type-Options: nosniff` first, then Referrer-Policy and X-Frame-Options, set in SiteGround.
11. **One redirect, not two**: `http://catericecream.com` → `https://catericecream.com` → `https://www.` should go straight to `https://www.`.
12. **City-page caching**: uncached city pages take about 1.3 s to first byte. Preload the cache for the 203 city pages.

### Content (ongoing, only with facts the owner supplies)

13. **Answer-first copy on the homepage, event and treat pages:** add one or two question-style headings per page with a 40–60 word factual answer. Example: "How does staffed Dippin' Dots catering work?" / "What do we need to provide at the venue?". The approved designs fix the layout, so this changes wording only, and needs your sign-off.
14. **City pages are 65–80% alike**: the same template sentences, with themes that don't fit together (e.g. Alhambra: "outdoor events" next to "people work in shifts"). Improve the cities that matter most with real local facts (events served, venue types, travel notes) rather than all 203.
15. **More guide posts** in the truck-vs-cart style. The comparison table there is the most quotable passage on the site.
16. **Show a byline and an "updated" date** on posts.

### Needs owner facts or decisions (never invent these)

- Who the public author is, and a short bio.
- Year started / experience; the Dippin' Dots relationship wording.
- Real event photos to replace the temporary AI images.
- Real review profiles (Google, Yelp, The Knot, WeddingWire, GigSalad) built from real customers only.
- Social / LinkedIn URLs for `sameAs`.
- A list of served counties for `areaServed` on the Organization.
- Insurance, permit or food-safety details, only if you want them shown.
- FAQ, Review and AggregateRating schema stay off until approved FAQ/review content is visible on the page.

---

## Category details

### AI citability & visibility: 44
- **AI crawler access 100/100.** robots.txt allows everyone. GPTBot, ClaudeBot and PerplexityBot all got 200.
- **llms.txt missing** (404 at all three standard paths).
- **Most quotable passages:** truck vs cart vs staffed table (~76); "Questions to ask any ice cream vendor" (~72); the About page's "We're CaterIceCream.com, a staffed ice cream catering service in Southern California…" (~66).
- **Least quotable:** "A feeling to explore, not a rule for your event." (~8); "Little beads. Big smiles." (~10).

### Brand authority: 2
No mentions found on Wikipedia, Reddit, YouTube, Yelp, The Knot, WeddingWire, BBB or LinkedIn (search only; listings created recently may not be indexed yet).

### Content & E-E-A-T: 52 (E 8/25 · E 11/25 · A 9/25 · T 16/25)
- **Trust is the strongest:** named contact, phone, legal entity, full Terms/Privacy, honest allergen caveats.
- **Experience is the weakest:** no real photos, case studies or stories.
- **Readability is good** (blogs Flesch ~70). Each page has one H1.
- **Homepage and About are thin** (~400 / ~330 words).
- **City FAQ lines** such as "Many organizers pair Dippin' Dots with classic ice cream…" imply a customer history; check them.

### Technical: 87
- **Passed:** server-rendered HTML; correct canonicals and robots (including `noindex` on `/get-a-quote/?x=1`); real 404s; WebP images with dimensions, srcset and lazy-loading; valid sitemaps.
- **Gaps:** no security headers; two-hop redirect; uncached city pages are slower; 3 render-blocking stylesheets plus ~43 KB inline CSS.
- **Core Web Vitals: not measured.** Google's free PageSpeed API hit its daily limit. Run PageSpeed Insights by hand.
- **To verify in a real browser:** curl requests posing as Chrome were rejected by the server (probably SiteGround's anti-bot filter catching a non-browser tool). Real browsers and AI bots were fine.

### Structured data: 52
- **One Yoast graph per page; no errors or broken references.**
  - Organization: name, legalName, phone, logo (mascot icon, by decision).
  - Events and cities: Service pieces (cities have areaServed).
  - Correctly absent: address, ratings, Product/Offer, FAQ.
- **Missing:**
  - `sameAs`, description and contactPoint on Organization
  - `image` and `dateModified` on Articles
  - areaServed on event Services

## Not verified
Real rankings or AI Overview appearances (Semrush not used); Google Business Profile, Search Console and Bing status; Core Web Vitals; 195+ of the 203 city pages (sampled); whether the venue lists and the clips were approved by the owner.
