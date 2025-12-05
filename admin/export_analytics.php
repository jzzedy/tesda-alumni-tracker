<?php

require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

require_role('admin');
$format = isset($_GET['format']) ? clean_input($_GET['format']) : 'excel';
$export_data = [];
$total_alumni = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM alumni_profiles"))['count'];
$active_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE is_active = 1 AND role = 'alumni'"))['count'];
$total_certs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM certificates"))['count'];

$export_data['summary'] = [
    'Total Alumni' => $total_alumni,
    'Active Users' => $active_users,
    'Total Certificates' => $total_certs
];
$emp_query = mysqli_query($conn, "SELECT employment_status, COUNT(*) as count FROM alumni_profiles WHERE employment_status IS NOT NULL GROUP BY employment_status");
$export_data['employment'] = [];
while ($row = mysqli_fetch_assoc($emp_query)) {
    $export_data['employment'][$row['employment_status']] = $row['count'];
}
$employed = ($export_data['employment']['Employed'] ?? 0) + ($export_data['employment']['Self-Employed'] ?? 0);
$total_with_status = array_sum($export_data['employment']);
$employment_rate = $total_with_status > 0 ? round(($employed / $total_with_status) * 100, 2) : 0;
$export_data['summary']['Employment Rate'] = $employment_rate . '%';
$location_query = mysqli_query($conn, "
    SELECT
        employment_location,
        COUNT(*) as count
    FROM alumni_profiles
    WHERE employment_status IN ('Employed', 'Self-Employed', 'Freelancer')
    GROUP BY employment_location
");

$export_data['location'] = [
    'local' => 0,
    'abroad' => 0,
    'not_specified' => 0
];

while ($row = mysqli_fetch_assoc($location_query)) {
    $export_data['location'][$row['employment_location']] = $row['count'];
}

$total_with_location = $export_data['location']['local'] + $export_data['location']['abroad'];
$ofw_rate = $total_with_location > 0 ? round(($export_data['location']['abroad'] / $total_with_location) * 100, 2) : 0;
$export_data['summary']['OFW Rate'] = $ofw_rate . '%';
$countries_query = mysqli_query($conn, "
    SELECT
        work_country,
        COUNT(*) as count
    FROM alumni_profiles
    WHERE employment_location = 'abroad'
    AND work_country IS NOT NULL
    AND work_country != ''
    GROUP BY work_country
    ORDER BY count DESC
    LIMIT 10
");

$export_data['ofw_countries'] = [];
while ($row = mysqli_fetch_assoc($countries_query)) {
    $export_data['ofw_countries'][$row['work_country']] = $row['count'];
}
$gender_query = mysqli_query($conn, "
    SELECT
        gender,
        COUNT(*) as total,
        SUM(CASE WHEN employment_status IN ('Employed', 'Self-Employed') THEN 1 ELSE 0 END) as employed
    FROM alumni_profiles
    GROUP BY gender
");

$export_data['gender'] = [];
while ($row = mysqli_fetch_assoc($gender_query)) {
    $gender = $row['gender'] ?? 'Not Specified';
    $total = $row['total'];
    $employed_count = $row['employed'];
    $rate = $total > 0 ? round(($employed_count / $total) * 100, 2) : 0;

    $export_data['gender'][$gender] = [
        'total' => $total,
        'employed' => $employed_count,
        'rate' => $rate
    ];
}
$course_rel_query = mysqli_query($conn, "
    SELECT
        course_related_to_job,
        COUNT(*) as count
    FROM alumni_profiles
    WHERE employment_status IN ('Employed', 'Self-Employed', 'Freelancer')
    AND course_related_to_job IN ('Yes', 'No')
    GROUP BY course_related_to_job
");

$export_data['course_relation'] = ['Yes' => 0, 'No' => 0];
while ($row = mysqli_fetch_assoc($course_rel_query)) {
    $export_data['course_relation'][$row['course_related_to_job']] = $row['count'];
}

$total_responses = array_sum($export_data['course_relation']);
$course_relevance = $total_responses > 0 ? round(($export_data['course_relation']['Yes'] / $total_responses) * 100, 2) : 0;
$export_data['summary']['Course Relevance Rate'] = $course_relevance . '%';
$work_rel_query = mysqli_query($conn, "
    SELECT
        course_work_relationship,
        COUNT(*) as count
    FROM alumni_profiles
    WHERE employment_status IN ('Employed', 'Self-Employed', 'Freelancer')
    AND course_work_relationship IN ('Directly Related', 'Partially Related', 'Skills Transferable', 'Not Related')
    GROUP BY course_work_relationship
");

$export_data['work_relationship'] = [
    'Directly Related' => 0,
    'Partially Related' => 0,
    'Skills Transferable' => 0,
    'Not Related' => 0
];

while ($row = mysqli_fetch_assoc($work_rel_query)) {
    $export_data['work_relationship'][$row['course_work_relationship']] = $row['count'];
}
$sector_query = mysqli_query($conn, "
    SELECT
        employment_sector,
        COUNT(*) as count
    FROM alumni_profiles
    WHERE employment_status IN ('Employed', 'Self-Employed', 'Freelancer')
    AND employment_sector IS NOT NULL
    AND employment_sector != 'Not Applicable'
    GROUP BY employment_sector
    ORDER BY count DESC
    LIMIT 10
");

$export_data['sectors'] = [];
while ($row = mysqli_fetch_assoc($sector_query)) {
    $export_data['sectors'][$row['employment_sector']] = $row['count'];
}
$course_query = mysqli_query($conn, "
    SELECT
        course_completed as course_name,
        COUNT(*) as count
    FROM alumni_profiles
    WHERE course_completed IS NOT NULL
    GROUP BY course_name
    ORDER BY count DESC
");

$export_data['courses'] = [];
while ($row = mysqli_fetch_assoc($course_query)) {
    $export_data['courses'][$row['course_name']] = $row['count'];
}
if ($format === 'excel') {
    exportToExcel($export_data);
} elseif ($format === 'pdf') {
    exportToPDF($export_data);
}
function exportToExcel($data) {
    global $conn;

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setCellValue('A1', 'TESDA ALUMNI ANALYTICS REPORT');
    $sheet->mergeCells('A1:C1');
    $sheet->getStyle('A1')->getFont()->setSize(18)->setBold(true);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0038A8');
    $sheet->getStyle('A1')->getFont()->getColor()->setRGB('FFFFFF');

    $sheet->setCellValue('A2', 'Provincial Office - Baler, Aurora');
    $sheet->mergeCells('A2:C2');
    $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $sheet->setCellValue('A3', 'Generated: ' . date('F d, Y h:i A'));
    $sheet->mergeCells('A3:C3');
    $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $row = 5;
    $sheet->setCellValue('A' . $row, 'SUMMARY STATISTICS');
    $sheet->mergeCells('A' . $row . ':B' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4472C4');
    $sheet->getStyle('A' . $row)->getFont()->getColor()->setRGB('FFFFFF');
    $row++;

    $sheet->setCellValue('A' . $row, 'Metric');
    $sheet->setCellValue('B' . $row, 'Value');
    $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
    $sheet->getStyle('A' . $row . ':B' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9E1F2');
    $row++;

    foreach ($data['summary'] as $key => $value) {
        $sheet->setCellValue('A' . $row, $key);
        $sheet->setCellValue('B' . $row, $value);
        $row++;
    }

    $row++;
    $sheet->setCellValue('A' . $row, 'EMPLOYMENT STATUS');
    $sheet->mergeCells('A' . $row . ':B' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('70AD47');
    $sheet->getStyle('A' . $row)->getFont()->getColor()->setRGB('FFFFFF');
    $row++;

    $sheet->setCellValue('A' . $row, 'Status');
    $sheet->setCellValue('B' . $row, 'Count');
    $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
    $sheet->getStyle('A' . $row . ':B' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2EFDA');
    $row++;

    foreach ($data['employment'] as $status => $count) {
        $sheet->setCellValue('A' . $row, $status);
        $sheet->setCellValue('B' . $row, $count);
        $row++;
    }

    $row++;
    $sheet->setCellValue('A' . $row, 'WORKING LOCATION (OFW STATISTICS)');
    $sheet->mergeCells('A' . $row . ':B' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFC000');
    $sheet->getStyle('A' . $row)->getFont()->getColor()->setRGB('000000');
    $row++;

    $sheet->setCellValue('A' . $row, 'Location');
    $sheet->setCellValue('B' . $row, 'Count');
    $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
    $sheet->getStyle('A' . $row . ':B' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF2CC');
    $row++;

    $location_labels = [
        'local' => 'Working Locally (Philippines)',
        'abroad' => 'Working Abroad (OFW)',
        'not_specified' => 'Location Not Specified'
    ];

    foreach ($data['location'] as $loc => $count) {
        $sheet->setCellValue('A' . $row, $location_labels[$loc]);
        $sheet->setCellValue('B' . $row, $count);
        $row++;
    }

    $row++;
    if (!empty($data['ofw_countries'])) {
        $sheet->setCellValue('A' . $row, 'TOP OFW DESTINATION COUNTRIES');
        $sheet->mergeCells('A' . $row . ':B' . $row);
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F4B084');
        $sheet->getStyle('A' . $row)->getFont()->getColor()->setRGB('000000');
        $row++;

        $sheet->setCellValue('A' . $row, 'Country');
        $sheet->setCellValue('B' . $row, 'Alumni Count');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FCE4D6');
        $row++;

        foreach ($data['ofw_countries'] as $country => $count) {
            $sheet->setCellValue('A' . $row, $country);
            $sheet->setCellValue('B' . $row, $count);
            $row++;
        }

        $row++;
    }
    $sheet->setCellValue('A' . $row, 'GENDER-DISAGGREGATED STATISTICS');
    $sheet->mergeCells('A' . $row . ':D' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('9966FF');
    $sheet->getStyle('A' . $row)->getFont()->getColor()->setRGB('FFFFFF');
    $row++;

    $sheet->setCellValue('A' . $row, 'Gender');
    $sheet->setCellValue('B' . $row, 'Total Alumni');
    $sheet->setCellValue('C' . $row, 'Employed');
    $sheet->setCellValue('D' . $row, 'Employment Rate');
    $sheet->getStyle('A' . $row . ':D' . $row)->getFont()->setBold(true);
    $sheet->getStyle('A' . $row . ':D' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6D9FF');
    $row++;

    foreach ($data['gender'] as $gender => $stats) {
        $sheet->setCellValue('A' . $row, $gender);
        $sheet->setCellValue('B' . $row, $stats['total']);
        $sheet->setCellValue('C' . $row, $stats['employed']);
        $sheet->setCellValue('D' . $row, $stats['rate'] . '%');
        $row++;
    }

    $row++;
    $sheet->setCellValue('A' . $row, 'COURSE-JOB RELATIONSHIP');
    $sheet->mergeCells('A' . $row . ':B' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('00B0F0');
    $sheet->getStyle('A' . $row)->getFont()->getColor()->setRGB('FFFFFF');
    $row++;

    $sheet->setCellValue('A' . $row, 'Relationship');
    $sheet->setCellValue('B' . $row, 'Count');
    $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
    $sheet->getStyle('A' . $row . ':B' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DDEBF7');
    $row++;

    foreach ($data['course_relation'] as $relation => $count) {
        $label = $relation === 'Yes' ? 'Job Related to Course' : 'Job NOT Related to Course';
        $sheet->setCellValue('A' . $row, $label);
        $sheet->setCellValue('B' . $row, $count);
        $row++;
    }

    $row++;
    $sheet->setCellValue('A' . $row, 'COURSE-WORK RELATIONSHIP DETAIL');
    $sheet->mergeCells('A' . $row . ':B' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('92D050');
    $sheet->getStyle('A' . $row)->getFont()->getColor()->setRGB('000000');
    $row++;

    $sheet->setCellValue('A' . $row, 'Relationship Type');
    $sheet->setCellValue('B' . $row, 'Count');
    $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
    $sheet->getStyle('A' . $row . ':B' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2F0D9');
    $row++;

    foreach ($data['work_relationship'] as $type => $count) {
        $sheet->setCellValue('A' . $row, $type);
        $sheet->setCellValue('B' . $row, $count);
        $row++;
    }

    $row++;
    if (!empty($data['sectors'])) {
        $sheet->setCellValue('A' . $row, 'TOP EMPLOYMENT SECTORS');
        $sheet->mergeCells('A' . $row . ':B' . $row);
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FF6B6B');
        $sheet->getStyle('A' . $row)->getFont()->getColor()->setRGB('FFFFFF');
        $row++;

        $sheet->setCellValue('A' . $row, 'Sector');
        $sheet->setCellValue('B' . $row, 'Alumni Count');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFE5E5');
        $row++;

        foreach ($data['sectors'] as $sector => $count) {
            $sheet->setCellValue('A' . $row, $sector);
            $sheet->setCellValue('B' . $row, $count);
            $row++;
        }

        $row++;
    }
    $sheet->setCellValue('A' . $row, 'TOP COURSES');
    $sheet->mergeCells('A' . $row . ':B' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFC000');
    $sheet->getStyle('A' . $row)->getFont()->getColor()->setRGB('000000');
    $row++;

    $sheet->setCellValue('A' . $row, 'Course');
    $sheet->setCellValue('B' . $row, 'Alumni Count');
    $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
    $sheet->getStyle('A' . $row . ':B' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF2CC');
    $row++;

    $top_courses = array_slice($data['courses'], 0, 10, true);
    foreach ($top_courses as $course => $count) {
        $sheet->setCellValue('A' . $row, $course);
        $sheet->setCellValue('B' . $row, $count);
        $row++;
    }
    $sheet->getColumnDimension('A')->setWidth(50);
    $sheet->getColumnDimension('B')->setWidth(20);
    $sheet->getColumnDimension('C')->setWidth(20);
    $sheet->getColumnDimension('D')->setWidth(20);
    $styleArray = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            ],
        ],
    ];
    $sheet->getStyle('A5:D' . ($row - 1))->applyFromArray($styleArray);
    $filename = 'TESDA_Analytics_Report_' . date('Y-m-d_His') . '.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}
function exportToPDF($data) {
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('TESDA Alumni Tracker');
    $pdf->SetAuthor('TESDA Provincial Office - Baler, Aurora');
    $pdf->SetTitle('Analytics Report');
    $pdf->SetSubject('Alumni Analytics Data');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->AddPage();
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->SetTextColor(0, 56, 168);
    $pdf->Cell(0, 10, 'TESDA ALUMNI ANALYTICS REPORT', 0, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 5, 'Provincial Office - Baler, Aurora', 0, 1, 'C');
    $pdf->Cell(0, 5, 'Generated: ' . date('F d, Y h:i A'), 0, 1, 'C');
    $pdf->Ln(5);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetFillColor(68, 114, 196);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 8, 'SUMMARY STATISTICS', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);

    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(217, 225, 242);
    $pdf->Cell(130, 7, 'Metric', 1, 0, 'L', true);
    $pdf->Cell(50, 7, 'Value', 1, 1, 'C', true);

    $pdf->SetFont('helvetica', '', 10);
    foreach ($data['summary'] as $key => $value) {
        $pdf->Cell(130, 6, $key, 1, 0, 'L');
        $pdf->Cell(50, 6, $value, 1, 1, 'C');
    }

    $pdf->Ln(3);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetFillColor(112, 173, 71);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 8, 'EMPLOYMENT STATUS', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);

    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(226, 239, 218);
    $pdf->Cell(130, 7, 'Status', 1, 0, 'L', true);
    $pdf->Cell(50, 7, 'Count', 1, 1, 'C', true);

    $pdf->SetFont('helvetica', '', 10);
    foreach ($data['employment'] as $status => $count) {
        $pdf->Cell(130, 6, $status, 1, 0, 'L');
        $pdf->Cell(50, 6, number_format($count), 1, 1, 'C');
    }

    $pdf->Ln(3);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetFillColor(255, 192, 0);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Cell(0, 8, 'WORKING LOCATION (OFW STATISTICS)', 0, 1, 'L', true);

    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(255, 242, 204);
    $pdf->Cell(130, 7, 'Location', 1, 0, 'L', true);
    $pdf->Cell(50, 7, 'Count', 1, 1, 'C', true);

    $location_labels = [
        'local' => 'Working Locally (Philippines)',
        'abroad' => 'Working Abroad (OFW)',
        'not_specified' => 'Location Not Specified'
    ];

    $pdf->SetFont('helvetica', '', 10);
    foreach ($data['location'] as $loc => $count) {
        $pdf->Cell(130, 6, $location_labels[$loc], 1, 0, 'L');
        $pdf->Cell(50, 6, number_format($count), 1, 1, 'C');
    }

    $pdf->Ln(3);
    if (!empty($data['ofw_countries'])) {
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetFillColor(244, 176, 132);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(0, 8, 'TOP OFW DESTINATION COUNTRIES', 0, 1, 'L', true);

        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetFillColor(252, 228, 214);
        $pdf->Cell(130, 7, 'Country', 1, 0, 'L', true);
        $pdf->Cell(50, 7, 'Alumni Count', 1, 1, 'C', true);

        $pdf->SetFont('helvetica', '', 10);
        foreach ($data['ofw_countries'] as $country => $count) {
            $pdf->Cell(130, 6, $country, 1, 0, 'L');
            $pdf->Cell(50, 6, number_format($count), 1, 1, 'C');
        }

        $pdf->Ln(3);
    }
    if ($pdf->GetY() > 200) {
        $pdf->AddPage();
    }
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetFillColor(153, 102, 255);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 8, 'GENDER-DISAGGREGATED STATISTICS', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);

    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetFillColor(230, 217, 255);
    $pdf->Cell(50, 7, 'Gender', 1, 0, 'L', true);
    $pdf->Cell(40, 7, 'Total Alumni', 1, 0, 'C', true);
    $pdf->Cell(45, 7, 'Employed', 1, 0, 'C', true);
    $pdf->Cell(45, 7, 'Employment Rate', 1, 1, 'C', true);

    $pdf->SetFont('helvetica', '', 9);
    foreach ($data['gender'] as $gender => $stats) {
        $pdf->Cell(50, 6, $gender, 1, 0, 'L');
        $pdf->Cell(40, 6, number_format($stats['total']), 1, 0, 'C');
        $pdf->Cell(45, 6, number_format($stats['employed']), 1, 0, 'C');
        $pdf->Cell(45, 6, $stats['rate'] . '%', 1, 1, 'C');
    }

    $pdf->Ln(3);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetFillColor(0, 176, 240);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 8, 'COURSE-JOB RELATIONSHIP', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);

    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(221, 235, 247);
    $pdf->Cell(130, 7, 'Relationship', 1, 0, 'L', true);
    $pdf->Cell(50, 7, 'Count', 1, 1, 'C', true);

    $pdf->SetFont('helvetica', '', 10);
    foreach ($data['course_relation'] as $relation => $count) {
        $label = $relation === 'Yes' ? 'Job Related to Course' : 'Job NOT Related to Course';
        $pdf->Cell(130, 6, $label, 1, 0, 'L');
        $pdf->Cell(50, 6, number_format($count), 1, 1, 'C');
    }

    $pdf->Ln(3);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetFillColor(146, 208, 80);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Cell(0, 8, 'COURSE-WORK RELATIONSHIP DETAIL', 0, 1, 'L', true);

    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(226, 240, 217);
    $pdf->Cell(130, 7, 'Relationship Type', 1, 0, 'L', true);
    $pdf->Cell(50, 7, 'Count', 1, 1, 'C', true);

    $pdf->SetFont('helvetica', '', 10);
    foreach ($data['work_relationship'] as $type => $count) {
        $pdf->Cell(130, 6, $type, 1, 0, 'L');
        $pdf->Cell(50, 6, number_format($count), 1, 1, 'C');
    }

    $pdf->Ln(3);
    if ($pdf->GetY() > 200) {
        $pdf->AddPage();
    }
    if (!empty($data['sectors'])) {
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetFillColor(255, 107, 107);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(0, 8, 'TOP EMPLOYMENT SECTORS', 0, 1, 'L', true);
        $pdf->SetTextColor(0, 0, 0);

        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetFillColor(255, 229, 229);
        $pdf->Cell(130, 7, 'Sector', 1, 0, 'L', true);
        $pdf->Cell(50, 7, 'Alumni Count', 1, 1, 'C', true);

        $pdf->SetFont('helvetica', '', 10);
        foreach ($data['sectors'] as $sector => $count) {
            $pdf->Cell(130, 6, $sector, 1, 0, 'L');
            $pdf->Cell(50, 6, number_format($count), 1, 1, 'C');
        }

        $pdf->Ln(3);
    }
    if ($pdf->GetY() > 200) {
        $pdf->AddPage();
    }

    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetFillColor(255, 192, 0);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Cell(0, 8, 'TOP 10 COURSES', 0, 1, 'L', true);

    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(255, 242, 204);
    $pdf->Cell(130, 7, 'Course', 1, 0, 'L', true);
    $pdf->Cell(50, 7, 'Alumni Count', 1, 1, 'C', true);

    $pdf->SetFont('helvetica', '', 10);
    $top_courses = array_slice($data['courses'], 0, 10, true);
    foreach ($top_courses as $course => $count) {
        $pdf->Cell(130, 6, $course, 1, 0, 'L');
        $pdf->Cell(50, 6, number_format($count), 1, 1, 'C');
    }
    $filename = 'TESDA_Analytics_Report_' . date('Y-m-d_His') . '.pdf';
    $pdf->Output($filename, 'D');
    exit;
}
?>