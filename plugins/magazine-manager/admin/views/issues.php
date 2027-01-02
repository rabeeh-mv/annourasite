<?php
/**
 * Magazine Issues & Allocation Management — Section 4
 *
 * @package MagazineManager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

AM_Roles::check( 'am_manage_issues' );

$issues = AM_Issues::get_all() ?: [];
?>

<div class="am-page-header">
    <div>
        <h1 class="am-page-title">Magazine Issues</h1>
        <p class="am-page-desc">Manage magazine editions, covers and publication dates.</p>
    </div>
    <button type="button" class="am-btn am-btn--primary" data-open-modal="new-issue-modal">
        + Create New Issue
    </button>
</div>

<?php if ( isset( $_GET['msg'] ) && $_GET['msg'] === 'issue_saved' ) : ?>
<div class="am-alert am-alert--success" style="background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;padding:12px 16px;border-radius:6px;margin-bottom:20px;">
    ✓ Magazine issue saved successfully! Only issues set to <strong>Published</strong> are visible on the public website.
</div>
<?php endif; ?>

<div class="am-table-card">
    <div class="am-table-card__header">
        <h2 class="am-table-card__title">Magazine Issues Catalog</h2>
    </div>

    <div class="am-table-responsive">
        <table class="am-data-table">
            <thead>
                <tr>
                    <th style="width:70px;">Cover</th>
                    <th>Issue No.</th>
                    <th>Title &amp; Summary</th>
                    <th>Publication Date</th>
                    <th>Articles</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( ! empty( $issues ) ) : ?>
                    <?php foreach ( $issues as $issue ) :
                        $status_cls = 'neutral';
                        $status_label = 'Draft (Hidden)';
                        if ( $issue->status === 'published' ) {
                            $status_cls = 'success';
                            $status_label = '✓ Published (Visible)';
                        } elseif ( $issue->status === 'scheduled' ) {
                            $status_cls = 'warning';
                            $status_label = 'Scheduled';
                        } elseif ( $issue->status === 'archived' ) {
                            $status_cls = 'neutral';
                            $status_label = 'Archived';
                        }
                        
                        $cover_url = AM_Issues::get_cover_url( $issue );
                        $connected_articles = AM_Issues::get_connected_articles( $issue->id );
                        $article_count = count( $connected_articles );
                    ?>
                    <tr>
                        <td>
                            <div style="width:52px;aspect-ratio:3/4;border-radius:4px;overflow:hidden;background:#eee;border:1px solid var(--am-border);box-shadow:0 1px 3px rgba(0,0,0,0.1);">
                                <?php if ( $cover_url ) : ?>
                                    <img src="<?php echo esc_url( $cover_url ); ?>" alt="Cover" style="width:100%;height:100%;object-fit:cover;display:block;">
                                <?php else : ?>
                                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#999;font-size:10px;">No Cover</div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><strong>#<?php echo esc_html( $issue->issue_number ); ?></strong></td>
                        <td>
                            <strong><?php echo esc_html( $issue->title ); ?></strong>
                            <?php if ( $issue->summary ) : ?>
                                <p style="font-size:12px;color:var(--am-text-muted);margin-top:2px;"><?php echo esc_html( wp_trim_words( $issue->summary, 14 ) ); ?></p>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html( date( 'M j, Y', strtotime( $issue->publication_date ) ) ); ?></td>
                        <td>
                            <span class="am-status-badge am-status-badge--neutral">
                                📖 <?php echo esc_html( $article_count ); ?> <?php echo $article_count === 1 ? 'article' : 'articles'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="am-status-badge am-status-badge--<?php echo $status_cls; ?>" style="font-weight:600;">
                                <?php echo esc_html( $status_label ); ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                <button type="button" class="am-btn am-btn--outline am-btn--sm btn-edit-issue" 
                                        data-id="<?php echo esc_attr( $issue->id ); ?>"
                                        data-number="<?php echo esc_attr( $issue->issue_number ); ?>"
                                        data-title="<?php echo esc_attr( $issue->title ); ?>"
                                        data-date="<?php echo esc_attr( $issue->publication_date ); ?>"
                                        data-status="<?php echo esc_attr( $issue->status ); ?>"
                                        data-summary="<?php echo esc_attr( $issue->summary ); ?>"
                                        data-cover="<?php echo esc_url( $cover_url ); ?>"
                                        data-cover-id="<?php echo esc_attr( $issue->cover_image_id ); ?>"
                                        data-cover-url="<?php echo esc_attr( $issue->cover_image_url ); ?>"
                                        title="Edit this issue and cover image">
                                    Edit
                                </button>

                                <a href="<?php echo esc_url( add_query_arg( [ 'tab' => 'distribution', 'issue_id' => $issue->id ], $base_url ) ); ?>" class="am-btn am-btn--outline am-btn--sm">
                                    Distribution
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:32px;color:var(--am-text-muted);">
                            No magazine issues created yet. Click "+ Create New Issue" to start.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: New Issue -->
<div class="am-modal" id="new-issue-modal" role="dialog" aria-modal="true" aria-labelledby="new-issue-title">
    <div class="am-modal__dialog" style="max-width:560px;">
        <form method="post" action="" enctype="multipart/form-data">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="save_issue">

            <div class="am-modal__header">
                <h3 id="new-issue-title" style="font-size:16px;font-weight:700;">Create Magazine Issue</h3>
                <button type="button" data-close-modal style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>
            <div class="am-modal__body">
                <div style="display:grid;grid-template-columns:1fr 2fr;gap:16px;">
                    <div class="am-form-group">
                        <label>Issue Number *</label>
                        <input type="text" name="issue_number" required placeholder="e.g. 14">
                    </div>
                    <div class="am-form-group">
                        <label>Issue Title *</label>
                        <input type="text" name="title" required placeholder="e.g. Contemporary Arabic Thought">
                    </div>
                </div>

                <!-- Cover Image Upload Section -->
                <div class="am-form-group" style="background:#fafaf8;border:1px dashed var(--am-border);border-radius:6px;padding:14px;">
                    <label style="display:flex;align-items:center;gap:6px;font-weight:600;margin-bottom:6px;">
                        <span>🖼️ Magazine Cover Page (غلاف المجلة)</span>
                    </label>
                    <input type="file" name="cover_image_file" accept="image/*" style="width:100%;font-size:13px;margin-bottom:8px;">
                    <span style="font-size:11px;color:var(--am-text-muted);display:block;margin-bottom:6px;">
                        Upload a front cover image (JPG, PNG, WebP) or provide an image URL below:
                    </span>
                    <input type="url" name="cover_image_url" placeholder="Optional: https://... cover image URL">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="am-form-group">
                        <label>Publication Date</label>
                        <input type="date" name="publication_date" value="<?php echo esc_attr( date('Y-m-d') ); ?>">
                    </div>
                    <div class="am-form-group">
                        <label>Status <span style="color:#d32f2f;">*</span></label>
                        <select name="status">
                            <option value="draft">Draft (Hidden from public site)</option>
                            <option value="published" selected>Published (Visible on public site)</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="archived">Archived</option>
                        </select>
                        <span style="font-size:11px;color:var(--am-text-muted);display:block;margin-top:3px;">
                            Only issues marked <strong>Published</strong> appear on the public website.
                        </span>
                    </div>
                </div>



                <div class="am-form-group">
                    <label>Summary / Editorial Description (نبذة عن العدد)</label>
                    <textarea name="summary" rows="3" placeholder="Brief editorial note about this issue's main themes and features..."></textarea>
                </div>
            </div>
            <div class="am-modal__footer">
                <button type="button" class="am-btn am-btn--outline" data-close-modal>Cancel</button>
                <button type="submit" class="am-btn am-btn--primary">Create Issue</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Issue -->
<div class="am-modal" id="edit-issue-modal" role="dialog" aria-modal="true" aria-labelledby="edit-issue-title" style="display:none;">
    <div class="am-modal__dialog" style="max-width:560px;">
        <form method="post" action="" enctype="multipart/form-data">
            <?php wp_nonce_field( 'am_admin_action_nonce', 'am_nonce' ); ?>
            <input type="hidden" name="am_admin_action" value="save_issue">
            <input type="hidden" name="issue_id" id="edit-issue-id" value="">

            <div class="am-modal__header">
                <h3 id="edit-issue-title" style="font-size:16px;font-weight:700;">Edit Magazine Issue</h3>
                <button type="button" class="btn-close-edit" style="background:none;border:none;font-size:20px;cursor:pointer;">&times;</button>
            </div>
            <div class="am-modal__body">
                <div style="display:grid;grid-template-columns:1fr 2fr;gap:16px;">
                    <div class="am-form-group">
                        <label>Issue Number *</label>
                        <input type="text" name="issue_number" id="edit-issue-number" required>
                    </div>
                    <div class="am-form-group">
                        <label>Issue Title *</label>
                        <input type="text" name="title" id="edit-issue-title-input" required>
                    </div>
                </div>

                <!-- Cover Image Section -->
                <div class="am-form-group" style="background:#fafaf8;border:1px dashed var(--am-border);border-radius:6px;padding:14px;">
                    <label style="display:flex;align-items:center;gap:6px;font-weight:600;margin-bottom:6px;">
                        <span>🖼️ Update Cover Page</span>
                    </label>
                    <div id="edit-cover-preview" style="margin-bottom:8px;display:none;">
                        <img id="edit-cover-img" src="" alt="Current cover" style="width:60px;aspect-ratio:3/4;object-fit:cover;border-radius:4px;border:1px solid #ddd;">
                    </div>
                    <input type="file" name="cover_image_file" accept="image/*" style="width:100%;font-size:13px;margin-bottom:8px;">
                    <input type="hidden" name="cover_image_id" id="edit-cover-image-id" value="">
                    <input type="url" name="cover_image_url" id="edit-cover-url" placeholder="https://... image URL (or upload above)">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="am-form-group">
                        <label>Publication Date</label>
                        <input type="date" name="publication_date" id="edit-issue-date">
                    </div>
                    <div class="am-form-group">
                        <label>Status</label>
                        <select name="status" id="edit-issue-status">
                            <option value="draft">Draft (Hidden from public site)</option>
                            <option value="published">Published (Visible on public site)</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                </div>



                <div class="am-form-group">
                    <label>Summary / Editorial Description</label>
                    <textarea name="summary" id="edit-issue-summary" rows="3"></textarea>
                </div>
            </div>
            <div class="am-modal__footer">
                <button type="button" class="am-btn am-btn--outline btn-close-edit">Cancel</button>
                <button type="submit" class="am-btn am-btn--primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const editModal = document.getElementById('edit-issue-modal');
    const closeBtns = document.querySelectorAll('.btn-close-edit');

    document.querySelectorAll('.btn-edit-issue').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('edit-issue-id').value = btn.dataset.id;
            document.getElementById('edit-issue-number').value = btn.dataset.number;
            document.getElementById('edit-issue-title-input').value = btn.dataset.title;
            document.getElementById('edit-issue-date').value = btn.dataset.date;
            document.getElementById('edit-issue-status').value = btn.dataset.status;
            document.getElementById('edit-issue-summary').value = btn.dataset.summary;
            document.getElementById('edit-cover-image-id').value = btn.dataset.coverId || '';
            document.getElementById('edit-cover-url').value = btn.dataset.coverUrl || '';

            if (btn.dataset.cover) {
                document.getElementById('edit-cover-img').src = btn.dataset.cover;
                document.getElementById('edit-cover-preview').style.display = 'block';
            } else {
                document.getElementById('edit-cover-preview').style.display = 'none';
            }

            editModal.style.display = 'flex';
        });
    });

    closeBtns.forEach(function(b) {
        b.addEventListener('click', function() {
            editModal.style.display = 'none';
        });
    });
});

</script>
