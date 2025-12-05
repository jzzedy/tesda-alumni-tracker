<?php

require_once '../config/config.php';
require_once '../includes/session.php';

require_role('admin');

$current_page = 'reports';
$page_title = 'Reports';

if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    require_once '../includes/pdf_helper.php';

    $report_type = $_GET['type'] ?? 'alumni';
    $pdf = new TESDAReport();
    $pdf->AliasNbPages();
    $pdf->AddPage();

    if ($report_type === 'alumni') {
        $pdf->ReportTitle('Alumni Report');

        $total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'alumni'"))['count'];
        $employed = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM alumni_profiles WHERE employment_status IN ('Employed', 'Self-Employed')"))['count'];

        $pdf->SummaryBox('Total Alumni', $total);
        $pdf->SummaryBox('Employed Alumni', $employed);
        $pdf->SummaryBox('Employment Rate', $total > 0 ? round(($employed / $total) * 100, 1) . '%' : '0%');
        $pdf->Ln(5);

        $headers = ['Name', 'Email', 'Course', 'Employment'];
        $widths = [50, 60, 50, 30];

        $pdf->TableHeader($headers, $widths);

        $query = mysqli_query($conn, "
            SELECT u.email, ap.first_name, ap.last_name, ap.course_completed, ap.employment_status
            FROM users u
            LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id
            WHERE u.role = 'alumni'
            ORDER BY ap.last_name
            LIMIT 50
        ");

        $fill = false;
        while ($row = mysqli_fetch_assoc($query)) {
            $name = trim($row['first_name'] . ' ' . $row['last_name']);
            $course = substr($row['course_completed'] ?? 'N/A', 0, 25);

            $pdf->TableRow([
                $name,
                $row['email'],
                $course,
                $row['employment_status'] ?? 'N/A'
            ], $widths, $fill);

            $fill = !$fill;
        }

    } elseif ($report_type === 'summary') {
        $pdf->ReportTitle('System Summary Report');

        $stats = [
            'Total Alumni' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'alumni'"))['count'],
            'Total Employment Records' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM employment_records"))['count'],
            'Total Certificates' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM certificates"))['count'],
            'Active Accounts' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE is_active = 1"))['count']
        ];

        foreach ($stats as $label => $value) {
            $pdf->SummaryBox($label, $value);
        }

        $pdf->Ln(5);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, 'Employment Status Breakdown', 0, 1);

        $emp_query = mysqli_query($conn, "
            SELECT employment_status, COUNT(*) as count
            FROM alumni_profiles
            GROUP BY employment_status
        ");

        $headers = ['Status', 'Count'];
        $widths = [100, 40];
        $pdf->TableHeader($headers, $widths);

        $fill = false;
        while ($row = mysqli_fetch_assoc($emp_query)) {
            $pdf->TableRow([
                $row['employment_status'] ?? 'N/A',
                $row['count']
            ], $widths, $fill);
            $fill = !$fill;
        }
    }
    $pdf->Output('D', 'TESDA_' . $report_type . '_report_' . date('Y-m-d') . '.pdf');

    $admin_id = get_user_id();
    $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Export Report', ?)");
    $log_desc = "Exported $report_type PDF report";
    mysqli_stmt_bind_param($log, "is", $admin_id, $log_desc);
    mysqli_stmt_execute($log);

    exit();
}
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $report_type = $_GET['type'] ?? 'alumni';
    $date_from = isset($_GET['date_from']) ? clean_input($_GET['date_from']) : '';
    $date_to = isset($_GET['date_to']) ? clean_input($_GET['date_to']) : '';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=tesda_' . $report_type . '_report_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');

    if ($report_type === 'alumni') {

        fputcsv($output, ['Name', 'Email', 'Contact Number', 'Course', 'Batch Year', 'Employment Status', 'Registered Date']);

        $sql = "
            SELECT u.email, u.created_at,
                   ap.first_name, ap.last_name, ap.contact_number,
                   ap.course_completed, ap.batch_year, ap.employment_status
            FROM users u
            LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id
            WHERE u.role = 'alumni'
        ";
        if (!empty($date_from)) {
            $sql .= " AND DATE(u.created_at) >= '" . mysqli_real_escape_string($conn, $date_from) . "'";
        }
        if (!empty($date_to)) {
            $sql .= " AND DATE(u.created_at) <= '" . mysqli_real_escape_string($conn, $date_to) . "'";
        }

        $sql .= " ORDER BY u.created_at DESC";
        $query = mysqli_query($conn, $sql);

        while ($row = mysqli_fetch_assoc($query)) {
            $name = trim($row['first_name'] . ' ' . $row['last_name']);
            fputcsv($output, [
                $name,
                $row['email'],
                $row['contact_number'] ?? 'N/A',
                $row['course_completed'] ?? 'Not specified',
                $row['batch_year'] ?? 'N/A',
                $row['employment_status'] ?? 'N/A',
                date('Y-m-d', strtotime($row['created_at']))
            ]);
        }

    } elseif ($report_type === 'employment') {

        fputcsv($output, ['Alumni Name', 'Company', 'Position', 'Employment Type', 'Start Date', 'End Date', 'Current', 'Related to Training']);

        $sql = "
            SELECT ap.first_name, ap.last_name,
                   er.company_name, er.job_position, er.employment_type,
                   er.start_date, er.end_date, er.is_current, er.related_to_training, er.created_at
            FROM employment_records er
            JOIN alumni_profiles ap ON er.user_id = ap.user_id
            WHERE 1=1
        ";
        if (!empty($date_from)) {
            $sql .= " AND DATE(er.created_at) >= '" . mysqli_real_escape_string($conn, $date_from) . "'";
        }
        if (!empty($date_to)) {
            $sql .= " AND DATE(er.created_at) <= '" . mysqli_real_escape_string($conn, $date_to) . "'";
        }

        $sql .= " ORDER BY er.start_date DESC";
        $query = mysqli_query($conn, $sql);

        while ($row = mysqli_fetch_assoc($query)) {
            $name = trim($row['first_name'] . ' ' . $row['last_name']);
            fputcsv($output, [
                $name,
                $row['company_name'],
                $row['job_position'],
                $row['employment_type'],
                $row['start_date'] ?? 'N/A',
                $row['end_date'] ?? 'Present',
                $row['is_current'] ? 'Yes' : 'No',
                $row['related_to_training'] ?? 'N/A'
            ]);
        }

    } elseif ($report_type === 'certificates') {

        fputcsv($output, ['Alumni Name', 'Certificate Type', 'Certificate Name', 'Issuing Authority', 'Issue Date', 'Expiry Date', 'Status']);

        $sql = "
            SELECT ap.first_name, ap.last_name,
                   c.certificate_type, c.certificate_name, c.issuing_authority,
                   c.issue_date, c.expiry_date, c.status, c.uploaded_at
            FROM certificates c
            JOIN alumni_profiles ap ON c.user_id = ap.user_id
            WHERE 1=1
        ";
        if (!empty($date_from)) {
            $sql .= " AND DATE(c.uploaded_at) >= '" . mysqli_real_escape_string($conn, $date_from) . "'";
        }
        if (!empty($date_to)) {
            $sql .= " AND DATE(c.uploaded_at) <= '" . mysqli_real_escape_string($conn, $date_to) . "'";
        }

        $sql .= " ORDER BY c.uploaded_at DESC";
        $query = mysqli_query($conn, $sql);

        while ($row = mysqli_fetch_assoc($query)) {
            $name = trim($row['first_name'] . ' ' . $row['last_name']);
            fputcsv($output, [
                $name,
                $row['certificate_type'],
                $row['certificate_name'],
                $row['issuing_authority'] ?? 'N/A',
                $row['issue_date'] ?? 'N/A',
                $row['expiry_date'] ?? 'No expiry',
                $row['status']
            ]);
        }
    }

    fclose($output);
    $admin_id = get_user_id();
    $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Export Report', ?)");
    $log_desc = "Exported $report_type report";
    mysqli_stmt_bind_param($log, "is", $admin_id, $log_desc);
    mysqli_stmt_execute($log);

    exit();
}

$total_alumni = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'alumni'"))['count'];
$total_employment = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM employment_records"))['count'];
$total_certificates = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM certificates"))['count'];

include 'includes/header.php';
?>

<style>
.reports-preview-card {
    background: linear-gradient(135deg, #f0fff4 0%, #e6f7ed 100%);
}

.badge-employed {
    background-color: #198754 !important;
}

.badge-self-employed {
    background-color: #0dcaf0 !important;
}

.badge-unemployed {
    background-color: #dc3545 !important;
}
</style>

<!-- Date Filter Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-funnel"></i> Custom Date Filter for Export</h5>
            </div>
            <div class="card-body">
                <form id="dateFilterForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Date From</label>
                            <input type="date" class="form-control" id="date_from" name="date_from">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date To</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary" onclick="clearDateFilter()">
                                <i class="bi bi-x-circle"></i> Clear Filter
                            </button>
                        </div>
                    </div>
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="bi bi-info-circle"></i> Select date range to filter export data. Leave empty to export all records.
                        </small>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i> <strong>Export Reports:</strong>
            Generate comprehensive reports including analytics, alumni data, employment records, and certificates.
            CSV/Excel files can be opened in spreadsheet applications, while PDF files are ready for printing.
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card h-100 border-primary">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="bi bi-graph-up-arrow text-primary" style="font-size: 4rem;"></i>
                </div>
                <h5 class="card-title">Analytics Report</h5>
                <p class="card-text text-muted" style="min-height: 72px;">
                    Comprehensive analytics with OFW statistics, gender breakdown, course relationships, and employment sectors.
                </p>
                <hr>
                <p class="mb-3">
                    <strong>Format:</strong>
                    <span class="badge bg-success fs-6">Excel & PDF</span>
                </p>
                <div class="btn-group w-100">
                    <a href="export_analytics.php?format=excel" class="btn btn-success">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Excel
                    </a>
                    <a href="export_analytics.php?format=pdf" class="btn btn-danger">
                        <i class="bi bi-file-earmark-pdf"></i> PDF
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- alumni report -->
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="bi bi-people-fill text-primary" style="font-size: 4rem;"></i>
                </div>
                <h5 class="card-title">Alumni Report</h5>
                <p class="card-text text-muted" style="min-height: 72px;">
                    Complete list of all registered alumni with personal information and TESDA details.
                </p>
                <hr>
                <p class="mb-3">
                    <strong>Total Records:</strong>
                    <span class="badge bg-primary fs-6"><?php echo $total_alumni; ?></span>
                </p>
                <div class="btn-group w-100">
                    <a href="#" onclick="exportWithDates('csv', 'alumni'); return false;" class="btn btn-primary">
                        <i class="bi bi-file-earmark-spreadsheet"></i> CSV
                    </a>
                    <a href="#" onclick="exportWithDates('pdf', 'alumni'); return false;" class="btn btn-success">
                        <i class="bi bi-file-earmark-pdf"></i> PDF
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="bi bi-briefcase-fill text-success" style="font-size: 4rem;"></i>
                </div>
                <h5 class="card-title">Employment Report</h5>
                <p class="card-text text-muted" style="min-height: 72px;">
                    Detailed employment records including company names, positions, and employment types.
                </p>
                <hr>
                <p class="mb-3">
                    <strong>Total Records:</strong>
                    <span class="badge bg-success fs-6"><?php echo $total_employment; ?></span>
                </p>
                <a href="#" onclick="exportWithDates('csv', 'employment'); return false;" class="btn btn-success w-100">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                </a>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="bi bi-file-earmark-text-fill text-info" style="font-size: 4rem;"></i>
                </div>
                <h5 class="card-title">Certificates Report</h5>
                <p class="card-text text-muted" style="min-height: 72px;">
                    List of all uploaded certificates with issue dates, expiry dates, and status.
                </p>
                <hr>
                <p class="mb-3">
                    <strong>Total Records:</strong>
                    <span class="badge bg-info fs-6"><?php echo $total_certificates; ?></span>
                </p>
                <a href="#" onclick="exportWithDates('csv', 'certificates'); return false;" class="btn btn-info w-100">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                </a>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="bi bi-file-earmark-bar-graph-fill text-warning" style="font-size: 4rem;"></i>
                </div>
                <h5 class="card-title">Summary Report</h5>
                <p class="card-text text-muted" style="min-height: 72px;">
                    Executive summary with key statistics and employment breakdown.
                </p>
                <hr>
                <p class="mb-3">
                    <strong>Format:</strong>
                    <span class="badge bg-warning text-dark fs-6">PDF Only</span>
                </p>
                <a href="?export=pdf&type=summary" class="btn btn-warning w-100">
                    <i class="bi bi-file-earmark-pdf"></i> Export PDF
                </a>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-12">
        <div class="card reports-preview-card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-table"></i> Quick Preview - Recent Alumni</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Course</th>
                                <th>Batch</th>
                                <th>Employment</th>
                                <th>Registered</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $preview = mysqli_query($conn, "
                                SELECT u.email, u.created_at,
                                       ap.first_name, ap.last_name,
                                       ap.course_completed, ap.batch_year, ap.employment_status
                                FROM users u
                                LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id
                                WHERE u.role = 'alumni'
                                ORDER BY u.created_at DESC
                                LIMIT 10
                            ");

                            while ($row = mysqli_fetch_assoc($preview)):
                                $name = trim($row['first_name'] . ' ' . $row['last_name']);
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($name ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><small><?php echo htmlspecialchars(substr($row['course_completed'] ?: 'N/A', 0, 30)); ?></small></td>
                                    <td><?php echo $row['batch_year'] ?: 'N/A'; ?></td>
                                    <td>
                                        <?php
                                        $status = $row['employment_status'];
                                        $badge_class = 'badge ';
                                        switch($status) {
                                            case 'Employed':
                                                $badge_class .= 'badge-employed';
                                                break;
                                            case 'Self-Employed':
                                                $badge_class .= 'badge-self-employed';
                                                break;
                                            case 'Unemployed':
                                                $badge_class .= 'badge-unemployed';
                                                break;
                                            default:
                                                $badge_class .= 'bg-secondary';
                                        }
                                        ?>
                                        <span class="<?php echo $badge_class; ?>">
                                            <?php echo $status ?: 'N/A'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-question-circle"></i> How to Use Reports</h6>
            </div>
            <div class="card-body">
                <ol class="mb-0">
                    <li>Click the <strong>"Excel"</strong>, <strong>"CSV"</strong>, or <strong>"PDF"</strong> button on the report you want to download</li>
                    <li>The file will be downloaded to your computer automatically</li>
                    <li><strong>Excel/CSV files:</strong> Open with Microsoft Excel, Google Sheets, or any spreadsheet application</li>
                    <li><strong>PDF files:</strong> Open with any PDF reader (Adobe Reader, browser, etc.) or print directly</li>
                    <li><strong>Analytics Report:</strong> Contains comprehensive statistics including OFW data, gender breakdown, and course relationships</li>
                    <li>Use the data for analysis, presentations, or record-keeping</li>
                </ol>
                <hr>
                <p class="mb-0 text-muted">
                    <i class="bi bi-shield-check"></i>
                    <strong>Note:</strong> All exports are logged for security and audit purposes.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function exportWithDates(format, type) {
    const dateFrom = document.getElementById('date_from').value;
    const dateTo = document.getElementById('date_to').value;

    let url = '?export=' + format + '&type=' + type;

    if (dateFrom) {
        url += '&date_from=' + dateFrom;
    }
    if (dateTo) {
        url += '&date_to=' + dateTo;
    }

    window.location.href = url;
}

function clearDateFilter() {
    document.getElementById('date_from').value = '';
    document.getElementById('date_to').value = '';
}
</script>

<?php include 'includes/footer.php'; ?>