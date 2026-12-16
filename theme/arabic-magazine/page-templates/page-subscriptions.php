<?php
/**
 * Template Name: Subscriptions Page
 * Template Post Type: page
 *
 * Multi-Step English LTR Subscription Wizard:
 * - Step 1: Subscriber Type (Personal vs Institution)
 * - Step 2: Contact & Postal Delivery Logistics
 * - Step 3: Plan Selection (Personal) or Dynamic Student Repeaters with individual plan tagging (Institution)
 * - Step 4: Summary, UPI Verification & Consent
 *
 * @package ArabicMagazine
 */

get_header();

// Load plans from plugin if available
$plans = [];
if ( function_exists( 'am_get_active_plans' ) ) {
    $plans = am_get_active_plans();
}

$selected_plan = sanitize_text_field( wp_unslash( $_GET['plan'] ?? '' ) );
if ( ! isset( $plans[ $selected_plan ] ) ) {
    $selected_plan = isset( $plans['annual'] ) ? 'annual' : array_key_first( $plans );
}
$submission_ref = strtoupper( sanitize_text_field( wp_unslash( $_GET['ref'] ?? '' ) ) );
$pending = get_option( 'am_pending_subscriptions', [] );
if ( ! is_array( $pending ) || ! isset( $pending[ $submission_ref ] ) ) {
    $submission_ref = '';
}
$upi_id = am_public_upi_id();
$ready = am_public_subscription_ready( $plans );
?>

<!-- Override to LTR for the subscription page -->
<div class="am-subscription-page" dir="ltr" lang="en">

    <!-- Breadcrumb & Hero -->
    <div class="am-archive-hero" style="direction:ltr;">
        <div class="container">
            <nav class="am-breadcrumbs" style="direction:ltr;" aria-label="Breadcrumb">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
                <span class="am-breadcrumbs__sep" aria-hidden="true">/</span>
                <span class="current">Subscriptions</span>
            </nav>
            <h1>Subscribe to the Magazine</h1>
            <p>Choose personal or institutional subscription with physical delivery to your door or campus.</p>
        </div>
    </div>

    <?php if ( $submission_ref ) : ?>
    <!-- ── Success State ── -->
    <div class="section">
        <div class="container">
            <div class="am-subscription-form" style="text-align:center; padding:var(--sp-12) var(--sp-6);">
                <div class="am-form-success" role="status" aria-live="polite">
                    <div style="width:64px;height:64px;border-radius:50%;background:#f0fdf4;color:#15803d;display:flex;align-items:center;justify-content:center;margin:0 auto var(--sp-4);border:2px solid #bbf7d0;"><?php echo am_icon( 'check' ); ?></div>
                    <h2 style="font-size:var(--fs-2xl);font-weight:800;margin-bottom:var(--sp-2);">Application Received!</h2>
                    <p style="color:var(--clr-text-2);max-width:520px;margin:0 auto var(--sp-6);">
                        Thank you for applying to <?php bloginfo( 'name' ); ?>. Your application has been logged and is pending payment verification by our operations desk.
                    </p>
                    
                    <div style="margin-bottom:var(--sp-6);">
                        <span style="font-size:var(--fs-xs);font-weight:700;text-transform:uppercase;color:var(--clr-text-3);display:block;margin-bottom:var(--sp-1);">Your Application Reference Code</span>
                        <div style="display:inline-block;background:var(--clr-bg);border:2px dashed var(--clr-border);padding:var(--sp-3) var(--sp-6);border-radius:var(--radius);font-family:monospace;font-size:var(--fs-xl);font-weight:700;color:var(--clr-accent);">
                            <?php echo esc_html( $submission_ref ); ?>
                        </div>
                    </div>

                    <div style="max-width:480px;margin:0 auto var(--sp-8);background:var(--clr-surface);border:1px solid var(--clr-border);border-radius:var(--radius);padding:var(--sp-4);font-size:var(--fs-sm);text-align:left;color:var(--clr-text-2);">
                        <strong>What happens next?</strong>
                        <ol style="margin-left:var(--sp-5);margin-top:var(--sp-2);line-height:1.7;">
                            <li>Our finance team verifies your transaction reference.</li>
                            <li>Your print copies will be scheduled with the next issue release.</li>
                            <li>The magazine team will contact you about fulfilment.</li>
                        </ol>
                    </div>

                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn--primary">Back to Homepage</a>
                </div>
            </div>
        </div>
    </div>

    <?php elseif ( ! $ready ) : ?>
    <section class="section"><div class="container"><div class="am-empty-state">
        <h2>Subscriptions are not available right now</h2>
        <p>Please contact the magazine team for subscription information. Do not send payment until official details are confirmed.</p>
        <a href="<?php echo esc_url( am_public_url( 'about' ) ); ?>" class="btn btn--primary">Contact the magazine</a>
    </div></div></section>
    <?php else : ?>

    <!-- ── Multi-Step Subscription Wizard ── -->
    <div class="section section--sm">
        <div class="container" style="max-width:860px;">

            <?php if ( function_exists( 'am_subscription_notices' ) ) am_subscription_notices(); ?>

            <div class="am-wizard-card" style="background:var(--clr-surface);border:1px solid var(--clr-border);border-radius:var(--radius-lg);box-shadow:var(--shadow);overflow:hidden;">

                <!-- Progress Stepper Header -->
                <div class="am-stepper" id="stepper" style="display:flex;background:#fafaf8;border-bottom:1px solid var(--clr-border);padding:var(--sp-4) var(--sp-6);">
                    <div class="am-step-item is-active" data-step="1" style="flex:1;display:flex;align-items:center;gap:10px;">
                        <div class="am-step-bubble" style="width:32px;height:32px;border-radius:50%;background:var(--clr-accent);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;">1</div>
                        <div class="am-step-meta" style="display:flex;flex-direction:column;">
                            <span style="font-size:10px;text-transform:uppercase;letter-spacing:0.05em;font-weight:700;color:var(--clr-text-3);">Step 1</span>
                            <span style="font-size:13px;font-weight:600;color:var(--clr-text);">Subscriber Type</span>
                        </div>
                    </div>
                    <div class="am-step-item" data-step="2" style="flex:1;display:flex;align-items:center;gap:10px;opacity:0.5;">
                        <div class="am-step-bubble" style="width:32px;height:32px;border-radius:50%;background:#e5e5e3;color:var(--clr-text-2);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;">2</div>
                        <div class="am-step-meta" style="display:flex;flex-direction:column;">
                            <span style="font-size:10px;text-transform:uppercase;letter-spacing:0.05em;font-weight:700;color:var(--clr-text-3);">Step 2</span>
                            <span style="font-size:13px;font-weight:600;color:var(--clr-text);">Your Details</span>
                        </div>
                    </div>
                    <div class="am-step-item" data-step="3" style="flex:1;display:flex;align-items:center;gap:10px;opacity:0.5;">
                        <div class="am-step-bubble" style="width:32px;height:32px;border-radius:50%;background:#e5e5e3;color:var(--clr-text-2);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;">3</div>
                        <div class="am-step-meta" style="display:flex;flex-direction:column;">
                            <span style="font-size:10px;text-transform:uppercase;letter-spacing:0.05em;font-weight:700;color:var(--clr-text-3);">Step 3</span>
                            <span style="font-size:13px;font-weight:600;color:var(--clr-text);" id="step-3-nav-title">Plans &amp; Allocation</span>
                        </div>
                    </div>
                    <div class="am-step-item" data-step="4" style="flex:1;display:flex;align-items:center;gap:10px;opacity:0.5;">
                        <div class="am-step-bubble" style="width:32px;height:32px;border-radius:50%;background:#e5e5e3;color:var(--clr-text-2);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;">4</div>
                        <div class="am-step-meta" style="display:flex;flex-direction:column;">
                            <span style="font-size:10px;text-transform:uppercase;letter-spacing:0.05em;font-weight:700;color:var(--clr-text-3);">Step 4</span>
                            <span style="font-size:13px;font-weight:600;color:var(--clr-text);">Review &amp; Submit</span>
                        </div>
                    </div>
                </div>

                <!-- Form Element -->
                <form id="am-wp-subscription-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate style="padding:var(--sp-8) var(--sp-8) var(--sp-10);">
                    <?php wp_nonce_field( 'am_subscription_apply', 'am_sub_nonce' ); ?>
                    <input type="hidden" name="action" value="am_subscription_apply">
                    <input type="hidden" name="redirect_to" value="<?php echo esc_url( get_permalink() ); ?>">
                    <input type="hidden" name="subscriber_type" id="hidden_subscriber_type" value="personal">
                    <input type="hidden" name="plan_slug" id="hidden_plan_slug" value="<?php echo esc_attr( $selected_plan ); ?>">
                    <input type="hidden" name="copy_quantity" id="hidden_copy_quantity" value="1">
                    <input type="hidden" name="agreed_amount" id="hidden_agreed_amount" value="<?php echo esc_attr( $plans[ $selected_plan ]['price'] ); ?>">
                    <input type="hidden" name="students_json" id="hidden_students_json" value="">

                    <!-- ═══════════════════════════════════════════════════════ -->
                    <!-- STEP 1: SUBSCRIBER TYPE                                 -->
                    <!-- ═══════════════════════════════════════════════════════ -->
                    <div class="am-step-view is-active" id="view-step-1">
                        <div style="margin-bottom:var(--sp-6);">
                            <h2 style="font-size:var(--fs-xl);font-weight:800;color:var(--clr-text);margin-bottom:var(--sp-1);">Select Subscriber Type</h2>
                            <p style="font-size:var(--fs-sm);color:var(--clr-text-3);">Please choose how you wish to receive the magazine.</p>
                        </div>

                        <div class="am-type-cards" style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-4);margin-bottom:var(--sp-6);">
                            <!-- Personal Card -->
                            <div class="am-type-select-card is-selected" id="opt-personal" role="button" tabindex="0" aria-pressed="true" style="border:2px solid var(--clr-accent);background:var(--clr-accent-lt);border-radius:var(--radius);padding:var(--sp-6);cursor:pointer;display:flex;flex-direction:column;gap:var(--sp-3);transition:all var(--dur-fast);">
                                <div style="color:var(--clr-accent);display:inline-flex;align-items:center;"><svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
                                <div>
                                    <h3 style="font-size:var(--fs-base);font-weight:700;color:var(--clr-text);margin-bottom:var(--sp-1);">Personal Subscription</h3>
                                    <p style="font-size:var(--fs-xs);color:var(--clr-text-2);line-height:1.5;">For individual subscribers. Print copies delivered straight to your home address.</p>
                                </div>
                                <span style="font-size:11px;font-weight:700;color:var(--clr-accent-dk);background:var(--clr-accent-border);padding:2px 8px;border-radius:4px;align-self:flex-start;margin-top:auto;">Individual Delivery</span>
                            </div>

                            <!-- Institution Card -->
                            <div class="am-type-select-card" id="opt-institution" role="button" tabindex="0" aria-pressed="false" style="border:2px solid var(--clr-border);background:var(--clr-surface);border-radius:var(--radius);padding:var(--sp-6);cursor:pointer;display:flex;flex-direction:column;gap:var(--sp-3);transition:all var(--dur-fast);">
                                <div style="color:var(--clr-text-2);display:inline-flex;align-items:center;"><svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="21" x2="21" y2="21"/><line x1="4" y1="10" x2="20" y2="10"/><polyline points="12 3 2 10 22 10 12 3"/><line x1="6" y1="10" x2="6" y2="21"/><line x1="10" y1="10" x2="10" y2="21"/><line x1="14" y1="10" x2="14" y2="21"/><line x1="18" y1="10" x2="18" y2="21"/></svg></div>
                                <div>
                                    <h3 style="font-size:var(--fs-base);font-weight:700;color:var(--clr-text);margin-bottom:var(--sp-1);">Institution / Student Union</h3>
                                    <p style="font-size:var(--fs-xs);color:var(--clr-text-2);line-height:1.5;">For colleges, madrasas, and unions. Single central delivery for union &amp; multiple students, with individual student labeling.</p>
                                </div>
                                <span style="font-size:11px;font-weight:700;color:var(--clr-text-2);background:#eee;padding:2px 8px;border-radius:4px;align-self:flex-start;margin-top:auto;">Central Campus Delivery</span>
                            </div>
                        </div>

                        <div style="background:#fafaf8;border-left:4px solid var(--clr-accent);padding:var(--sp-3) var(--sp-4);border-radius:var(--radius-sm);font-size:var(--fs-xs);color:var(--clr-text-2);margin-bottom:var(--sp-8);">
                            <strong>Single Dispatch Destination:</strong> For institutions, all print copies are packaged and dispatched to one central institution address, with individual student names clearly labeled on each copy.
                        </div>

                        <div style="display:flex;justify-content:flex-end;">
                            <button type="button" class="btn btn--primary" id="btn-goto-step-2">Continue to Details →</button>
                        </div>
                    </div>

                    <!-- ═══════════════════════════════════════════════════════ -->
                    <!-- STEP 2: YOUR DETAILS                                    -->
                    <!-- ═══════════════════════════════════════════════════════ -->
                    <div class="am-step-view" id="view-step-2" style="display:none;">
                        
                        <!-- Personal Fields -->
                        <div id="subview-personal-details">
                            <div style="margin-bottom:var(--sp-5);">
                                <h2 style="font-size:var(--fs-xl);font-weight:800;color:var(--clr-text);">Your Personal Details</h2>
                                <p style="font-size:var(--fs-sm);color:var(--clr-text-3);">Enter your contact and home delivery address.</p>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-4);margin-bottom:var(--sp-4);">
                                <div class="am-form-group">
                                    <label for="wp-p-name">Full Name <span class="required">*</span></label>
                                    <input type="text" id="wp-p-name" name="applicant_name" placeholder="Full name">
                                    <div class="am-form-error" id="err-p-name" style="display:none;">Full name is required.</div>
                                </div>
                                <div class="am-form-group">
                                    <label for="wp-p-phone">Phone Number <span class="required">*</span></label>
                                    <input type="tel" id="wp-p-phone" name="phone" placeholder="+91 98765 43210">
                                    <div class="am-form-error" id="err-p-phone" style="display:none;">Valid phone number is required.</div>
                                </div>
                            </div>

                            <div class="am-form-group">
                                <label for="wp-p-email">Email Address <span style="font-weight:400;color:var(--clr-text-3);">(optional)</span></label>
                                <input type="email" id="wp-p-email" name="email" placeholder="name@example.com">
                            </div>

                            <div class="am-form-group">
                                <label for="wp-p-street">Delivery Address (House No. / Building / Street) <span class="required">*</span></label>
                                <textarea id="wp-p-street" name="street_address" rows="2" placeholder="House/Flat No., Street, Landmark"></textarea>
                                <div class="am-form-error" id="err-p-street" style="display:none;">Street address is required.</div>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-4);margin-bottom:var(--sp-6);">
                                <div class="am-form-group">
                                    <label for="wp-p-city">City / District <span class="required">*</span></label>
                                    <input type="text" id="wp-p-city" name="city" placeholder="City or Town">
                                    <div class="am-form-error" id="err-p-city" style="display:none;">City is required.</div>
                                </div>
                                <div class="am-form-group">
                                    <label for="wp-p-pincode">PIN Code <span class="required">*</span></label>
                                    <input type="text" id="wp-p-pincode" name="pincode" placeholder="6-digit PIN code">
                                    <div class="am-form-error" id="err-p-pincode" style="display:none;">PIN code is required.</div>
                                </div>
                            </div>
                        </div>

                        <!-- Institution Fields -->
                        <div id="subview-institution-details" style="display:none;">
                            <div style="margin-bottom:var(--sp-5);">
                                <h2 style="font-size:var(--fs-xl);font-weight:800;color:var(--clr-text);">Institution Information</h2>
                                <p style="font-size:var(--fs-sm);color:var(--clr-text-3);">Provide institution details and campus coordinator contact.</p>
                            </div>

                            <div class="am-form-group">
                                <label for="wp-inst-name">Institution Name <span class="required">*</span></label>
                                <input type="text" id="wp-inst-name" disabled name="institution_name" placeholder="e.g. Al-Jamia Islamic University / College of Arts">
                                <div class="am-form-error" id="err-inst-name" style="display:none;">Institution name is required.</div>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-4);margin-bottom:var(--sp-4);">
                                <div class="am-form-group">
                                    <label for="wp-inst-coord">Coordinator / In-Charge Name <span class="required">*</span></label>
                                    <input type="text" id="wp-inst-coord" disabled name="coordinator_name" placeholder="e.g. Union General Secretary / Librarian">
                                    <div class="am-form-error" id="err-inst-coord" style="display:none;">Coordinator name is required.</div>
                                </div>
                                <div class="am-form-group">
                                    <label for="wp-inst-phone">Contact Number <span class="required">*</span></label>
                                    <input type="tel" id="wp-inst-phone" name="phone" disabled placeholder="+91 98765 43210">
                                    <div class="am-form-error" id="err-inst-phone" style="display:none;">Contact number is required.</div>
                                </div>
                            </div>

                            <div class="am-form-group" style="margin-bottom:var(--sp-4);">
                                <label for="wp-inst-contract">Contract Number <span style="font-weight:400;color:var(--clr-text-3);">(optional / if assigned)</span></label>
                                <input type="text" id="wp-inst-contract" disabled name="contract_number" placeholder="e.g. CNT-2026-042 / MOU-108">
                            </div>

                            <div class="am-form-group">
                                <label for="wp-inst-street">Campus Central Delivery Address <span class="required">*</span></label>
                                <textarea id="wp-inst-street" name="street_address" disabled rows="2" placeholder="Union Office / Library / Campus Building Address"></textarea>
                                <div class="am-form-error" id="err-inst-street" style="display:none;">Campus address is required.</div>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-4);margin-bottom:var(--sp-6);">
                                <div class="am-form-group">
                                    <label for="wp-inst-city">City / District <span class="required">*</span></label>
                                    <input type="text" id="wp-inst-city" name="city" disabled placeholder="City or District">
                                    <div class="am-form-error" id="err-inst-city" style="display:none;">City is required.</div>
                                </div>
                                <div class="am-form-group">
                                    <label for="wp-inst-pincode">PIN Code <span class="required">*</span></label>
                                    <input type="text" id="wp-inst-pincode" name="pincode" disabled placeholder="PIN code">
                                    <div class="am-form-error" id="err-inst-pincode" style="display:none;">PIN code is required.</div>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;justify-content:space-between;padding-top:var(--sp-6);border-top:1px solid var(--clr-border);">
                            <button type="button" class="btn btn--outline" id="btn-back-to-1">← Back</button>
                            <button type="button" class="btn btn--primary" id="btn-goto-step-3">Next: Plan Selection →</button>
                        </div>
                    </div>

                    <!-- ═══════════════════════════════════════════════════════ -->
                    <!-- STEP 3: PLAN SELECTION & ALLOCATION                    -->
                    <!-- ═══════════════════════════════════════════════════════ -->
                    <div class="am-step-view" id="view-step-3" style="display:none;">
                        
                        <!-- Personal Plans View -->
                        <div id="subview-personal-plans">
                            <div style="margin-bottom:var(--sp-5);">
                                <h2 style="font-size:var(--fs-xl);font-weight:800;color:var(--clr-text);">Select Subscription Plan</h2>
                                <p style="font-size:var(--fs-sm);color:var(--clr-text-3);">Choose your subscription duration and number of copies.</p>
                            </div>

                            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:var(--sp-4);margin-bottom:var(--sp-6);">
                                <?php foreach ( $plans as $slug => $p ) : 
                                    $is_def = ( $slug === $selected_plan );
                                ?>
                                <div class="am-wp-plan-card <?php echo $is_def ? 'is-selected' : ''; ?>" 
                                     role="button" tabindex="0" aria-pressed="<?php echo $is_def ? 'true' : 'false'; ?>" data-plan="<?php echo esc_attr( $slug ); ?>"
                                     data-price="<?php echo esc_attr( $p['price'] ); ?>"
                                     data-name="<?php echo esc_attr( $p['name'] ); ?>"
                                     style="border:2px solid <?php echo $is_def ? 'var(--clr-accent)' : 'var(--clr-border)'; ?>;border-radius:var(--radius);padding:var(--sp-5);background:<?php echo $is_def ? 'var(--clr-accent-lt)' : 'var(--clr-surface)'; ?>;cursor:pointer;position:relative;">
                                    <?php if ( ! empty( $p['badge'] ) ) : ?>
                                    <span style="position:absolute;top:-10px;right:10px;background:var(--clr-accent);color:#fff;font-size:10px;font-weight:700;padding:2px 8px;border-radius:4px;"><?php echo esc_html( $p['badge'] ); ?></span>
                                    <?php endif; ?>
                                    <h3 style="font-size:var(--fs-base);font-weight:700;color:var(--clr-text);"><?php echo esc_html( $p['name'] ); ?></h3>
                                    <div style="font-size:var(--fs-2xl);font-weight:800;color:var(--clr-accent);margin:var(--sp-2) 0;">
                                        ₹<?php echo esc_html( number_format( $p['price'], 0 ) ); ?>
                                        <small style="font-size:var(--fs-xs);color:var(--clr-text-3);font-weight:400;">/ <?php echo esc_html( $p['period'] ); ?></small>
                                    </div>
                                    <div style="font-size:var(--fs-xs);color:var(--clr-text-2);"><?php echo esc_html( $p['issues'] ); ?> print issues included</div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Copies Counter -->
                            <div style="background:#fafaf8;border:1px solid var(--clr-border);border-radius:var(--radius);padding:var(--sp-4) var(--sp-6);display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--sp-6);">
                                <div>
                                    <strong style="font-size:var(--fs-sm);">Number of Copies</strong>
                                    <span style="font-size:var(--fs-xs);color:var(--clr-text-3);display:block;">Physical copies dispatched per issue</span>
                                </div>
                                <div style="display:inline-flex;align-items:center;border:1px solid var(--clr-border);border-radius:var(--radius-sm);overflow:hidden;background:#fff;">
                                    <button type="button" id="wp-qty-minus" style="width:36px;height:36px;border:none;background:#eee;font-size:18px;font-weight:700;cursor:pointer;">−</button>
                                    <input type="text" id="wp-qty-input" value="1" readonly style="width:44px;text-align:center;border:none;font-weight:700;">
                                    <button type="button" id="wp-qty-plus" style="width:36px;height:36px;border:none;background:#eee;font-size:18px;font-weight:700;cursor:pointer;">+</button>
                                </div>
                            </div>

                            <!-- Live Price Banner -->
                            <div style="background:var(--clr-accent-lt);border:1px solid var(--clr-accent-border);border-radius:var(--radius);padding:var(--sp-4) var(--sp-6);display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--sp-6);">
                                <div>
                                    <span style="font-size:var(--fs-xs);font-weight:700;color:var(--clr-accent-dk);">Subtotal Payable</span>
                                    <div id="wp-p-calc-desc" style="font-size:var(--fs-sm);color:var(--clr-text-2);"><?php echo esc_html( $plans[ $selected_plan ]['name'] ); ?> × 1 copy</div>
                                </div>
                                <div id="wp-p-calc-total" style="font-size:var(--fs-2xl);font-weight:800;color:var(--clr-accent);">₹<?php echo esc_html( number_format_i18n( $plans[ $selected_plan ]['price'], 2 ) ); ?></div>
                            </div>
                        </div>

                        <!-- Institution Students View -->
                        <div id="subview-institution-plans" style="display:none;">
                            <div style="margin-bottom:var(--sp-5);">
                                <h2 style="font-size:var(--fs-xl);font-weight:800;color:var(--clr-text);">Add Students &amp; Select Individual Plans</h2>
                                <p style="font-size:var(--fs-sm);color:var(--clr-text-3);">All books will arrive at the central campus address, individually labeled for each member.</p>
                            </div>

                            <!-- Union Representative Copy -->
                            <div style="background:#fafaf8;border:1px solid var(--clr-border);border-radius:var(--radius);padding:var(--sp-4) var(--sp-6);margin-bottom:var(--sp-5);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:var(--sp-3);">
                                <div style="display:flex;align-items:center;gap:12px;">
                                    <div style="width:36px;height:36px;border-radius:50%;background:var(--clr-accent-lt);color:var(--clr-accent);display:flex;align-items:center;justify-content:center;"><?php echo am_icon( 'building' ); ?></div>
                                    <div>
                                        <strong style="font-size:var(--fs-sm);display:block;" id="wp-union-title">Union / Central Library Copy</strong>
                                        <span style="font-size:var(--fs-xs);color:var(--clr-text-3);">Default institutional member copy</span>
                                    </div>
                                </div>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <label style="font-size:var(--fs-xs);font-weight:600;">Plan:</label>
                                    <select id="wp-union-plan" style="padding:6px 10px;border-radius:var(--radius-sm);border:1px solid var(--clr-border);font-size:var(--fs-xs);">
                                        <?php foreach ( $plans as $s => $pl ) : ?>
                                        <option value="<?php echo esc_attr($s); ?>" data-price="<?php echo esc_attr($pl['price']); ?>" <?php selected( $selected_plan, $s ); ?>><?php echo esc_html($pl['name']); ?> - ₹<?php echo esc_html(number_format($pl['price'],0)); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Dynamic Student Roster -->
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--sp-3);">
                                <span style="font-size:var(--fs-sm);font-weight:700;color:var(--clr-text-2);" id="wp-students-count">Registered Students: 1</span>
                                <button type="button" id="wp-btn-all-annual" class="btn btn--outline" style="font-size:var(--fs-xs);padding:4px 10px;display:inline-flex;align-items:center;gap:4px;"><?php echo am_icon( 'zap' ); ?> Set All to Default Plan</button>
                            </div>

                            <div id="wp-students-list" style="display:flex;flex-direction:column;gap:var(--sp-4);margin-bottom:var(--sp-4);">
                                <!-- Students injected via JS -->
                            </div>

                            <button type="button" id="wp-btn-add-student" class="btn btn--outline" style="width:100%;border-style:dashed;margin-bottom:var(--sp-6);">
                                + Add Another Student
                            </button>

                            <!-- Institutional Summary Banner -->
                            <div style="background:var(--clr-accent-lt);border:1px solid var(--clr-accent-border);border-radius:var(--radius);padding:var(--sp-4) var(--sp-6);display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--sp-6);">
                                <div>
                                    <span style="font-size:var(--fs-xs);font-weight:700;color:var(--clr-accent-dk);">Batch Total</span>
                                    <div id="wp-inst-calc-desc" style="font-size:var(--fs-sm);color:var(--clr-text-2);">1 Union Copy + 1 Student = 2 Copies</div>
                                </div>
                                <div id="wp-inst-calc-total" style="font-size:var(--fs-2xl);font-weight:800;color:var(--clr-accent);">₹2,400</div>
                            </div>
                        </div>

                        <div style="display:flex;justify-content:space-between;padding-top:var(--sp-6);border-top:1px solid var(--clr-border);">
                            <button type="button" class="btn btn--outline" id="btn-back-to-2">← Back</button>
                            <button type="button" class="btn btn--primary" id="btn-goto-step-4">Next: Review &amp; Submit →</button>
                        </div>
                    </div>

                    <!-- ═══════════════════════════════════════════════════════ -->
                    <!-- STEP 4: REVIEW & PAYMENT                                -->
                    <!-- ═══════════════════════════════════════════════════════ -->
                    <div class="am-step-view" id="view-step-4" style="display:none;">
                        <div style="margin-bottom:var(--sp-5);">
                            <h2 style="font-size:var(--fs-xl);font-weight:800;color:var(--clr-text);">Review &amp; Payment Verification</h2>
                            <p style="font-size:var(--fs-sm);color:var(--clr-text-3);">Verify your dispatch details and enter your payment UTR reference.</p>
                        </div>

                        <!-- Review Delivery -->
                        <div style="border:1px solid var(--clr-border);border-radius:var(--radius);overflow:hidden;margin-bottom:var(--sp-5);">
                            <div style="background:#fafaf8;padding:var(--sp-3) var(--sp-5);border-bottom:1px solid var(--clr-border);display:flex;align-items:center;justify-content:space-between;">
                                <strong style="font-size:var(--fs-xs);text-transform:uppercase;letter-spacing:0.04em;display:inline-flex;align-items:center;gap:6px;"><?php echo am_icon( 'map-pin' ); ?> Delivery Summary</strong>
                                <a href="javascript:void(0)" id="link-edit-step-2" style="font-size:var(--fs-xs);color:var(--clr-accent);font-weight:600;">Edit</a>
                            </div>
                            <div style="padding:var(--sp-4) var(--sp-5);font-size:var(--fs-sm);" id="wp-review-delivery-content">
                                <!-- Injected via JS -->
                            </div>
                        </div>

                        <!-- Review Plans -->
                        <div style="border:1px solid var(--clr-border);border-radius:var(--radius);overflow:hidden;margin-bottom:var(--sp-6);">
                            <div style="background:#fafaf8;padding:var(--sp-3) var(--sp-5);border-bottom:1px solid var(--clr-border);display:flex;align-items:center;justify-content:space-between;">
                                <strong style="font-size:var(--fs-xs);text-transform:uppercase;letter-spacing:0.04em;display:inline-flex;align-items:center;gap:6px;"><?php echo am_icon( 'book' ); ?> Subscription Roster &amp; Pricing</strong>
                                <a href="javascript:void(0)" id="link-edit-step-3" style="font-size:var(--fs-xs);color:var(--clr-accent);font-weight:600;">Edit</a>
                            </div>
                            <div style="padding:var(--sp-4) var(--sp-5);" id="wp-review-plans-content">
                                <!-- Injected via JS -->
                            </div>
                        </div>

                        <!-- Payment UTR Box -->
                        <div style="border:1px solid var(--clr-border);border-radius:var(--radius);padding:var(--sp-5);background:#fff;margin-bottom:var(--sp-6);">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:var(--sp-4);">
                                <span style="display:inline-flex;color:var(--clr-accent);"><?php echo am_icon( 'credit-card' ); ?></span>
                                <div>
                                    <strong style="font-size:var(--fs-sm);display:block;">UPI / Bank Transfer Verification</strong>
                                    <span style="font-size:var(--fs-xs);color:var(--clr-text-3);">Pay using your UPI app, then enter your UTR reference below.</span>
                                </div>
                            </div>

                            <div class="am-payment-details">
                                <p><strong>Verified UPI ID:</strong> <code><?php echo esc_html( $upi_id ); ?></code></p>
                                <p class="am-form-hint">Use your own UPI app and verify the recipient name before transferring the amount. Payment is reviewed manually.</p>
                                <div class="am-form-group">
                                    <label for="wp-pay-ref">Transaction ID / UTR / Reference Number <span class="required">*</span></label>
                                    <input type="text" id="wp-pay-ref" name="payment_reference" required autocomplete="off">
                                    <div class="am-form-error" id="err-pay-ref" style="display:none;">Payment reference is required.</div>
                                </div>
                            </div>
                        </div>

                        <!-- Consent -->
                        <div style="margin-bottom:var(--sp-6);padding:var(--sp-4);background:#fafaf8;border:1px solid var(--clr-border);border-radius:var(--radius-sm);">
                            <label class="am-checkbox-label">
                                <input type="checkbox" id="wp-accept-terms" name="accept_terms" value="1" required>
                                <span>I confirm that the details and payment reference provided are authentic. I agree to the <a href="<?php echo esc_url( am_public_url( 'terms' ) ); ?>" target="_blank">Subscription Terms</a> and Delivery Policy. <span class="required">*</span></span>
                            </label>
                            <div class="am-form-error" id="err-accept-terms" style="display:none;margin-top:6px;">You must accept the terms before submitting.</div>
                        </div>

                        <!-- Honeypot -->
                        <div style="position:absolute;left:-9999px;" aria-hidden="true">
                            <label for="wp-sub-hp">Leave empty</label>
                            <input type="text" id="wp-sub-hp" name="am_hp" tabindex="-1" autocomplete="off">
                        </div>

                        <div style="display:flex;justify-content:space-between;padding-top:var(--sp-6);border-top:1px solid var(--clr-border);">
                            <button type="button" class="btn btn--outline" id="btn-back-to-3">← Back</button>
                            <button type="submit" class="btn btn--primary btn--lg" id="wp-submit-btn">
                                Submit Subscription Application
                            </button>
                        </div>
                    </div>

                </form>

            </div>
        </div>
    </div>

    <!-- Embedded Wizard Javascript Logic -->
    <script>
    (function() {
        'use strict';

        const PLAN_DATA = <?php echo wp_json_encode( $plans, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
        const DEFAULT_PLAN = <?php echo wp_json_encode( $selected_plan, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
        const defaultPrice = Number(PLAN_DATA[DEFAULT_PLAN].price);
        const escapeHTML = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
        
        const state = {
            step: 1,
            type: 'personal',
            personal: {
                name: '', phone: '', email: '', street: '', city: '', pincode: '',
                plan: DEFAULT_PLAN, planName: PLAN_DATA[DEFAULT_PLAN].name, price: defaultPrice, copies: 1
            },
            institution: {
                name: '', coord: '', phone: '', street: '', city: '', pincode: '',
                unionPlan: DEFAULT_PLAN, unionPrice: defaultPrice,
                students: [
                    { id: 1, name: '', classGrade: '', regNo: '', phone: '', plan: DEFAULT_PLAN, price: defaultPrice }
                ]
            }
        };

        // DOM elements
        const form = document.getElementById('am-wp-subscription-form');
        const stepperItems = document.querySelectorAll('#stepper .am-step-item');
        const views = {
            1: document.getElementById('view-step-1'),
            2: document.getElementById('view-step-2'),
            3: document.getElementById('view-step-3'),
            4: document.getElementById('view-step-4')
        };

        const optPersonal = document.getElementById('opt-personal');
        const optInstitution = document.getElementById('opt-institution');

        function setStep(s) {
            state.step = s;
            stepperItems.forEach(item => {
                const stepNum = parseInt(item.dataset.step, 10);
                item.style.opacity = stepNum === s ? '1' : (stepNum < s ? '0.9' : '0.5');
                const bubble = item.querySelector('.am-step-bubble');
                if (stepNum === s) {
                    bubble.style.background = 'var(--clr-accent)';
                    bubble.style.color = '#fff';
                } else if (stepNum < s) {
                    bubble.style.background = 'var(--clr-success, #15803d)';
                    bubble.style.color = '#fff';
                } else {
                    bubble.style.background = '#e5e5e3';
                    bubble.style.color = 'var(--clr-text-2)';
                }
            });

            Object.keys(views).forEach(k => {
                views[k].style.display = parseInt(k, 10) === s ? 'block' : 'none';
            });
            window.scrollTo({ top: document.querySelector('.am-wizard-card').offsetTop - 40, behavior: 'smooth' });
        }

        // Type selection
        function selectType(t) {
            state.type = t;
            optPersonal.setAttribute('aria-pressed', String(t === 'personal'));
            optInstitution.setAttribute('aria-pressed', String(t === 'institution'));
            document.querySelectorAll('#subview-personal-details input, #subview-personal-details textarea').forEach(el => el.disabled = t !== 'personal');
            document.querySelectorAll('#subview-institution-details input, #subview-institution-details textarea').forEach(el => el.disabled = t !== 'institution');
            document.getElementById('hidden_subscriber_type').value = t;
            if (t === 'personal') {
                optPersonal.style.border = '2px solid var(--clr-accent)';
                optPersonal.style.background = 'var(--clr-accent-lt)';
                optInstitution.style.border = '2px solid var(--clr-border)';
                optInstitution.style.background = 'var(--clr-surface)';

                document.getElementById('subview-personal-details').style.display = 'block';
                document.getElementById('subview-institution-details').style.display = 'none';
                document.getElementById('subview-personal-plans').style.display = 'block';
                document.getElementById('subview-institution-plans').style.display = 'none';
                document.getElementById('step-3-nav-title').textContent = 'Plan Selection';
            } else {
                optInstitution.style.border = '2px solid var(--clr-accent)';
                optInstitution.style.background = 'var(--clr-accent-lt)';
                optPersonal.style.border = '2px solid var(--clr-border)';
                optPersonal.style.background = 'var(--clr-surface)';

                document.getElementById('subview-personal-details').style.display = 'none';
                document.getElementById('subview-institution-details').style.display = 'block';
                document.getElementById('subview-personal-plans').style.display = 'none';
                document.getElementById('subview-institution-plans').style.display = 'block';
                document.getElementById('step-3-nav-title').textContent = 'Students & Plans';
            }
        }

        [optPersonal,optInstitution].forEach(el => el.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); el.click(); } }));
        optPersonal.addEventListener('click', () => selectType('personal'));
        optInstitution.addEventListener('click', () => selectType('institution'));

        document.getElementById('btn-goto-step-2').addEventListener('click', () => setStep(2));
        document.getElementById('btn-back-to-1').addEventListener('click', () => setStep(1));

        // Step 2 Validation
        document.getElementById('btn-goto-step-3').addEventListener('click', () => {
            let valid = true;
            if (state.type === 'personal') {
                const name = document.getElementById('wp-p-name');
                const phone = document.getElementById('wp-p-phone');
                const street = document.getElementById('wp-p-street');
                const city = document.getElementById('wp-p-city');
                const pincode = document.getElementById('wp-p-pincode');

                if (!name.value.trim()) { document.getElementById('err-p-name').style.display = 'block'; valid = false; } else { document.getElementById('err-p-name').style.display = 'none'; state.personal.name = name.value.trim(); }
                if (!phone.value.trim()) { document.getElementById('err-p-phone').style.display = 'block'; valid = false; } else { document.getElementById('err-p-phone').style.display = 'none'; state.personal.phone = phone.value.trim(); }
                if (!street.value.trim()) { document.getElementById('err-p-street').style.display = 'block'; valid = false; } else { document.getElementById('err-p-street').style.display = 'none'; state.personal.street = street.value.trim(); }
                if (!city.value.trim()) { document.getElementById('err-p-city').style.display = 'block'; valid = false; } else { document.getElementById('err-p-city').style.display = 'none'; state.personal.city = city.value.trim(); }
                if (!pincode.value.trim()) { document.getElementById('err-p-pincode').style.display = 'block'; valid = false; } else { document.getElementById('err-p-pincode').style.display = 'none'; state.personal.pincode = pincode.value.trim(); }
                state.personal.email = document.getElementById('wp-p-email').value.trim();
            } else {
                const instName = document.getElementById('wp-inst-name');
                const coord = document.getElementById('wp-inst-coord');
                const phone = document.getElementById('wp-inst-phone');
                const street = document.getElementById('wp-inst-street');
                const city = document.getElementById('wp-inst-city');
                const pincode = document.getElementById('wp-inst-pincode');

                if (!instName.value.trim()) { document.getElementById('err-inst-name').style.display = 'block'; valid = false; } else { document.getElementById('err-inst-name').style.display = 'none'; state.institution.name = instName.value.trim(); }
                if (!coord.value.trim()) { document.getElementById('err-inst-coord').style.display = 'block'; valid = false; } else { document.getElementById('err-inst-coord').style.display = 'none'; state.institution.coord = coord.value.trim(); }
                if (!phone.value.trim()) { document.getElementById('err-inst-phone').style.display = 'block'; valid = false; } else { document.getElementById('err-inst-phone').style.display = 'none'; state.institution.phone = phone.value.trim(); }
                if (!street.value.trim()) { document.getElementById('err-inst-street').style.display = 'block'; valid = false; } else { document.getElementById('err-inst-street').style.display = 'none'; state.institution.street = street.value.trim(); }
                if (!city.value.trim()) { document.getElementById('err-inst-city').style.display = 'block'; valid = false; } else { document.getElementById('err-inst-city').style.display = 'none'; state.institution.city = city.value.trim(); }
                if (!pincode.value.trim()) { document.getElementById('err-inst-pincode').style.display = 'block'; valid = false; } else { document.getElementById('err-inst-pincode').style.display = 'none'; state.institution.pincode = pincode.value.trim(); }

                if (valid) {
                    document.getElementById('wp-union-title').textContent = `${state.institution.coord} (${state.institution.name}) Copy`;
                    renderStudents();
                }
            }

            if (valid) { if (state.type === 'personal') updatePersonalPrice(); setStep(3); }
        });

        document.getElementById('btn-back-to-2').addEventListener('click', () => setStep(2));

        // Personal Plan Selector
        const planCards = document.querySelectorAll('.am-wp-plan-card');
        planCards.forEach(card => {
            card.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); card.click(); } });
            card.addEventListener('click', () => {
                planCards.forEach(c => {
                    c.style.border = '2px solid var(--clr-border)';
                    c.style.background = 'var(--clr-surface)';
                    c.classList.remove('is-selected'); c.setAttribute('aria-pressed', 'false');
                });
                card.style.border = '2px solid var(--clr-accent)';
                card.style.background = 'var(--clr-accent-lt)';
                card.classList.add('is-selected'); card.setAttribute('aria-pressed', 'true');

                state.personal.plan = card.dataset.plan;
                state.personal.planName = card.dataset.name;
                state.personal.price = Number(card.dataset.price);
                updatePersonalPrice();
            });
        });

        // Copies Counter
        const qtyInput = document.getElementById('wp-qty-input');
        document.getElementById('wp-qty-plus').addEventListener('click', () => {
            let v = parseInt(qtyInput.value, 10) || 1;
            qtyInput.value = ++v;
            state.personal.copies = v;
            updatePersonalPrice();
        });
        document.getElementById('wp-qty-minus').addEventListener('click', () => {
            let v = parseInt(qtyInput.value, 10) || 1;
            if (v > 1) {
                qtyInput.value = --v;
                state.personal.copies = v;
                updatePersonalPrice();
            }
        });

        function updatePersonalPrice() {
            const total = state.personal.price * state.personal.copies;
            document.getElementById('wp-p-calc-desc').textContent = `${state.personal.planName} × ${state.personal.copies} ${state.personal.copies > 1 ? 'copies' : 'copy'}`;
            document.getElementById('wp-p-calc-total').textContent = `₹${total.toLocaleString('en-IN')}`;
            document.getElementById('hidden_plan_slug').value = state.personal.plan;
            document.getElementById('hidden_copy_quantity').value = state.personal.copies;
            document.getElementById('hidden_agreed_amount').value = total;
        }

        // Institution Student Repeater
        const studentsContainer = document.getElementById('wp-students-list');
        const unionPlanSelect = document.getElementById('wp-union-plan');
        let nextStudentId = 2;

        unionPlanSelect.addEventListener('change', (e) => {
            const selectedOpt = unionPlanSelect.options[unionPlanSelect.selectedIndex];
            state.institution.unionPlan = e.target.value;
            state.institution.unionPrice = Number(selectedOpt.dataset.price);
            updateInstitutionTotal();
        });

        function renderStudents() {
            studentsContainer.innerHTML = '';
            state.institution.students.forEach((s, idx) => {
                const card = document.createElement('div');
                card.style.background = 'var(--clr-surface)';
                card.style.border = '1px solid var(--clr-border)';
                card.style.borderRadius = 'var(--radius)';
                card.style.padding = 'var(--sp-4)';

                let planOptions = '';
                Object.keys(PLAN_DATA).forEach(k => {
                    const pl = PLAN_DATA[k];
                    planOptions += `<option value="${escapeHTML(k)}" ${s.plan === k ? 'selected' : ''}>${escapeHTML(pl.name)} (₹${pl.price})</option>`;
                });

                card.innerHTML = `
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:var(--sp-3);padding-bottom:var(--sp-2);border-bottom:1px solid var(--clr-border);">
                        <strong style="font-size:var(--fs-xs);color:var(--clr-accent);text-transform:uppercase;display:inline-flex;align-items:center;gap:6px;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg> Student #${idx + 1}</strong>
                        ${state.institution.students.length > 1 ? `<button type="button" class="btn-remove-student" data-id="${s.id}" style="background:none;border:none;color:#dc2626;font-size:12px;cursor:pointer;display:inline-flex;align-items:center;gap:4px;"><svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Remove</button>` : ''}
                    </div>
                    <div style="display:grid;grid-template-columns:1.5fr 1fr 1fr 1.2fr;gap:var(--sp-3);">
                        <div class="am-form-group" style="margin-bottom:0;">
                            <label style="font-size:11px;">Name *</label>
                            <input type="text" class="st-name" value="${escapeHTML(s.name)}" placeholder="Student name" style="font-size:13px;padding:6px 10px;">
                        </div>
                        <div class="am-form-group" style="margin-bottom:0;">
                            <label style="font-size:11px;">Class / Dept *</label>
                            <input type="text" class="st-class" value="${escapeHTML(s.classGrade)}" placeholder="Class / Grade" style="font-size:13px;padding:6px 10px;">
                        </div>
                        <div class="am-form-group" style="margin-bottom:0;">
                            <label style="font-size:11px;">ID / Reg No *</label>
                            <input type="text" class="st-reg" value="${escapeHTML(s.regNo)}" placeholder="Reg No" style="font-size:13px;padding:6px 10px;">
                        </div>
                        <div class="am-form-group" style="margin-bottom:0;">
                            <label style="font-size:11px;">Plan</label>
                            <select class="st-plan" style="font-size:13px;padding:6px 10px;border:1px solid var(--clr-border);border-radius:var(--radius-sm);width:100%;">
                                ${planOptions}
                            </select>
                        </div>
                    </div>
                `;

                // Bind inputs
                card.querySelector('.st-name').addEventListener('input', (e) => { s.name = e.target.value; });
                card.querySelector('.st-class').addEventListener('input', (e) => { s.classGrade = e.target.value; });
                card.querySelector('.st-reg').addEventListener('input', (e) => { s.regNo = e.target.value; });
                card.querySelector('.st-plan').addEventListener('change', (e) => {
                    s.plan = e.target.value;
                    s.price = PLAN_DATA[e.target.value] ? PLAN_DATA[e.target.value].price : defaultPrice;
                    updateInstitutionTotal();
                });

                const rem = card.querySelector('.btn-remove-student');
                if (rem) {
                    rem.addEventListener('click', () => {
                        state.institution.students = state.institution.students.filter(item => item.id !== s.id);
                        renderStudents();
                        updateInstitutionTotal();
                    });
                }

                studentsContainer.appendChild(card);
            });

            document.getElementById('wp-students-count').textContent = `Registered Students: ${state.institution.students.length}`;
            updateInstitutionTotal();
        }

        document.getElementById('wp-btn-add-student').addEventListener('click', () => {
            state.institution.students.push({
                id: nextStudentId++,
                name: '',
                classGrade: '',
                regNo: '',
                phone: '',
                plan: DEFAULT_PLAN,
                price: defaultPrice
            });
            renderStudents();
        });

        document.getElementById('wp-btn-all-annual').addEventListener('click', () => {
            unionPlanSelect.value = DEFAULT_PLAN;
            state.institution.unionPlan = DEFAULT_PLAN;
            state.institution.unionPrice = defaultPrice;
            state.institution.students.forEach(s => {
                s.plan = DEFAULT_PLAN;
                s.price = defaultPrice;
            });
            renderStudents();
        });

        function updateInstitutionTotal() {
            const studentSum = state.institution.students.reduce((acc, s) => acc + Number(s.price ?? defaultPrice), 0);
            const total = state.institution.unionPrice + studentSum;
            const copies = 1 + state.institution.students.length;

            document.getElementById('wp-inst-calc-desc').textContent = `1 Union Copy + ${state.institution.students.length} Student${state.institution.students.length > 1 ? 's' : ''} = ${copies} Copies`;
            document.getElementById('wp-inst-calc-total').textContent = `₹${total.toLocaleString('en-IN')}`;
            document.getElementById('hidden_copy_quantity').value = copies;
            document.getElementById('hidden_agreed_amount').value = total;
            document.getElementById('hidden_plan_slug').value = state.institution.unionPlan;
            document.getElementById('hidden_students_json').value = JSON.stringify(state.institution.students);
        }

        // Step 3 to Step 4
        document.getElementById('btn-goto-step-4').addEventListener('click', () => {
            if (state.type === 'institution') {
                let valid = true;
                state.institution.students.forEach(s => {
                    if (!s.name.trim() || !s.classGrade.trim() || !s.regNo.trim()) valid = false;
                });
                if (!valid) {
                    alert('Please enter Name, Class, and Registration number for all added students.');
                    return;
                }
            }

            if (state.type === 'personal') updatePersonalPrice(); else updateInstitutionTotal();
            populateReview();
            setStep(4);
        });

        document.getElementById('btn-back-to-3').addEventListener('click', () => setStep(3));
        document.getElementById('link-edit-step-2').addEventListener('click', () => setStep(2));
        document.getElementById('link-edit-step-3').addEventListener('click', () => setStep(3));

        function populateReview() {
            const deliveryBox = document.getElementById('wp-review-delivery-content');
            const plansBox = document.getElementById('wp-review-plans-content');

            if (state.type === 'personal') {
                deliveryBox.innerHTML = `
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-3);">
                        <div><strong>Subscriber:</strong> ${escapeHTML(state.personal.name)}</div>
                        <div><strong>Phone:</strong> ${escapeHTML(state.personal.phone)}</div>
                        <div style="grid-column:1/-1;"><strong>Delivery Address:</strong> ${escapeHTML(state.personal.street)}, ${escapeHTML(state.personal.city)} - ${escapeHTML(state.personal.pincode)}</div>
                    </div>
                `;

                const total = state.personal.price * state.personal.copies;
                plansBox.innerHTML = `
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:var(--sp-2) 0;border-bottom:1px solid var(--clr-border);">
                        <div>
                            <strong>${escapeHTML(state.personal.planName)}</strong>
                            <div style="font-size:var(--fs-xs);color:var(--clr-text-3);">Quantity: ${state.personal.copies} ${state.personal.copies > 1 ? 'copies' : 'copy'}</div>
                        </div>
                        <strong style="color:var(--clr-accent);">₹${total.toLocaleString('en-IN')}</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding-top:var(--sp-4);">
                        <strong style="font-size:var(--fs-base);">Grand Total Payable</strong>
                        <strong style="font-size:var(--fs-xl);color:var(--clr-accent);">₹${total.toLocaleString('en-IN')}</strong>
                    </div>
                `;
                document.getElementById('wp-submit-btn').textContent = `Submit application • ₹${total.toLocaleString('en-IN')}`;
            } else {
                deliveryBox.innerHTML = `
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-3);">
                        <div><strong>Institution:</strong> ${escapeHTML(state.institution.name)}</div>
                        <div><strong>Coordinator:</strong> ${escapeHTML(state.institution.coord)} (${escapeHTML(state.institution.phone)})</div>
                        <div style="grid-column:1/-1;"><strong>Central Campus Address:</strong> ${escapeHTML(state.institution.street)}, ${escapeHTML(state.institution.city)} - ${escapeHTML(state.institution.pincode)}</div>
                    </div>
                `;

                const studentSum = state.institution.students.reduce((acc, s) => acc + Number(s.price ?? defaultPrice), 0);
                const total = state.institution.unionPrice + studentSum;

                let rows = `
                    <tr style="border-bottom:1px solid var(--clr-border);">
                        <td style="padding:8px 4px;"><strong>Union / Library Copy</strong></td>
                        <td style="padding:8px 4px;">Central Office</td>
                        <td style="padding:8px 4px;">—</td>
                        <td style="padding:8px 4px;text-align:right;">₹${state.institution.unionPrice}</td>
                    </tr>
                `;
                state.institution.students.forEach(s => {
                    rows += `
                        <tr style="border-bottom:1px solid var(--clr-border);">
                            <td style="padding:8px 4px;"><strong>${escapeHTML(s.name)}</strong></td>
                            <td style="padding:8px 4px;">${escapeHTML(s.classGrade)}</td>
                            <td style="padding:8px 4px;">${escapeHTML(s.regNo)}</td>
                            <td style="padding:8px 4px;text-align:right;">₹${s.price ?? defaultPrice}</td>
                        </tr>
                    `;
                });

                plansBox.innerHTML = `
                    <table style="width:100%;font-size:var(--fs-xs);border-collapse:collapse;margin-bottom:var(--sp-4);">
                        <thead>
                            <tr style="border-bottom:2px solid var(--clr-border);text-align:left;color:var(--clr-text-3);">
                                <th style="padding:6px 4px;">Recipient</th>
                                <th style="padding:6px 4px;">Class</th>
                                <th style="padding:6px 4px;">ID / Reg</th>
                                <th style="padding:6px 4px;text-align:right;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>${rows}</tbody>
                    </table>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding-top:var(--sp-3);border-top:2px solid var(--clr-border);">
                        <div>
                            <strong style="font-size:var(--fs-base);">Batch Total (${1 + state.institution.students.length} Copies)</strong>
                            <div style="font-size:var(--fs-xs);color:var(--clr-text-3);">Dispatched together to single central campus address</div>
                        </div>
                        <strong style="font-size:var(--fs-xl);color:var(--clr-accent);">₹${total.toLocaleString('en-IN')}</strong>
                    </div>
                `;
                document.getElementById('wp-submit-btn').textContent = `Submit batch • ₹${total.toLocaleString('en-IN')}`;
            }
        }

        selectType('personal');
        updatePersonalPrice();
        // Form Submit check
        form.addEventListener('submit', (e) => {
            const payRef = document.getElementById('wp-pay-ref');
            const acceptTerms = document.getElementById('wp-accept-terms');
            let valid = true;

            if (!payRef.value.trim()) {
                document.getElementById('err-pay-ref').style.display = 'block';
                valid = false;
            } else {
                document.getElementById('err-pay-ref').style.display = 'none';
            }

            if (!acceptTerms.checked) {
                document.getElementById('err-accept-terms').style.display = 'block';
                valid = false;
            } else {
                document.getElementById('err-accept-terms').style.display = 'none';
            }

            if (!valid) {
                e.preventDefault();
                return;
            }

            document.getElementById('wp-submit-btn').disabled = true;
            document.getElementById('wp-submit-btn').textContent = 'Submitting Application...';
        });

    })();
    </script>

    <?php endif; // end submission_ref ?>

</div><!-- /.am-subscription-page -->

<?php get_footer(); ?>

