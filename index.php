<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Healthcare Platform - Complete Landing</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/landingstyle.css?v=1.1">
</head>
<body>

    <section id="hero-section">
        <div class="app-screen reveal-section" style="background: linear-gradient(to bottom, rgba(5, 20, 40, 0.3), rgba(2, 10, 20, 0.8)), url('assets/images/image3.jpeg'); background-size: cover; background-position: center;">
            
            <div class="header-badge reveal-child">HEALTHCARE</div>

            <div class="content-area">
                <div class="glass-card reveal-child">
                    <h1 class="hero-title">DESIGNED FOR DOCTORS,<br>BUILT FOR PATIENTS.</h1>
                    <p class="hero-sub">Healthcare Simplified. Connected. Care</p>
                </div>
            </div>

            <div class="cta-container reveal-child">
                <button class="btn-start" onclick="goToLogin()">GET START</button>
            </div>
        </div>
    </section>

    <section id="dual-section">
        <div class="app-screen reveal-section" style="background: linear-gradient(to bottom, rgba(0, 0, 0, 0.6), rgba(0, 10, 20, 0.9)), url('assets/images/image2.jpeg'); background-size: cover; background-position: center;">
            <div class="header-title reveal-child">
                <h1>Designed For Doctor,<br>Built For Patients.</h1>
            </div>

            <div class="cards-container">
                <div class="info-card reveal-child">
                    <h2 class="card-heading">For Doctors:</h2>
                    <ul class="feature-list">
                        <li class="feature-item"><span class="feature-title">Smart Scheduling:</span><span class="feature-desc">Automated appointments and reduced no-shows.</span></li>
                        <li class="feature-item"><span class="feature-title">Patient History:</span><span class="feature-desc">Instant access to digital records and medical history.</span></li>
                        <li class="feature-item"><span class="feature-title">Prescription Management:</span><span class="feature-desc">Send e-prescriptions with a single click.</span></li>
                    </ul>
                </div>
                <div class="info-card reveal-child">
                    <h2 class="card-heading">For Patients:</h2>
                    <ul class="feature-list">
                        <li class="feature-item"><span class="feature-title">24/7 Booking:</span><span class="feature-desc">Book appointments anytime, anywhere.</span></li>
                        <li class="feature-item"><span class="feature-title">Health Dashboard:</span><span class="feature-desc">View your test results and upcoming visits.</span></li>
                        <li class="feature-item"><span class="feature-title">Reminders:</span><span class="feature-desc">Never miss a pill or an appointment again.</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section id="privacy-section">
        <div class="app-screen reveal-section active" style="background: linear-gradient(rgba(0, 5, 15, 0.5), rgba(0, 2, 10, 0.9)), url('assets/images/image1.jpeg'); background-size: cover; background-position: center;">
            <div class="container">
                <div class="title-pill reveal-child">YOUR PRIVACY IS OUR PRIORITY,</div>

                <div class="glass-card reveal-child">
                    <div class="content-text">
                        We understand that medical data is the most sensitive information you own. That's why we’ve built a fortress around your privacy. From military-grade encryption for your records to rigorous identity verification for every medical professional, we ensure that your health journey remains strictly between you and your doctor—and no one else.
                    </div>
                    <div class="circle-overlay">
                        <div class="stat-group">
                            <div class="stat-row"><span class="stat-number">10K</span><span class="stat-label">REGISTERED PATIENTS</span></div>
                            <div class="stat-row"><span class="stat-number">5+</span><span class="stat-label">YEARS EXPERIENCE DOCTORS</span></div>
                            <div class="stat-row"><span class="stat-number">3</span><span class="stat-label">SPECIALIST CATEGORIZE DOCTORS</span></div>
                            <div class="stat-row"><span class="stat-number">24/7</span><span class="stat-label">HRS SUPPORTING TEAM</span></div>
                        </div>
                    </div>
                </div>

                <div class="badges-container reveal-child">
                    <div class="badge-pill"><div class="icon-circle"><i class="fa-solid fa-check"></i></div><div class="badge-text"><span class="b-title">HLPAA</span><span class="b-sub">COMPLIANT</span></div></div>
                    <div class="badge-pill"><div class="icon-circle"><i class="fa-solid fa-check"></i></div><div class="badge-text"><span class="b-title">256-Bit SSL</span><span class="b-sub">SECURED</span></div></div>
                    <div class="badge-pill"><div class="icon-circle"><i class="fa-solid fa-check"></i></div><div class="badge-text"><span class="b-title">GDPR</span><span class="b-sub">READY</span></div></div>
                    <div class="badge-pill"><div class="icon-circle"><i class="fa-solid fa-check"></i></div><div class="badge-text"><span class="b-title">SLMC Standards</span><span class="b-sub">VERIFIED</span></div></div>
                </div>

                <div class="footer-arrow" onclick="document.getElementById('hero-section').scrollIntoView({behavior: 'smooth'})">
                    <i class="fa-solid fa-chevron-up"></i>
                </div>
            </div>
        </div>
    </section>

    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-top">
                <div class="contact-col">
                    <div class="contact-row"><i class="fa-solid fa-phone"></i> Contact Info</div>
                    <div class="contact-row"><i class="fa-regular fa-envelope"></i> Email : info@mywebsite.com</div>
                    <div class="contact-row"><i class="fa-solid fa-mobile-screen"></i> Phone : +94 77 123 4567</div>
                </div>
                <div class="system-col">
                    <div class="sys-head"><i class="fa-solid fa-gear"></i> System Version</div>
                    <div class="sys-row">Version : v1.0.0</div>
                    <div class="sys-row">Last Updated : 2026</div>
                </div>
            </div>
            <div class="footer-bottom">
                <div class="socials">
                    <i class="fa-brands fa-square-facebook"></i>
                    <i class="fa-brands fa-square-instagram"></i>
                    <i class="fa-brands fa-linkedin"></i>
                </div>
                <div class="copyright">
                    <i class="fa-regular fa-copyright"></i> Copyright 2026 | Powered by group G
                </div>
                <div class="privacy-link">
                    <a href="#">Privacy Policy</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="assets/landingscript.js"></script>

</body>
</html>