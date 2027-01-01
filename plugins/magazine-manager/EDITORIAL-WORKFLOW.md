# Private article inbox (1.2.1)

The public submission form requires full name, phone/WhatsApp, Arabic article
title and either pasted article content or a document attachment. Email,
academic affiliation, disciplinary category and abstract are optional. Documents
are limited to PDF/DOC/DOCX, 10 MB. Submissions remain entirely private.

The inbox has only three statuses: **Submitted**, **Read**, **Approved**.
Staff change the status from the submission detail view. Groups are simple
named folders within the inbox, with one folder per submission. Select rows
and move them into a folder or Ungrouped. Staff can create, rename or delete
folders; deleting a folder clears the assignments without deleting submissions.
There is no magazine-issue assignment or public article conversion.

## Database upgrade

Back up the database and uploads before updating the theme and plugin.
The plugin automatically creates the minimal `am_inbox_groups` (id, name)
table and adds `inbox_group_id` to existing submissions before recording
`am_inbox_schema_version = 3`. Existing submissions, files, working copies,
notes and old magazine links remain untouched. Historical status values are
shown using these three labels without rewriting existing records:

- Received → Submitted
- Under Review, Revision Requested, Rejected → Read
- Accepted, Editing, Ready for Magazine, Included in Magazine → Approved

Changing status explicitly writes the new value; moving a folder alone does
not overwrite a historical status. Older working copies can still be downloaded
via the existing authorized export endpoint, though the new inbox displays
the original submissions.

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
- Update the active plugin and theme on staging and check schema version 3.
- Submit text-only and attachment-only articles with optional fields blank.
  Confirm missing name/phone/title or both content sources are rejected.
- Review the submissions; set Read or Approved and check status filtering.
- Create, rename and delete folders. Move several selected submissions and
  verify deleting a group leaves all articles and files intact.
- Confirm public articles remain independent, and attachment authorization
  continues to work. Check desktop and mobile layouts.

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
The public article system remains independent of the private article inbox.

Staging checks: create each content type, upload/replace/remove a cover, choose
and clear an issue, create a category, save a draft and publish, verify correct
writer/type/category/issue and image on the public card/single page, and check
paragraphs, headings and poetry line breaks on desktop/mobile. Confirm a reviewer
without public-content capability cannot save a public article.
