# Annoura Arabic Magazine — v1.3.0

A classic WordPress 6+ / PHP 8+ theme for the Annoura magazine, with Arabic RTL editorial pages and an English LTR subscription wizard. The existing Magazine Manager companion plugin remains the content and subscription backend.

## Install / upgrade

1. Back up your existing WordPress site and test on staging.
2. Upload the refreshed `theme/arabic-magazine.zip` in Appearance → Themes → Add New → Upload Theme. Activate or replace your existing Arabic Magazine theme.
3. Activate the companion Magazine Manager plugin (in the repository's `plugins/magazine-manager.zip`).
4. In **Appearance → Annoura setup**, create missing public pages. Existing content, menus, pages and reading settings are not overwritten. If existing pages have different slugs, assign the relevant template and configure the primary/footer menu manually.
5. Set the site title, tagline, logo, contact details, and accent under Customize. Add the approved privacy and terms pages, and configure your menus.
6. Publish magazine issues in Magazine Manager and connect published WordPress articles to them. The homepage and issue archive show real published records, not demo issue numbers.

## Subscription setup

Public subscriptions are intentionally disabled until the companion plugin is active, active plans are available, a published page with slug `terms` exists, and a valid UPI ID has been saved in Magazine Manager's pricing settings and explicitly approved in **Appearance → Customize → Magazine Settings → Public payments**.

Verify the recipient account independently before enabling. The old sample QR and hard-coded payment ID have been removed. The wizard retains the existing per-copy pricing model and records pending applications for manual verification; submitting a reference does not automatically pay or verify a transaction. Confirm the magazine's pricing/eligibility, delivery policy and payment workflow on staging before accepting money.

## Launch checklist

- Publish at least one real issue, with its actual cover and articles.
- Verify logo, primary/footer menus, real contact details, privacy and terms.
- Test article listings, category archives, issue detail links, events, updates, search, 404 and mobile menu at 320, 375, 768, 1024, 1440 px.
- On staging, test personal and institutional subscriptions with test data and verify that their amounts, address, selected plans and pending references enter Magazine Manager correctly. Test submission errors and article-submission uploads.
- Check PHP 8+ syntax, WordPress debug log, plugin compatibility and browser console before launch.
- Keep the client presentation HTML files unchanged; they are not production WordPress templates.

## Design

The 1.3 editorial refresh uses warm paper, deep green ink and the configured brand accent. A centered Arabic masthead, two-panel featured issue with uncropped cover art, category navigation and a lead-story editorial shelf give the homepage a print-magazine feel. The same visual system extends to articles, issue details, events, updates, search, subscription and private submission forms. Existing menus, custom logo, content data, plans, subscriber and manuscript workflows remain unchanged. No custom admin plugin or database changes. Design-specific styles live in assets/css/editorial.css.
