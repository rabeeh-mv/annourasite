# Private editorial inbox

Magazine Manager 1.1 separates production manuscripts from public WordPress
articles. The public Submit Article form writes to `am_article_submissions`.
Authorized inbox staff can open a submission, review the original and documents,
edit a working title and text, assign an authorized reviewer, add private notes,
select a magazine issue, and export the saved manuscript as UTF-8 plain text.

The statuses are Received, Under Review, Revision Requested, Accepted, Editing,
Ready for Magazine, Included in Magazine, and Rejected. Inclusion requires an
existing magazine issue. Assignment does not expose the manuscript on the issue's
public page. The Articles Content section remains independent.

## Database upgrade

Back up the database and uploads before updating the plugin and theme.
The plugin automatically adds these columns on the first initialization of an
existing installation, then records `am_inbox_schema_version = 2`:

- `magazine_issue_id` (optional internal link to `am_magazine_issues.id`)
- `edited_article_title` and `edited_article_text`
- `editor_user_id`, `edited_at`, `included_at`

New installs do not create the old `converted_post_id` column. Upgrades leave it
and any already-created WordPress posts untouched to avoid discarding prior
editorial work. The new workflow neither reads that link nor creates posts.
Review existing legacy drafts/posts manually before public release; previously
published content is not automatically withdrawn.

## Private attachments

The plugin streams documents and manuscript exports only to authenticated
users with the inbox capability and a valid nonce. The form and upgrade add
an Apache/LiteSpeed deny rule to the `am-submissions` upload directory.
If your host ignores .htaccess (including Nginx), block direct public HTTP
access to the exact upload directory in the host's web server configuration,
for example on a default Nginx installation:

    location ^~ /wp-content/uploads/am-submissions/ { deny all; }

Adjust the URI for custom upload locations or multisite. Exclude the
`/magazine-admin/` route from page/CDN caching. Confirm a direct document URL
returns 403/404, while the authenticated download still succeeds.

## Verification

- Run `php tests/inbox-smoke.php` from the repo root.
- On a staging WordPress installation, update the active plugin (without
  reactivation), verify schema version 2, then submit a fresh text-only and
  a document-only article from the public form.
- Open each in Article Inbox, accept, edit and save. Verify the original
  content/attachments remain visible. Assign an edition and mark included.
- Verify no row is created in `wp_posts` through this workflow and no
  manuscript appears on public issue pages.
- Verify filtering by edition, text export, and unauthorized access denial.
- Verify mobile layout and the independent public Articles Content workflow.

## Issue schema cleanup (1.1.1)

The magazine issue table no longer stores `pdf_file` or `digital_access_policy`.
On activation or the next initialization the plugin will archive any existing
values in the non-autoloaded `am_legacy_issue_fields` WordPress option, then
remove the columns and record `am_issue_schema_version = 2`. The migration
retries if the backup or database alteration fails; PDF files themselves are
not deleted. Back up the database before updating. Separate subscription plan
settings and allocation fields are unchanged.

## Public Articles (1.2.0)

Create and edit public articles in Magazine Manager → Public Articles. The form
has a cover image, title, writer name, six literary content types, category
(existing or new), formatted Arabic/RTL body and optional existing issue.
Use Save draft or Publish article. The editor supports paragraphs, headings,
bold/italic, lists, quotes, links and poetry line breaks (Shift+Enter).
No standard WordPress post editor or author account is required for this workflow.

Public articles use WordPress's existing content storage behind the custom
interface: title and body in wp_posts, cover in Media Library, category in native
category taxonomy, and metadata `_am_writer_name`, `_am_content_type` and
`_am_magazine_issue_id`. The writer name is displayed independently of the logged
in staff account. Existing website articles remain editable (with old author
name as a fallback); old inbox-converted drafts are excluded from this publisher.
The article list supports both category and literary type filtering.
The private manuscript inbox and its data model are unchanged.

Staging checks: create each content type, upload/replace/remove a cover, choose
and clear an issue, create a category, save a draft and publish, verify correct
writer/type/category/issue and image on the public card/single page, and check
paragraphs, headings and poetry line breaks on desktop/mobile. Confirm a reviewer
without public-content capability cannot save a public article.

## Distribution (1.2.2)

Choose Distribution in the sidebar (or from an edition's catalogue row).
Select an edition, generate its eligible recipient list, and use the status
filters/recipient search. Mark a row Sent or Delivered, or select multiple
rows and set their status (including Pending for corrections). The copy count
and address are displayed. Select recipients and choose Print addresses to
print only their names, phone numbers and delivery addresses as cuttable
two-column A4 labels (one label per selected recipient). Printing never
changes delivery status. Filters clear selections that are no longer visible.
No tracking number, courier form, tracking modal or WhatsApp notification
workflow. Existing delivery rows, dates and legacy tracking column values
are retained; fresh installs no longer create that unused column.
Adding new recipients never deletes previous allocations, including the
final pending delivery of a completed plan. The same issue cannot contain
duplicate recipient allocations. All status changes are scoped to the
selected issue and authorized issue managers.

Staging checks: generate a list twice, including a last-issue subscription;
verify no existing allocation is lost, then filter pending, select all shown,
mark Sent, mark Delivered, reset one, and check dates. Test printing a single
recipient, several checked recipients, and all shown recipients; confirm only
checked names, phones and addresses are printed and status remains unchanged.
Verify a recipient from another issue cannot be updated with a forged request.
