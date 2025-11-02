<?php
// Include database connection
require_once 'config/db.php';



// Get Red Cross information
$redcross = getRow("SELECT * FROM redcross_users WHERE id = 1"); // Assuming ID 1 is the main Red Cross account

// Get blood inventory
$bloodInventory = executeQuery("
    SELECT blood_type, 
           SUM(units) as total_units
    FROM blood_inventory
    WHERE organization_type = 'redcross' 
    AND status = 'Available'
    GROUP BY blood_type
    ORDER BY blood_type
");

// Initialize empty array if query fails
if ($bloodInventory === false) {
    $bloodInventory = [];
}

// Get upcoming blood drives
$upcomingDrives = executeQuery("
    SELECT bd.*, b.name as barangay_name
    FROM blood_drives bd
    JOIN barangay_users b ON bd.barangay_id = b.id
    WHERE bd.organization_type = 'redcross' AND bd.date >= CURDATE() AND bd.status = 'Scheduled'
    ORDER BY bd.date ASC
    LIMIT 5
");

// Get donation statistics
$donationStats = getRow("
    SELECT
        COUNT(*) as total_donations,
        SUM(units) as total_units,
        COUNT(DISTINCT donor_id) as unique_donors
    FROM donations
    WHERE organization_type = 'redcross'
");

// Page title
$pageTitle = "Red Cross Blood Bank - Blood Bank Portal";



// Get blood donations
$status = isset($_GET['status']) ? sanitize($_GET['status']) : 'all';
$whereClause = "WHERE bd.organization_type = 'redcross'";

if ($status !== 'all') {
    $whereClause .= " AND bd.status = '{$status}'";
}

// Fetch donations from redcross with donor info
$bloodDonations = executeQuery("
    SELECT d.*, du.name AS donor_name, du.phone, du.blood_type AS donor_blood_type, du.city
    FROM donations d
    JOIN donor_users du ON d.donor_id = du.id
    WHERE d.organization_type = 'redcross'
    ORDER BY
        CASE
            WHEN d.status = 'Pending' THEN 1
            WHEN d.status = 'Approved' THEN 2
            WHEN d.status = 'Completed' THEN 3
            WHEN d.status = 'Rejected' THEN 4
            WHEN d.status = 'Cancelled' THEN 5
        END,
        d.donation_date DESC
");

// Check if blood donations were fetched correctly
if ($bloodDonations === false) {
    echo "Error in fetching donations.";
} else {
    // Proceed with your logic
}

// Get counts for each status
$pendingCount = getCount("SELECT COUNT(*) FROM donations WHERE organization_type = 'redcross' AND status = 'Pending'");
$approvedCount = getCount("SELECT COUNT(*) FROM donations WHERE organization_type = 'redcross' AND status = 'Approved'");
$completedCount = getCount("SELECT COUNT(*) FROM donations WHERE organization_type = 'redcross' AND status = 'Completed'");
$rejectedCount = getCount("SELECT COUNT(*) FROM donations WHERE organization_type = 'redcross' AND status = 'Rejected'");

$totalCount = $pendingCount + $approvedCount + $completedCount + $rejectedCount;

// Get donors for manual entry
$donors = executeQuery("SELECT id, name, blood_type FROM donor_users ORDER BY name");

// Check if donors were fetched correctly
if ($donors === false) {
    echo "Error in fetching donors.";
} else {
    // Process donor data
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title><?php echo $pageTitle; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->


    <!-- website font  -->
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css"
        integrity="sha384-50oBUHEmvpQ+1lW4y57PTFmhCaXp0ML5d60M1M7uH2+nqUivzIebhndOJK28anvf" crossorigin="anonymous">

    <!-- Removed Bootstrap 4 include to prevent conflicts; keep any custom CSS if needed -->
    <!-- <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css" /> -->
    <link rel="stylesheet" href="css/swiper.min.css">
    <link rel="stylesheet" type="text/css" href="css/animate.css" />
    <link rel="stylesheet" type="text/css" href="css/style.css" />

    <title>Blood Bank</title>
</head>
    <style>
        :root {
            --primary-color: #dc3545;
            --secondary-color: #6c757d;
            --light-bg: #f8f9fa;
            --dark-bg: #343a40;
            --border-radius: 15px;
            --box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            overflow-x: hidden;
            padding-top: 80px;
        }

       /* Navbar Styles */
			#Nav2 {
				position: fixed;
				top: 0;
				left: 0;
				right: 0;
				z-index: 1000;
				background: white;
				box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
				font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
			}

			#Nav2 .navbar {
				padding: 1rem 0;
			}

			#Nav2 .navbar-brand img {
				transition: all 0.3s ease;
			}

			#Nav2 .navbar-brand:hover img {
				transform: scale(1.05);
			}

			#Nav2 .nav-link {
				color: #333;
				font-weight: 500;
				font-size: 15px;
				padding: 0.5rem 1rem;
				transition: all 0.3s ease;
				letter-spacing: 0.5px;
			}

			#Nav2 .nav-link:hover,
			#Nav2 .nav-link.selected {
				color: #d22a33;
			}

			#Nav2 .btn {
				padding: 0.5rem 1.5rem;
				border-radius: 25px;
				font-weight: 500;
				font-size: 14px;
				transition: all 0.3s ease;
				letter-spacing: 0.5px;
			}

			#Nav2 .btn.signup {
				background-color: #d22a33;
				color: #fff;
				border: 2px solid #d22a33;
			}

			#Nav2 .btn.signup:hover {
				background-color: #fff;
				color: #d22a33;
			}

			#Nav2 .btn.login {
				background-color: #fff;
				color: #d22a33;
				border: 2px solid #d22a33;
			}

			#Nav2 .btn.login:hover {
				background-color: #d22a33;
				color: #fff;
			}

			@media (max-width: 991.98px) {
				#Nav2 .navbar-collapse {
					background-color: #fff;
					padding: 1rem;
					border-radius: 8px;
					box-shadow: 0 2px 4px rgba(0,0,0,0.1);
				}

				#Nav2 .nav-link {
					padding: 0.75rem 1rem;
					font-size: 14px;
				}

				#Nav2 .d-flex {
					margin-top: 1rem;
				}

				#Nav2 .btn {
					font-size: 13px;
					padding: 0.4rem 1.2rem;
				}
			}


        /* Hero Section */
        .hero-section {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('assets/img/bg3.png');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            position: relative;
            min-height: 50vh;
            display: flex;
            align-items: center;
        }

        .hero-content {
            text-align: center;
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .hero-content h1 {
            font-size: clamp(2rem, 5vw, 3.5rem);
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .hero-content p {
            font-size: clamp(1rem, 2vw, 1.2rem);
            line-height: 1.6;
            margin-bottom: 2rem;
        }

        /* Blood Type Container */
        .blood-type-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            padding: 20px;
        }

        .blood-type-item {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 20px;
            text-align: center;
            box-shadow: var(--box-shadow);
            transition: transform 0.3s ease;
        }

        .blood-type-item:hover {
            transform: translateY(-5px);
        }

        .blood-type-badge {
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-weight: bold;
            font-size: 1.5rem;
            color: white;
            background: linear-gradient(135deg, var(--primary-color) 0%, #a71d2a 100%);
            margin: 0 auto 15px;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        /* Blood Drive Cards */
        .blood-drive-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            transition: all 0.3s ease;
            height: 100%;
            box-shadow: var(--box-shadow);
            border: none;
        }

        .blood-drive-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .blood-drive-date {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--primary-color) 0%, #a71d2a 100%);
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        .blood-drive-date .day {
            font-size: 1.8rem;
            font-weight: bold;
            line-height: 1;
        }

        .blood-drive-date .month {
            font-size: 0.9rem;
            text-transform: uppercase;
        }

        /* Statistics Section */
        .stat-item {
            background: white;
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            text-align: center;
            transition: transform 0.3s ease;
            height: 100%;
        }

        .stat-item:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
            background: var(--light-bg);
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin: 0 auto 1rem;
        }

        .stat-number {
            font-size: clamp(1.8rem, 3vw, 2.5rem);
            font-weight: 700;
            color: var(--dark-bg);
            margin-bottom: 0.5rem;
        }

        .stat-text {
            font-size: 1rem;
            color: var(--secondary-color);
        }

        /* Responsive Adjustments */
        @media (max-width: 991.98px) {
            .hero-section {
                padding: 80px 0;
                min-height: 40vh;
            }

            .blood-type-container {
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            }

            .stat-item {
                padding: 20px;
            }
        }

        @media (max-width: 767.98px) {
            .hero-section {
                padding: 60px 0;
            }

            .blood-type-badge {
                width: 60px;
                height: 60px;
                font-size: 1.3rem;
            }

            .blood-drive-date {
                width: 60px;
                height: 60px;
            }

            .stat-icon {
                width: 60px;
                height: 60px;
                font-size: 2rem;
            }
        }

        @media (max-width: 575.98px) {
            .hero-section {
                padding: 40px 0;
            }

            .blood-type-container {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 15px;
                padding: 15px;
            }

            .blood-type-item {
                padding: 15px;
            }

            .blood-type-badge {
                width: 50px;
                height: 50px;
                font-size: 1.1rem;
            }

            .stat-item {
                padding: 15px;
            }
        }

        /* Footer */
        .footer {
            background: linear-gradient(135deg, var(--dark-bg) 0%, #1a1e21 100%);
            color: white;
            padding: 60px 0 20px;
        }

        .footer-links h5 {
            color: white;
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            position: relative;
        }

        .footer-links h5::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -8px;
            width: 40px;
            height: 2px;
            background-color: var(--primary-color);
        }

        .footer-links ul {
            list-style: none;
            padding: 0;
        }

        .footer-links ul li {
            margin-bottom: 12px;
        }

        .footer-links ul li a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .footer-links ul li a:hover {
            color: white;
            padding-left: 5px;
        }

        .social-icons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            margin-right: 10px;
            color: white;
            transition: all 0.3s ease;
        }

        .social-icons a:hover {
            background-color: var(--primary-color);
            transform: translateY(-3px);
        }

        /* Improve mobile responsiveness */
        @media (max-width: 767.98px) {
            .blood-type-container {
                grid-template-columns: repeat(2, 1fr);
            }

            .stat-item {
                margin-bottom: 1rem;
            }

            .blood-drive-card {
                margin-bottom: 1rem;
            }

            .footer {
                text-align: center;
            }

            .footer-links {
                margin-bottom: 2rem;
            }

            .social-icons {
                justify-content: center;
                margin-bottom: 2rem;
            }
        }

        /* Small screen adjustments */
        @media (max-width: 575.98px) {
            .blood-type-container {
                grid-template-columns: repeat(1, 1fr);
            }

            .hero-content h1 {
                font-size: 2rem;
            }

            .stat-number {
                font-size: 1.5rem;
            }
        }
    </style>

<body>



    <!-- Navbar 2 Start -->
    <section id="Nav2">
        <nav class="navbar navbar-expand-lg navbar-light">
            <div class="container">
                <a class="navbar-brand" href="redcrossportal.php">
                    <img src="imgs/rc.png" alt="Red Cross Logo" style="max-width: 120px;">
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav mx-auto" role="menu">
                        <li class="nav-item">
                            <a class="nav-link selected" href="redcrossportal.php">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="aboutrc.html">About Us</a>
                        </li>
                       
                        <li class="nav-item">
                            <a class="nav-link" href="contactrc.html">Contact Us</a>
                        </li>
                    </ul>
                    <div class="d-flex ms-3" role="group" aria-label="Quick actions">
                        <button class="btn login" onclick="window.location.href = 'index.php';" aria-label="Login as Red Cross">Back</button>
                    </div>
                </div>
            </div>
        </nav>
    </section>
    <!-- Navbar 2 End -->

    

    <!-- Header Start -->
    <section id="header">
        <div class="container">
            <!-- <h1>We are seeking for a better community health.</h1>
            <h4>Lorem ipsum dolor sit amet consectetur adipisicing elit. Tempora repellat inventore nemo repudiandae
                ipsum quos.</h4>
            <button class="btn more" onclick= "window.location.href = 'aboutrc.html';">More</button> -->
        </div>
    </section>
    <!-- Header End -->

    <!-- Sub Header Start -->
    <section id="sub-header">
        <div class="container">
            <h3>A SINGLE PINT CAN SAVE THREE LIVES, A SINGLE GESTURE CAN CREATE A MILLION SMILES.</h3>
        </div>
    </section>
    <!-- Sub Header End -->
    <!-- Blood Inventory Section -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <h2 class="fw-bold mb-4">Blood Inventory</h2>
                    <p>Check the availability of different blood types at our Red Cross Blood Bank. Our inventory is updated daily to provide accurate information.</p>

                    <div class="blood-type-container">
                        <?php
                        $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                        $inventoryMap = [];

                        // Create a map of blood type to units
                        if (is_array($bloodInventory)) {
                            foreach ($bloodInventory as $item) {
                                $inventoryMap[$item['blood_type']] = (int)$item['total_units'];
                            }
                        }

                        foreach ($bloodTypes as $bloodType):
                            $units = isset($inventoryMap[$bloodType]) ? $inventoryMap[$bloodType] : 0;
                            
                            $statusClass = 'danger';
                            $statusText = 'Critical';

                            if ($units > 20) {
                                $statusClass = 'success';
                                $statusText = 'Good';
                            } elseif ($units > 10) {
                                $statusClass = 'warning';
                                $statusText = 'Low';
                            }
                        ?>
                            <div class="blood-type-item">
                                <div class="blood-type-badge"><?php echo $bloodType; ?></div>
                                <h4 class="mb-1"><?php echo $units; ?> units</h4>
                                <span class="badge bg-<?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>


                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h3 class="card-title fw-bold mb-4">Contact Information</h3>

                            <div class="d-flex mb-3">
                                <div class="me-3 text-danger">
                                    <i class="bi bi-geo-alt-fill fs-4"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Address</h5>
                                    <p class="mb-0">10th St, Bacolod CIty, Philippines</p>
                                </div>
                            </div>

                            <div class="d-flex mb-3">
                                <div class="me-3 text-danger">
                                    <i class="bi bi-telephone-fill fs-4"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Phone</h5>
                                    <p class="mb-0">0968 329 2625</p>
                                </div>
                            </div>

                            <div class="d-flex mb-3">
                                <div class="me-3 text-danger">
                                    <i class="bi bi-envelope-fill fs-4"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Email</h5>
                                    <p class="mb-0">negros.occidental@redcross.org.ph</p>
                                </div>
                            </div>

                            <div class="d-flex mb-4">
                                <div class="me-3 text-danger">
                                    <i class="bi bi-clock-fill fs-4"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1">Operating Hours</h5>
                                    <p class="mb-0">Always open</p>
                                </div>
                            </div>

                            <div class="d-grid">
                                <a href="contact.php" class="btn btn-danger">Contact Us</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Upcoming Blood Drives Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="fw-bold mb-4">Upcoming Blood Drives</h2>

            <div class="row g-4">
                <?php if (count($upcomingDrives) > 0): ?>
                    <?php foreach ($upcomingDrives as $drive): ?>
                        <div class="col-md-4">
                            <div class="card blood-drive-card h-100 border-0 shadow-sm">
                                <div class="card-body p-4">
                                    <div class="d-flex mb-3">
                                        <div class="blood-drive-date me-3">
                                            <span class="day"><?php echo date('d', strtotime($drive['date'])); ?></span>
                                            <span class="month"><?php echo date('M', strtotime($drive['date'])); ?></span>
                                        </div>
                                        <div>
                                            <h5 class="card-title"><?php echo $drive['title']; ?></h5>
                                            <p class="card-text text-muted mb-0">
                                                <i class="bi bi-geo-alt me-1"></i> <?php echo $drive['location']; ?>, <?php echo $drive['barangay_name']; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <p class="card-text">
                                            <i class="bi bi-clock me-2"></i>
                                            <?php echo date('g:i A', strtotime($drive['start_time'])); ?> -
                                            <?php echo date('g:i A', strtotime($drive['end_time'])); ?>
                                        </p>
                                    </div>
                                    <div class="d-grid">
                                        <a href="login.php?role=donor" class="btn btn-outline-danger">Register to Donate</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-calendar-x display-1 text-muted"></i>
                        <p class="mt-3">No upcoming blood drives scheduled at the moment.</p>
                        <p>Please check back later or contact us directly.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="text-center mt-4">
                <a href="blood-drives.php" class="btn btn-danger">View All Blood Drives</a>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="fw-bold mb-4 text-center">Our Impact</h2>

            <div class="row g-4">
                <div class="col-md-3">
                    <div class="stat-item h-100">
                        <div class="stat-icon">
                            <i class="bi bi-droplet-fill"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($donationStats['total_donations']); ?></div>
                        <div class="stat-text">Total Donations</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item h-100">
                        <div class="stat-icon">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($donationStats['unique_donors']); ?></div>
                        <div class="stat-text">Unique Donors</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item h-100">
                        <div class="stat-icon">
                            <i class="bi bi-heart-pulse-fill"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($donationStats['total_units'] * 3); ?></div>
                        <div class="stat-text">Lives Saved</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item h-100">
                        <div class="stat-icon">
                            <i class="bi bi-hospital-fill"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($donationStats['total_units']); ?></div>
                        <div class="stat-text">units Collected</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="fw-bold mb-4">Our Services</h2>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="text-danger mb-3">
                                <i class="bi bi-droplet-half fs-1"></i>
                            </div>
                            <h4 class="card-title">Blood Collection</h4>
                            <p class="card-text">We collect whole blood donations from voluntary donors. Each donation can save up to three lives.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="text-danger mb-3">
                                <i class="bi bi-clipboard2-pulse fs-1"></i>
                            </div>
                            <h4 class="card-title">Blood Testing</h4>
                            <p class="card-text">All donated blood undergoes rigorous testing for infectious diseases to ensure safety for recipients.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="text-danger mb-3">
                                <i class="bi bi-box-seam fs-1"></i>
                            </div>
                            <h4 class="card-title">Blood Storage</h4>
                            <p class="card-text">We maintain proper storage facilities to preserve blood components at optimal conditions.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="text-danger mb-3">
                                <i class="bi bi-truck fs-1"></i>
                            </div>
                            <h4 class="card-title">Blood Distribution</h4>
                            <p class="card-text">We distribute blood products to hospitals and healthcare facilities as needed for patient care.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="text-danger mb-3">
                                <i class="bi bi-calendar-event fs-1"></i>
                            </div>
                            <h4 class="card-title">Blood Drives</h4>
                            <p class="card-text">We organize regular blood donation drives in communities, schools, and workplaces.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="text-danger mb-3">
                                <i class="bi bi-megaphone fs-1"></i>
                            </div>
                            <h4 class="card-title">Awareness Programs</h4>
                            <p class="card-text">We conduct educational programs to raise awareness about the importance of blood donation.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    

    <!-- Citizen's Charter Start -->
    <section id="articles" class="py-5">
        <div class="container">
            <h2 class="text-center mb-4">Citizen's Charter</h2>
            <p class="text-center mb-5">Our commitment to transparent and efficient service delivery</p>
            
            <div class="row g-4">
                <!-- Blood Donation Service -->
                <div class="col-lg-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-header bg-danger text-white">
                            <h4 class="mb-0">Blood Donation Service</h4>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title">Requirements</h5>
                            <ul class="mb-4">
                                <li>Valid ID</li>
                                <li>Age: 16-65 years old</li>
                                <li>Weight: At least 50kg</li>
                                <li>Good health condition</li>
                                <li>No recent major surgery</li>
                            </ul>

                            <h5 class="card-title">Procedure</h5>
                            <ol class="mb-4">
                                <li>Registration</li>
                                <li>Interview</li>
                                <li>Blood Testing</li>
                                
                                <li>Blood Collection</li>
                            </ol>

                           
                        </div>
                    </div>
                </div>

                <!-- Blood Request Service -->
                <div class="col-lg-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-header bg-danger text-white">
                            <h4 class="mb-0">Blood Request Service</h4>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title">Requirements</h5>
                            <ul class="mb-4">
                                <li>blood request form</li>
                                <li>Referral letter from barangay (if dont have blood card)</li>
                                <li>STROBOX/COOLER with ICE</li>
                                <li>Corresponding Processing fee</li>
                            </ul>

                            <h5 class="card-title">Procedure</h5>
                            <ol class="mb-4">
                                <li>Submit complete requirements</li>
                                <li>Verification of documents</li>
                                <li>Blood availability check</li>
                                <li>Processing of request</li>
                                <li>Release of blood products</li>
                            </ol>

                            
                        </div>
                    </div>
                </div>

                <!-- Blood Testing Service -->
                <div class="col-lg-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-header bg-danger text-white">
                            <h4 class="mb-0">Blood Testing Service</h4>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title">Requirements</h5>
                            <ul class="mb-4">
                                <li>Valid ID</li>
                                <li>Doctor's request form (if applicable)</li>
                                <li>Previous test results (if any)</li>
                            </ul>

                            <h5 class="card-title">Procedure</h5>
                            <ol class="mb-4">
                                <li>Testing for Hepa B, Hepa C, HIV, Syphilis, and Malaria</li>
                                <li>Other Screening tests: Hgb, Blood typing, Vital signs</li>
                               
                            </ol>

                           
                        </div>
                    </div>
                </div>

                <!-- Blood Drive Organization -->
                <div class="col-lg-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-header bg-danger text-white">
                            <h4 class="mb-0">Blood Drive Organization</h4>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title">Requirements</h5>
                            <ul class="mb-4">
                                <li>Official letter of request</li>
                                <li>Proposed venue details</li>
                                <li>Expected number of donors</li>
                                <li>Organization's registration documents</li>
                            </ul>

                            <h5 class="card-title">Procedure</h5>
                            <ol class="mb-4">
                                <li>Submit request letter</li>
                                <li>Site assessment</li>
                                <li>Schedule confirmation</li>
                                <li>MOA signing</li>
                                <li>Blood drive execution</li>
                            </ol>

                           
                        </div>
                    </div>
                </div>
            </div>

           
    </section>
    <!-- Guidelines End -->


    

   

      <!-- Footer -->
      <footer class="footer py-5">
          <div class="container">
              <div class="row g-4">
                  <div class="col-lg-4 col-md-6">
                      <div class="footer-about">
                          <div class="footer-logo d-flex align-items-center mb-3">
                              <img src="imgs/rc.png" alt="Red Cross Logo" style="height: 50px; margin-right: 10px;">
                              <h4 class="text-white mb-0">Philippine Red Cross</h4>
                          </div>
                          <p class="text-white-50 mb-3">Born officially in 1947, the Philippine Red Cross has truly become the premier humanitarian organization in the country, committed to provide quality life-saving services that protect life and dignity of Filipinos.</p>
                          <div class="social-icons">
                              <a href="https://www.facebook.com/phredcross" target="_blank"><i class="fab fa-facebook-f"></i></a>
                              <a href="https://twitter.com/philredcross" target="_blank"><i class="fab fa-twitter"></i></a>
                              <a href="https://www.instagram.com/philredcross/" target="_blank"><i class="fab fa-instagram"></i></a>
                              <a href="http://www.linkedin.com/company/1089054" target="_blank"><i class="fab fa-linkedin-in"></i></a>
                          </div>
                      </div>
                  </div>

                  <div class="col-lg-2 col-md-6">
                      <div class="footer-links">
                          <h5>Quick Links</h5>
                          <ul>
                              <li><a href="redcrossportal.php">Home</a></li>
                              <li><a href="aboutrc.html">About Us</a></li>
                              <li><a href="blood-drives.php">Blood Drives</a></li>
                              <li><a href="requests.html">Donations</a></li>
                              <li><a href="contactrc.html">Contact Us</a></li>
                          </ul>
                      </div>
                  </div>

                  <div class="col-lg-3 col-md-6">
                      <div class="footer-links">
                          <h5>Contact Information</h5>
                          <ul>
                              <li>
                                  <i class="fas fa-map-marker-alt me-2"></i>
                                  10th St, Bacolod City, Philippines
                              </li>
                              <li>
                                  <i class="fas fa-phone me-2"></i>
                                  Emergency: 143
                              </li>
                              <li>
                                  <i class="fas fa-phone-alt me-2"></i>
                                  (034) 434 8541
                              </li>
                              <li>
                                  <i class="fas fa-envelope me-2"></i>
                                  negros.occidental@redcross.org.ph
                              </li>
                          </ul>
                      </div>
                  </div>

                  <div class="col-lg-3 col-md-6">
                      <div class="footer-links">
                          <h5>Operating Hours</h5>
                          <ul>
                              <li><i class="far fa-clock me-2"></i>Always Open</li>
                          </ul>
                      </div>
                  </div>
              </div>

              <hr class="mt-4 mb-3 border-secondary">

              <div class="row align-items-center">
                  <div class="col-md-6">
                      <p class="text-white-50 mb-md-0 text-center text-md-start">
                          &copy; <?php echo date('Y'); ?> Philippine Red Cross. All rights reserved.
                      </p>
                  </div>
                  <div class="col-md-6">
                      <div class="d-flex justify-content-center justify-content-md-end">
                          <a href="#" class="text-white-50 me-4">Privacy Policy</a>
                          <a href="#" class="text-white-50 me-4">Terms of Service</a>
                          <a href="#" class="text-white-50">Cookie Policy</a>
                      </div>
                  </div>
              </div>
          </div>
      </footer>

      <!-- Bootstrap 5 Bundle (includes Popper) -->
      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
      <script type="text/javascript" src="js/swiper.min.js"></script>
      <script type="text/javascript" src="js/wow.min.js"></script>
      <script type="text/javascript" src="js/main.js"></script>

      <script>
        // Smooth scrolling for anchor links (vanilla JS)
        document.addEventListener('click', function(e) {
          const link = e.target.closest('a[href^="#"]');
          if (!link) return;
          const targetId = link.getAttribute('href');
          if (targetId.length > 1) {
            const el = document.querySelector(targetId);
            if (el) {
              e.preventDefault();
              const y = el.getBoundingClientRect().top + window.pageYOffset - 80;
              window.scrollTo({ top: y, behavior: 'smooth' });
            }
          }
        });

        // Active nav link on scroll
        const sections = document.querySelectorAll('.section');
        const navLinks = document.querySelectorAll('.navbar-nav .nav-link');
        function onScroll() {
          const scrollY = window.pageYOffset + 82;
          sections.forEach((sec, i) => {
            const top = sec.offsetTop;
            const bottom = top + sec.offsetHeight;
            if (scrollY >= top && scrollY < bottom) {
              navLinks.forEach(l => l.classList.remove('active'));
              if (navLinks[i]) navLinks[i].classList.add('active');
            }
          });
        }
        window.addEventListener('scroll', onScroll);
      </script>
  </body>

  </html>
