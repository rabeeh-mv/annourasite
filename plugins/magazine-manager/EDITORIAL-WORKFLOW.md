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
