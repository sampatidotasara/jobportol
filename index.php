<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is already logged in
if(isset($_SESSION['user_type'])) {
    if($_SESSION['user_type'] == 'student') {
        header("Location: student.php");
        exit();
    } elseif($_SESSION['user_type'] == 'employer') {
        header("Location: employer.php");
        exit();
    } elseif($_SESSION['user_type'] == 'admin') {
        header("Location: admin.php");
        exit();
    }
}

// Display error/success messages if any
$message = '';
if(isset($_GET['error'])) {
    $message = '<div style="background: #ffebee; color: #c62828; padding: 10px; text-align: center; margin: 10px 0; border-radius: 5px;">' . htmlspecialchars($_GET['error']) . '</div>';
}
if(isset($_GET['success'])) {
    $message = '<div style="background: #e8f5e9; color: #2e7d32; padding: 10px; text-align: center; margin: 10px 0; border-radius: 5px;">' . htmlspecialchars($_GET['success']) . '</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>UDHOGIX Job Portal</title>

<style>
/* GLOBAL */
body {
  margin: 0;
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(to bottom right, #b3e5fc, #e1f5fe);
}

/* NAVBAR */
.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px 35px;
  background: rgba(255,255,255,0.6);
  border-bottom: 2px solid #0288d1;
  backdrop-filter: blur(10px);
  box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.logo {
  font-size: 26px;
  font-weight: bold;
  color: #01579b;
  letter-spacing: 1px;
  position: relative;
  overflow: hidden;
  cursor: pointer;
}

/* Shine for Logo */
.logo::after {
  content: "";
  position: absolute;
  top: 0;
  left: -100%;
  height: 100%;
  width: 100%;
  background: linear-gradient(120deg, transparent, rgba(255,255,255,0.9), transparent);
  animation: shine 2.5s infinite;
}

@keyframes shine {
  0% { left: -100%; }
  50% { left: 100%; }
  100% { left: 100%; }
}

/* NAV ITEMS */
.nav-right {
  display: flex;
  align-items: center;
  gap: 35px;
}

.nav-item {
  position: relative;
  font-size: 16px;
  cursor: pointer;
  padding: 10px;
  color: #01579b;
  font-weight: 600;
  transition: 0.3s;
}
.nav-item:hover { color: #0288d1; }

/* DROPDOWN */
.dropdown {
  position: absolute;
  top: 45px;
  left: 0;
  display: none;
  background: white;
  padding: 15px;
  border-radius: 10px;
  box-shadow: 0px 5px 20px rgba(0,0,0,0.15);
  min-width: 250px;
  z-index: 10;
}

.nav-item:hover .dropdown { display: block; }

.dropdown a {
  display: block;
  text-decoration: none;
  color: #333;
  padding: 7px 0;
  font-size: 14px;
}
.dropdown a:hover { color: #0288d1; }

/* NAV BUTTON */
.nav-btn {
  padding: 10px 18px;
  background: linear-gradient(to right, #0288d1, #01579b);
  color: white;
  border: none;
  border-radius: 10px;
  cursor: pointer;
  font-size: 15px;
  font-weight: bold;
  transition: 0.3s;
}
.nav-btn:hover { transform: scale(1.08); }

/* HOME */
.home-container {
  display: flex;
  height: 85vh;
  align-items: center;
  justify-content: space-between;
  padding: 20px 60px;
  margin: 25px;
}

.home-right img {
  height: 350px;
  width: auto;
  border-radius: 10px;
  object-fit: cover;
}

/* MAIN TEXT */
.best-text {
  font-size: 40px;
  font-weight: 700;
  color: #01579b;
  animation: shadowSweep 3s infinite ease-in-out;
  margin-bottom: 80px;
}

/* Moving Shadow Animation */
@keyframes shadowSweep {
  0% { text-shadow: 0px 0px 0px rgba(0,0,0,0); }
  25% { text-shadow: -3px 3px 6px rgba(0,0,0,0.25); }
  50% { text-shadow: 3px -3px 6px rgba(0,0,0,0.3); }
  75% { text-shadow: -3px -3px 6px rgba(0,0,0,0.25); }
  100% { text-shadow: 0px 0px 0px rgba(0,0,0,0); }
}

/* TRUSTED SECTION */
.trusted-section {
  width: 100%;
  padding: 30px 0;
  background: #f7faff;
  border-bottom: 1px solid #e6e6e6;
  text-align: center;
}
.trusted-section h2 {
  font-size: 26px;
  font-weight: 600;
  margin-bottom: 20px;
  color: #333;
}

.brand-slider {
  overflow: hidden;
  white-space: nowrap;
  position: relative;
  width: 70%;
  margin: 0 auto;
}

.brand-track {
  display: inline-flex;
  gap: 60px;
  animation: scrollBrands 18s linear infinite;
}

.brand-track span {
  font-size: 22px;
  font-weight: 600;
  color: #555;
  opacity: 0.8;
  transition: 0.25s ease;
}

.brand-track span:hover {
  opacity: 1;
  color: #000;
  transform: scale(1.15);
}

@keyframes scrollBrands {
  from { transform: translateX(0); }
  to { transform: translateX(-50%); }
}

/* SOLUTION SECTION */
.solution-section {
  width: 100%;
  padding: 30px 0;
  border-bottom: 1px solid #e6e6e6;
  text-align: center;
}

/* FEATURES SECTION */
.features-section {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 80%;
  margin: 40px auto;
  gap: 40px;
}

.features-left {
  display: flex;
  flex-direction: column;
  gap: 25px;
  width: 45%;
}

.feature-box {
  background: white;
  padding: 18px 22px;
  border-radius: 14px;
  box-shadow: 0 6px 18px rgba(0,0,0,0.12);
  transition: 0.3s ease;
  cursor: pointer;
  border-left: 4px solid #0288d1;
}

.feature-box:hover {
  transform: translateX(12px) scale(1.03);
  box-shadow: 0 8px 22px rgba(0,0,0,0.18);
  border-left: 4px solid #01579b;
}

.feature-title {
  font-size: 18px;
  font-weight: 700;
  color: #01579b;
  margin-bottom: 6px;
}

.feature-desc {
  font-size: 14px;
  font-weight: 500;
  color: #555;
  line-height: 1.5;
}

/* BUTTON ROW */
.button-row {
  display: flex;
  gap: 20px;
  margin-top: 60px;
}

.portal-btn {
  height: 50px;
  padding: 0 28px;
  background: linear-gradient(to right, #0288d1, #01579b);
  color: white;
  border: none;
  border-radius: 10px;
  font-size: 17px;
  cursor: pointer;
  width: 200px;
  font-weight: bold;
  transition: 0.3s;
  display: flex;
  justify-content: center;
  align-items: center;
}
.portal-btn:hover { transform: scale(1.08); }

/* AUTH MODAL */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.5);
  display: none;
  justify-content: center;
  align-items: center;
  z-index: 1000;
}

.modal-box {
  background: white;
  width: 420px;
  padding: 20px;
  border-radius: 12px;
  position: relative;
  text-align: center;
  animation: pop 0.3s;
  box-shadow: 0 10px 25px rgba(0,0,0,0.25);
}

@keyframes pop {
  from { transform: scale(0.8); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

.close-btn {
  position: absolute;
  top: 10px;
  right: 12px;
  font-size: 18px;
  cursor: pointer;
}

.tab-header {
  display: flex;
  justify-content: space-around;
  margin-bottom: 15px;
  border-bottom: 2px solid #eee;
}

.tab {
  font-size: 16px;
  cursor: pointer;
  padding: 10px;
  font-weight: bold;
  width: 50%;
}

.tab.active {
  color: #0288d1;
  border-bottom: 3px solid #0288d1;
}

.input-field {
  width: 100%;
  padding: 10px;
  margin: 8px 0;
  border: 1px solid #ccc;
  border-radius: 6px;
  box-sizing: border-box;
}

.phone-row { display: flex; gap: 10px; }
.phone-row input:first-child { width: 80px; }
.phone-row input:last-child { flex: 1; }
/* PREVIEW IMAGE FADE */
.features-right img {
  transition: opacity 0.4s ease-in-out;
  height:320px; 
  border-radius:16px; 
  box-shadow:0 6px 20px rgba(0,0,0,0.15);
}
.features-right img.fade-out {
  opacity: 0;
}

/* ACTIVE FEATURE HIGHLIGHT */
.feature-box.active {
  border-left: 4px solid #01579b;
  background: linear-gradient(to right, #e1f5fe, white);
  transform: translateX(12px) scale(1.03);
  box-shadow: 0 8px 22px rgba(0,0,0,0.18);
}
/* TESTIMONIAL SECTION */
.testimonial-section {
  width: 85%;
  margin: 60px auto;
  text-align: center;
}
.testimonial-section h2 {
  font-size: 32px;
  font-weight: 700;
  color: #01579b;
  margin-bottom: 40px;
  animation: shadowSweep 3s infinite ease-in-out;
}

/* SLIDER */
.testimonial-slider {
  overflow: hidden;
  position: relative;
  width: 100%;
}
.testimonial-track {
  display: flex;
  gap: 30px;
  transition: transform 0.5s ease-in-out;
}

/* CARDS */
.testimonial-card {
  min-width: 340px;
  background: white;
  padding: 22px;
  border-radius: 18px;
  box-shadow: 0 6px 18px rgba(0,0,0,0.12);
  text-align: left;
  transition: 0.3s;
}
.testimonial-card:hover {
  transform: scale(1.03);
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.testimonial-title {
  font-size: 18px;
  font-weight: 700;
  color: #01579b;
  margin-bottom: 8px;
}
.testimonial-text {
  font-size: 14px;
  font-weight: 500;
  color: #555;
  line-height: 1.5;
  margin-bottom: 20px;
}

/* USER ROW */
.testimonial-user {
  display: flex;
  align-items: center;
  gap: 15px;
  margin-top: 10px;
}
.testimonial-user img {
  height: 55px;
  width: 55px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #0288d1;
}
.testimonial-user .info h3 {
  font-size: 15px;
  margin: 0;
  font-weight: 700;
  color: #222;
}
.testimonial-user .info p {
  font-size: 12px;
  margin: 3px 0 0;
  color: #777;
  font-weight: 500;
}

/* DOTS */
.testimonial-dots {
  margin-top: 30px;
  display: flex;
  justify-content: center;
  gap: 12px;
}
.testimonial-dots span {
  height: 12px;
  width: 12px;
  border-radius: 50%;
  background: rgba(1,87,155,0.3);
  cursor: pointer;
  transition: 0.3s;
}
.testimonial-dots span.active {
  background: #01579b;
  transform: scale(1.3);
}

/* ARROWS */
.testimonial-arrows {
  margin-top: 20px;
  display: flex;
  justify-content: center;
  gap: 40px;
}
.testimonial-arrows button {
  height: 48px;
  width: 48px;
  border: none;
  border-radius: 50%;
  background: white;
  box-shadow: 0 4px 14px rgba(0,0,0,0.15);
  cursor: pointer;
  font-size: 18px;
  font-weight: bold;
  color: #01579b;
  transition: 0.3s;
}
.testimonial-arrows button:hover {
  transform: scale(1.12);
  color: #0288d1;
}
/* HIRE SECTIONS */
.hire-section {
  width: 85%;
  margin: 80px auto;
  text-align: center;
}

.hire-section h2 {
  font-size: 32px;
  font-weight: 700;
  color: #01579b;
  margin-bottom: 40px;
  animation: shadowSweep 3s infinite ease-in-out;
}

.hire-cards {
  display: flex;
  justify-content: center;
  gap: 30px;
  flex-wrap: wrap;
}

.hire-card {
  background: white;
  min-width: 260px;
  padding: 20px 25px;
  border-radius: 16px;
  box-shadow: 0 6px 18px rgba(0,0,0,0.12);
  text-align: left;
  cursor: pointer;
  transition: 0.3s;
}

.hire-card:hover {
  transform: scale(1.05);
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
  border-left: 4px solid #01579b;
}

.hire-card b {
  font-size: 18px;
  color: #01579b;
  font-weight: 700;
}

.hire-card p {
  font-size: 14px;
  color: #555;
  font-weight: 500;
  margin: 5px 0 0;
}

.arrow {
  float: right;
  font-size: 18px;
  color: #01579b;
}
/* FOOTER */
.footer {
  background: #01579b;
  color: white;
  padding: 50px 50px;
  margin-top: 60px;
}
.footer-container {
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 40px;
}
.footer-col {
  width: 22%;
  min-width: 200px;
}
.footer-col h3 {
  font-size: 20px;
  border-bottom: 2px solid #0288d1;
  padding-bottom: 8px;
  margin-bottom: 15px;
}
.footer-col a {
  display: block;
  text-decoration: none;
  color: #e1f5fe;
  margin: 8px 0;
  font-size: 14px;
  font-weight: 500;
  transition: 0.3s;
}
.footer-col a:hover {
  color: white;
  transform: translateX(5px);
}
.footer-bottom {
  text-align: center;
  margin-top: 35px;
  font-size: 13px;
  opacity: 0.85;
  border-top: 1px solid rgba(255,255,255,0.25);
  padding-top: 15px;
}

/* Error/Success Messages */
.message-box {
  position: fixed;
  top: 20px;
  right: 20px;
  z-index: 10000;
  max-width: 400px;
}

/* Responsive */
@media (max-width: 768px) {
  .home-container {
    flex-direction: column;
    height: auto;
    padding: 20px;
  }
  
  .features-section {
    flex-direction: column;
  }
  
  .features-left {
    width: 100%;
  }
  
  .button-row {
    flex-direction: column;
    align-items: center;
  }
  
  .hire-cards {
    flex-direction: column;
    align-items: center;
  }
}
</style>
</head>

<body>

<?php echo $message; ?>

<!-- NAVBAR -->
<div class="navbar">
  <div class="logo">UDHOGIX</div>

  <div class="nav-right">
    <div class="nav-item">Hire for Top Profiles ▾
      <div class="dropdown">
        <b>Web Developers</b>
        <a href="#">ReactJS Developer</a>
        <a href="#">Laravel Developer</a>
        <a href="#">NodeJS Developer</a>
        <br>
        <b>Other Roles</b>
        <a href="#">Mobile App Developers</a>
        <a href="#">Data Scientists</a>
        <a href="#">Designers</a>
        <a href="#">Digital Marketers</a>
        <a href="#">Content Writers</a>
        <a href="#">Video Editors</a>
      </div>
    </div>

    <div class="nav-item">Hire for Top Locations ▾
      <div class="dropdown">
        <a href="#">Bangalore</a>
        <a href="#">Delhi NCR</a>
        <a href="#">Mumbai</a>
        <a href="#">Gurgaon</a>
        <a href="#">Hyderabad</a>
        <a href="#">Chennai</a>
        <a href="#">Kolkata</a>
        <a href="#">Pune</a>
      </div>
    </div>

    <button class="nav-btn" onclick="openEmployerModal()">Employer Login</button>
  </div>
</div>

<!-- HOME -->
<div class="home-container">
  <div>
      <div class="best-text">Welcome to UDHOGIX!!</div>

      <p style="font-size:15px; color:#555; line-height:1.5;">
        India's growing job portal connecting <b>students, employers, and admins</b>.</p>
        <p style="font-size:15px; color:#555; line-height:1.5;">Find opportunities and hire talent seamlessly.</p>

      <div class="button-row">
        <button class="portal-btn" onclick="openStudentModal('login')">Student Login</button>
        <button class="portal-btn" onclick="openStudentModal('register')">Student Register</button>
      </div>
  </div>

  <div class="home-right">
      <img src="https://www.workitdaily.com/media-library/college-students-and-grads-listen-to-someone-at-a-job-fair.jpg?id=29861801&width=1200&height=800&quality=50" alt="home"/>
  </div>
</div>

<!-- TRUSTED -->
<section class="trusted-section">
  <h2>Trusted by 100,000+ brands</h2>
  <div class="brand-slider">
    <div class="brand-track">
      <span>Google</span>
      <span>Amazon</span>
      <span>Microsoft</span>
      <span>Infosys</span>
      <span>TCS</span>
      <span>Accenture</span>
      <span>Wipro</span>
      <span>Deloitte</span>
      <span>IBM</span>
      <span>Oracle</span>

      <span>Google</span>
      <span>Amazon</span>
      <span>Microsoft</span>
      <span>Infosys</span>
      <span>TCS</span>
      <span>Accenture</span>
      <span>Wipro</span>
      <span>Deloitte</span>
      <span>IBM</span>
      <span>Oracle</span>
    </div>
  </div>
</section>

<!-- SOLUTION HEADER -->
<section class="solution-section">
  <h2>A One-Stop Solution for Fast & Hassle-Free Hiring</h2>
</section>

<!-- FEATURE BOXES + PREVIEW SWITCH -->
<section class="features-section">
  <div class="features-left">

    <div class="feature-box active" onclick="switchFeatureImage(this, 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80')">
      <div class="feature-title">AI-Powered Smart Shortlisting</div>
      <div class="feature-desc">Automatically filter the top-matching candidates using AI screener & interviews.</div>
    </div>

    <div class="feature-box" onclick="switchFeatureImage(this, 'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80')">
      <div class="feature-title">Intelligent Candidate Database</div>
      <div class="feature-desc">Browse 32 Million+ verified profiles and find the best talent instantly.</div>
    </div>

    <div class="feature-box" onclick="switchFeatureImage(this, 'https://images.unsplash.com/photo-1542744173-8e7e53415bb0?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80')">
      <div class="feature-title">Advanced Hiring Toolkit</div>
      <div class="feature-desc">Chat, send assignments, schedule interviews and track responses — all in one place.</div>
    </div>

  </div>

  <div class="features-right">
    <img 
      src="https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80"
      alt="Hiring dashboard preview"
    />
  </div>
</section>

<!-- TESTIMONIAL SECTION -->
<section class="testimonial-section">
  <h2>What do our clients say about us?</h2>

  <div class="testimonial-slider">
    <div class="testimonial-track" id="testimonialTrack">

      <div class="testimonial-card">
        <div class="testimonial-title">Hired in just 2 weeks</div>
        <div class="testimonial-text">
          I'm glad I decided to hire through UDHOGIX. It's really great how easy 
          the portal is to post a job and manage it. My hiring time for freshers 
          came down to just 15 days.
        </div>

        <div class="testimonial-user">
          <img src="https://images.unsplash.com/photo-1494790108755-2616b786d4d1?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="user">
          <div class="info">
            <h3>Sampati Dotasara</h3>
            <p>Credixco Tech Pvt Ltd</p>
          </div>
        </div>
      </div>

      <div class="testimonial-card">
        <div class="testimonial-title">Hassle free process</div>
        <div class="testimonial-text">
          I have successfully hired a few candidates using this platform. The 
          application quality is fairly good. It took us just 10 to 15 days to 
          hire. The whole process is smooth and hassle-free.
        </div>

        <div class="testimonial-user">
          <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="user">
          <div class="info">
            <h3>Alex Johnson</h3>
            <p>Safari Kid International Pre-School</p>
          </div>
        </div>
      </div>

      <div class="testimonial-card">
        <div class="testimonial-title">Hired within a day</div>
        <div class="testimonial-text">
          I didn't expect such a quick response. Thanks to UDHOGIX, I could hire 
          interns within a day. This is a big help for anyone looking for talent.
        </div>

        <div class="testimonial-user">
          <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="user">
          <div class="info">
            <h3>Kukku Sharma</h3>
            <p>Achieve Thyself</p>
          </div>
        </div>
      </div>

      <div class="testimonial-card">
        <div class="testimonial-title">Great candidate support</div>
        <div class="testimonial-text">
          The support and tracking features helped us stay organized during hiring. 
          A must-have tool for HR teams.
        </div>
        <div class="testimonial-user">
          <img src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="user">
          <div class="info">
            <h3>Priya Patel</h3>
            <p>HR Team - Startup</p>
          </div>
        </div>
      </div>

      <div class="testimonial-card">
        <div class="testimonial-title">Amazing job filters</div>
        <div class="testimonial-text">
          Job filtering by location and skills saved us hours. Candidates were 
          perfectly matched to our needs.
        </div>
        <div class="testimonial-user">
          <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="user">
          <div class="info">
            <h3>Rohan Verma</h3>
            <p>Founder - Tech Hub</p>
          </div>
        </div>
      </div>

      <div class="testimonial-card">
        <div class="testimonial-title">Super Fast Response</div>
        <div class="testimonial-text">
          We posted a job and started getting good applications within hours. 
          Incredible speed!
        </div>
        <div class="testimonial-user">
          <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="user">
          <div class="info">
            <h3>Michael Chen</h3>
            <p>CEO - Hiring Agency</p>
          </div>
        </div>
      </div>

    </div>
  </div>

  <div class="testimonial-dots" id="testimonialDots">
    <span class="active" onclick="jumpTestimonial(0)"></span>
    <span onclick="jumpTestimonial(1)"></span>
    <span onclick="jumpTestimonial(2)"></span>
    <span onclick="jumpTestimonial(3)"></span>
    <span onclick="jumpTestimonial(4)"></span>
    <span onclick="jumpTestimonial(5)"></span>
  </div>

  <div class="testimonial-arrows">
    <button onclick="prevTestimonial()">❮</button>
    <button onclick="nextTestimonial()">❯</button>
  </div>
</section>

<section class="hire-section">
  <h2>Hire for 100+ Profiles on UDHOGIX</h2>

  <div class="hire-cards">
    <div class="hire-card">
      <b>Flutter App Developers</b> <span class="arrow">›</span>
      <p>35,11,000+ Candidates</p>
    </div>

    <div class="hire-card">
      <b>Content Writers</b> <span class="arrow">›</span>
      <p>30,33,000+ Candidates</p>
    </div>

    <div class="hire-card">
      <b>Web Developers</b> <span class="arrow">›</span>
      <p>27,88,000+ Candidates</p>
    </div>
  </div>
</section>
<section class="hire-section">
  <h2>Hire PAN India on UDHOGIX</h2>

  <div class="hire-cards">
    <div class="hire-card">
      <b>Delhi-NCR</b> <span class="arrow">›</span>
      <p>38,83,000+ Candidates</p>
    </div>

    <div class="hire-card">
      <b>Bangalore</b> <span class="arrow">›</span>
      <p>34,87,000+ Candidates</p>
    </div>

    <div class="hire-card">
      <b>Mumbai</b> <span class="arrow">›</span>
      <p>30,20,000+ Candidates</p>
    </div>
  </div>
</section>

<!-- STUDENT MODAL -->
<div id="studentModal" class="modal-overlay">
 <div class="modal-box">
   <span class="close-btn" onclick="closeStudentModal()">✖</span>

   <div class="tab-header">
      <div class="tab active" id="studentLoginTab">Login</div>
      <div class="tab" id="studentRegisterTab">Register</div>
   </div>

   <!-- Student Login Form -->
   <div id="studentLogin">
      <form id="studentLoginForm" method="POST" action="auth/login.php">
         <input type="hidden" name="user_type" value="student">
         <label>Email</label>
         <input type="email" name="email" class="input-field" placeholder="john@example.com" required>
         <label>Password</label>
         <input type="password" name="password" class="input-field" placeholder="Must be at least 6 characters" required>
         <div style="text-align:right;">
           <a href="#" style="color:#0288d1;font-size:13px;">Forgot password?</a>
         </div>
         <button type="submit" class="portal-btn" style="width:100%;margin-top:15px;">Login</button>
      </form>
      <p style="text-align:center;font-size:13px;">
        Not registered? <a href="#" onclick="showStudentRegister()" style="color:#0288d1;">Register</a>
      </p>
   </div>

   <!-- Student Register Form -->
   <div id="studentRegister" style="display:none;text-align:left;">
      <form id="studentRegisterForm" method="POST" action="auth/register.php">
         <input type="hidden" name="user_type" value="student">
         <label>Email</label>
         <input type="email" name="email" class="input-field" placeholder="name@example.com" required>
         <label>Password</label>
         <input type="password" name="password" class="input-field" placeholder="Minimum 6 characters" required>
         
         <div style="display:flex;gap:10px;">
           <div style="flex:1;">
             <label>First Name</label>
             <input type="text" name="first_name" class="input-field" placeholder="Your First Name" required>
           </div>
           <div style="flex:1;">
             <label>Last Name</label>
             <input type="text" name="last_name" class="input-field" placeholder="Your Last Name">
           </div>
         </div>

         <label>Mobile Number</label>
         <div class="phone-row">
           <input type="text" class="input-field" value="+91" readonly style="text-align:center;">
           <input type="text" name="phone" class="input-field" placeholder="Enter mobile number" required pattern="[0-9]{10}" title="10 digit mobile number">
         </div>

         <p style="font-size:12px;color:#777;">
           By clicking on <b>Register</b>, you agree to our T&C.
         </p>
         <button type="submit" class="portal-btn" style="width:100%;">Register</button>
      </form>
      <p style="text-align:center;font-size:13px;">
        Already registered? <a href="#" onclick="showStudentLogin()" style="color:#0288d1;">Login</a>
      </p>
   </div>
 </div>
</div>

<!-- EMPLOYER / ADMIN MODAL -->
<div id="authModal" class="modal-overlay">
  <div class="modal-box">
    <span class="close-btn" onclick="closeModal()">✖</span>

    <!-- MAIN TABS -->
    <div class="tab-header">
      <div class="tab active" id="employerTab">Employer</div>
      <div class="tab" id="adminTab">Admin</div>
    </div>

    <!-- ================= EMPLOYER ================= -->
    <div id="employerSection">

      <div class="tab-header">
        <div class="tab active" id="empLoginTab">Login</div>
        <div class="tab" id="empRegisterTab">Register</div>
      </div>

      <!-- EMPLOYER LOGIN -->
      <div id="employerLogin">
        <form method="POST" action="auth/login.php">
          <input type="hidden" name="user_type" value="employer">

          <label>Email</label>
          <input type="email" name="email" class="input-field" required>

          <label>Password</label>
          <input type="password" name="password" class="input-field" required>

          <button type="submit" class="portal-btn" style="width:100%;">Login</button>
        </form>
      </div>

      <!-- EMPLOYER REGISTER -->
      <div id="employerRegister" style="display:none;">
        <form method="POST" action="auth/register.php">
          <input type="hidden" name="user_type" value="employer">

          <label>Company Email</label>
          <input type="email" name="company_email" class="input-field" required>

          <label>Password</label>
          <input type="password" name="password" class="input-field" required>

          <label>Company Name</label>
          <input type="text" name="company_name" class="input-field" required>

          <label>HR Name</label>
          <input type="text" name="hr_name" class="input-field" required>

          <button type="submit" class="portal-btn" style="width:100%;">Register</button>
        </form>
      </div>

    </div>

    <!-- ================= ADMIN ================= -->
    <div id="adminSection" style="display:none;">

      <div class="tab-header">
        <div class="tab active" id="adminLoginTab">Login</div>
        <div class="tab" id="adminRegisterTab">Register</div>
      </div>

      <!-- ADMIN LOGIN -->
      <div id="adminLogin">
        <form method="POST" action="auth/login.php">
          <input type="hidden" name="user_type" value="admin">

          <label>Email</label>
          <input type="email" name="email" class="input-field" required>

          <label>Password</label>
          <input type="password" name="password" class="input-field" required>

          <button type="submit" class="portal-btn" style="width:100%;">Login</button>
        </form>
      </div>

      <!-- ADMIN REGISTER -->
      <div id="adminRegister" style="display:none;">
        <form method="POST" action="auth/register.php">
          <input type="hidden" name="user_type" value="admin">

          <label>Full Name</label>
          <input type="text" name="full_name" class="input-field" required>

          <label>Email</label>
          <input type="email" name="email" class="input-field" required>

          <label>Password</label>
          <input type="password" name="password" class="input-field" required>

          <button type="submit" class="portal-btn" style="width:100%;">Register</button>
        </form>
      </div>

    </div>
  </div>
</div>

<!-- FOOTER -->
<footer class="footer">
  <div class="footer-container">
    <div class="footer-col">
      <h3>UDHOGIX</h3>
      <p style="font-size:14px; line-height:1.6; opacity:0.9;">
        India's fast-growing job portal helping students find careers 
        and companies hire top talent effortlessly.
      </p>
    </div>
    <div class="footer-col">
      <h3>For Candidates</h3>
      <a href="#" onclick="openStudentModal('register')">Create Profile</a>
      <a href="#">Upload Resume</a>
      <a href="#">Find Jobs</a>
      <a href="#">Track Application</a>
    </div>
    <div class="footer-col">
      <h3>For Employers</h3>
      <a href="#" onclick="openEmployerModal(); showEmployerRegister();">Post Job</a>
      <a href="#">Search Talent</a>
      <a href="#">Schedule Interviews</a>
      <a href="#" onclick="openEmployerModal(); showEmployerLogin();">Employer Login</a>
    </div>
    <div class="footer-col">
      <h3>Company</h3>
      <a href="#">About Us</a>
      <a href="#">Contact</a>
      <a href="#">Privacy Policy</a>
      <a href="#">Terms & Conditions</a>
    </div>
  </div>
  <div class="footer-bottom">
    © 2025 UDHOGIX – All Rights Reserved
  </div>
</footer>

<script>
// Testimonial Slider
const track = document.getElementById("testimonialTrack");
const dots  = document.getElementById("testimonialDots").children;
let index = 0;

function updateDots(){
  for(let d of dots) d.classList.remove("active");
  dots[index].classList.add("active");
}

function jumpTestimonial(i){
  index = i;
  track.style.transform = `translateX(${-370 * index}px)`;
  updateDots();
}

function prevTestimonial(){
  if(index > 0){
    index--;
    jumpTestimonial(index);
  }
}

function nextTestimonial(){
  if(index < dots.length-1){
    index++;
    jumpTestimonial(index);
  }
}

// Auto slide testimonials
setInterval(() => {
  if(index < dots.length-1) {
    nextTestimonial();
  } else {
    jumpTestimonial(0);
  }
}, 5000);

/* STUDENT MODAL */
const studentModal = document.getElementById("studentModal");
const studentLogin = document.getElementById("studentLogin");
const studentRegister = document.getElementById("studentRegister");
const studentLoginTab = document.getElementById("studentLoginTab");
const studentRegisterTab = document.getElementById("studentRegisterTab");

function openStudentModal(mode) {
  studentModal.style.display = "flex";
  if (mode === "login") showStudentLogin();
  else showStudentRegister();
}

function closeStudentModal() {
  studentModal.style.display = "none";
}

studentLoginTab.onclick = showStudentLogin;
studentRegisterTab.onclick = showStudentRegister;

function showStudentLogin() {
  studentLogin.style.display = "block";
  studentRegister.style.display = "none";
  studentLoginTab.classList.add("active");
  studentRegisterTab.classList.remove("active");
}

function showStudentRegister() {
  studentLogin.style.display = "none";
  studentRegister.style.display = "block";
  studentRegisterTab.classList.add("active");
  studentLoginTab.classList.remove("active");
}

/* EMPLOYER/ADMIN MODAL */
function openEmployerModal() {
  document.getElementById("authModal").style.display = "flex";
}

function closeModal() {
  document.getElementById("authModal").style.display = "none";
}

const employerTab = document.getElementById("employerTab");
const adminTab = document.getElementById("adminTab");
const employerSection = document.getElementById("employerSection");
const adminSection = document.getElementById("adminSection");

employerTab.onclick = () => {
  employerSection.style.display = "block";
  adminSection.style.display = "none";
  employerTab.classList.add("active");
  adminTab.classList.remove("active");
  showEmployerLogin();
};

adminTab.onclick = () => {
  employerSection.style.display = "none";
  adminSection.style.display = "block";
  adminTab.classList.add("active");
  employerTab.classList.remove("active");
  adminLogin.style.display = "block";
  adminRegister.style.display = "none";
  adminLoginTab.classList.add("active");
  adminRegisterTab.classList.remove("active");
};

/* Employer inner */
function showEmployerRegister(){
  document.getElementById("employerLogin").style.display="none";
  document.getElementById("employerRegister").style.display="block";
  document.getElementById("empLoginTab").classList.remove("active");
  document.getElementById("empRegisterTab").classList.add("active");
}

function showEmployerLogin(){
  document.getElementById("employerRegister").style.display="none";
  document.getElementById("employerLogin").style.display="block";
  document.getElementById("empRegisterTab").classList.remove("active");
  document.getElementById("empLoginTab").classList.add("active");
}

// Set click events for employer tabs
document.getElementById("empLoginTab").onclick = showEmployerLogin;
document.getElementById("empRegisterTab").onclick = showEmployerRegister;

const adminLoginTab = document.getElementById("adminLoginTab");
const adminRegisterTab = document.getElementById("adminRegisterTab");
const adminLogin = document.getElementById("adminLogin");
const adminRegister = document.getElementById("adminRegister");

adminLoginTab.onclick = () => {
  adminLogin.style.display = "block";
  adminRegister.style.display = "none";
  adminLoginTab.classList.add("active");
  adminRegisterTab.classList.remove("active");
};

adminRegisterTab.onclick = () => {
  adminLogin.style.display = "none";
  adminRegister.style.display = "block";
  adminRegisterTab.classList.add("active");
  adminLoginTab.classList.remove("active");
};

/* ✅ SWITCH PREVIEW IMAGE WITH FADE + ACTIVE HIGHLIGHT */
function switchFeatureImage(boxElement, imgURL){
  // ADD ACTIVE CLASS TO CLICKED BOX
  document.querySelectorAll(".feature-box").forEach(box => box.classList.remove("active"));
  boxElement.classList.add("active");

  // FADE ANIMATION ON IMAGE SWITCH
  const img = document.querySelector(".features-right img");
  img.classList.add("fade-out");

  setTimeout(() => {
    img.src = imgURL; // Change image
    img.classList.remove("fade-out");
  }, 400);
}

// Close modals when clicking outside
window.onclick = function(event) {
  if (event.target == studentModal) {
    studentModal.style.display = "none";
  }
  if (event.target == document.getElementById("authModal")) {
    document.getElementById("authModal").style.display = "none";
  }
}

// Form validation for phone number
document.addEventListener('DOMContentLoaded', function() {
  const phoneInput = document.querySelector('input[name="phone"]');
  if(phoneInput) {
    phoneInput.addEventListener('input', function() {
      this.value = this.value.replace(/\D/g, '').slice(0, 10);
    });
  }
  
  // Form validation
  const forms = document.querySelectorAll('form');
  forms.forEach(form => {
    form.addEventListener('submit', function(e) {
      // Add any additional validation here
      return true;
    });
  });
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
  // Set initial active states
  showStudentLogin();
  showEmployerLogin();
});
</script>
</body>
</html> 
