
<?php include 'inc/header.php'; require_once 'helpers/security.php'; ?>
    <section id="page-header" class="about-header contact-header">
        <h2>#Lets-talk</h2>
        <p>Lorem ipsum dolor sit amet.</p>
    </section>
    <section id="contact-header" class="section-p1">
        <div class="content-container">


            <div class="contact-content">
                <p class="header">GET IN TOUCH</p>
                <h3>Visit one of our agency locations or contact us today</h3>

                <h6>Head office: </h6>
                <div class="address-data">
                    <p>
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Head office 123 Main St New York, NY 10001</span>

                    </p>
                </div>
                
                <div class="address-data">
                    <p>
                        <i class="fas fa-phone-alt"></i>
                        <span>Contact@Example.com</span>
                    </p>
                </div>
                <div class="address-data">
                    <p>
                        <i class="fas fa-envelope"></i>
                        <span>Contact@Example.com</span>
                    </p>
                </div>
                <div class="address-data">
                    <p>
                        <i class="fas fa-clock"></i>
                        <span>Sat-Thus:</span>
                        <span>9 00 Am to 22 Pm</span>
                    </p>
                </div>

            </div>
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d110370.52192847416!2d31.082146167755113!3d30.177742629152906!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x801d300948b25925!2z2K3Yp9is2Kkg2K3ZhNmI2Kkg2YTYrtin2YXYp9iqINmIINmF2LPYqtmE2LLZhdin2Kog2KfZhNit2YTZiNmK2KfYqg!5e0!3m2!1sen!2seg!4v1655511400787!5m2!1sen!2seg"
                width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </section>


    <section id="contact-form" class="section-m1 section-p1">
        <?php include 'inc/errors.php'; include 'inc/success.php'; ?>
        <form action="handle/handleContact.php" method="POST">
            <?= csrfField() ?>
            <p class="header">Leave a Message</p>
            <h3>We love to hear from you</h3>
            <input type="text" name="name" placeholder="Your Name" required maxlength="100">
            <input type="email" name="email" placeholder="E-mail" required>
            <input type="text" name="subject" placeholder="Subject" required maxlength="190">
            <textarea name="message" placeholder="Your Message" required maxlength="5000"></textarea>
            <button type="submit" class="normal">Send</button>

        </form>
        <div class="people">
            <div>
                <img src="img/people/1.png" alt="people">
                <h6>Jhon Doe</h6>
                <p>senior markting manger</p>
                <p>Phone : <span>+20461568748</span></p>
                <p>email : <span>subject@example.com</span></p>
            </div>
            <div>
                <img src="img/people/2.png" alt="people">
                <h6>Jhon Doe</h6>
                <p>senior markting manger</p>
                <p>Phone : <span>+20461568748</span></p>
                <p>email : <span>subject@example.com</span></p>
            </div>
            <div>
                <img src="img/people/3.png" alt="people">
                <h6>Jhon Doe</h6>
                <p>senior markting manger</p>
                <p>Phone : <span>+20461568748</span></p>
                <p>email : <span>subject@example.com</span></p>
            </div>
        </div>
    </section>
<?php include 'inc/newsletter.php'; ?>
<?php include 'inc/footer.php' ?>