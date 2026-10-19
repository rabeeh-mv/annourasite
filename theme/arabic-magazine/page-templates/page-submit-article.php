<?php
/**
 * Template Name: Submit Article Page
 * Template Post Type: page
 *
 * Public article submission form — English LTR
 *
 * @package ArabicMagazine
 */

get_header();

// Has the form been submitted successfully?
$submission_ref = isset( $_GET['ref'] ) ? strtoupper( sanitize_text_field( $_GET['ref'] ) ) : '';

// Categories (for the submission dropdown)
$categories = get_categories( [ 'hide_empty' => false ] );
?>

<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التنقل', 'arabic-magazine' ); ?>">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'arabic-magazine' ); ?></a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current">Submit Article</span>
        </nav>
        <h1>Submit an Article</h1>
        <p>We welcome contributions from writers and researchers. Use this form to submit your article for editorial review.</p>
    </div>
</div>

<div class="section" dir="ltr" lang="en">
    <div class="container">

        <?php if ( $submission_ref ) : ?>
        <!-- Success state -->
        <div class="am-subscription-form">
            <div class="am-form-success" role="status" aria-live="polite">
                <div class="am-form-success__icon" aria-hidden="true">✓</div>
                <h2>Article Submitted!</h2>
                <p>Thank you for your submission. Our editorial team will review your article and contact you at the provided email address.</p>
                <p><strong>Submission reference:</strong></p>
                <div class="am-form-success__ref" aria-label="Submission reference"><?php echo esc_html( $submission_ref ); ?></div>
                <p style="margin-top:var(--sp-5);font-size:var(--fs-sm);color:var(--clr-text-3);">
                    Submitting an article does not guarantee publication. Acceptance requires editorial review. You will be notified of the decision at your email address.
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

                <!-- Author info -->
                <div class="am-form-section">
                    <h2 class="am-form-section__title">Your Details</h2>

                    <div class="am-form-group">
                        <label for="author-name">Full name <span class="required" aria-hidden="true">*</span></label>
                        <input type="text" id="author-name" name="author_name" required autocomplete="name" placeholder="Your full name">
                        <div class="am-form-error" data-error="author_name" role="alert"></div>
                    </div>

                    <div class="am-form-row">
                        <div class="am-form-group">
                            <label for="author-email">Email address <span class="required" aria-hidden="true">*</span></label>
                            <input type="email" id="author-email" name="author_email" required autocomplete="email" placeholder="you@example.com">
                            <p class="am-form-hint">We will contact you at this address with our decision.</p>
                            <div class="am-form-error" data-error="author_email" role="alert"></div>
                        </div>
                        <div class="am-form-group">
                            <label for="author-phone">Phone number <span style="color:var(--clr-text-3);font-weight:400;">(optional)</span></label>
                            <input type="tel" id="author-phone" name="author_phone" autocomplete="tel" placeholder="+91 …">
                        </div>
                    </div>
                </div>

                <!-- Article info -->
                <div class="am-form-section">
                    <h2 class="am-form-section__title">Article Details</h2>

                    <div class="am-form-group">
                        <label for="article-title">Article title <span class="required" aria-hidden="true">*</span></label>
                        <input type="text" id="article-title" name="article_title" required placeholder="Title of your article">
                        <div class="am-form-error" data-error="article_title" role="alert"></div>
                    </div>

                    <div class="am-form-group">
                        <label for="article-category">Category <span class="required" aria-hidden="true">*</span></label>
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
                        <label for="article-summary">Summary / Cover note <span class="required" aria-hidden="true">*</span></label>
                        <textarea id="article-summary" name="article_summary" required rows="5" placeholder="Briefly describe the article, its topic, and why it would interest our readers."></textarea>
                        <div class="am-form-error" data-error="article_summary" role="alert"></div>
                    </div>
                </div>

                <!-- File upload -->
                <div class="am-form-section">
                    <h2 class="am-form-section__title">Article File</h2>

                    <div class="am-form-group">
                        <label for="article-file">Upload article document <span class="required" aria-hidden="true">*</span></label>
                        <div class="am-file-upload" role="button" tabindex="0" aria-label="Upload article document">
                            <div class="am-file-upload__icon" aria-hidden="true">📄</div>
                            <div class="am-file-upload__text">
                                <strong>Click to upload</strong> or drag and drop<br>
                                <span style="font-size:var(--fs-xs);color:var(--clr-text-3);">PDF, DOC, DOCX — max 10 MB</span>
                            </div>
                            <input type="file" id="article-file" name="article_file" accept=".pdf,.doc,.docx" required>
                        </div>
                        <div class="am-form-error" data-error="article_file" role="alert"></div>
                    </div>
                </div>

                <!-- Consent -->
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

                <?php
                // Spam prevention: simple honeypot
                ?>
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
                        <li>📝 Submit your article as a Word document (DOC/DOCX) or PDF.</li>
                        <li>📏 Recommended length: 1,500–5,000 words.</li>
                        <li>🔍 All submissions are reviewed by our editorial team.</li>
                        <li>⏳ Review typically takes 2–4 weeks.</li>
                        <li>✉️ You will be notified by email of the outcome.</li>
                        <li>🚫 Do not submit articles already published elsewhere.</li>
                        <li>📎 Maximum file size: 10 MB.</li>
                    </ul>

                    <hr class="am-divider">

                    <div style="font-size:var(--fs-sm);color:var(--clr-text-3);">
                        <strong style="color:var(--clr-text-2);">Submission statuses:</strong>
                        <ul style="margin-top:var(--sp-3);display:flex;flex-direction:column;gap:var(--sp-2);">
                            <li>📥 Received — awaiting review</li>
                            <li>🔎 Under Review</li>
                            <li>✏️ Revision Requested</li>
                            <li>✅ Accepted</li>
                            <li>❌ Rejected</li>
                        </ul>
                    </div>
                </div>
            </aside>

        </div><!-- /grid -->
        <?php endif; ?>

    </div><!-- /.container -->
</div>

<?php get_footer(); ?>
