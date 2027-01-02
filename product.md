# Arabic Magazine Website --- Complete Plan

**Platform:** WordPress + custom Magazine Manager plugin\
**Public magazine:** Arabic, right-to-left (RTL)\
**Subscription interface:** English, left-to-right (LTR)\
**Custom admin dashboard:** English, left-to-right (LTR)\
**Technical admin:** Standard WordPress admin, restricted to authorised
technical administrators\
**Currency/payment context:** INR and UPI

## Product UI direction: minimalist and fully responsive

The complete product must use a **minimalist, clean, editorial design**.
Avoid clutter, excessive cards, heavy shadows, unnecessary animations,
decorative gradients, and dense layouts. Prioritise readable content,
clear navigation, whitespace, and fast everyday workflows.

### Visual design principles

-   Use a white or very light neutral background, soft grey surfaces and
    dividers, and one restrained accent colour selected to match the
    magazine brand.
-   Use a consistent spacing scale, clear page hierarchy, restrained
    borders, simple icons, and modest corner radii.
-   Use high-quality editorial imagery where it adds value; avoid
    decorative images that compete with articles.
-   Use readable Arabic typography for the public RTL site and clear
    English typography for administration.
-   Keep buttons, inputs, status labels, alerts, empty states, and
    confirmation messages consistent.
-   Use colour as a supplement---not the only way---to communicate
    status.
-   Prefer fast, subtle interactions. Animation must be optional,
    restrained, and never required to understand the interface.
-   Ensure accessible contrast, visible keyboard focus, meaningful
    labels, semantic headings, and keyboard-operable controls.

### Responsive requirements

Build mobile-first. All public pages, subscription forms, the custom
administration dashboard, and relevant WordPress interfaces must adapt
to phones, tablets, laptops, and desktops.

-   **Mobile phones: 320--767 px:** compact navigation, single-column
    content where appropriate, touch-friendly controls, readable forms,
    and simplified data views.
-   **Tablets: 768--1023 px:** flexible two-column layouts where useful,
    collapsible navigation, and appropriately sized forms and tables.
-   **Desktop: 1024 px and above:** full navigation, balanced
    multi-column layouts, and detailed tables or dashboard summaries.
-   The Arabic public website must preserve correct RTL reading order,
    alignment, menus, forms, pagination, and directional icons.
-   The custom administration dashboard and subscription/payment
    interfaces must use English LTR layout.
-   Avoid fixed-width page layouts and unintended horizontal scrolling.
    On narrow screens, convert data tables into compact card/list views
    where practical; if a table genuinely needs horizontal scrolling,
    make that area clearly identifiable and usable.
-   Images, embeds, article covers, PDFs/previews, and form controls
    must fit their containers without breaking the layout.
-   Do not rely on hover-only interactions; all important actions must
    work on touch devices and with a keyboard.
-   Test key journeys at representative mobile, tablet, laptop, and
    desktop widths, including subscription applications, payment
    verification, issue scheduling, article editing, and external
    article submissions.

### Responsive quality checklist

-   No clipped text, overlapping controls, broken RTL/LTR direction, or
    unintended page-level horizontal scrolling.
-   Navigation, search, filters, pagination, forms, dialogs, and
    confirmation messages remain usable at narrow widths.
-   Loading, empty, error, success, and permission-denied states have
    intentional designs.
-   Performance remains a priority: optimise images, avoid unnecessary
    front-end libraries, and load only the assets required for each
    page.

## 1. Project objective

Build a long-term Arabic magazine website that lets the public read
articles, browse magazine issues, see updates and events, explore
packets/resources, apply for subscriptions, and submit articles. The
magazine team will use a simple custom English dashboard for daily
operations. The standard WordPress admin will be used for SEO
configuration, plugins, themes, integrations, and technical maintenance.

**Not included in the first release:** subscriber-facing "Find My
Subscription", subscriber payment-history/balance checking, and a public
page to pay outstanding balances. Staff manage subscription and payment
records through the custom admin.

## 2. Architecture

-   **WordPress:** CMS, authentication, users, roles, articles,
    taxonomies, media library.
-   **Arabic RTL theme:** Public-facing responsive magazine website.
-   **Custom Magazine Manager plugin:** English admin dashboard,
    subscriptions, institutes, contracts, payments, magazine issues,
    issue allocation, events/updates, article inbox, reports, and access
    settings.
-   **Shared database:** WordPress core tables plus custom relational
    tables. No separate backend or duplicated business records.
-   **Business logic:** Keep it in the plugin, not the theme, so a
    future theme redesign will not remove the magazine system.
-   **Security and maintenance:** HTTPS, server-side permissions, audit
    logs, regular backups, tested restoration, and staged updates.

### Two admin experiences

**Custom dashboard:** Example route `/magazine-admin/`. Simple forms,
tables, filters, status labels, and guided actions for non-technical
staff.

**Standard WordPress admin:** Example route `/wp-admin/`. Restricted to
authorised technical administrators for SEO plugins/settings, themes,
plugins, integrations, global configuration, security, and maintenance.

## 3. Public website pages

The public magazine pages are Arabic RTL by default. **Subscriptions and
its forms are English LTR.** Contact details and selected static text
can be configurable.

### 3.1 Home --- الرئيسية

-   Header with logo and Arabic navigation.
-   Latest/featured issue announcement: cover, issue number, date,
    summary, and issue link.
-   Latest articles with image, title, category, date, excerpt, and
    read-more link.
-   Search public article titles/content and relevant metadata.
-   Browse by category and issue archive.
-   Latest updates and upcoming events.
-   Subscription call-to-action.
-   Footer with contact details, social links, and policies.
-   Admin can feature/unfeature issues and schedule homepage
    announcements.

### 3.2 Articles --- المقالات

-   Browse/search published articles and filter by category, author, or
    date.
-   Article details: Arabic title, author, date, featured image, body,
    related articles.
-   Draft, scheduled, published, and archived states.
-   SEO fields appropriate for editorial staff.

### 3.3 Updates --- المستجدات

-   Announcements and short updates with title, date, image, summary,
    and details.
-   Feature/pin updates and schedule publication.
-   Keep updates distinct from long-form articles in the admin workflow.

### 3.4 Subscriptions --- English

Three configurable plans:

  Plan          Default duration                  Default issue entitlement
  ----------- ------------------ ------------------------------------------
  Annual               12 months                                   6 issues
  Half-year             6 months   Configurable; suggested starting value 3
  Monthly                1 month                               Configurable

The admin controls price, duration, issue count, description,
eligibility, and active status. Do not hardcode prices or entitlements
in page templates.

Application form fields: - Subscriber type: Personal, Student, or
Institution/Bulk. - Name, phone, optional email. - Institute/college for
student subscribers. - Student ID/registration number if required. -
Subscriber address and delivery address if different. - Selected plan
and copy quantity for bulk subscriptions. - Contract/supporting document
if applicable. - Acceptance of terms and privacy notice.

On submit, validate and store the application, generate a unique
reference, mark it Pending Review, and show confirmation. Notify staff
if email notifications are configured. Staff approve, reject, or request
more information from the custom admin.

**Do not build a subscriber login, Find My Subscription, subscriber
balance/payment-history view, or subscriber outstanding-payment page in
this release.**

### 3.5 Magazine Issues --- أعداد المجلة

Public archive and catalog for magazine issues. Displays published magazine
issues with cover page uploads, issue titles, issue numbers, publication dates,
short editorial summaries, and the list of connected articles published in each issue.

- Admin uploads cover image (file upload or URL) and editorial summary in the Magazine Issues module.
- Strict visibility rule: Only issues marked as 'Published' are shown on the public site.
- Articles in WordPress can be connected to specific magazine issues with page numbers.

### 3.6 About Us --- من نحن

Magazine background, mission, publisher/editorial information if
provided, and contact details. Editable by authorised staff.

### 3.7 Events --- الفعاليات

Upcoming and past events with title, description, date/time, venue or
online link, image, optional registration link, and status (Draft,
Scheduled, Published, Completed, Cancelled).

### 3.8 Submit Article --- Submit Article

Public form for contributors without accounts: - Author name, email,
optional phone. - Article title, category, summary/message. - Article
document upload in allowed formats and file-size limits. - Consent to be
contacted and acknowledgement that submission does not guarantee
publication.

Workflow: 1. Validate form and upload; create unique submission
reference. 2. Save as Received and show confirmation. 3. Show submission
in custom admin under **Inbox Article**. 4. Editor reviews and marks
Under Review, Revision Requested, Accepted, or Rejected. 5. Accepted
manuscripts are edited privately, preserving the original submission. 6.
Editors mark the manuscript Editing, Ready for Magazine, or Included in
Magazine and assign an edition. The inbox never creates WordPress posts;
website publishing uses the separate Articles Content workflow.

Protect files, validate file type/size, and apply spam prevention.

## 4. Custom admin navigation

The agreed English-language custom dashboard has exactly these primary
sections:

1.  **Dashboard**
2.  **Subscription**
3.  **Payment**
4.  **Magazine Issue**
5.  **Events & Updates**
6.  **Content**
7.  **Inbox Article**

### Dashboard

Permission-aware summary cards and queues: subscriptions,
personal/student/institution counts, pending applications, verified
collections, outstanding balances, payment submissions awaiting
verification, published/scheduled issues, expiring contracts, article
submissions, upcoming events, and recent activity. Use live database
values, never demo figures.

### Subscription

Add/edit/search subscriptions; filter by personal/student/institution,
plan, status, payment status, institute, and date; approve/reject
applications; manage subscriber details, dates, amount, copy quantity,
contracts, renewals, cancellations, and issue entitlements;
import/export CSV where authorised.

### Payment

Record payments, review submitted references/receipts, verify or reject
manual payments, store verifier/time, calculate balances, record
refunds/reversals, and produce authorised reports/receipts. Pending
payments do not reduce balances. A screenshot or reference alone is not
proof of payment; an authorised staff member must check actual
bank/payment records.

### Magazine Issue

Create/edit issue number, title, date, summary and cover;
draft/schedule/publish/archive; preview; view eligible subscriptions;
track issue allocation and delivery. Publishing and physical delivery
are distinct events.

### Distribution

Use a dedicated Distribution section: choose an edition, generate the
recipient list from eligible active subscriptions, search/filter recipients,
view copy quantities and addresses, and mark a recipient or selected group as
Pending, Sent or Delivered. Print only checked recipients as A4 address labels
with name, phone and delivery address. Existing allocations
must be preserved on re-sync, including pending final issues of expired plans.
No courier IDs, tracking assignment or notification workflows.

### Events & Updates

Create/edit events and updates, images, dates, venues/links, featured
status, and publication schedules.

### Content

Create/edit/preview/schedule/publish/archive Arabic articles; manage
title, slug, body, category, author, excerpt, featured image, media, and
editorial SEO fields. Global SEO plugin configuration stays in WordPress
admin.

### Public Articles editor (confirmed)

Public website articles are authored by the magazine team in the custom admin
portal, not in the standard WordPress editor. The simplified form contains a
cover image, title, writer name, optional existing magazine edition, content
type (قصيدة، قصة قصيرة، مقالة، رواية مسلسلة، حوار، نقد ومراجعات), category, and
formatted Arabic content. The editor preserves paragraph structure, headings,
lists, quotes, emphasis and poetry line breaks. Save draft/publish actions and
category/type filters are provided. WordPress posts and metadata remain the
storage implementation; private contributor manuscripts are never converted
into public articles.

### Inbox Article

Search/filter submissions, review author details and files, add internal
notes, request revisions, record decisions, edit the private working
manuscript, assign it to an edition, and export saved manuscript text
for magazine production. Keep reviewer and editor timestamps and preserve
the original text and attachments. Never convert inbox entries to posts.

## 5. WordPress roles and access settings

Use WordPress users and capabilities, with custom capabilities
registered by the plugin. Add **Magazine Access Settings** to standard
WordPress admin for authorised role management.

Suggested roles: - **Technical Administrator:** WordPress settings,
plugins/themes, integrations, roles, and all magazine modules as
authorised. - **Magazine Manager:** All daily magazine operations; no
plugin/theme management by default. - **Subscription Manager:**
Subscribers, institutes, contracts, renewals, and subscription
reports. - **Payment Manager:** Payment verification, authorised
refunds/reversals, balances, and financial reports. - **Editor:**
Articles, magazine issues, events/updates, and article inbox. -
**Article Reviewer (optional):** Private submissions and editorial notes
only.

Access rules: - Individual staff accounts; no shared logins. - Enforce
permission checks server-side for every screen, action, API request,
file, and record. - Hiding a menu item is not sufficient protection. -
Restrict plugin/theme installation and global technical settings. -
Audit sensitive actions and revoke access when staff leave.

  -----------------------------------------------------------------------------------
  Capability                Magazine    Subscription   Payment   Editor    Reviewer
                            Manager     Manager        Manager             
  ------------------------- ----------- -------------- --------- --------- ----------
  Dashboard                 Yes         Yes            Yes       Yes       Limited

  Manage subscriptions      Yes         Yes            No        No        No

  Verify payments           If granted  No             Yes       No        No

  Manage                    Yes         Yes            Related   No        No
  institutes/contracts                                 records             
                                                       as needed           

  Manage issues             Yes         No             No        Yes       No

  Manage                    Yes         No             No        Yes       No
  articles/events/updates                                                  

  Review inbox articles     Yes         No             No        Yes       Yes
                                                                           only

  Plugins/themes            No by       No             No        No        No
                            default                                        

  Global roles/settings     Technical   No             No        No        No
                            admin                                          
  -----------------------------------------------------------------------------------

## 6. Subscription rules

### Personal

Own contact details and personal address; separate delivery address if
required.

### Student

Links to one institute using `institute_id`; stores student contact
details and optional student ID. Student and delivery addresses are
distinct from the institute's official address.

### Institution/bulk

Links to an institute and contract, supports an agreed copy quantity and
one bulk payment or instalments. Delivery can be tracked per
institution, per student/copy, or both depending on the final operating
process.

### Plans and issues

Annual plan: 12 months and 6 issues by default. Half-year and monthly
issue counts are configurable. Save a snapshot of the agreed price,
duration, copy count, and issue entitlement when the
subscription/contract is created. Plan changes must not silently alter
existing contracts. Renewals create a new period and preserve history.

## 7. Database design

Use WordPress core tables for users, posts, taxonomies, and media. Use
custom tables for transactional records.

### `institutes`

`id`, `institute_name`, optional `registration_number`,
`contact_person`, `contact_phone`, `email`, `address`, optional
`billing_address`, `district`, `notes`, `status`, `created_at`,
`updated_at`.

### `subscription_plans`

`id`, `name`, `slug`, `duration_months`, `issues_included`, `price`,
`description`, eligible subscriber types, `is_active`, timestamps.

### `subscriptions`

`id`, unique `subscriber_code`, `application_source`, `subscriber_type`
(`personal`, `student`, `institution`), `name`, `phone`, `email`,
nullable `institute_id`, optional `student_identifier`,
`subscriber_address`, `delivery_address`, `plan_id`, nullable
`contract_id`, `copies_count`, `duration_months_snapshot`,
`issues_included_snapshot`, `agreed_amount`, `start_date`, `end_date`,
`status`, `created_by`, timestamps.

Suggested subscription statuses: Pending Review, Active, Rejected,
Expired, Cancelled. Show payment status separately from subscription
status.

### `institute_contracts` (or general `contracts`)

`id`, `institute_id`, unique `contract_number`, academic year/term,
dates, `copies_count`, `price_per_copy`, `total_amount`, contract file,
status, notes, timestamps. Use a general contracts table if individual
subscriptions also require contract records; avoid ambiguous
relationships.

### `payments`

`id`, nullable `subscription_id`, nullable `contract_id`, nullable
`institute_id`, `amount`, `currency`, `payment_method`,
`transaction_reference`, `receipt_file`, `status` (`pending`,
`verified`, `rejected`, `reversed`, `refunded`), `submitted_at`,
`paid_at`, `verified_by`, `verified_at`, notes, `created_at`.

Link every payment to the correct subscription or contract. Prevent
duplicate transaction references where practical. Pending records are
not collections.

### `magazine_issues`

`id`, unique `issue_number`, `title`, `publication_date`,
`cover_image_id`, `cover_image_url`, `summary`,
status (`draft`, `scheduled`, `published`, `archived`), `created_by`, timestamps.
Full-issue PDFs and issue-level digital access policies are not in scope.

### `subscription_issues`

`id`, `subscription_id`, `magazine_issue_id`, status, digital
availability date, dispatch date, delivery date, delivery quantity,
notes, timestamps. Use a uniqueness constraint on
subscription/issue when one allocation per issue is intended.
Institutional bulk delivery may require contract-level
allocation/delivery records.

### `article_submissions`

`id`, unique `submission_reference`, author name/email/optional phone,
article title, category, summary, original article text, protected file
references, status, reviewer user ID, editorial notes, submitted/reviewed
dates, edited title/text, editor user ID, edited date, magazine issue ID
(optional internal production relationship), and included date.

### Events and updates

Prefer WordPress custom post types and metadata for publishable content
unless a strong reporting/workflow need justifies custom tables.

### `payment_audit_log` (recommended)

`id`, `payment_id`, `actor_user_id`, action, old/new status, notes,
timestamp. Keep a record of verification, rejection, reversal, refund,
and adjustments.

Do not create a separate `admins` table without a specific need; use
WordPress users and capabilities.

## 8. Payment workflow and financial rules

Payment management is internal to the magazine team: 1. Visitor applies
for a subscription. 2. Staff reviews and approves it. 3. Staff records
the agreed plan, amount, term, copies, and issue entitlement. 4.
Subscriber pays using payment instructions/UPI QR supplied by the
magazine, outside a subscriber dashboard. 5. Staff records payment
details. Unverified submissions remain Pending. 6. Payment Manager
checks actual bank/payment records. 7. Verified payment is recorded with
verifier and timestamp; balance recalculates. 8. Rejections retain the
reason and audit history.

Rules: - Outstanding balance = agreed amount + valid charges − verified
payments − applicable credits. - Pending payments do not reduce
balance. - Record refunds, reversals, discounts, and write-offs
explicitly. - Avoid double counting institution and student-level
transactions. - Use INR for the initial release. - Never store UPI PINs,
bank passwords, or payment credentials.

Not in first release: subscriber self-service lookup, subscriber payment
history/balance view, public outstanding-balance payment page, and
automatic payment-provider verification unless separately approved
later.

## 9. Issue publishing and delivery workflow

1.  Configure plan duration and issue count.
2.  Save the agreed entitlement snapshot at subscription/contract
    creation.
3.  Allocate eligible issues.
4.  Create issue, upload cover, preview, and schedule/publish.
5.  Update publication and allocation states.
6.  Track digital availability separately from printed delivery.
7.  Record physical delivery quantity and simple Pending, Sent or Delivered status; dates are recorded automatically.
8.  Support institutional bulk delivery and per-student tracking if
    required.
9.  Renew into a new period without overwriting historical allocations.

## 10. Magazine edition access

Public article pages and issue metadata may be public. The magazine issue
record stores the cover and edition information only; full-issue PDFs and
issue-level digital access policies are not part of this release. Do not
expose private editorial submissions or protected file URLs in public search.

## 11. Security and reliability

-   HTTPS everywhere.
-   Server-side capability checks on every action and endpoint.
-   WordPress nonces for state-changing requests.
-   Input validation, sanitisation, output escaping, and prepared SQL
    queries.
-   Protect contracts, receipts, and article submission files.
-   Spam protection and file type/size validation for public forms.
-   Rate limiting where appropriate.
-   Audit logs for payment and access changes.
-   Scheduled database and media backups; test restoration.
-   Least-privilege staff access and prompt revocation when staff leave.
-   Staging environment for core/theme/plugin updates.
-   Document daily workflows for staff.

## 12. Reports and exports

Authorised reports: - Subscriptions by type, plan, status, date, and
institute. - Students by institute. - Copies subscribed by
institute/contract. - Verified collections by month, method, and
institute. - Pending payment submissions. - Outstanding balances and
overdue contracts. - Contracts nearing expiry. - Issue entitlement,
publication, dispatch, and delivery progress. - Article submissions by
status/date. - Events and updates by publication status.

Exports must be permission-controlled because they contain personal and
financial data.

## 13. Implementation phases

### Phase 1 --- Public website

WordPress setup, Arabic RTL design, Home, Articles, Updates,
Subscriptions, Packets, About Us, Events, Submit Article, policy pages,
and basic SEO.

### Phase 2 --- Custom admin

English `/magazine-admin/`, agreed seven-section navigation, forms,
tables, filters, status workflows, and role-aware access.

### Phase 3 --- Subscriptions and institutions

Plans, personal/student/institution applications, institutes, contracts,
renewals, subscriber profiles, CSV import, and entitlement snapshots.

### Phase 4 --- Payments and issue delivery

Internal payment ledger, manual verification, balances,
receipts/reports, issue allocation, and delivery tracking. No
subscriber-facing payment checking.

### Phase 5 --- Article inbox

Secure form/file upload, inbox, review statuses, notes, revision
requests, private manuscript editing, export, and issue assignment.

### Phase 6 --- Testing and launch

Test RTL and mobile layouts, roles, subscriptions, partial payments,
duplicate references, refunds, renewals, institutional payments,
uploads, spam, protected files, reports, backups, and restoration. Train
staff and launch after policy decisions are approved.

## 14. Launch acceptance checklist

-   [ ] Public pages: Home, Articles, Updates, Subscriptions, Packets,
    About Us, Events, Submit Article.
-   [ ] Public magazine pages are Arabic RTL.
-   [ ] Subscription interface and custom admin are English LTR.
-   [ ] Standard WordPress admin is restricted to authorised technical
    work.
-   [ ] Custom admin navigation contains Dashboard, Subscription,
    Payment, Magazine Issue, Events & Updates, Content, Inbox Article.
-   [ ] WordPress admin provides role/access settings for magazine
    capabilities.
-   [ ] Personal, student, and institutional subscriptions work.
-   [ ] Institute records are stored once and linked to
    students/contracts.
-   [ ] Annual plan defaults to six issues; existing contracts preserve
    their agreed entitlement.
-   [ ] Annual, half-year, and monthly plans are configurable.
-   [ ] Staff can manage applications, contracts, payments, and
    balances.
-   [ ] Pending payments are excluded from verified collections.
-   [ ] Issue publishing, allocation, and delivery can be tracked.
-   [ ] Article submissions stay private and require editorial review before magazine inclusion.
-   [ ] Permissions are enforced server-side.
-   [ ] Reports, audit logs, exports, backups, and restoration testing
    are available.
-   [ ] No subscriber-facing Find My Subscription or payment-balance
    checking page exists in this release.

## 15. Decisions to confirm before development

1.  **Packets:** What does "Packets" mean for this magazine, and what
    content/files should it contain?
2.  **Institution payments:** One bulk payment per college, individual
    student payments, or both?
3.  **Delivery tracking:** One delivery per institute, per student/copy,
    or both?
4.  **Magazine edition access:** Confirmed — cover and edition metadata only; no full-issue PDF.
5.  **Plan pricing:** Final annual, half-year, and monthly prices.
6.  **Notifications:** Which email/WhatsApp notifications should be
    sent?
7.  **Payment launch method:** Manual recording and verification of
    UPI/bank payments; automatic provider integration is a later scope
    decision.

These decisions can be finalised with the client before development
without changing the overall architecture if the data relationships and
permission model are implemented as specified.

## Dynamic plans, contracts, issue schedules, and copy quantities

Plans, pricing, copy quantities, and publication schedules must be
configurable from the custom admin dashboard. Do not hardcode business
rules into templates or assume every plan or issue follows the same
schedule.

### Plan configuration

Add a **Plans & Settings** sub-section inside **Subscription**.
Authorised staff can create, edit, activate/deactivate, and order plan
options. Each plan should support:

-   Plan name and description.
-   Duration in months and optional start/end availability dates.
-   Default included magazine issue count.
-   Default copy quantity per order.
-   Pricing model: fixed total, per copy, or a configurable combination
    where appropriate.
-   Price, optional extra-copy price, currency, and any applicable
    tax/fee settings if the business requires them.
-   Eligible subscriber types: personal, student, institution/bulk.
-   Renewal eligibility, active/inactive status, and internal notes.

Initial suggested templates are Annual (12 months, 6 issues), Half-year
(6 months, suggested 3 issues), and Monthly (1 month, configurable issue
count). These are starting values only and must remain editable. Never
hardcode prices, issue counts, or durations.

### Plan template versus agreed subscription

A plan is a reusable template; an approved subscription or signed
contract is a historical agreement. When an application is approved,
save snapshots of the agreed plan name, duration, issue entitlement,
copy quantity, pricing model, unit price, total agreed amount, and
relevant terms. Later edits to a plan must not silently change existing
subscriptions or contracts.

Keep the plan's default copy quantity separate from the actual order
quantity. For example, an institution may select a plan whose default is
one copy but order 200 copies under an agreed institutional contract.

### Publication schedule

Under **Magazine Issue**, provide a **Publication Schedule** view. Each
issue should have its own issue number, title, planned publication date,
actual publication date, status, cover, summary, and
internal notes. Support Draft, Scheduled, Published, Postponed, and
Archived states. Staff must be able to reschedule an issue and record
the change without changing the original contract's agreed entitlement.

Model these concepts separately:

1.  **Plan template:** reusable offer and default rules.
2.  **Subscription/contract snapshot:** agreed terms for a particular
    subscriber or institution.
3.  **Magazine issue:** an individual publication with its own schedule
    and publication status.
4.  **Issue entitlement/allocation:** which subscriber or contract is
    entitled to which issue.
5.  **Delivery/access record:** whether a physical copy was
    dispatched/delivered or digital access was granted.

The number of included issues should be calculated from the approved
agreement snapshot and allocation records, not from the current plan
template. Do not assume that publishing an issue automatically means a
physical copy has been delivered.

### Institutional pricing and orders

Support both fixed-total contracts and per-copy pricing for
institutions. A contract can store the agreed copy count, price per copy
(when applicable), fixed agreed total, term/academic year, start/end
dates, payment schedule, and contract document. The agreed total must be
explicit and auditable; do not silently recalculate a signed contract
when current plan pricing changes.

## Data model additions and key relationships

Use WordPress core posts, users, roles, and media where appropriate. Use
plugin-managed relational tables for operational records that need
reliable relationships, reporting, and audit history. Exact table names
may use the site's WordPress database prefix.

Recommended logical entities:

-   `institutes`: institute name, registration number, contact person,
    phone, email, official address, billing address, district, notes,
    and status.
-   `subscription_plans`: configurable plan template fields described
    above.
-   `subscriptions`: subscriber type, subscriber details, optional
    `institute_id`, student identifier where applicable, subscriber and
    delivery addresses, `plan_id`, agreed-term snapshots, actual copy
    quantity, agreed amount, start/end dates, status, and audit
    timestamps.
-   `contracts`: institution/subscriber, contract number, term or
    academic year, dates, copy quantity, pricing model, price per copy
    where applicable, agreed total, contract file, status, payment
    terms, and notes.
-   `payments`: subscription and/or contract association, amount,
    currency, method, transaction reference, receipt, status,
    payment/submission date, verifier, verification timestamp, and
    notes.
-   `magazine_issues`: issue number, title, summary, planned/actual
    publication dates, status, cover references, and publication
    metadata.
-   `subscription_issues`: relationship between an approved
    subscription/contract and an issue, entitlement/allocation status,
    and relevant dates.
-   `deliveries` or equivalent delivery records: issue,
    subscription/contract, destination, copy count, dispatch/delivery
    status and dates. Courier tracking/reference fields are not required.
-   `article_submissions`: contributor details, title, category,
    summary, protected uploaded files, status, reviewer, internal notes,
    decision timestamps, private working title/text, editor and edit time,
    optional magazine issue ID, and inclusion time. No WordPress post link.
-   `audit_logs`: actor, action, affected record, timestamp, and
    appropriate change metadata for sensitive actions.

Store an institute once and link its students/subscriptions through
`institute_id` rather than duplicating institute details for each
student. Use nullable relationships only where the subscriber type
permits them. Add indexes for common filters and unique identifiers.
Enforce database constraints and validate all relationships in
server-side code.

## Operational rules and financial calculations

-   Subscription status and payment status are separate concepts.
-   Pending or rejected payment records do not reduce the outstanding
    balance. Only verified payments and explicitly approved
    adjustments/refunds affect financial calculations.
-   Outstanding balance should be calculated from the agreed amount and
    verified financial transactions, with an auditable ledger or
    equivalent transaction history. Do not rely on a manually edited
    balance field as the only source of truth.
-   Refunds, reversals, and corrections must be recorded as explicit
    transactions; do not silently delete financial history.
-   Manual UPI verification requires an authorised staff member to check
    the actual bank/payment records. A screenshot or UTR/reference alone
    is not conclusive proof.
-   Keep physical delivery, digital access, issue publication, and
    subscription entitlement as separate states.
-   Protect contracts, receipts, and submitted article files from
    unauthorised public access. Validate upload extensions, MIME types,
    file size, and storage permissions.
-   The initial release uses staff-managed payment recording and
    verification. A payment provider integration can be added later
    after requirements and approval; do not imply that a submitted form
    proves payment.
-   Keep a clear audit trail for payment verification, refunds, role
    changes, contract changes, and other sensitive operations.

## Decisions to confirm before implementation

These are product decisions, not reasons to hardcode assumptions:

1.  What exactly should the public **Packets** page contain?
2.  For institutional subscriptions, should payment be collected in
    bulk, per student, by instalments, or support more than one method?
3.  Should delivery tracking be recorded per institution, per
    student/address, or both?
4.  Confirmed: full-issue PDFs and issue-level digital access policies
    are not included.
5.  What are the final plan prices and pricing rules? The admin must be
    able to change them regardless.
6.  Which staff notifications are needed (email, SMS, WhatsApp, or
    dashboard only), and which provider will be used if external
    notifications are required?
7.  Is payment verification manual for launch, with an online payment
    gateway planned later? Manual verification is the assumed
    first-release approach.

## Acceptance criteria

The first release is ready for launch only when:

-   All agreed public pages work in Arabic RTL, and subscription
    application forms use the agreed English LTR interface.
-   The visual design is minimalist, consistent, accessible, and
    responsive across phone, tablet, laptop, and desktop widths.
-   All seven custom admin sections work with real database records and
    permission-aware views.
-   Staff roles are enforced server-side for screens, actions, API
    requests, records, and protected files.
-   Plans, prices, durations, issue entitlements, copy defaults, and
    publication dates are configurable without code changes.
-   Existing approved subscriptions and contracts retain their
    agreed-term snapshots after plan templates change.
-   Subscription, payment, issue entitlement, and delivery statuses
    remain distinct and are reported accurately.
-   Pending payments do not reduce outstanding balances; verification
    and financial corrections are auditable.
-   External article submissions are validated, protected, reviewed, and
    never converted into website posts.
-   Backups have been restored successfully in a test, and security,
    mobile, browser, accessibility, and core workflow checks are
    complete.
-   No subscriber-facing subscription lookup, payment history/balance,
    or outstanding-payment page has been added to the first release.
