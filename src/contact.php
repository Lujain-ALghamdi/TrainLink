<?php
session_start();
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send'])) {
    // In a real app, save to DB or send email
    $message = "Your message has been sent successfully!";
    $messageType = "success";
}

include 'includes/header.php';
?>

<section class="tl-pagehead">
    <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:420px;height:420px;top:-210px;left:-110px;opacity:.3;"></span>
    <div class="tl-container">
        <h1>Contact Us</h1>
        <p class="tl-pagehead__crumb"><a href="index.php">Home</a> <i class="fa fa-angle-right" aria-hidden="true"></i> Contact</p>
    </div>
</section>

<section class="tl-section tl-bg-mesh">
    <div class="tl-container">
        <div style="display:grid;grid-template-columns:0.9fr 1.1fr;gap:2.5rem;align-items:start;" class="tl-contact-grid">
            <div data-tl-reveal>
                <span class="tl-eyebrow">Get In Touch</span>
                <h2 class="tl-h2 tl-mt-2">We usually reply within one working day</h2>
                <p class="tl-text-muted tl-mt-2">Questions about registering an entity, supervising students or using the
                    platform? Send a message and the training unit will follow up.</p>

                <div class="tl-grid tl-gap tl-mt-4">
                    <div class="tl-card tl-flex tl-items-center tl-gap">
                        <div class="tl-card__icon"><i class="fa fa-map-marker-alt" aria-hidden="true"></i></div>
                        <div><strong>Location</strong><br><span class="tl-text-muted">Jeddah, Saudi Arabia</span></div>
                    </div>
                    <div class="tl-card tl-flex tl-items-center tl-gap">
                        <div class="tl-card__icon"><i class="fa fa-envelope" aria-hidden="true"></i></div>
                        <div><strong>Email</strong><br><a class="tl-link" href="mailto:info@trainlink.example">info@trainlink.example</a></div>
                    </div>
                </div>
            </div>

            <div class="tl-card" data-tl-reveal data-tl-delay="2">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>" role="alert"
                         data-tl-toast data-type="<?php echo htmlspecialchars($messageType); ?>" data-title="Message sent">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form id="contactForm" method="POST" action="contact.php">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                        <div class="tl-field">
                            <label class="tl-label" for="cf-name">Name <span class="tl-req">*</span></label>
                            <input class="tl-input" id="cf-name" name="name" type="text" required>
                        </div>
                        <div class="tl-field">
                            <label class="tl-label" for="cf-email">Email <span class="tl-req">*</span></label>
                            <input class="tl-input" id="cf-email" name="email" type="email" required>
                        </div>
                    </div>
                    <div class="tl-field">
                        <label class="tl-label" for="cf-title">Subject <span class="tl-req">*</span></label>
                        <input class="tl-input" id="cf-title" name="title" type="text" required>
                    </div>
                    <div class="tl-field">
                        <label class="tl-label" for="cf-message">Message <span class="tl-req">*</span></label>
                        <textarea class="tl-textarea" id="cf-message" name="message" rows="6" required></textarea>
                    </div>
                    <button type="submit" name="send" class="tl-btn tl-btn--primary tl-btn--lg">
                        Send message <i class="fa fa-paper-plane" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<style>
    @media (max-width: 860px) { .tl-contact-grid { grid-template-columns: 1fr !important; } }
</style>

<?php include 'includes/footer.php'; ?>
