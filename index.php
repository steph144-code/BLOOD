<?php
// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("Location: ../../login.php?role=patient");
    exit;
}

// Set dashboard flag
$isDashboard = true;
$pageTitle = "Patient Dashboard - Blood Bank Portal";

// Include database connection
require_once '../../config/db.php';

// Get patient information
$patientId = $_SESSION['user_id'];
$patient = getRow("SELECT * FROM patient_users WHERE id = ?", [$patientId]);

// Get blood request statistics
$totalRequests = getRow("SELECT COUNT(*) as count FROM blood_requests WHERE patient_id = ?", [$patientId]);
$totalRequests = $totalRequests ? $totalRequests['count'] : 0;

$pendingRequests = getRow("SELECT COUNT(*) as count FROM blood_requests WHERE patient_id = ? AND status = 'pending'", [$patientId]);
$pendingRequests = $pendingRequests ? $pendingRequests['count'] : 0;

$approvedRequests = getRow("SELECT COUNT(*) as count FROM blood_requests WHERE patient_id = ? AND status = 'approved'", [$patientId]);
$approvedRequests = $approvedRequests ? $approvedRequests['count'] : 0;

// Get recent blood requests
$recentRequests = executeQuery("
    SELECT * FROM blood_requests
    WHERE patient_id = ?
    ORDER BY request_date DESC
    LIMIT 5
", [$patientId]);

// Get unread notifications count for patient
$unreadNotifications = getRow("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND user_role = 'patient' AND is_read = 0", [$patientId]);
$unreadCount = $unreadNotifications ? $unreadNotifications['count'] : 0;

// Get recent notifications (limit 5)
$recentNotifications = executeQuery("SELECT * FROM notifications WHERE user_id = ? AND user_role = 'patient' ORDER BY created_at DESC LIMIT 5", [$patientId]);

// Mark notifications as read
executeQuery(
    "UPDATE notifications SET is_read = 1 WHERE user_id = ?",
    [$_SESSION['user_id']]
);

// Include header
?>


  <style>
  /* Base styles */
  .dashboard-content {
      flex: 1;
      display: flex;
      flex-direction: column;
      min-width: 0;
      height: 100vh;
      overflow-y: auto;
      overflow-x: hidden;
      padding: 0;
      margin-left: 300px;
      padding-top: 100px; /* Space for fixed header */
      position: relative;
      background-color: #f8f9fa;
  }

  .dashboard-header {
      background-color: #fff;
      border-bottom: 1px solid #e9ecef;
      position: fixed;
      top: 0;
      left: 300px; /* Position after sidebar */
      right: 0;
      z-index: 1021;
      height: auto;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
      padding: 1rem 1.5rem;
      overflow: visible;
  }
  
  .dashboard-header .header-content {
      display: flex;
      align-items: center;
      justify-content: space-between;
      width: 100%;
      position: relative;
  }

  .header-container {
      display: flex;
      align-items: center;
      gap: 2rem;
  }

  .dashboard-title {
      font-size: 1.5rem;
      font-weight: 600;
      color: #2c3e50;
      margin: 0;
      margin-right: auto;
  }

  .nav-section {
      display: flex;
      align-items: center;
      gap: 1.5rem;
  }

  .breadcrumb {
      display: flex;
      align-items: center;
      margin: 0;
      padding-left: 800px;
      list-style: none;
  }

  /* Responsive adjustments */
  @media (max-width: 991.98px) {
      .dashboard-content {
          margin-left: 0;
          padding-top: 100px; /* Space for fixed header on mobile */
      }
      
      .dashboard-header {
          left: 0;
          padding: 1rem;
      }
  }

  @media (max-width: 767.98px) {
      .dashboard-header .header-content {
          flex-wrap: wrap;
          gap: 0.5rem;
      }
      
      .dashboard-header .page-title {
          font-size: 1.1rem;
          flex: 1;
          min-width: 0;
          overflow: hidden;
          text-overflow: ellipsis;
          white-space: nowrap;
      }
      
      .dashboard-header .header-actions {
          gap: 0.5rem;
      }
      
      .dashboard-header .header-actions .btn {
          padding: 0.5rem;
      }
      
      .dashboard-header .header-actions span:not(.badge) {
          display: none;
      }
  }

  @media (max-width: 575.98px) {
      .dashboard-header {
          padding: 0.75rem 1rem;
      }
      
      .dashboard-header .header-actions {
          width: 100%;
          justify-content: flex-end;
      }
      
      .card-body {
          padding: 1rem;
      }
      
      .table-responsive {
          font-size: 0.875rem;
      }
      
      .btn {
          width: 100%;
          margin-bottom: 0.5rem;
      }
      
      .card {
          margin: 0 0.25rem 1rem;
      }
  }

  .dashboard-header {
      background-color: #fff;
      border-bottom: 1px solid #e5e9f2;
      padding: 1rem 2rem;
      position: sticky;
      top: 0;
      z-index: 1000;
  }

  .header-container {
      display: flex;
      align-items: center;
      gap: 2rem;
  }

  .dashboard-title {
      font-size: 1.5rem;
      font-weight: 600;
      color: #2c3e50;
      margin: 0;
      margin-right: auto;
  }

  .nav-section {
      display: flex;
      align-items: center;
      gap: 1.5rem;
  }

  .breadcrumb {
      display: flex;
      align-items: center;
      margin: 0;
      padding-left: 800px;
      list-style: none;
  }

  .breadcrumb-item {
      display: flex;
      align-items: center;
      color: #6c757d;
      font-size: 0.95rem;
      padding-left: 750px;
  }

  .breadcrumb-item a {
      color: #6c757d;
      text-decoration: none;
  }

  .breadcrumb-item + .breadcrumb-item::before {
      content: "›";
      color: #6c757d;
      margin: 0 0.75rem;
      font-size: 1.1rem;
  }

  .notification-btn {
      background: transparent;
      border: none;
      padding: 0;
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
  }

  .notification-btn i {
      font-size: 1.25rem;
      color: #2c3e50;
  }

  .notification-badge {
      position: absolute;
      top: -8px;
      right: -8px;
      background-color: #dc3545;
      color: white;
      border-radius: 50%;
      padding: 0.25rem;
      min-width: 18px;
      height: 18px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.75rem;
  }

  .hover-card {
      transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
  }

  .hover-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
  }
  </style>
  <!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle : 'Blood Bank Portal'; ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">



    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Custom CSS -->
    <?php
    // Determine the correct path for CSS files
    $basePath = '';
    if (strpos($_SERVER['PHP_SELF'], 'dashboard') !== false) {
        $basePath = '../../';
        echo '<link rel="stylesheet" href="' . $basePath . 'assets/css/dashboard.css">';
    }
    ?>
    <link rel="stylesheet" href="<?php echo $basePath; ?>assets/css/style.css">
    
    <!-- Custom JavaScript -->
    <?php if (strpos($_SERVER['PHP_SELF'], 'dashboard') !== false): ?>
        <script defer src="<?php echo $basePath; ?>assets/js/dashboard.js"></script>
    <?php endif; ?>
    
    <!-- QR Code library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <!-- PDF export libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
</head>
<body>
<div class="dashboard-container">
    <!-- Include sidebar -->
    <?php include_once '../../includes/sidebar.php'; ?>

    <div class="dashboard-content">
        <div class="dashboard-header">
            <div class="header-content">
                <h2 class="page-title">Patient Dashboard</h2>
                <div class="header-actions">
                    <?php include_once '../../includes/notification_bell.php'; ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle d-flex align-items-center" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="avatar me-2">
                                <i class="bi bi-person-circle fs-4"></i>
                            </div>
                            <span><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Patient'); ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../../logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="dashboard-main p-3">
                        <!-- Welcome Banner -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h3>Welcome back, <?php echo htmlspecialchars($patient['name'] ?? 'Patient'); ?>!</h3>
                            <p class="mb-0">Manage your blood requests and medical information from your patient dashboard.</p>

                            <?php if ($pendingRequests > 0): ?>
                                <div class="alert alert-info mt-3 mb-0">
                                    <i class="bi bi-info-circle me-2"></i>
                                    You have <strong><?php echo $pendingRequests; ?></strong> pending blood request<?php echo $pendingRequests > 1 ? 's' : ''; ?>.
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="blood-type-badge">
                                <span><?php echo htmlspecialchars($patient['blood_type'] ?? 'N/A'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

          
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <a href="request-history.php" class="text-decoration-none">
                        <div class="card border-0 shadow-sm h-100 hover-card">
                            <div class="card-body text-center">
                                <div class="display-4 text-danger mb-2">
                                    <i class="bi bi-clipboard-check"></i>
                                </div>
                                <h3 class="counter h2 fw-bold"><?php echo $totalRequests; ?></h3>
                                <p class="text-muted">Total Requests</p>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="request-history.php?filter=pending" class="text-decoration-none">
                        <div class="card border-0 shadow-sm h-100 hover-card">
                            <div class="card-body text-center">
                                <div class="display-4 text-warning mb-2">
                                    <i class="bi bi-hourglass-split"></i>
                                </div>
                                <h3 class="counter h2 fw-bold"><?php echo $pendingRequests; ?></h3>
                                <p class="text-muted">Pending Requests</p>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="request-history.php?filter=approved" class="text-decoration-none">
                        <div class="card border-0 shadow-sm h-100 hover-card">
                            <div class="card-body text-center">
                                <div class="display-4 text-success mb-2">
                                    <i class="bi bi-check-circle"></i>
                                </div>
                                <h3 class="counter h2 fw-bold"><?php echo $approvedRequests; ?></h3>
                                <p class="text-muted">Approved Requests</p>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Quick Actions and Recent Requests -->
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white border-0 py-3">
                            <h4 class="card-title mb-0">Quick Actions</h4>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-3">
                                <a href="request-blood.php" class="btn btn-danger">
                                    <i class="bi bi-droplet me-2"></i  class="btn btn-danger">
                                    <i class="bi bi-droplet me-2"></i>Request Blood
                                </a>
                                <a href="banks.php" class="btn btn-outline-danger">
                                    <i class="bi bi-hospital me-2"></i>Find Blood Banks
                                </a>
                                <a href="records.php" class="btn btn-outline-danger">
                                    <i class="bi bi-file-medical me-2"></i>Medical Records
                                </a>
                                <a href="directory.php" class="btn btn-outline-danger">
                                    <i class="bi bi-people me-2"></i>Donor Directory
                                </a>
                            </div>

                            <div class="mt-4">
                                <h5>Need Help?</h5>
                                <p class="small text-muted mb-2">Contact our support team for assistance with your blood requests or account.</p>
                                <a href="help.php" class="btn btn-sm btn-outline-secondary w-100">
                                    <i class="bi bi-question-circle me-2"></i>Get Support
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0">Recent Blood Requests</h4>
                           
                        </div>
                        <div class="card-body">
                            <?php if ($recentRequests && count($recentRequests) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Blood Type</th>
                                                <th>units</th>
                                                <th>Hospital</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentRequests as $request): ?>
                                                <tr>
                                                    <td><?php echo date('M d, Y', strtotime($request['request_date'])); ?></td>
                                                    <td>
                                                        <span class="badge bg-danger"><?php echo $request['blood_type']; ?></span>
                                                    </td>
                                                    <td><?php echo $request['units_requested']; ?></td>
                                                    <td><?php echo $request['hospital'] && $request['hospital'] !== '0' ? $request['hospital'] : 'Not specified'; ?></td>
                                                    <td>
                                                        <?php if ($request['status'] === 'approved'): ?>
                                                            <span class="badge bg-success">Approved</span>
                                                        <?php elseif ($request['status'] === 'pending'): ?>
                                                            <span class="badge bg-warning">Pending</span>
                                                        <?php elseif ($request['status'] === 'rejected'): ?>
                                                            <span class="badge bg-danger">Rejected</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Processing</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <a href="request-details.php?id=<?php echo $request['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-center mt-3">
                                    <a href="request-history.php" class="btn btn-sm btn-outline-danger">View All Requests</a>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <div class="display-4 text-muted mb-3">
                                        <i class="bi bi-clipboard"></i>
                                    </div>
                                    <p class="mb-3">You haven't made any blood requests yet.</p>
                                    <a href="request-blood.php" class="btn btn-danger">Make Your First Request</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
                            </body>
                            </html>

<?php include_once '../../includes/footer.php'; ?>

<!-- Print Utilities -->
<script src="../../assets/js/print-utils.js"></script>
