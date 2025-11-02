<?php
// Include database connection
require_once 'config/db.php';

// Get barangay statistics
$barangayStats = executeQuery("
    SELECT
        COUNT(DISTINCT d.id) as total_donors,
        COUNT(DISTINCT bd.id) as total_drives,
        SUM(CASE WHEN bd.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as recent_drives
    FROM barangay_users b
    LEFT JOIN donors d ON d.barangay_id = b.id
    LEFT JOIN blood_drives bd ON bd.barangay_id = b.id
");

// Page title
$pageTitle = "About Us - Barangay Portal";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons - CDN with fallback -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.min.css">
    <!-- Fallback for offline use -->
    <link rel="stylesheet" href="assets/css/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/bootstrap-icons-offline.css">
    <!-- Custom CSS -->
    <style>
    :root {
        --primary-color: #e63946;
        --primary-dark: #d62839;
        --primary-light: #f8d7da;
        --primary-gradient: linear-gradient(135deg, #e63946 0%, #d62839 50%, #c1121f 100%);
        --secondary-color: #2a363b;
        --secondary-light: #556270;
        --accent-color: #06a77d;
        --accent-light: #0ce995;
        --success-color: #28a745;
        --warning-color: #ffc107;
        --info-color: #17a2b8;
        --light-bg: #f8f9fa;
        --card-bg: #ffffff;
        --glass-bg: rgba(255, 255, 255, 0.98);
        --gradient-primary: linear-gradient(135deg, #e63946 0%, #d62839 50%, #c1121f 100%);
        --gradient-secondary: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        --gradient-hero: linear-gradient(135deg, #e63946 0%, #d62839 25%, #c1121f 50%, #a4161a 100%);
        --gradient-accent: linear-gradient(135deg, #06a77d 0%, #048a68 100%);
        --shadow-sm: 0 2px 4px rgba(230, 57, 70, 0.08), 0 1px 2px rgba(0, 0, 0, 0.04);
        --shadow-md: 0 4px 8px rgba(230, 57, 70, 0.12), 0 2px 4px rgba(0, 0, 0, 0.06);
        --shadow-lg: 0 10px 20px rgba(230, 57, 70, 0.15), 0 4px 8px rgba(0, 0, 0, 0.08);
        --shadow-xl: 0 20px 40px rgba(230, 57, 70, 0.2), 0 8px 16px rgba(0, 0, 0, 0.1);
        --border-radius: 10px;
        --border-radius-lg: 16px;
        --border-radius-xl: 20px;
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        --transition-fast: all 0.15s cubic-bezier(0.4, 0, 0.2, 1);
        --transition-slow: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    }

    body {
        font-family: 'Inter', 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
        color: var(--secondary-color);
        background: var(--light-bg);
        min-height: 100vh;
        line-height: 1.6;
        font-weight: 400;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
    
    /* Ensure Bootstrap Icons display properly */
    .bi {
        display: inline-block;
        font-family: "bootstrap-icons" !important;
        font-style: normal;
        font-weight: normal !important;
        font-variant: normal;
        text-transform: none;
        line-height: 1;
        vertical-align: -0.125em;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    .navbar {
        background: var(--card-bg) !important;
        backdrop-filter: blur(20px);
        border-bottom: 1px solid rgba(229, 231, 235, 0.8);
        box-shadow: var(--shadow-sm);
        padding: 1rem 0;
        transition: var(--transition);
        position: sticky;
        top: 0;
        z-index: 1000;
    }
    
    .navbar-brand {
        font-weight: 700;
        font-size: 1.5rem;
        color: var(--primary-color) !important;
        text-decoration: none;
        transition: var(--transition);
    }
    
    .navbar-brand:hover {
        color: var(--primary-dark) !important;
        transform: scale(1.05);
    }
    
    .navbar-brand i {
        color: var(--primary-color);
        font-size: 1.75rem;
        margin-right: 0.75rem;
        transition: var(--transition);
        display: inline-block;
        vertical-align: middle;
    }
    
    .navbar-nav .nav-link {
        font-weight: 500;
        color: var(--secondary-color) !important;
        padding: 0.75rem 1.25rem;
        border-radius: var(--border-radius);
        transition: var(--transition);
        margin: 0 0.25rem;
        position: relative;
    }
    
    .navbar-nav .nav-link::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        width: 0;
        height: 2px;
        background: var(--primary-color);
        transition: var(--transition);
        transform: translateX(-50%);
    }
    
    .navbar-nav .nav-link.active {
        color: var(--primary-color) !important;
        background: rgba(220, 38, 38, 0.08);
        font-weight: 600;
    }
    
    .navbar-nav .nav-link.active::before {
        width: 80%;
    }
    
    .navbar-nav .nav-link:hover {
        color: var(--primary-color) !important;
        background: rgba(220, 38, 38, 0.05);
        transform: translateY(-1px);
    }
    
    .navbar-nav .nav-link:hover::before {
        width: 80%;
    }

    .hero-section {
        position: relative;
        background: var(--gradient-hero);
        overflow: hidden;
        min-height: 400px;
        display: flex;
        align-items: center;
    }
    
    .hero-section::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><defs><pattern id="grid" width="50" height="50" patternUnits="userSpaceOnUse"><path d="M 50 0 L 0 0 0 50" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100%" height="100%" fill="url(%23grid)"/></svg>') center/cover no-repeat;
        opacity: 0.3;
        z-index: 0;
    }
    
    .hero-content {
        position: relative;
        z-index: 2;
        color: #fff;
        padding: 80px 0 60px;
        text-align: center;
    }
    
    .hero-content h1 {
        font-size: 3.5rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        text-shadow: 0 4px 20px rgba(0,0,0,0.3);
        margin-bottom: 1.5rem;
        line-height: 1.1;
        background: linear-gradient(135deg, #ffffff 0%, #fef2f2 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .hero-content p {
        font-size: 1.2rem;
        color: rgba(255,255,255,0.9);
        margin-bottom: 2rem;
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
        line-height: 1.7;
    }

    .about-section {
        padding: 100px 0;
        background: var(--light-bg);
        position: relative;
    }
    
    .about-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(220, 38, 38, 0.3), transparent);
    }
    
    .section-title {
        text-align: center;
        margin-bottom: 4rem;
    }
    
    .section-title h2 {
        font-size: 3rem;
        font-weight: 800;
        color: var(--secondary-color);
        margin-bottom: 1.5rem;
        line-height: 1.2;
        letter-spacing: -0.025em;
    }
    
    .section-title p {
        font-size: 1.2rem;
        color: #6b7280;
        max-width: 700px;
        margin: 0 auto;
        line-height: 1.6;
    }

    .about-card {
        background: var(--card-bg);
        border-radius: var(--border-radius-xl);
        box-shadow: var(--shadow-md);
        transition: var(--transition);
        border: 1px solid rgba(229, 231, 235, 0.8);
        padding: 3rem;
        height: 100%;
        position: relative;
        overflow: hidden;
        margin-bottom: 2rem;
    }
    
    .about-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--gradient-primary);
        border-radius: var(--border-radius-xl) var(--border-radius-xl) 0 0;
    }
    
    .about-card::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        background: radial-gradient(circle, rgba(220, 38, 38, 0.05) 0%, transparent 70%);
        border-radius: 50%;
        transform: translate(-50%, -50%);
        transition: var(--transition);
    }
    
    .about-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--shadow-xl);
    }
    
    .about-card:hover::after {
        width: 300px;
        height: 300px;
    }
    
    .about-icon {
        width: 80px;
        height: 80px;
        background: var(--gradient-primary);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 2rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-lg);
        position: relative;
        z-index: 2;
    }
    
    .about-content h3 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--secondary-color);
        margin-bottom: 1rem;
        line-height: 1.3;
        position: relative;
        z-index: 2;
    }
    
    .about-content p {
        color: #6b7280;
        line-height: 1.7;
        margin-bottom: 0;
        position: relative;
        z-index: 2;
    }

    .stats-section {
        padding: 100px 0;
        background: #fff;
        position: relative;
    }
    
    .stats-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(220, 38, 38, 0.2), transparent);
    }
    
    .stat-item {
        background: var(--card-bg);
        border-radius: var(--border-radius-xl);
        box-shadow: var(--shadow-md);
        padding: 3rem 2rem;
        margin-bottom: 2rem;
        transition: var(--transition);
        border: 1px solid rgba(229, 231, 235, 0.8);
        text-align: center;
        position: relative;
        overflow: hidden;
        height: 100%;
    }
    
    .stat-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--gradient-primary);
        border-radius: var(--border-radius-xl) var(--border-radius-xl) 0 0;
    }
    
    .stat-item::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        background: radial-gradient(circle, rgba(220, 38, 38, 0.1) 0%, transparent 70%);
        border-radius: 50%;
        transform: translate(-50%, -50%);
        transition: var(--transition);
    }
    
    .stat-item:hover {
        transform: translateY(-12px);
        box-shadow: var(--shadow-xl);
    }
    
    .stat-item:hover::after {
        width: 200px;
        height: 200px;
    }
    
    .stat-icon {
        font-size: 3.5rem;
        color: var(--primary-color);
        margin-bottom: 1.5rem;
        display: block;
        transition: var(--transition);
        position: relative;
        z-index: 2;
    }
    
    .stat-item:hover .stat-icon {
        transform: scale(1.1);
        color: var(--primary-dark);
    }
    
    .stat-number {
        font-size: 3rem;
        font-weight: 900;
        color: var(--secondary-color);
        margin-bottom: 0.75rem;
        display: block;
        position: relative;
        z-index: 2;
        line-height: 1;
    }
    
    .stat-text {
        font-size: 1.1rem;
        color: #6b7280;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        position: relative;
        z-index: 2;
    }

    .mission-section {
        padding: 100px 0;
        background: var(--light-bg);
        position: relative;
    }
    
    .mission-content {
        background: var(--card-bg);
        border-radius: var(--border-radius-xl);
        box-shadow: var(--shadow-lg);
        padding: 4rem;
        position: relative;
        overflow: hidden;
    }
    
    .mission-content::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--gradient-primary);
        border-radius: var(--border-radius-xl) var(--border-radius-xl) 0 0;
    }
    
    .mission-content h2 {
        font-size: 2.5rem;
        font-weight: 800;
        color: var(--secondary-color);
        margin-bottom: 2rem;
        line-height: 1.2;
    }
    
    .mission-content p {
        font-size: 1.1rem;
        color: #6b7280;
        line-height: 1.8;
        margin-bottom: 2rem;
    }
    
    .mission-content .btn {
        border-radius: var(--border-radius-lg);
        font-weight: 600;
        padding: 1rem 2rem;
        transition: var(--transition);
        position: relative;
        overflow: hidden;
    }
    
    .mission-content .btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: var(--transition);
    }
    
    .mission-content .btn:hover::before {
        left: 100%;
    }
    
    .mission-content .btn-primary {
        background: var(--primary-color);
        border-color: var(--primary-color);
    }
    
    .mission-content .btn-primary:hover {
        background: var(--primary-dark);
        border-color: var(--primary-dark);
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .hero-content h1 {
            font-size: 2.5rem;
        }
        
        .hero-content p {
            font-size: 1rem;
        }
        
        .section-title h2 {
            font-size: 2rem;
        }
        
        .about-card {
            padding: 2rem 1.5rem;
        }
        
        .mission-content {
            padding: 2.5rem 1.5rem;
        }
        
        .mission-content h2 {
            font-size: 2rem;
        }
        
        .stat-item {
            padding: 2rem 1.5rem;
        }
    }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top" style="z-index: 1030;">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="barangay-portal.php">
                <i class="bi bi-droplet-fill me-2"></i>
                <span class="fw-bold">Barangay Portal</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="barangay-portal.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="barangay-blood-drives.php">Blood Drives</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="barangay-about.php">About Us</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <a href="barangay-login.php" class="btn btn-outline-danger me-2" role="button" aria-label="Login as BHW">
                        <i class="bi bi-box-arrow-in-right me-1"></i>BHW Login
                    </a>
                    <a href="bhw-register.php" class="btn btn-danger" role="button" aria-label="Register as BHW">
                        <i class="bi bi-person-plus me-1"></i>Register
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container hero-content">
            <h1>About Us</h1>
            <p>Learn about our mission to improve healthcare accessibility and blood donation coordination in our barangays.</p>
        </div>
    </section>

    <!-- About Section -->
    <section class="about-section">
        <div class="container">
            <div class="section-title">
                <h2>Our Mission</h2>
                <p>We are dedicated to improving healthcare accessibility and blood donation coordination in our communities</p>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="about-card">
                        <div class="about-icon">
                            <i class="bi bi-heart-pulse"></i>
                        </div>
                        <div class="about-content">
                            <h3>Healthcare Coordination</h3>
                            <p>We coordinate blood donation drives and healthcare services to ensure that every community member has access to life-saving blood when they need it most.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="about-card">
                        <div class="about-icon">
                            <i class="bi bi-people"></i>
                        </div>
                        <div class="about-content">
                            <h3>Community Engagement</h3>
                            <p>We engage with local communities to raise awareness about the importance of blood donation and organize regular donation drives.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="about-card">
                        <div class="about-icon">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <div class="about-content">
                            <h3>Quality Assurance</h3>
                            <p>We maintain the highest standards of safety and quality in all our blood collection and distribution processes.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="stats-section">
        <div class="container">
            <div class="section-title">
                <h2>Our Impact</h2>
                <p>Track our collective efforts in improving healthcare accessibility and blood donation coordination</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="stat-item">
                        <i class="bi bi-people-fill stat-icon"></i>
                        <div class="stat-number"><?php echo $barangayStats[0]['total_donors'] ?? '0'; ?></div>
                        <div class="stat-text">Registered Donors</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-item">
                        <i class="bi bi-calendar-event stat-icon"></i>
                        <div class="stat-number"><?php echo $barangayStats[0]['total_drives'] ?? '0'; ?></div>
                        <div class="stat-text">Blood Drives Organized</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-item">
                        <i class="bi bi-activity stat-icon"></i>
                        <div class="stat-number"><?php echo $barangayStats[0]['recent_drives'] ?? '0'; ?></div>
                        <div class="stat-text">Recent Drives (30 days)</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Mission Section -->
    <section class="mission-section">
        <div class="container">
            <div class="mission-content">
                <h2>Our Commitment to the Community</h2>
                <p>We are committed to ensuring that every member of our community has access to safe, reliable blood supplies when they need them. Through our partnership with local blood banks and healthcare providers, we coordinate blood donation drives, manage blood inventory, and provide essential healthcare services to our barangays.</p>
                <p>Our platform connects barangay health workers, donors, and healthcare providers in a seamless network that saves lives and strengthens our communities. We believe that access to healthcare is a fundamental right, and we work tirelessly to make that right a reality for everyone.</p>
                <div class="text-center">
                    <a href="barangay-login.php" class="btn btn-primary">
                        <i class="bi bi-arrow-right me-2"></i>Join Our Mission
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Intersection Observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all cards and sections
        document.querySelectorAll('.about-card, .stat-item, .mission-content').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(el);
        });

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.style.background = 'rgba(255, 255, 255, 0.95)';
                navbar.style.backdropFilter = 'blur(20px)';
            } else {
                navbar.style.background = 'var(--card-bg)';
                navbar.style.backdropFilter = 'blur(20px)';
            }
        });

        // Add loading animation
        window.addEventListener('load', () => {
            document.body.style.opacity = '1';
        });

        // Initial body opacity
        document.body.style.opacity = '0';
        document.body.style.transition = 'opacity 0.5s ease';
    </script>
</body>
</html>
