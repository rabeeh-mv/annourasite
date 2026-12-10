<?php
/**
 * Template Name: Submit Article Page
 * Template Post Type: page
 *
 * Public article submission form — contributors send work for editorial review.
 * Submissions land in the Inbox only; nothing is auto-published.
 *
 * @package ArabicMagazine
 */

get_header();

$submission_ref = isset( $_GET['ref'] ) ? strtoupper( sanitize_text_field( $_GET['ref'] ) ) : '';
$categories     = get_categories( [ 'hide_empty' => false ] );
?>

<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current">Submit Article</span>
        </nav>
        <h1>Submit an Article</h1>
        <p>We welcome contributions from writers and researchers. Use this form to submit your work for editorial review. Your submission will be received in our editorial inbox — nothing is published automatically.</p>
    </div>
</div>

<div class="section" dir="ltr" lang="en">
    <div class="container">

        <?php if ( $submission_ref ) : ?>
        <!-- Success state -->
        <div class="am-subscription-form">
            <div class="am-form-success" role="status" aria-live="polite">
                <div class="am-form-success__icon" aria-hidden="true"><?php echo am_icon( 'check' ); ?></div>
                <h2>Article Submitted!</h2>
                <p>Thank you for your submission. Our editorial team will review your work and contact you at the email address you provided.</p>
                <p><strong>Submission reference:</strong></p>
                <div class="am-form-success__ref" aria-label="Submission reference"><?php echo esc_html( $submission_ref ); ?></div>
                <p style="margin-top:var(--sp-5);font-size:var(--fs-sm);color:var(--clr-text-3);">
                    Submitting an article does not guarantee publication. Acceptance is at the full discretion of our editorial team. You will be notified of the decision at your email address.
                </p>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn--outline" style="margin-top:var(--sp-6);">Back to Home</a>
            </div>
        </div>

        <?php else : ?>
        <!-- Submission form -->
        <div style="display:grid;grid-template-columns:1fr 320px;gap:var(--sp-10);align-items:start;">

            <form
                id="article-submission-form"
                class="am-subscription-form am-submit-article-form"
                method="post"
                action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
                enctype="multipart/form-data"
                novalidate
                style="max-width:100%;"
                aria-label="Article submission form"
            >
                <?php wp_nonce_field( 'am_article_submit', 'am_article_nonce' ); ?>
                <input type="hidden" name="action" value="am_article_submit">
                <input type="hidden" name="redirect_to" value="<?php echo esc_url( get_permalink() ); ?>">

                <!-- ── Author Information ── -->
                <div class="am-form-section">
                    <h2 class="am-form-section__title">Your Details</h2>

                    <div class="am-form-group">
                        <label for="author-name">Full Name <span class="required" aria-hidden="true">*</span></label>
                        <input type="text" id="author-name" name="author_name" required autocomplete="name" placeholder="Your full name">
                        <div class="am-form-error" data-error="author_name" role="alert"></div>
                    </div>

                    <div class="am-form-row">
                        <div class="am-form-group">
                            <label for="author-email">Email Address <span class="required" aria-hidden="true">*</span></label>
                            <input type="email" id="author-email" name="author_email" required autocomplete="email" placeholder="you@example.com">
                            <p class="am-form-hint">We will contact you at this address with our decision.</p>
                            <div class="am-form-error" data-error="author_email" role="alert"></div>
                        </div>
                        <div class="am-form-group">
                            <label for="author-phone">Phone / WhatsApp Number <span class="required" aria-hidden="true">*</span></label>
                            <input type="tel" id="author-phone" name="author_phone" required autocomplete="tel" placeholder="+91 …">
                            <div class="am-form-error" data-error="author_phone" role="alert"></div>
                        </div>
                    </div>

                    <div class="am-form-group">
                        <label for="author-affiliation">Academic Affiliation / University <span style="color:var(--clr-text-3);font-weight:400;">(optional)</span></label>
                        <input type="text" id="author-affiliation" name="author_affiliation" autocomplete="organization" placeholder="e.g. University of Jordan, Dept. of Arabic Literature">
                    </div>
                </div>

                <!-- ── Article Details ── -->
                <div class="am-form-section">
                    <h2 class="am-form-section__title">Article Details &amp; Abstract</h2>

                    <div class="am-form-group">
                        <label for="article-title">Article Title (in Arabic) <span class="required" aria-hidden="true">*</span></label>
                        <input type="text" id="article-title" name="article_title" required dir="rtl" placeholder="عنوان المقال بالعربية">
                        <div class="am-form-error" data-error="article_title" role="alert"></div>
                    </div>

                    <div class="am-form-group">
                        <label for="article-category">Disciplinary Category <span class="required" aria-hidden="true">*</span></label>
                        <select id="article-category" name="article_category" required>
                            <option value="">— Select a category —</option>
                            <?php foreach ( $categories as $cat ) : ?>
                            <option value="<?php echo esc_attr( $cat->term_id ); ?>">
                                <?php echo esc_html( $cat->name ); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="am-form-error" data-error="article_category" role="alert"></div>
                    </div>

                    <div class="am-form-group">
                        <label for="article-summary">Summary / Abstract <span class="required" aria-hidden="true">*</span></label>
                        <textarea id="article-summary" name="article_summary" required rows="4" placeholder="Briefly describe the article, its topic, and why it would interest our readers."></textarea>
                        <div class="am-form-error" data-error="article_summary" role="alert"></div>
                    </div>
                </div>

                <!-- ── Content Submission ── -->
                <div class="am-form-section">
                    <h2 class="am-form-section__title">Article Content</h2>
                    <p class="am-form-hint" style="margin-bottom:var(--sp-4);">
                        You must provide <strong>at least one</strong> of the following: paste your article text below, or upload a document file. You may also provide both.
                    </p>

                    <!-- Text content -->
                    <div class="am-form-group">
                        <label for="article-text">
                            Article Text <span style="color:var(--clr-text-3);font-weight:400;">(paste content here)</span>
                            <span id="content-required-indicator" class="required" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="article-text"
                            name="article_text"
                            rows="10"
                            placeholder="Paste your full article text here…"
                            style="font-family:inherit;line-height:1.7;"
                        ></textarea>
                        <p class="am-form-hint">Accepted if you prefer not to upload a file.</p>
                    </div>

                    <div style="display:flex;align-items:center;gap:12px;margin:var(--sp-4) 0;">
                        <hr style="flex:1;border:none;border-top:1px solid var(--clr-border);">
                        <span style="font-size:var(--fs-xs);color:var(--clr-text-3);white-space:nowrap;font-weight:600;">AND / OR</span>
                        <hr style="flex:1;border:none;border-top:1px solid var(--clr-border);">
                    </div>

                    <!-- File uploads (up to 2) -->
                    <div class="am-form-group">
                        <label>Document Attachment <span id="file-required-indicator" class="required" aria-hidden="true">*</span></label>
                        <p class="am-form-hint" style="margin-bottom:var(--sp-3);">Upload up to <strong>2 files</strong> (PDF, DOC, DOCX — max 10 MB each).</p>

                        <div class="am-file-upload" role="button" tabindex="0" aria-label="Upload article document 1">
                            <div class="am-file-upload__icon" aria-hidden="true"><?php echo am_icon( 'upload' ); ?></div>
                            <div class="am-file-upload__text">
                                <strong>File 1</strong> — Click to upload or drag &amp; drop<br>
                                <span style="font-size:var(--fs-xs);color:var(--clr-text-3);">PDF, DOC, DOCX — max 10 MB</span>
                            </div>
                            <input type="file" id="article-file-1" name="article_file_1" accept=".pdf,.doc,.docx">
                        </div>

                        <div class="am-file-upload" role="button" tabindex="0" aria-label="Upload article document 2" style="margin-top:var(--sp-3);">
                            <div class="am-file-upload__icon" aria-hidden="true"><?php echo am_icon( 'paperclip' ); ?></div>
                            <div class="am-file-upload__text">
                                <strong>File 2</strong> (optional) — Additional document<br>
                                <span style="font-size:var(--fs-xs);color:var(--clr-text-3);">PDF, DOC, DOCX — max 10 MB</span>
                            </div>
                            <input type="file" id="article-file-2" name="article_file_2" accept=".pdf,.doc,.docx">
                        </div>

                        <div class="am-form-error" data-error="article_content" role="alert"></div>
                    </div>
                </div>

                <!-- ── Consent ── -->
                <div class="am-form-section">
                    <h2 class="am-form-section__title">Consent</h2>

                    <div class="am-form-group">
                        <label class="am-checkbox-label" for="consent-contact">
                            <input type="checkbox" id="consent-contact" name="consent_contact" value="1" required>
                            I consent to being contacted by the editorial team regarding my submission. <span class="required" aria-hidden="true">*</span>
                        </label>
                        <div class="am-form-error" data-error="consent_contact" role="alert"></div>
                    </div>

                    <div class="am-form-group">
                        <label class="am-checkbox-label" for="consent-publish">
                            <input type="checkbox" id="consent-publish" name="consent_publish" value="1" required>
                            I acknowledge that submitting this form does not guarantee publication and that the editorial team has full discretion over acceptance and publication decisions. <span class="required" aria-hidden="true">*</span>
                        </label>
                        <div class="am-form-error" data-error="consent_publish" role="alert"></div>
                    </div>

                    <div class="am-form-group">
                        <label class="am-checkbox-label" for="consent-original">
                            <input type="checkbox" id="consent-original" name="consent_original" value="1" required>
                            I confirm that this article is my original work and has not been published elsewhere. <span class="required" aria-hidden="true">*</span>
                        </label>
                    </div>
                </div>

                <!-- Honeypot -->
                <div style="position:absolute;left:-9999px;" aria-hidden="true">
                    <label for="am-hp-field">Leave this blank</label>
                    <input type="text" id="am-hp-field" name="am_hp" tabindex="-1" autocomplete="off">
                </div>

                <button type="submit" id="article-submit-btn" class="btn btn--primary btn--lg" style="width:100%;justify-content:center;">
                    Submit Article
                </button>
            </form>

            <!-- Info sidebar -->
            <aside aria-label="Submission guidelines">
                <div class="am-sidebar-widget" style="position:sticky;top:calc(72px + var(--sp-6));">
                    <h3 class="widget-title">Submission Guidelines</h3>
                    <ul style="display:flex;flex-direction:column;gap:var(--sp-3);font-size:var(--fs-sm);color:var(--clr-text-2);">
                        <li style="display:flex;align-items:flex-start;gap:8px;"><span style="color:var(--clr-accent);margin-top:2px;"><?php echo am_icon( 'edit' ); ?></span><span>Submit your article as pasted text, a Word document (DOC/DOCX), or PDF. Both are accepted.</span></li>
                        <li style="display:flex;align-items:flex-start;gap:8px;"><span style="color:var(--clr-accent);margin-top:2px;"><?php echo am_icon( 'paperclip' ); ?></span><span>You can upload up to 2 document files alongside or instead of pasted text.</span></li>
                        <li style="display:flex;align-items:flex-start;gap:8px;"><span style="color:var(--clr-accent);margin-top:2px;"><?php echo am_icon( 'search' ); ?></span><span>All submissions go to our editorial inbox for review — nothing is published automatically.</span></li>
                        <li style="display:flex;align-items:flex-start;gap:8px;"><span style="color:var(--clr-accent);margin-top:2px;"><?php echo am_icon( 'clock' ); ?></span><span>Review typically takes 2–4 weeks.</span></li>
                        <li style="display:flex;align-items:flex-start;gap:8px;"><span style="color:var(--clr-accent);margin-top:2px;"><?php echo am_icon( 'mail' ); ?></span><span>You will be notified by email of the outcome.</span></li>
                        <li style="display:flex;align-items:flex-start;gap:8px;"><span style="color:var(--clr-accent);margin-top:2px;"><?php echo am_icon( 'alert-circle' ); ?></span><span>Do not submit articles already published elsewhere.</span></li>
                        <li style="display:flex;align-items:flex-start;gap:8px;"><span style="color:var(--clr-accent);margin-top:2px;"><?php echo am_icon( 'paperclip' ); ?></span><span>Maximum file size: 10 MB per file.</span></li>
                    </ul>

                    <hr class="am-divider">

                    <div style="font-size:var(--fs-sm);color:var(--clr-text-3);">
                        <strong style="color:var(--clr-text-2);">Submission statuses:</strong>
                        <ul style="margin-top:var(--sp-3);display:flex;flex-direction:column;gap:var(--sp-2);">
                            <li style="display:flex;align-items:center;gap:8px;"><?php echo am_icon( 'inbox' ); ?> <span>Received — awaiting review</span></li>
                            <li style="display:flex;align-items:center;gap:8px;"><?php echo am_icon( 'search' ); ?> <span>Under Review</span></li>
                            <li style="display:flex;align-items:center;gap:8px;"><?php echo am_icon( 'edit' ); ?> <span>Revision Requested</span></li>
                            <li style="display:flex;align-items:center;gap:8px;color:#15803d;"><?php echo am_icon( 'check-circle' ); ?> <span>Accepted</span></li>
                            <li style="display:flex;align-items:center;gap:8px;color:#dc2626;"><?php echo am_icon( 'x-circle' ); ?> <span>Rejected</span></li>
                        </ul>
                    </div>
                </div>
            </aside>

        </div><!-- /grid -->
        <?php endif; ?>

    </div><!-- /.container -->
</div>

<script>
/* Live validation: at least one of text OR file is required */
(function () {
    var form     = document.getElementById('article-submission-form');
    var textArea = document.getElementById('article-text');
    var file1    = document.getElementById('article-file-1');
    var file2    = document.getElementById('article-file-2');
    var errEl    = document.querySelector('[data-error="article_content"]');

    function hasContent() {
        var hasText = textArea && textArea.value.trim().length > 0;
        var hasFile = (file1 && file1.files.length > 0) || (file2 && file2.files.length > 0);
        return hasText || hasFile;
    }

    function updateRequiredIndicators() {
        var filled  = hasContent();
        var reqInd  = document.getElementById('content-required-indicator');
        var fileInd = document.getElementById('file-required-indicator');
        if (reqInd)  reqInd.style.display  = filled ? 'none' : '';
        if (fileInd) fileInd.style.display = filled ? 'none' : '';
        if (errEl)   errEl.textContent = '';
    }

    if (textArea) textArea.addEventListener('input', updateRequiredIndicators);
    if (file1)    file1.addEventListener('change', updateRequiredIndicators);
    if (file2)    file2.addEventListener('change', updateRequiredIndicators);

    if (form) {
        form.addEventListener('submit', function (e) {
            if (!hasContent()) {
                e.preventDefault();
                if (errEl) errEl.textContent = 'Please paste your article text or upload at least one document.';
                if (textArea) textArea.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }
})();
</script>

<?php get_footer(); ?>
