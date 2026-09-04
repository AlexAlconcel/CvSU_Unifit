<?php
session_start();
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link
      href="https://cdn.jsdelivr.net/npm/remixicon@4.3.0/fonts/remixicon.css"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"
    />
    <link rel="stylesheet" href="styles.css" />
    <title>Home - CvSU Unifit</title>
  </head>
  <body>
    <nav>
      <div class="nav__header">
        <div class="nav__logo">
          <a href="home.php" class="logo">
            <img src="assets/logo1.png" alt="CvSU Unifit" class="logo-img">
          </a>
        </div>
        <div class="nav__menu__btn" id="menu-btn">
          <i class="ri-menu-line"></i>
        </div>
      </div>
      <ul class="nav__links" id="nav-links">
        <li><a href="home.php">Home</a></li>
        <li><a href="products.php">Shop</a></li>
        <?php if (is_logged_in() && is_student()): ?>
          <li><a href="cart.php">My Cart</a></li>
        <?php endif; ?>
        <?php if (is_logged_in() && is_student()): ?>
          <li class="user-profile">
            <div class="profile-info">
              <i class="ri-user-line profile-icon"></i>
              <span class="user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            </div>
            <div class="profile-dropdown">
              <a href="logout.php" class="dropdown-item">
                <i class="ri-logout-box-line"></i>
                Logout
              </a>
            </div>
          </li>
        <?php elseif (is_logged_in()): ?>
          <li><a href="logout.php" class="signin-btn">Logout</a></li>
        <?php else: ?>
          <li><a href="#" class="signin-btn" onclick="openUserTypeModal()">Sign In</a></li>
        <?php endif; ?>
      </ul>
    </nav>

    <header class="section__container header__container" id="home">
      <div class="header__content">
        <div>
          <h1>CvSU - SC <br> Unifit</h1>
          <p>
            Aiming to provide students a hassle-free purchasing website for their respective uniforms. Giving students accurate monitoring of stocks of uniforms.
          </p>
        </div>
      </div>
      <div class="header__image">
        <div class="image-carousel">
          <div class="carousel-container">
            <div class="carousel-slide active">
              <img src="assets/header1.jpg" alt="Modern Interior 1" />
            </div>
            <div class="carousel-slide">
              <img src="assets/header2.jpg" alt="Modern Interior 2" />
            </div>
            <div class="carousel-slide">
              <img src="assets/header3.jpg" alt="Modern Interior 3" />
            </div>
            <div class="carousel-slide">
              <img src="assets/header4.jpg" alt="Modern Interior 4" />
            </div>
            <div class="carousel-slide">
              <img src="assets/header5.jpg" alt="Modern Interior 5" />
            </div>
          </div>
          <div class="carousel-nav">
            <button class="carousel-btn prev" onclick="changeSlide(-1)">
              <i class="ri-arrow-left-line"></i>
            </button>
            <button class="carousel-btn next" onclick="changeSlide(1)">
              <i class="ri-arrow-right-line"></i>
            </button>
          </div>
          <div class="carousel-dots">
            <span class="dot active" onclick="currentSlide(1)"></span>
            <span class="dot" onclick="currentSlide(2)"></span>
            <span class="dot" onclick="currentSlide(3)"></span>
            <span class="dot" onclick="currentSlide(4)"></span>
            <span class="dot" onclick="currentSlide(5)"></span>
          </div>
        </div>
      </div>
    </header>

   

    <!-- Size Guide Section -->
    <section class="section__container size-guide__container">
      <div class="size-guide__header">
        <h2 class="section__header">📏 Uniform Size Guide</h2>
        <p class="section__description">Find your perfect fit with our comprehensive sizing chart for CvSU uniforms</p>
      </div>
      
      <div class="size-guide__content">
        <div class="size-guide__tabs">
          <button class="size-tab active" onclick="showSizeChart('polo')">Polo Shirts</button>
          <button class="size-tab" onclick="showSizeChart('department')">Department Shirts</button>
          <button class="size-tab" onclick="showSizeChart('pants')">Pants</button>
          <button class="size-tab" onclick="showSizeChart('pe')">PE Uniform</button>
        </div>
        
        <!-- Polo Shirts Size Chart -->
        <div id="polo-chart" class="size-chart active">
          <h3>Polo Shirts Measurements (in inches)</h3>
          <div class="size-table-container">
            <table class="size-table">
              <thead>
                <tr>
                  <th>Size</th>
                  <th>Chest</th>
                  <th>Length</th>
                  <th>Shoulder</th>
                  <th>Sleeve</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><span class="size-label">S</span></td>
                  <td>36-38</td>
                  <td>27</td>
                  <td>17</td>
                  <td>8.5</td>
                </tr>
                <tr>
                  <td><span class="size-label">M</span></td>
                  <td>38-40</td>
                  <td>28</td>
                  <td>18</td>
                  <td>9</td>
                </tr>
                <tr>
                  <td><span class="size-label">L</span></td>
                  <td>40-42</td>
                  <td>29</td>
                  <td>19</td>
                  <td>9.5</td>
                </tr>
                <tr>
                  <td><span class="size-label">XL</span></td>
                  <td>42-44</td>
                  <td>30</td>
                  <td>20</td>
                  <td>10</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        
        <!-- Department Shirts Size Chart -->
        <div id="department-chart" class="size-chart">
          <h3>Department Shirts Measurements (in inches)</h3>
          <div class="size-table-container">
            <table class="size-table">
              <thead>
                <tr>
                  <th>Size</th>
                  <th>Chest</th>
                  <th>Length</th>
                  <th>Shoulder</th>
                  <th>Sleeve</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><span class="size-label">S</span></td>
                  <td>36-38</td>
                  <td>28</td>
                  <td>17</td>
                  <td>22</td>
                </tr>
                <tr>
                  <td><span class="size-label">M</span></td>
                  <td>38-40</td>
                  <td>29</td>
                  <td>18</td>
                  <td>23</td>
                </tr>
                <tr>
                  <td><span class="size-label">L</span></td>
                  <td>40-42</td>
                  <td>30</td>
                  <td>19</td>
                  <td>24</td>
                </tr>
                <tr>
                  <td><span class="size-label">XL</span></td>
                  <td>42-44</td>
                  <td>31</td>
                  <td>20</td>
                  <td>25</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        
        <!-- Pants Size Chart -->
        <div id="pants-chart" class="size-chart">
          <h3>Pants Measurements (in inches)</h3>
          <div class="size-table-container">
            <table class="size-table">
              <thead>
                <tr>
                  <th>Size</th>
                  <th>Waist</th>
                  <th>Hip</th>
                  <th>Inseam</th>
                  <th>Length</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><span class="size-label">S</span></td>
                  <td>28</td>
                  <td>38</td>
                  <td>30</td>
                  <td>40</td>
                </tr>
                <tr>
                  <td><span class="size-label">M</span></td>
                  <td>30</td>
                  <td>40</td>
                  <td>32</td>
                  <td>42</td>
                </tr>
                <tr>
                  <td><span class="size-label">L</span></td>
                  <td>32</td>
                  <td>42</td>
                  <td>32</td>
                  <td>42</td>
                </tr>
                <tr>
                  <td><span class="size-label">XL</span></td>
                  <td>34</td>
                  <td>44</td>
                  <td>32</td>
                  <td>42</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        
        <!-- PE Uniform Size Chart -->
        <div id="pe-chart" class="size-chart">
          <h3>PE Uniform Measurements (in inches)</h3>
          <div class="size-table-container">
            <table class="size-table">
              <thead>
                <tr>
                  <th>Size</th>
                  <th>Chest/Bust</th>
                  <th>Waist</th>
                  <th>Hip</th>
                  <th>Length</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><span class="size-label">S</span></td>
                  <td>34-36</td>
                  <td>26-28</td>
                  <td>36-38</td>
                  <td>26</td>
                </tr>
                <tr>
                  <td><span class="size-label">M</span></td>
                  <td>36-38</td>
                  <td>28-30</td>
                  <td>38-40</td>
                  <td>27</td>
                </tr>
                <tr>
                  <td><span class="size-label">L</span></td>
                  <td>38-40</td>
                  <td>30-32</td>
                  <td>40-42</td>
                  <td>28</td>
                </tr>
                <tr>
                  <td><span class="size-label">XL</span></td>
                  <td>40-42</td>
                  <td>32-34</td>
                  <td>42-44</td>
                  <td>29</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        
        <!-- Measurement Guide -->
        <div class="measurement-guide">
          <h3>📐 How to Measure</h3>
          <div class="measurement-tips">
            <div class="tip-card">
              <div class="tip-icon">👕</div>
              <h4>Chest/Bust</h4>
              <p>Measure around the fullest part of your chest, keeping the tape horizontal</p>
            </div>
            <div class="tip-card">
              <div class="tip-icon">📏</div>
              <h4>Waist</h4>
              <p>Measure around your natural waistline, usually the narrowest part of your torso</p>
            </div>
            <div class="tip-card">
              <div class="tip-icon">📐</div>
              <h4>Hip</h4>
              <p>Measure around the fullest part of your hips, about 7-9 inches below your waist</p>
            </div>
            <div class="tip-card">
              <div class="tip-icon">📊</div>
              <h4>Length</h4>
              <p>For tops: shoulder to hem. For pants: waist to ankle</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <footer class="footer">
      <div class="section__container footer__container">
        <div class="footer__col">
          <div class="footer__logo">
            <a href="home.php" class="logo">CvSU Unifit</a>
          </div>
          <p>
            Your trusted partner for high-quality CvSU uniforms. We provide comfortable,
            durable, and affordable uniforms for all Cavite State University students.
          </p>
          <ul class="footer__socials">
            <li>
              <a href="#"><i class="ri-facebook-fill"></i></a>
            </li>
            <li>
              <a href="#"><i class="ri-twitter-fill"></i></a>
            </li>
            <li>
              <a href="#"><i class="ri-linkedin-fill"></i></a>
            </li>
            <li>
              <a href="#"><i class="ri-pinterest-fill"></i></a>
            </li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>Our Services</h4>
          <ul class="footer__links">
            <li><a href="products.php">Browse Uniforms</a></li>
            <li><a href="cart.php">My Cart</a></li>
            <li><a href="#">Size Guide</a></li>
            <li><a href="#">Custom Orders</a></li>
            <li><a href="#">Bulk Orders</a></li>
            <li><a href="#">Contact Us</a></li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>Student Resources</h4>
          <ul class="footer__links">
            <li><a href="#">Uniform Guidelines</a></li>
            <li><a href="#">Payment Options</a></li>
            <li><a href="#">Order Tracking</a></li>
            <li><a href="#">Size Exchange</a></li>
            <li><a href="#">FAQs</a></li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>Customer Support</h4>
          <ul class="footer__links">
            <li><a href="#">Help Center</a></li>
            <li><a href="#">Return Policy</a></li>
            <li><a href="#">Delivery Info</a></li>
            <li><a href="#">Privacy Policy</a></li>
            <li><a href="#">Terms of Service</a></li>
          </ul>
        </div>
      </div>
      <div class="footer__bar">
        Copyright © 2024 CvSU Unifit. All rights reserved. | Serving Cavite State University students with quality uniforms.
      </div>
    </footer>

    <!-- User Type Selection Modal -->
    <div id="userTypeModal" class="modal">
      <div class="modal-content user-type-modal">
        <div class="modal-header">
          <h3>Select User Type</h3>
          <span class="close" onclick="closeUserTypeModal()">&times;</span>
        </div>
        <div class="user-type-options">
          <div class="user-type-card" onclick="selectUserType('admin')">
            <i class="ri-admin-line"></i>
            <h4>Admin</h4>
            <p>Administrator access</p>
          </div>
          <div class="user-type-card" onclick="selectUserType('student')">
            <i class="ri-user-line"></i>
            <h4>Student</h4>
            <p>Student access</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Admin PIN Modal -->
    <div id="adminPinModal" class="modal">
      <div class="modal-content pin-modal">
        <div class="modal-header">
          <h3>Admin PIN Verification</h3>
          <span class="close" onclick="closeAdminPinModal()">&times;</span>
        </div>
        <div class="pin-form">
          <p>Please enter the admin PIN to proceed:</p>
          <input type="password" id="adminPin" placeholder="Enter PIN" maxlength="5">
          <div class="pin-actions">
            <button type="button" class="btn-secondary" onclick="closeAdminPinModal()">Cancel</button>
            <button type="button" class="btn-primary" onclick="verifyAdminPin()">Verify</button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://unpkg.com/scrollreveal"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="main.js"></script>
    <script>
      // Size Guide Tab Functionality
      function showSizeChart(chartType) {
        // Hide all charts
        const charts = document.querySelectorAll('.size-chart');
        charts.forEach(chart => chart.classList.remove('active'));
        
        // Remove active class from all tabs
        const tabs = document.querySelectorAll('.size-tab');
        tabs.forEach(tab => tab.classList.remove('active'));
        
        // Show selected chart
        document.getElementById(chartType + '-chart').classList.add('active');
        
        // Add active class to clicked tab
        event.target.classList.add('active');
      }
    </script>
    <script>
      let currentSlideIndex = 0;
      const slides = document.querySelectorAll('.carousel-slide');
      const dots = document.querySelectorAll('.dot');
      const totalSlides = slides.length;
      
      function showSlide(index) {
        // Remove active class from all slides and dots
        slides.forEach(slide => slide.classList.remove('active'));
        dots.forEach(dot => dot.classList.remove('active'));
        
        // Add active class to current slide and dot
        slides[index].classList.add('active');
        dots[index].classList.add('active');
      }
      
      function changeSlide(direction) {
        currentSlideIndex += direction;
        
        if (currentSlideIndex >= totalSlides) {
          currentSlideIndex = 0;
        } else if (currentSlideIndex < 0) {
          currentSlideIndex = totalSlides - 1;
        }
        
        showSlide(currentSlideIndex);
      }
      
      function currentSlide(index) {
        currentSlideIndex = index - 1;
        showSlide(currentSlideIndex);
      }
      
      // Auto-slide every 5 seconds
      setInterval(() => {
        changeSlide(1);
      }, 5000);
    </script>
  </body>
</html> 