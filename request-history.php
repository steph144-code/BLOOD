<?php
// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("Location: ../../login.php?role=patient");
    exit;
}

// Set page title
$pageTitle = "Request History - Blood Bank Portal";

// Include database connection
require_once '../../config/db.php';

// Get patient information
$patientId = $_SESSION['user_id'];
$patient = getRow("SELECT * FROM patient_users WHERE id = ?", [$patientId]);

// Get blood request history
$requestHistory = executeQuery("
    SELECT * FROM blood_requests
    WHERE patient_id = ?
    ORDER BY request_date DESC
", [$patientId]);

// Enhanced frequency tracking for blood requests
$requestFrequencyStats = [
    'total_requests' => count($requestHistory),
    'total_units_requested' => array_sum(array_column($requestHistory ?: [], 'units_requested')),
    'total_units_approved' => array_sum(array_column($requestHistory ?: [], 'units_approved')),
    'last_request' => !empty($requestHistory) ? $requestHistory[0]['request_date'] : null,
    'first_request' => !empty($requestHistory) ? end($requestHistory)['request_date'] : null,
    'requests_this_year' => 0,
    'requests_last_6_months' => 0,
    'requests_last_3_months' => 0,
    'request_frequency_category' => 'No Requests',
    'approval_rate' => 0
];

// Calculate requests by time periods
$currentYear = date('Y');
$sixMonthsAgo = date('Y-m-d', strtotime('-6 months'));
$threeMonthsAgo = date('Y-m-d', strtotime('-3 months'));

if (is_array($requestHistory)) {
    $approvedCount = 0;
    foreach ($requestHistory as $request) {
        $requestDate = $request['request_date'];
        if (date('Y', strtotime($requestDate)) == $currentYear) {
            $requestFrequencyStats['requests_this_year']++;
        }
        if ($requestDate >= $sixMonthsAgo) {
            $requestFrequencyStats['requests_last_6_months']++;
        }
        if ($requestDate >= $threeMonthsAgo) {
            $requestFrequencyStats['requests_last_3_months']++;
        }
        if ($request['status'] === 'approved') {
            $approvedCount++;
        }
    }
    
    // Calculate approval rate
    if (count($requestHistory) > 0) {
        $requestFrequencyStats['approval_rate'] = round(($approvedCount / count($requestHistory)) * 100, 1);
    }
}

// Determine request frequency category
if ($requestFrequencyStats['total_requests'] == 0) {
    $requestFrequencyStats['request_frequency_category'] = 'No Requests';
} elseif ($requestFrequencyStats['total_requests'] == 1) {
    $requestFrequencyStats['request_frequency_category'] = 'First Time Requester';
} elseif ($requestFrequencyStats['requests_last_6_months'] >= 3) {
    $requestFrequencyStats['request_frequency_category'] = 'Frequent Requester';
} elseif ($requestFrequencyStats['requests_last_6_months'] >= 1) {
    $requestFrequencyStats['request_frequency_category'] = 'Regular Requester';
} elseif ($requestFrequencyStats['total_requests'] > 1) {
    $requestFrequencyStats['request_frequency_category'] = 'Occasional Requester';
} else {
    $requestFrequencyStats['request_frequency_category'] = 'New Requester';
}

// Monthly request pattern
$monthlyRequests = executeQuery("
    SELECT 
        DATE_FORMAT(request_date, '%Y-%m') as month,
        COUNT(*) as request_count,
        SUM(units_requested) as total_units_requested,
        SUM(units_approved) as total_units_approved
    FROM blood_requests 
    WHERE patient_id = ? 
    AND request_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(request_date, '%Y-%m')
    ORDER BY month DESC
", [$patientId]) ?: [];


?>
<!DOCTYPE html>
<html lang="en" class="h-100">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Blood Bank Portal - Request History">
    <title><?php echo isset($pageTitle) ? $pageTitle : 'Blood Bank Portal'; ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    
    <!-- Universal Print Functions -->
    <script src="../../assets/js/universal-print.js"></script>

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

    <style>
        /* Full height layout */
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        .dashboard-container {
            flex: 1;
            display: flex;
            min-height: 100vh;
            width: 95%;
            position: relative;
        }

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
        
        .dashboard-header .page-title {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .dashboard-header .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
            position: relative;
            z-index: 1021;
        }
        
        .dashboard-header .dropdown {
            position: relative;
            z-index: 1021;
        }
        
        .dashboard-header .dropdown-menu {
            position: absolute !important;
            right: 0 !important;
            left: auto !important;
            top: 100% !important;
            margin-top: 0.5rem !important;
            z-index: 1050 !important;
            transform: none !important;
        }

        .dashboard-main {
            flex: 1;
            overflow-y: auto;
            padding: 1.5rem !important;
        }

        /* Table improvements */
        .table-responsive {
            margin: 0;
            border-radius: 0.5rem;
            background-color: #fff;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        /* Card improvements */
        .card {
            height: 100%;
            transition: transform 0.2s ease-in-out;
        }

        .card:hover {
            transform: translateY(-2px);
        }

        /* Status cards grid */
        .status-cards {
            margin: 0 -0.5rem;
        }

        .status-card {
            padding: 0.5rem;
        }

        /* Responsive adjustments */
        @media (max-width: 991.98px) {
            .dashboard-content {
                margin-left: 0;
                padding-top: 100px;
            }
            
            .dashboard-header {
                left: 0;
                padding: 1rem;
            }
        }

        @media (max-width: 767.98px) {
            .dashboard-container {
                flex-direction: column;
            }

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

            .dashboard-main {
                padding: 1rem !important;
            }

            .table-responsive {
                border-radius: 0.25rem;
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
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Print styles */
        @media print {
            body {
                min-height: auto;
            }

            .dashboard-container {
                display: block;
                min-height: auto;
            }

            .dashboard-content {
                margin: 0;
                min-height: auto;
            }

            .card {
                break-inside: avoid;
            }
        }
        .dashboard-header .breadcrumb {
        margin-left: 40rem;
    }
    </style>
</head>
<body class="h-100">

<div class="dashboard-container">
    <!-- Include sidebar -->
    <?php include_once '../../includes/sidebar.php'; ?>

    <div class="dashboard-content">
        <div class="dashboard-header">
            <div class="header-content">
                <h2 class="page-title">Blood Request History</h2>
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

        <div class="dashboard-main">
            <div class="container-fluid px-0">
                <!-- Request Statistics -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body text-center">
                                <div class="display-4 text-primary mb-2">
                                    <i class="bi bi-clipboard-data-fill"></i>
                                </div>
                                <h3 class="h2 fw-bold"><?php echo count($requestHistory); ?></h3>
                                <p class="text-muted">Total Requests</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body text-center">
                                <div class="display-4 text-success mb-2">
                                    <i class="bi bi-check-circle-fill"></i>
                                </div>
                                <h3 class="h2 fw-bold"><?php echo $requestFrequencyStats['approval_rate']; ?>%</h3>
                                <p class="text-muted">Approval Rate</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body text-center">
                                <div class="display-4 text-info mb-2">
                                    <i class="bi bi-droplet-fill"></i>
                                </div>
                                <h3 class="h2 fw-bold"><?php echo $requestFrequencyStats['total_units_approved']; ?></h3>
                                <p class="text-muted">Units Approved</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body text-center">
                                <div class="display-4 text-warning mb-2">
                                    <i class="bi bi-calendar-date-fill"></i>
                                </div>
                                <h3 class="h5 fw-bold">
                                    <?php echo !empty($requestHistory) ? date('M d, Y', strtotime($requestHistory[0]['request_date'])) : 'N/A'; ?>
                                </h3>
                                <p class="text-muted">Last Request</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Frequency Tracking Section -->
                <div class="row g-4 mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-0 py-3">
                                <h4 class="card-title mb-0">
                                    <i class="bi bi-graph-up me-2"></i>Request Frequency Analysis
                                </h4>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <h5 class="text-primary mb-1"><?php echo $requestFrequencyStats['request_frequency_category']; ?></h5>
                                            <small class="text-muted">Requester Category</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <h5 class="text-success mb-1"><?php echo $requestFrequencyStats['requests_this_year']; ?></h5>
                                            <small class="text-muted">This Year</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <h5 class="text-info mb-1"><?php echo $requestFrequencyStats['requests_last_6_months']; ?></h5>
                                            <small class="text-muted">Last 6 Months</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <h5 class="text-warning mb-1"><?php echo $requestFrequencyStats['requests_last_3_months']; ?></h5>
                                            <small class="text-muted">Last 3 Months</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <div class="alert alert-info">
                                            <h6><i class="bi bi-clipboard-check me-2"></i>Request Summary</h6>
                                            <p class="mb-0">You've requested <strong><?php echo $requestFrequencyStats['total_units_requested']; ?> units</strong> of blood, with <strong><?php echo $requestFrequencyStats['total_units_approved']; ?> units approved</strong>.</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="alert alert-success">
                                            <h6><i class="bi bi-trophy me-2"></i>Approval Rate</h6>
                                            <p class="mb-0">Your requests have a <strong><?php echo $requestFrequencyStats['approval_rate']; ?>% approval rate</strong>, indicating good medical documentation.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-0 py-3">
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                                    <h4 class="card-title mb-0">Your Blood Requests</h4>
                                    <div class="d-flex gap-2">
                                        <a href="request-blood.php" class="btn btn-sm btn-primary w-100 w-md-auto">
                                            <i class="bi bi-plus-circle me-1"></i> New Request
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-0 p-md-3">
                                <?php if (count($requestHistory) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead>
                                                <tr>
                                                    <th class="d-none d-md-table-cell">Request Date</th>
                                                    <th>Blood Type</th>
                                                    <th>Units</th>
                                                    <th class="d-none d-md-table-cell">Organization</th>
                                                    <th class="d-none d-lg-table-cell">Required By</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($requestHistory as $request): ?>
                                                    <tr>
                                                        <td class="d-none d-md-table-cell"><?php echo date('M d, Y', strtotime($request['request_date'])); ?></td>
                                                        <td>
                                                            <span class="badge bg-danger"><?php echo $request['blood_type']; ?></span>
                                                        </td>
                                                        <td><?php echo $request['units_requested']; ?> unit(s)</td>
                                                        <td class="d-none d-md-table-cell">
                                                            <?php
                                                            $orgName = 'Unknown';
                                                            if ($request['organization_type'] === 'redcross') {
                                                                $orgName = 'Red Cross';
                                                            } elseif ($request['organization_type'] === 'negrosfirst') {
                                                                $orgName = 'Negros First';
                                                            }
                                                            echo $orgName;
                                                            ?>
                                                        </td>
                                                        <td class="d-none d-lg-table-cell"><?php echo date('M d, Y', strtotime($request['required_date'])); ?></td>
                                                        <td>
                                                            <?php
                                                            $statusClass = 'secondary';
                                                            switch ($request['status']) {
                                                                case 'Pending':
                                                                    $statusClass = 'warning';
                                                                    break;
                                                                case 'Approved':
                                                                    $statusClass = 'success';
                                                                    break;
                                                                case 'Fulfilled':
                                                                    $statusClass = 'primary';
                                                                    break;
                                                                case 'Rejected':
                                                                    $statusClass = 'danger';
                                                                    break;
                                                            }
                                                            ?>
                                                            <span class="badge bg-<?php echo $statusClass; ?>"><?php echo $request['status']; ?></span>
                                                        </td>
                                                        <td>
                                                            <div class="d-flex gap-2">
                                                                <button class="btn btn-sm btn-outline-primary"
                                                                        onclick="viewRequestDetails(<?php echo $request['id']; ?>)"
                                                                        title="View Details">
                                                                    <i class="bi bi-eye d-md-none"></i>
                                                                    <span class="d-none d-md-inline"><i class="bi bi-eye me-1"></i> View</span>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <!-- Mobile-only row with additional information -->
                                                    <tr class="d-md-none border-0">
                                                        <td colspan="5" class="pt-0 pb-3">
                                                            <div class="d-flex flex-column gap-1 text-muted small">
                                                                <div>
                                                                    <strong>Request Date:</strong> <?php echo date('M d, Y', strtotime($request['request_date'])); ?>
                                                                </div>
                                                                <div>
                                                                    <strong>Organization:</strong> <?php echo $orgName; ?>
                                                                </div>
                                                                <div>
                                                                    <strong>Required By:</strong> <?php echo date('M d, Y', strtotime($request['required_date'])); ?>
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="bi bi-clipboard-x fs-1 d-block mb-3"></i>
                                            <p class="mb-3">No blood requests found.</p>
                                            <a href="request-blood.php" class="btn btn-primary">Request Blood</a>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if (count($requestHistory) > 0): ?>
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-0 py-3">
                                <h4 class="card-title mb-0">Request Status Summary</h4>
                            </div>
                            <div class="card-body">
                                <div class="row row-cols-2 row-cols-md-4 g-3 status-cards">
                                    <?php
                                    $pendingCount = 0;
                                    $approvedCount = 0;
                                    $fulfilledCount = 0;
                                    $rejectedCount = 0;

                                    foreach ($requestHistory as $request) {
                                        switch ($request['status']) {
                                            case 'Pending':
                                                $pendingCount++;
                                                break;
                                            case 'Approved':
                                                $approvedCount++;
                                                break;
                                            case 'Fulfilled':
                                                $fulfilledCount++;
                                                break;
                                            case 'Rejected':
                                                $rejectedCount++;
                                                break;
                                        }
                                    }
                                    ?>
                                    <div class="col">
                                        <div class="card h-100 border-0 bg-light">
                                            <div class="card-body p-3 text-center">
                                                <div class="display-4 text-warning mb-2">
                                                    <i class="bi bi-hourglass-split"></i>
                                                </div>
                                                <h3 class="h4 fw-bold mb-1"><?php echo $pendingCount; ?></h3>
                                                <p class="text-muted small mb-0">Pending</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="card h-100 border-0 bg-light">
                                            <div class="card-body p-3 text-center">
                                                <div class="display-4 text-success mb-2">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                </div>
                                                <h3 class="h4 fw-bold mb-1"><?php echo $approvedCount; ?></h3>
                                                <p class="text-muted small mb-0">Approved</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="card h-100 border-0 bg-light">
                                            <div class="card-body p-3 text-center">
                                                <div class="display-4 text-primary mb-2">
                                                    <i class="bi bi-droplet-fill"></i>
                                                </div>
                                                <h3 class="h4 fw-bold mb-1"><?php echo $fulfilledCount; ?></h3>
                                                <p class="text-muted small mb-0">Fulfilled</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="card h-100 border-0 bg-light">
                                            <div class="card-body p-3 text-center">
                                                <div class="display-4 text-danger mb-2">
                                                    <i class="bi bi-x-circle-fill"></i>
                                                </div>
                                                <h3 class="h4 fw-bold mb-1"><?php echo $rejectedCount; ?></h3>
                                                <p class="text-muted small mb-0">Rejected</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- View Request Details Modal -->
<div class="modal fade" id="viewRequestModal" tabindex="-1" aria-labelledby="viewRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewRequestModalLabel">Blood Request Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="requestDetailsContent">
                <!-- Content will be populated by JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// View request details function
function viewRequestDetails(requestId) {
    // Get the request data from the table row
    const requestData = getRequestData(requestId);
    if (!requestData) return;
    
    // Populate modal content
    const content = `
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-muted">Request Information</h6>
                <dl class="row">
                    <dt class="col-sm-4">Request ID:</dt>
                    <dd class="col-sm-8">#${requestData.id}</dd>
                    <dt class="col-sm-4">Blood Type:</dt>
                    <dd class="col-sm-8"><span class="badge bg-danger">${requestData.bloodType}</span></dd>
                    <dt class="col-sm-4">Units Requested:</dt>
                    <dd class="col-sm-8">${requestData.units} unit(s)</dd>
                    <dt class="col-sm-4">Organization:</dt>
                    <dd class="col-sm-8">${requestData.organization}</dd>
                    <dt class="col-sm-4">Status:</dt>
                    <dd class="col-sm-8"><span class="badge bg-${requestData.statusClass}">${requestData.status}</span></dd>
                </dl>
            </div>
            <div class="col-md-6">
                <h6 class="text-muted">Timeline</h6>
                <dl class="row">
                    <dt class="col-sm-4">Request Date:</dt>
                    <dd class="col-sm-8">${requestData.requestDate}</dd>
                    <dt class="col-sm-4">Required By:</dt>
                    <dd class="col-sm-8">${requestData.requiredDate}</dd>
                </dl>
            </div>
        </div>
    `;
    
    document.getElementById('requestDetailsContent').innerHTML = content;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('viewRequestModal'));
    modal.show();
}

// Helper function to get request data from the table
function getRequestData(requestId) {
    // This is a simplified version - in a real implementation, you might want to fetch this via AJAX
    // For now, we'll extract data from the visible table rows
    const rows = document.querySelectorAll('tbody tr');
    for (let row of rows) {
        const viewButton = row.querySelector('button[onclick*="' + requestId + '"]');
        if (viewButton) {
            const cells = row.querySelectorAll('td');
            if (cells.length >= 6) {
                return {
                    id: requestId,
                    bloodType: cells[1].textContent.trim(),
                    units: cells[2].textContent.trim(),
                    organization: cells[3].textContent.trim(),
                    requiredDate: cells[4].textContent.trim(),
                    status: cells[5].querySelector('.badge').textContent.trim(),
                    statusClass: cells[5].querySelector('.badge').className.match(/bg-(\w+)/)?.[1] || 'secondary',
                    requestDate: cells[0].textContent.trim()
                };
            }
        }
    }
    return null;
}
</script>
</body>
</html>
