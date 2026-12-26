<?php require_once __DIR__ . '/../helpers/security.php'; ?>
<section id="newsletter" class="section-p1 section-m1">
    <div class="newstext">
        <h4>Sign Up For Newsletters</h4>
        <p>Get email updates about our latest shop and <span class="text-warning">special offers.</span></p>
    </div>
    <form class="form" action="handle/handleNewsletter.php" method="POST">
        <?= csrfField() ?>
        <input type="email" name="email" placeholder="Enter your email" required>
        <button type="submit" class="normal">Sign Up</button>
    </form>
</section>
