<?php
/**
 * Live Chat Widget v2 — Modern Floating Support
 * - Multi-view: Home / Options / Contact Form
 * - Typing indicator animation
 * - Quick reply chips
 * - Unread badge + pulse
 * - Better mobile layout
 * - Dark mode
 * - Configurable options
 */

// ============================================================
// CONFIG
// ============================================================
$chatPhone        = '919876543210';                    // WhatsApp, no +
$chatEmail        = 'support@workportal.local';
$chatHours        = 'Mon-Fri, 9 AM - 6 PM';
$chatTeamName     = 'Support Team';
$chatStatus       = 'Online now';
$chatWelcome      = "👋 Hi! How can we help you today?";
$chatBrandInitial = 'S';                               // Avatar letter
$chatShowForm     = true;                              // show inline contact form?
$chatDelay        = 30000;                             // ms before pulse (30s)
?>

<!-- ============================================================
     LIVE CHAT WIDGET
     ============================================================ -->
<div class="lcw" id="lcwRoot" data-pulse-delay="<?= (int)$chatDelay ?>">

    <!-- ============ CHAT PANEL ============ -->
    <div class="lcw-panel" id="lcwPanel" role="dialog" aria-label="Live support chat">

        <!-- Header -->
        <div class="lcw-header">
            <div class="lcw-header-bg"></div>
            <div class="lcw-header-content">
                <div class="lcw-avatar">
                    <span><?= htmlspecialchars($chatBrandInitial) ?></span>
                    <i class="lcw-online-dot"></i>
                </div>
                <div class="lcw-header-info">
                    <div class="lcw-title"><?= htmlspecialchars($chatTeamName) ?></div>
                    <div class="lcw-status">
                        <i class="lcw-pulse-dot"></i>
                        <?= htmlspecialchars($chatStatus) ?>
                    </div>
                </div>
                <div class="lcw-header-actions">
                    <button type="button" class="lcw-icon-btn" data-chat-action="sound" id="lcwSoundBtn" title="Toggle sound">
                        <i class="bi bi-volume-up-fill"></i>
                    </button>
                    <button type="button" class="lcw-icon-btn" data-chat-action="minimize" title="Close">
                        <i class="bi bi-dash-lg"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Body (multi-view) -->
        <div class="lcw-body" id="lcwBody">

            <!-- ========== VIEW: HOME ========== -->
            <div class="lcw-view lcw-view-home active" id="lcwViewHome">

                <!-- Bot message -->
                <div class="lcw-msg">
                    <div class="lcw-msg-avatar">
                        <i class="bi bi-headset"></i>
                    </div>
                    <div class="lcw-msg-content">
                        <div class="lcw-msg-bubble" id="lcwWelcomeText"><?= htmlspecialchars($chatWelcome) ?></div>
                        <div class="lcw-msg-time">Just now</div>
                    </div>
                </div>

                <!-- Quick chips -->
                <div class="lcw-chips">
                    <button type="button" class="lcw-chip" data-chat-message="Pricing enquiry">
                        <i class="bi bi-currency-rupee"></i> Pricing
                    </button>
                    <button type="button" class="lcw-chip" data-chat-message="Technical issue">
                        <i class="bi bi-bug-fill"></i> Bug / Issue
                    </button>
                    <button type="button" class="lcw-chip" data-chat-message="Feature request">
                        <i class="bi bi-lightbulb-fill"></i> Feature
                    </button>
                    <button type="button" class="lcw-chip" data-chat-message="Other">
                        <i class="bi bi-three-dots"></i> Other
                    </button>
                </div>

                <!-- User's echoed message + bot reply -->
                <div class="lcw-dynamic" id="lcwDynamic"></div>

                <!-- Options -->
                <div class="lcw-section-label">
                    <span>Reach us instantly</span>
                </div>

                <div class="lcw-options">
                    <a href="https://wa.me/<?= htmlspecialchars($chatPhone) ?>?text=Hi!%20I%20need%20help%20with%20Work%20Portal"
                       target="_blank" rel="noopener" class="lcw-option lcw-option-wa">
                        <div class="lcw-option-icon">
                            <i class="bi bi-whatsapp"></i>
                        </div>
                        <div class="lcw-option-body">
                            <div class="lcw-option-title">WhatsApp</div>
                            <div class="lcw-option-sub">Instant reply • Usually within 5 min</div>
                        </div>
                        <i class="bi bi-arrow-right lcw-option-arrow"></i>
                    </a>

                    <a href="mailto:<?= htmlspecialchars($chatEmail) ?>?subject=Support%20Query"
                       class="lcw-option lcw-option-mail">
                        <div class="lcw-option-icon">
                            <i class="bi bi-envelope-fill"></i>
                        </div>
                        <div class="lcw-option-body">
                            <div class="lcw-option-title">Email</div>
                            <div class="lcw-option-sub"><?= htmlspecialchars($chatEmail) ?></div>
                        </div>
                        <i class="bi bi-arrow-right lcw-option-arrow"></i>
                    </a>

                    <a href="tel:+<?= htmlspecialchars($chatPhone) ?>" class="lcw-option lcw-option-call">
                        <div class="lcw-option-icon">
                            <i class="bi bi-telephone-fill"></i>
                        </div>
                        <div class="lcw-option-body">
                            <div class="lcw-option-title">Call Us</div>
                            <div class="lcw-option-sub">Direct line during business hours</div>
                        </div>
                        <i class="bi bi-arrow-right lcw-option-arrow"></i>
                    </a>

                    <a href="faq.php" class="lcw-option lcw-option-faq">
                        <div class="lcw-option-icon">
                            <i class="bi bi-patch-question-fill"></i>
                        </div>
                        <div class="lcw-option-body">
                            <div class="lcw-option-title">FAQ</div>
                            <div class="lcw-option-sub">Quick answers to common questions</div>
                        </div>
                        <i class="bi bi-arrow-right lcw-option-arrow"></i>
                    </a>

                    <?php if ($chatShowForm): ?>
                    <button type="button" class="lcw-option lcw-option-form" data-chat-view="form">
                        <div class="lcw-option-icon">
                            <i class="bi bi-chat-square-text-fill"></i>
                        </div>
                        <div class="lcw-option-body">
                            <div class="lcw-option-title">Send a Message</div>
                            <div class="lcw-option-sub">Fill a quick form — we'll reply soon</div>
                        </div>
                        <i class="bi bi-arrow-right lcw-option-arrow"></i>
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ========== VIEW: CONTACT FORM ========== -->
            <?php if ($chatShowForm): ?>
            <div class="lcw-view lcw-view-form" id="lcwViewForm">

                <button type="button" class="lcw-back-btn" data-chat-view="home">
                    <i class="bi bi-arrow-left"></i> Back
                </button>

                <div class="lcw-form-head">
                    <div class="lcw-form-emoji">📝</div>
                    <div class="lcw-form-title">Send us a message</div>
                    <div class="lcw-form-sub">We typically reply within a few hours</div>
                </div>

                <form id="lcwForm">
                    <div class="lcw-field">
                        <label>Your Name</label>
                        <input type="text" name="name" required placeholder="e.g. Rahul Sharma" autocomplete="name">
                    </div>
                    <div class="lcw-field">
                        <label>Email</label>
                        <input type="email" name="email" required placeholder="you@example.com" autocomplete="email">
                    </div>
                    <div class="lcw-field">
                        <label>Subject</label>
                        <input type="text" name="subject" required placeholder="How can we help?">
                    </div>
                    <div class="lcw-field">
                        <label>Message</label>
                        <textarea name="message" rows="4" required placeholder="Tell us more..."></textarea>
                    </div>
                    <button type="submit" class="lcw-submit" id="lcwSubmitBtn">
                        <i class="bi bi-send-fill"></i> Send Message
                    </button>
                    <p class="lcw-form-note">
                        <i class="bi bi-shield-check"></i> We respect your privacy
                    </p>
                </form>
            </div>
            <?php endif; ?>

        </div>

        <!-- Footer -->
        <div class="lcw-footer">
            <i class="bi bi-clock-history"></i>
            <span><?= htmlspecialchars($chatHours) ?></span>
            <span class="lcw-footer-divider">•</span>
            <a href="contact.php" class="lcw-footer-link">Full Contact Page</a>
        </div>
    </div>

    <!-- ============ FLOATING BUTTON ============ -->
    <button type="button"
            class="lcw-fab"
            id="lcwFab"
            data-chat-action="toggle"
            aria-label="Open live chat">
        <span class="lcw-fab-inner">
            <i class="bi bi-chat-dots-fill lcw-fab-icon-open"></i>
            <i class="bi bi-x-lg lcw-fab-icon-close"></i>
        </span>
        <span class="lcw-fab-ring"></span>
        <span class="lcw-badge" id="lcwBadge">1</span>
    </button>
</div>

<link rel="stylesheet" href="/work-portal/public/assets/css/live-chat.css?v=2">

<script src="/work-portal/public/assets/js/live-chat.js?v=1"></script>