<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
initLanguage();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $message = trim($_POST['message']);
    
    if (empty($name) || empty($email) || empty($message)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $message]);
        $success = "Your message has been received. I'll get back to you soon!";
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?? 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hire Me - ASANTE-ESHUN NIMAKO NANA | Software Engineer</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .portfolio-container { max-width: 1100px; margin: 40px auto; }
        .profile-section { display: flex; gap: 40px; flex-wrap: wrap; align-items: center; margin-bottom: 40px; }
        .profile-icon { width: 180px; height: 180px; background: linear-gradient(135deg, #6c63ff, #8b82ff); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 72px; color: white; box-shadow: 0 10px 25px rgba(108,99,255,0.3); }
        .services-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 25px; margin: 30px 0; }
        .service-card { background: rgba(255,255,255,0.05); border-radius: 24px; padding: 25px 20px; text-align: center; transition: 0.2s; }
        .service-card:hover { transform: translateY(-5px); background: rgba(255,255,255,0.1); }
        .service-card i { font-size: 42px; color: #6c63ff; margin-bottom: 15px; }
        .service-card h3 { color: #fff; margin-bottom: 10px; font-size: 18px; }
        .contact-form { max-width: 600px; margin: 40px auto 0; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #fff; }
        input, textarea {
            width: 100%;
            padding: 12px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 16px;
            color: #fff;
        }
        .btn-submit {
            background: #6c63ff;
            color: white;
            padding: 12px 28px;
            border: none;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
        }
        .alert-success { background: rgba(46,204,113,0.2); border-left: 4px solid #2ecc71; padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; color: #a9dfbf; }
        .alert-error { background: rgba(231,76,60,0.2); border-left: 4px solid #e74c3c; padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; color: #f5b7b1; }
        .social-links { display: flex; gap: 20px; justify-content: center; margin-top: 30px; flex-wrap: wrap; }
        .social-links a { color: white; font-size: 28px; transition: 0.2s; }
        .social-links a:hover { color: #6c63ff; transform: translateY(-3px); }
        .badge-icon { background: rgba(108,99,255,0.2); padding: 6px 12px; border-radius: 40px; font-size: 14px; margin: 5px; display: inline-block; }
    </style>
</head>
<body>
    <header class="glass-header">
        <div class="container">
            <div class="logo"><i class="fas fa-music"></i> ConcertHub</div>
            <nav>
                <a href="index.php"><?= __('home') ?></a>
                <a href="about.php">About</a>
                <a href="portfolio.php" class="active">Portfolio / Hire Me</a>
                <?php if (isLoggedIn()): ?>
                    <a href="my-bookings.php"><?= __('my_tickets') ?></a>
                    <a href="logout.php"><?= __('logout') ?> (<?= sanitize($_SESSION['user_name']) ?>)</a>
                    <?php if (isAdmin()): ?>
                        <a href="admin/dashboard.php" class="admin-link"><i class="fas fa-crown"></i> <?= __('admin') ?></a>
                    <?php endif; ?>
                    <a href="organizer/register.php" class="organizer-link"><i class="fas fa-calendar-plus"></i> <?= __('become_organizer') ?></a>
                <?php else: ?>
                    <a href="login.php"><?= __('login') ?></a>
                    <a href="register.php"><?= __('register') ?></a>
                    <a href="organizer/register.php" class="organizer-link"><i class="fas fa-calendar-plus"></i> <?= __('become_organizer') ?></a>
                    <a href="admin/login.php" class="admin-link"><i class="fas fa-user-shield"></i> <?= __('admin') ?></a>
                <?php endif; ?>
                <a href="feedback.php"><i class="fas fa-comment-dots"></i> Feedback</a>
                <form method="POST" style="display: inline-block; margin-left: 15px;">
                    <select name="lang" onchange="this.form.submit()" style="background: rgba(255,255,255,0.2); border: none; color: white; padding: 6px 12px; border-radius: 20px;">
                        <option value="en" <?= ($_SESSION['lang'] ?? 'en') == 'en' ? 'selected' : '' ?>>English</option>
                        <option value="fr" <?= ($_SESSION['lang'] ?? 'en') == 'fr' ? 'selected' : '' ?>>Français</option>
                    </select>
                </form>
            </nav>
        </div>
    </header>

    <main>
        <div class="container portfolio-container">
            <div class="glass-card" style="padding: 35px;">
                <div class="profile-section">
                    <div class="profile-icon">
                        <i class="fas fa-user-astronaut"></i>
                    </div>
                    <div>
                        <h1 style="margin-bottom: 10px;">ASANTE-ESHUN NIMAKO NANA</h1>
                        <div style="margin-bottom: 10px;">
                            <span class="badge-icon"><i class="fas fa-code"></i> Software Engineer</span>
                            <span class="badge-icon"><i class="fab fa-react"></i> Full‑Stack Developer</span>
                            <span class="badge-icon"><i class="fas fa-pencil-ruler"></i> UI/UX Designer</span>
                            <span class="badge-icon"><i class="fas fa-microchip"></i> System Engineer</span>
                        </div>
                        <p style="font-size: 18px; line-height: 1.5;">I’m a passionate <strong>Software Engineer & Full‑Stack Developer</strong> who turns ideas into powerful digital solutions. With expertise in web development, system architecture, and UI/UX design, I build custom platforms that are fast, secure, and a joy to use. I love solving real‑world problems with code – from complex booking systems to elegant business tools. Currently based in Accra, Ghana, and available for freelance projects worldwide.</p>
                    </div>
                </div>

                <h2 style="margin-top: 30px;"><i class="fas fa-cogs"></i> What I Offer</h2>
                <div class="services-grid">
                    <div class="service-card">
                        <i class="fas fa-globe"></i>
                        <h3>Custom Websites</h3>
                        <p>Responsive, SEO‑friendly, high‑performance websites for businesses, events, and personal brands.</p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-shopping-cart"></i>
                        <h3>E‑commerce & Booking Systems</h3>
                        <p>Online stores, ticket platforms, appointment schedulers, and payment integrations.</p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-paintbrush"></i>
                        <h3>UI/UX Design</h3>
                        <p>Modern, intuitive interfaces that users love – from wireframes to pixel‑perfect designs.</p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-database"></i>
                        <h3>Web & System Applications</h3>
                        <p>Custom dashboards, inventory systems, CRM, and admin panels tailored to your needs.</p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <h3>Deployment & Maintenance</h3>
                        <p>Hosting setup, domain configuration, SSL, backups, and ongoing technical support.</p>
                    </div>
                    <div class="service-card">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <h3>Technical Consultation</h3>
                        <p>Advice on architecture, scaling, security, and best practices for your tech projects.</p>
                    </div>
                </div>

                <h2><i class="fas fa-comment-dots"></i> Let’s Work Together</h2>
                <p>Got a project in mind? Need a website, a custom system, or just want to brainstorm an idea? Drop me a message – I’ll reply within 24 hours.</p>
                
                <?php if ($success): ?>
                    <div class="alert-success">✅ <?= htmlspecialchars($success) ?></div>
                <?php elseif ($error): ?>
                    <div class="alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <div class="contact-form">
                    <form method="POST">
                        <div class="form-group">
                            <label>Your Name</label>
                            <input type="text" name="name" required>
                        </div>
                        <div class="form-group">
                            <label>Your Email</label>
                            <input type="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label>Your Message</label>
                            <textarea name="message" rows="5" required placeholder="Describe your project or idea..."></textarea>
                        </div>
                        <button type="submit" name="send_message" class="btn-submit"><i class="fas fa-paper-plane"></i> Send Message</button>
                    </form>
                </div>

                <div class="social-links">
                    <a href="https://wa.me/233540809403" target="_blank"><i class="fab fa-whatsapp"></i></a>
                    <a href="mailto:bigeshun11@gmail.com"><i class="fas fa-envelope"></i></a>
                    <a href="https://linkedin.com/in/big-eshun" target="_blank"><i class="fab fa-linkedin"></i></a>
                    <a href="https://instagram.com/eshun4l" target="_blank"><i class="fab fa-instagram"></i></a>
                    <a href="https://tiktok.com/@eshunnnn" target="_blank"><i class="fab fa-tiktok"></i></a>
                    <a href="https://snapchat.com/add/bigeshun11" target="_blank"><i class="fab fa-snapchat"></i></a>
                </div>
                <p style="text-align: center; margin-top: 20px; font-size: 14px; opacity: 0.7;"><i class="fas fa-map-marker-alt"></i> 📍 Accra‑Adenta, Ghana | Open for remote and local collaborations</p>
            </div>
        </div>
    </main>

    <footer class="glass-footer">
        <div class="container">
            <p>&copy; 2025 ConcertHub. <?= __('all_rights_reserved') ?></p>
            <button id="rate-us-btn" class="btn-rate" style="background: #6c63ff; color: white; border: none; padding: 8px 20px; border-radius: 40px; margin-top: 15px; cursor: pointer;">⭐ Rate ConcertHub</button>
        </div>
    </footer>
    <script src="js/cookie-consent.js"></script>
    <script src="js/rating-modal.js"></script>
    <script>
        document.getElementById('rate-us-btn')?.addEventListener('click', function() {
            localStorage.removeItem('concerthub_rated');
            createRatingModal();
        });
    </script>
</body>
</html>