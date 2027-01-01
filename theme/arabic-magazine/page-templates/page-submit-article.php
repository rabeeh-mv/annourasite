<?php
/**
 * Template Name: Submit Article Page
 * Template Post Type: page
 * @package ArabicMagazine
 */
get_header();
$submission_ref = strtoupper( sanitize_text_field( wp_unslash( $_GET['ref'] ?? '' ) ) );
$categories = get_categories( [ 'hide_empty' => false ] );
?>
<div class="am-archive-hero">
    <div class="container">
        <nav class="am-breadcrumbs" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">الرئيسية</a>
            <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
            <span class="current">Submit Article</span>
        </nav>
        <h1>Submit an Article</h1>
    </div>
</div>
<div class="section" dir="ltr" lang="en">
    <div class="container">
        <?php if ( $submission_ref ) : ?>
            <div class="am-subscription-form">
                <div class="am-form-success" role="status">
                    <div class="am-form-success__icon" aria-hidden="true"><?php echo am_icon( 'check' ); ?></div>
                    <h2>Article Submitted!</h2>
                    <p>Thank you. Your article has been sent to the editorial team.</p>
                    <div class="am-form-success__ref"><?php echo esc_html( $submission_ref ); ?></div>
                    <a class="btn btn--outline" href="<?php echo esc_url( home_url( '/' ) ); ?>">Back to Home</a>
                </div>
            </div>
        <?php else : ?>
            <form id="article-submission-form" class="am-subscription-form am-submit-article-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="max-width:760px;margin-inline:auto">
                <?php wp_nonce_field( 'am_article_submit', 'am_article_nonce' ); ?>
                <input type="hidden" name="action" value="am_article_submit">
                <input type="hidden" name="redirect_to" value="<?php echo esc_url( get_permalink() ); ?>">
                <?php if ( ! empty( $_GET['am_error'] ) ) : ?>
                    <p role="alert" style="color:#b91c1c;margin-bottom:16px"><?php echo esc_html( sanitize_text_field( rawurldecode( wp_unslash( $_GET['am_error'] ) ) ) ); ?></p>
                <?php endif; ?>
                <div class="am-form-section">
                    <h2 class="am-form-section__title">Author Information</h2>
                    <div class="am-form-group">
                        <label for="author-name">Full Name <span class="required">*</span></label>
                        <input type="text" id="author-name" name="author_name" maxlength="150" required autocomplete="name">
                        <div class="am-form-error" data-error="author_name" role="alert"></div>
                    </div>
                    <div class="am-form-row">
                        <div class="am-form-group">
                            <label for="author-phone">Phone / WhatsApp Number <span class="required">*</span></label>
                            <input type="tel" id="author-phone" name="author_phone" maxlength="50" required autocomplete="tel">
                            <div class="am-form-error" data-error="author_phone" role="alert"></div>
                        </div>
                        <div class="am-form-group">
                            <label for="author-email">Email Address</label>
                            <input type="email" id="author-email" name="author_email" maxlength="150" autocomplete="email">
                        </div>
                    </div>
                    <div class="am-form-group">
                        <label for="author-affiliation">Academic Affiliation / University</label>
                        <input type="text" id="author-affiliation" name="author_affiliation" maxlength="255" autocomplete="organization">
                    </div>
                </div>
                <div class="am-form-section">
                    <h2 class="am-form-section__title">Article Information</h2>
                    <div class="am-form-group">
                        <label for="article-title">Article Title (in Arabic) <span class="required">*</span></label>
                        <input type="text" id="article-title" name="article_title" maxlength="255" required dir="auto" placeholder="عنوان المقال">
                        <div class="am-form-error" data-error="article_title" role="alert"></div>
                    </div>
                    <div class="am-form-group">
                        <label for="article-category">Disciplinary Category</label>
                        <select id="article-category" name="article_category">
                            <option value="">Select a category</option>
                            <?php foreach ( $categories as $cat ) : ?>
                                <option value="<?php echo esc_attr( $cat->term_id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="am-form-group">
                        <label for="article-summary">Summary / Abstract</label>
                        <textarea id="article-summary" name="article_summary" rows="3" dir="auto"></textarea>
                    </div>
                </div>
                <div class="am-form-section">
                    <h2 class="am-form-section__title">Article Content <span class="required">*</span></h2>
                    <p class="am-form-hint">Paste your article or attach a document.</p>
                    <div class="am-form-group">
                        <label for="article-text">Article Content</label>
                        <textarea id="article-text" name="article_text" rows="9" dir="auto" placeholder="Paste your article here…"></textarea>
                    </div>
                    <div style="display:flex;align-items:center;gap:12px;margin:16px 0">
                        <hr style="flex:1;border:0;border-top:1px solid var(--clr-border)">
                        <span class="am-form-hint">OR</span>
                        <hr style="flex:1;border:0;border-top:1px solid var(--clr-border)">
                    </div>
                    <div class="am-form-group">
                        <label for="article-file-1">Document Attachment</label>
                        <input type="file" id="article-file-1" name="article_file_1" accept=".pdf,.doc,.docx">
                        <p class="am-form-hint">PDF, DOC or DOCX — maximum 10 MB.</p>
                    </div>
                    <div class="am-form-error" id="article-content-error" role="alert"></div>
                </div>
                <div style="position:absolute;left:-9999px" aria-hidden="true">
                    <label for="am-hp-field">Leave this blank</label><input id="am-hp-field" name="am_hp" type="text" tabindex="-1" autocomplete="off">
                </div>
                <p class="am-form-hint">Your submission and contact details will be available privately to the editorial team for review.</p>
                <button type="submit" class="btn btn--primary btn--lg" style="width:100%;justify-content:center;margin-top:16px">Submit Article</button>
            </form>
            <script>
            (function () {
                const form = document.getElementById('article-submission-form');
                const text = document.getElementById('article-text');
                const file = document.getElementById('article-file-1');
                const error = document.getElementById('article-content-error');
                function validateContent() {
                    const valid = text.value.trim() || file.files.length;
                    error.textContent = valid ? '' : 'Paste an article or attach a document.';
                    return !!valid;
                }
                form.addEventListener('submit', function (event) {
                    if (!validateContent()) { event.preventDefault(); text.focus(); }
                });
                text.addEventListener('input', function () { error.textContent = ''; });
                file.addEventListener('change', function () { error.textContent = ''; });
            })();
            </script>
        <?php endif; ?>
    </div>
</div>
<?php get_footer(); ?>
