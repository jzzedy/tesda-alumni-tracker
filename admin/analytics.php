<?php
require_once '../config/config.php';
require_once '../includes/session.php';

require_role('admin');

$current_page = 'analytics';
$page_title = 'Analytics';
$year_filter = isset($_GET['year']) ? intval($_GET['year']) : 0;
$course_filter = isset($_GET['course']) ? clean_input($_GET['course']) : '';
$where_conditions = [];
$params = [];
$types = "";

if ($year_filter) {
    $where_conditions[] = "YEAR(ap.batch_year) = ?";
    $params[] = $year_filter;
    $types .= "i";
}

if ($course_filter) {
    $where_conditions[] = "ap.course_completed = ?";
    $params[] = $course_filter;
    $types .= "s";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$available_years = [];
$current_year = date('Y');
for ($year = $current_year; $year >= 1994; $year--) {
    $available_years[] = $year;
}

$courses_query = "SELECT course_name FROM tesda_courses WHERE is_active = 1 ORDER BY course_name";
$courses_result = mysqli_query($conn, $courses_query);
$available_courses = [];
while ($row = mysqli_fetch_assoc($courses_result)) {
    $available_courses[] = $row['course_name'];
}
$total_query = "SELECT COUNT(*) as total FROM alumni_profiles ap $where_clause";
if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $total_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $total_result = mysqli_stmt_get_result($stmt);
} else {
    $total_result = mysqli_query($conn, $total_query);
}
$total_alumni = mysqli_fetch_assoc($total_result)['total'];
$employment_query = "SELECT employment_status, COUNT(*) as count FROM alumni_profiles ap $where_clause GROUP BY employment_status";
if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $employment_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $employment_result = mysqli_stmt_get_result($stmt);
} else {
    $employment_result = mysqli_query($conn, $employment_query);
}

$employment_data = [];
while ($row = mysqli_fetch_assoc($employment_result)) {
    $employment_data[$row['employment_status']] = $row['count'];
}
$gender_employment_query = "
    SELECT
        employment_status,
        gender,
        COUNT(*) as count
    FROM alumni_profiles ap
    $where_clause
    GROUP BY employment_status, gender
    ORDER BY employment_status, gender
";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $gender_employment_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $gender_employment_result = mysqli_stmt_get_result($stmt);
} else {
    $gender_employment_result = mysqli_query($conn, $gender_employment_query);
}

$gender_employment_data = [];
while ($row = mysqli_fetch_assoc($gender_employment_result)) {
    $status = $row['employment_status'];
    $gender = $row['gender'] ?? 'Not Specified';
    if (!isset($gender_employment_data[$status])) {
        $gender_employment_data[$status] = ['Male' => 0, 'Female' => 0, 'Other' => 0];
    }
    $gender_employment_data[$status][$gender] = $row['count'];
}
$gender_stats_query = "
    SELECT
        gender,
        COUNT(*) as total,
        SUM(CASE WHEN employment_status IN ('Employed', 'Self-Employed') THEN 1 ELSE 0 END) as employed
    FROM alumni_profiles ap
    $where_clause
    GROUP BY gender
";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $gender_stats_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $gender_stats_result = mysqli_stmt_get_result($stmt);
} else {
    $gender_stats_result = mysqli_query($conn, $gender_stats_query);
}

$gender_stats = [];
while ($row = mysqli_fetch_assoc($gender_stats_result)) {
    $gender = $row['gender'] ?? 'Not Specified';
    $gender_stats[$gender] = [
        'total' => $row['total'],
        'employed' => $row['employed'],
        'rate' => $row['total'] > 0 ? round(($row['employed'] / $row['total']) * 100, 1) : 0
    ];
}
$gender_distribution_query = "SELECT gender, COUNT(*) as count FROM alumni_profiles ap $where_clause GROUP BY gender";
if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $gender_distribution_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $gender_dist_result = mysqli_stmt_get_result($stmt);
} else {
    $gender_dist_result = mysqli_query($conn, $gender_distribution_query);
}

$gender_distribution = ['Male' => 0, 'Female' => 0, 'Other' => 0];
while ($row = mysqli_fetch_assoc($gender_dist_result)) {
    $gender = $row['gender'] ?? 'Not Specified';
    $gender_distribution[$gender] = $row['count'];
}
$course_job_query = "
    SELECT
        course_related_to_job,
        COUNT(*) as count
    FROM alumni_profiles ap
    " . (!empty($where_clause) ? $where_clause . " AND " : "WHERE ") . "
    employment_status IN ('Employed', 'Self-Employed', 'Freelancer')
    AND course_related_to_job IN ('Yes', 'No')
    GROUP BY course_related_to_job
";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $course_job_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $course_job_result = mysqli_stmt_get_result($stmt);
} else {
    $course_job_result = mysqli_query($conn, $course_job_query);
}

$course_job_data = ['Yes' => 0, 'No' => 0];
while ($row = mysqli_fetch_assoc($course_job_result)) {
    $course_job_data[$row['course_related_to_job']] = $row['count'];
}

$total_course_responses = $course_job_data['Yes'] + $course_job_data['No'];
$course_relevance_rate = $total_course_responses > 0 ? round(($course_job_data['Yes'] / $total_course_responses) * 100, 1) : 0;
$course_work_relationship_query = "
    SELECT
        course_work_relationship,
        COUNT(*) as count
    FROM alumni_profiles ap
    " . (!empty($where_clause) ? $where_clause . " AND " : "WHERE ") . "
    employment_status IN ('Employed', 'Self-Employed', 'Freelancer')
    AND course_work_relationship IN ('Directly Related', 'Partially Related', 'Skills Transferable', 'Not Related')
    GROUP BY course_work_relationship
";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $course_work_relationship_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $course_work_result = mysqli_stmt_get_result($stmt);
} else {
    $course_work_result = mysqli_query($conn, $course_work_relationship_query);
}

$course_work_data = [
    'Directly Related' => 0,
    'Partially Related' => 0,
    'Skills Transferable' => 0,
    'Not Related' => 0
];
while ($row = mysqli_fetch_assoc($course_work_result)) {
    $course_work_data[$row['course_work_relationship']] = $row['count'];
}

$total_work_responses = array_sum($course_work_data);
$sector_query = "
    SELECT
        employment_sector,
        COUNT(*) as count
    FROM alumni_profiles ap
    " . (!empty($where_clause) ? $where_clause . " AND " : "WHERE ") . "
    employment_status IN ('Employed', 'Self-Employed', 'Freelancer')
    AND employment_sector != 'Not Applicable'
    GROUP BY employment_sector
    ORDER BY count DESC
    LIMIT 10
";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sector_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $sector_result = mysqli_stmt_get_result($stmt);
} else {
    $sector_result = mysqli_query($conn, $sector_query);
}

$sector_data = [];
while ($row = mysqli_fetch_assoc($sector_result)) {
    $sector_data[] = $row;
}
$location_stats_query = "
    SELECT
        employment_location,
        COUNT(*) as count,
        COUNT(CASE WHEN gender = 'Male' THEN 1 END) as male_count,
        COUNT(CASE WHEN gender = 'Female' THEN 1 END) as female_count
    FROM alumni_profiles ap
    " . (!empty($where_clause) ? $where_clause . " AND " : "WHERE ") . "
    employment_status IN ('Employed', 'Self-Employed', 'Freelancer')
    GROUP BY employment_location
";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $location_stats_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $location_stats_result = mysqli_stmt_get_result($stmt);
} else {
    $location_stats_result = mysqli_query($conn, $location_stats_query);
}

$location_stats = [
    'local' => ['count' => 0, 'male' => 0, 'female' => 0],
    'abroad' => ['count' => 0, 'male' => 0, 'female' => 0],
    'not_specified' => ['count' => 0, 'male' => 0, 'female' => 0]
];

while ($row = mysqli_fetch_assoc($location_stats_result)) {
    $location_stats[$row['employment_location']] = [
        'count' => $row['count'],
        'male' => $row['male_count'],
        'female' => $row['female_count']
    ];
}

$total_employed_with_location = $location_stats['local']['count'] + $location_stats['abroad']['count'];
$ofw_percentage = $total_employed_with_location > 0 ? round(($location_stats['abroad']['count'] / $total_employed_with_location) * 100, 1) : 0;
$ofw_countries_query = "
    SELECT
        work_country,
        COUNT(*) as count,
        COUNT(CASE WHEN gender = 'Male' THEN 1 END) as male_count,
        COUNT(CASE WHEN gender = 'Female' THEN 1 END) as female_count
    FROM alumni_profiles ap
    " . (!empty($where_clause) ? $where_clause . " AND " : "WHERE ") . "
    employment_location = 'abroad'
    AND work_country IS NOT NULL
    AND work_country != ''
    GROUP BY work_country
    ORDER BY count DESC
";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $ofw_countries_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $ofw_countries_result = mysqli_stmt_get_result($stmt);
} else {
    $ofw_countries_result = mysqli_query($conn, $ofw_countries_query);
}

$ofw_countries = [];
while ($row = mysqli_fetch_assoc($ofw_countries_result)) {
    $ofw_countries[] = $row;
}
$course_employment_query = "
    SELECT
        ap.course_completed,
        COUNT(*) as total,
        SUM(CASE WHEN employment_status = 'Employed' THEN 1 ELSE 0 END) as employed,
        SUM(CASE WHEN employment_status = 'Self-Employed' THEN 1 ELSE 0 END) as self_employed,
        SUM(CASE WHEN employment_status = 'Unemployed' THEN 1 ELSE 0 END) as unemployed,
        SUM(CASE WHEN employment_status IN ('Employed', 'Self-Employed', 'Freelancer') AND course_related_to_job = 'Yes' THEN 1 ELSE 0 END) as course_related,
        SUM(CASE WHEN employment_status IN ('Employed', 'Self-Employed', 'Freelancer') THEN 1 ELSE 0 END) as total_employed,
        SUM(CASE WHEN course_work_relationship = 'Directly Related' THEN 1 ELSE 0 END) as directly_related,
        SUM(CASE WHEN course_work_relationship = 'Partially Related' THEN 1 ELSE 0 END) as partially_related,
        SUM(CASE WHEN course_work_relationship = 'Skills Transferable' THEN 1 ELSE 0 END) as skills_transferable,
        SUM(CASE WHEN course_work_relationship = 'Not Related' THEN 1 ELSE 0 END) as not_related
    FROM alumni_profiles ap
    $where_clause
    GROUP BY ap.course_completed
    ORDER BY total DESC
    LIMIT 10
";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $course_employment_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $course_result = mysqli_stmt_get_result($stmt);
} else {
    $course_result = mysqli_query($conn, $course_employment_query);
}

$course_data = [];
while ($row = mysqli_fetch_assoc($course_result)) {
    $course_data[] = $row;
}
$trend_query = "
    SELECT
        YEAR(ap.batch_year) as year,
        COUNT(*) as total,
        SUM(CASE WHEN employment_status IN ('Employed', 'Self-Employed') THEN 1 ELSE 0 END) as employed
    FROM alumni_profiles ap
    WHERE ap.batch_year IS NOT NULL
    GROUP BY YEAR(ap.batch_year)
    ORDER BY year
";
$trend_result = mysqli_query($conn, $trend_query);
$trend_data = [];
while ($row = mysqli_fetch_assoc($trend_result)) {
    $trend_data[] = $row;
}

include 'includes/header.php';
?>

<style>
:root {
    --tesda-blue: #0038a8;
    --tesda-yellow: #fdb913;
    --tesda-red: #dc3545;
    --tesda-green: #198754;
    --tesda-orange: #fd7e14;
}

.filter-card {
    background: white;
    border-radius: 8px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.chart-container {
    position: relative;
    height: 400px;
    margin-bottom: 2rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card-analytics {
    background: white;
    border-radius: 8px;
    padding: 1.5rem;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: transform 0.2s;
}

.stat-card-analytics:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.stat-card-analytics h3 {
    font-size: 2rem;
    margin: 0;
    color: white;
}

.stat-card-analytics p {
    margin: 0.5rem 0 0 0;
    color: white;
    font-weight: 500;
}

.stat-card-analytics small {
    color: rgba(255, 255, 255, 0.9);
}

.stat-card-blue {
    background-color: var(--tesda-blue);
}

.stat-card-green {
    background-color: var(--tesda-green);
}

.stat-card-cyan {
    background-color: #0dcaf0;
}

.stat-card-red {
    background-color: var(--tesda-red);
}

.stat-card-yellow {
    background-color: var(--tesda-yellow);
}

.stat-card-orange {
    background-color: var(--tesda-orange);
}

.gender-stat-card.male {
    background-color: var(--tesda-blue);
}

.gender-stat-card.female {
    background-color: var(--tesda-yellow);
}

.gender-stat-card.other {
    background-color: var(--tesda-orange);
}

.course-table {
    background: white;
    border-radius: 8px;
    padding: 1.5rem;
}

.relationship-mini-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 0.5rem;
    margin-top: 1rem;
}

.relationship-mini-card {
    background: #f8f9fa;
    padding: 0.5rem;
    border-radius: 4px;
    text-align: center;
}

.relationship-mini-card h6 {
    font-size: 1.2rem;
    margin: 0;
    color: var(--tesda-blue);
}

.relationship-mini-card p {
    font-size: 0.75rem;
    margin: 0;
    color: #6c757d;
}

.sector-list {
    max-height: 300px;
    overflow-y: auto;
}

.sector-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem;
    border-bottom: 1px solid #e9ecef;
}

.sector-item:last-child {
    border-bottom: none;
}

.sector-name {
    font-weight: 500;
    color: #495057;
}

.sector-count {
    background: var(--tesda-blue);
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 12px;
    font-size: 0.875rem;
    font-weight: 600;
}
</style>

<div class="filter-card">
    <form method="GET" action="" class="row g-3">
        <div class="col-md-4">
            <label class="form-label"><i class="bi bi-calendar"></i> Filter by Year</label>
            <select name="year" class="form-select">
                <option value="">All Years</option>
                <?php foreach ($available_years as $year): ?>
                    <option value="<?php echo $year; ?>" <?php echo ($year_filter == $year) ? 'selected' : ''; ?>>
                        <?php echo $year; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label"><i class="bi bi-book"></i> Filter by Course</label>
            <select name="course" class="form-select">
                <option value="">All Courses</option>
                <?php foreach ($available_courses as $course): ?>
                    <option value="<?php echo htmlspecialchars($course); ?>"
                            <?php echo ($course_filter == $course) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($course); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
                <i class="bi bi-funnel"></i> Apply Filters
            </button>
            <a href="analytics.php" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i> Clear
            </a>
        </div>
    </form>
</div>

<div class="stats-grid">
    <div class="stat-card-analytics stat-card-blue">
        <h3><?php echo number_format($total_alumni); ?></h3>
        <p>Total Alumni</p>
    </div>

    <div class="stat-card-analytics stat-card-green">
        <h3><?php echo number_format($employment_data['Employed'] ?? 0); ?></h3>
        <p>Employed</p>
    </div>

    <div class="stat-card-analytics stat-card-cyan">
        <h3><?php echo number_format($employment_data['Self-Employed'] ?? 0); ?></h3>
        <p>Self-Employed</p>
    </div>

    <div class="stat-card-analytics stat-card-red">
        <h3><?php echo number_format($employment_data['Unemployed'] ?? 0); ?></h3>
        <p>Unemployed</p>
    </div>

    <div class="stat-card-analytics stat-card-blue">
        <h3>
            <?php
            $employed_total = ($employment_data['Employed'] ?? 0) + ($employment_data['Self-Employed'] ?? 0);
            $employment_rate = $total_alumni > 0 ? round(($employed_total / $total_alumni) * 100, 1) : 0;
            echo $employment_rate;
            ?>%
        </h3>
        <p>Employment Rate</p>
    </div>

    <div class="stat-card-analytics stat-card-yellow">
        <h3><?php echo $course_relevance_rate; ?>%</h3>
        <p>Course Relevance Rate</p>
        <small><?php echo number_format($course_job_data['Yes']); ?> of <?php echo number_format($total_course_responses); ?></small>
    </div>
</div>

<div class="relationship-mini-stats mb-4">
    <div class="relationship-mini-card">
        <h6><?php echo number_format($course_work_data['Directly Related']); ?></h6>
        <p>Directly Related</p>
    </div>
    <div class="relationship-mini-card">
        <h6><?php echo number_format($course_work_data['Partially Related']); ?></h6>
        <p>Partially Related</p>
    </div>
    <div class="relationship-mini-card">
        <h6><?php echo number_format($course_work_data['Skills Transferable']); ?></h6>
        <p>Skills Transferable</p>
    </div>
    <div class="relationship-mini-card">
        <h6><?php echo number_format($course_work_data['Not Related']); ?></h6>
        <p>Not Related</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <h5 class="mb-3"><i class="bi bi-globe-asia-australia"></i> OFW & Local Employment Statistics</h5>
    </div>
</div>

<div class="stats-grid mb-4">
    <div class="stat-card-analytics stat-card-green">
        <h3><?php echo number_format($location_stats['local']['count']); ?></h3>
        <p>Working Locally (PH)</p>
        <small>
            Male: <?php echo $location_stats['local']['male']; ?> |
            Female: <?php echo $location_stats['local']['female']; ?>
        </small>
    </div>

    <div class="stat-card-analytics stat-card-orange">
        <h3><?php echo number_format($location_stats['abroad']['count']); ?></h3>
        <p>Working Abroad (OFW)</p>
        <small>
            Male: <?php echo $location_stats['abroad']['male']; ?> |
            Female: <?php echo $location_stats['abroad']['female']; ?>
        </small>
    </div>

    <div class="stat-card-analytics" style="background-color: #6c757d;">
        <h3><?php echo number_format($location_stats['not_specified']['count']); ?></h3>
        <p>Location Not Specified</p>
        <small>Need to update profile</small>
    </div>

    <div class="stat-card-analytics stat-card-blue">
        <h3><?php echo $ofw_percentage; ?>%</h3>
        <p>OFW Rate</p>
        <small>
            <?php echo $location_stats['abroad']['count']; ?> of <?php echo $total_employed_with_location; ?> employed
        </small>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pie-chart-fill"></i> Working Location Distribution</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="locationPieChart"></canvas>
                </div>
                <div class="text-center mt-3">
                    <p class="mb-0">
                        <strong><?php echo $ofw_percentage; ?>%</strong> of employed alumni work abroad
                    </p>
                    <small class="text-muted">
                        Based on <?php echo $total_employed_with_location; ?> alumni with specified location
                    </small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-bar-chart-fill"></i> Top OFW Destination Countries</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="ofwCountriesChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- OFW Countries Table -->
<?php if (!empty($ofw_countries)): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-table"></i> OFW Countries Breakdown</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Country</th>
                                <th class="text-center">Total Alumni</th>
                                <th class="text-center">Male</th>
                                <th class="text-center">Female</th>
                                <th class="text-center">% of OFW</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $total_ofw = $location_stats['abroad']['count'];
                            foreach ($ofw_countries as $country):
                                $country_percentage = $total_ofw > 0 ? round(($country['count'] / $total_ofw) * 100, 1) : 0;
                            ?>
                                <tr>
                                    <td>
                                        <i class="bi bi-flag-fill text-warning"></i>
                                        <strong><?php echo htmlspecialchars($country['work_country']); ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary"><?php echo number_format($country['count']); ?></span>
                                    </td>
                                    <td class="text-center"><?php echo number_format($country['male_count']); ?></td>
                                    <td class="text-center"><?php echo number_format($country['female_count']); ?></td>
                                    <td class="text-center">
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-warning" role="progressbar"
                                                 style="width: <?php echo $country_percentage; ?>%;"
                                                 aria-valuenow="<?php echo $country_percentage; ?>"
                                                 aria-valuemin="0" aria-valuemax="100">
                                                <?php echo $country_percentage; ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-secondary">
                                <td><strong>Total OFW</strong></td>
                                <td class="text-center"><strong><?php echo number_format($total_ofw); ?></strong></td>
                                <td class="text-center"><strong><?php echo number_format($location_stats['abroad']['male']); ?></strong></td>
                                <td class="text-center"><strong><?php echo number_format($location_stats['abroad']['female']); ?></strong></td>
                                <td class="text-center"><strong>100%</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-12">
        <h5 class="mb-3"><i class="bi bi-gender-ambiguous"></i> Gender Statistics</h5>
    </div>
</div>

<div class="stats-grid">
    <?php if (isset($gender_stats['Male'])): ?>
        <div class="stat-card-analytics gender-stat-card male">
            <div style="font-size: 2rem;">👨</div>
            <h3><?php echo number_format($gender_stats['Male']['total']); ?></h3>
            <p>Male Alumni</p>
            <small class="text-muted">Employment Rate: <?php echo $gender_stats['Male']['rate']; ?>%</small>
        </div>
    <?php endif; ?>

    <?php if (isset($gender_stats['Female'])): ?>
        <div class="stat-card-analytics gender-stat-card female">
            <div style="font-size: 2rem;">👩</div>
            <h3><?php echo number_format($gender_stats['Female']['total']); ?></h3>
            <p>Female Alumni</p>
            <small class="text-muted">Employment Rate: <?php echo $gender_stats['Female']['rate']; ?>%</small>
        </div>
    <?php endif; ?>

    <?php if (isset($gender_stats['Other']) && $gender_stats['Other']['total'] > 0): ?>
        <div class="stat-card-analytics gender-stat-card other">
            <div style="font-size: 2rem;">⚧</div>
            <h3><?php echo number_format($gender_stats['Other']['total']); ?></h3>
            <p>Other Gender</p>
            <small class="text-muted">Employment Rate: <?php echo $gender_stats['Other']['rate']; ?>%</small>
        </div>
    <?php endif; ?>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Gender Distribution</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="genderPieChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-diagram-3"></i> Course-Job Relationship</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="courseJobChart"></canvas>
                </div>
                <div class="text-center mt-3">
                    <p class="mb-0">
                        <strong><?php echo number_format($course_job_data['Yes']); ?></strong> alumni's jobs are related to their TESDA course
                    </p>
                    <small class="text-muted">Out of <?php echo number_format($total_course_responses); ?> employed alumni who responded</small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-building"></i> Top Employment Sectors</h5>
            </div>
            <div class="card-body">
                <div class="sector-list">
                    <?php if (!empty($sector_data)): ?>
                        <?php foreach ($sector_data as $sector): ?>
                            <div class="sector-item">
                                <span class="sector-name"><?php echo htmlspecialchars($sector['employment_sector']); ?></span>
                                <span class="sector-count"><?php echo number_format($sector['count']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted text-center">No sector data available</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-bar-chart-fill"></i> Employment Distribution by Sector</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="sectorChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-bar-chart-fill"></i> Course-Work Relationship Breakdown</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="courseWorkRelationshipChart"></canvas>
                </div>
                <div class="text-center mt-3">
                    <p class="mb-0">
                        Detailed breakdown of how TESDA courses relate to current employment
                    </p>
                    <small class="text-muted">Based on <?php echo number_format($total_work_responses); ?> employed alumni responses</small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Employment Status by Gender</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="genderEmploymentChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Employment Status</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="employmentChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Employment Trend</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="course-table">
            <h5 class="mb-3"><i class="bi bi-mortarboard"></i> Top Courses by Employment</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th class="text-center">Total Alumni</th>
                            <th class="text-center">Employed</th>
                            <th class="text-center">Self-Employed</th>
                            <th class="text-center">Unemployed</th>
                            <th class="text-center">Employment Rate</th>
                            <th class="text-center">Course Relevance</th>
                            <th class="text-center">Relationship Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($course_data as $course): ?>
                            <?php
                            $employed_count = $course['employed'] + $course['self_employed'];
                            $rate = $course['total'] > 0 ? round(($employed_count / $course['total']) * 100, 1) : 0;
                            $relevance = $course['total_employed'] > 0 ? round(($course['course_related'] / $course['total_employed']) * 100, 1) : 0;
                            $total_relationship = $course['directly_related'] + $course['partially_related'] + $course['skills_transferable'] + $course['not_related'];
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($course['course_completed']); ?></td>
                                <td class="text-center"><?php echo number_format($course['total']); ?></td>
                                <td class="text-center"><?php echo number_format($course['employed']); ?></td>
                                <td class="text-center"><?php echo number_format($course['self_employed']); ?></td>
                                <td class="text-center"><?php echo number_format($course['unemployed']); ?></td>
                                <td class="text-center">
                                    <span class="badge bg-<?php echo $rate >= 70 ? 'success' : ($rate >= 50 ? 'warning' : 'danger'); ?>">
                                        <?php echo $rate; ?>%
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if ($course['total_employed'] > 0): ?>
                                        <span class="badge bg-<?php echo $relevance >= 70 ? 'success' : ($relevance >= 50 ? 'warning' : 'secondary'); ?>">
                                            <?php echo $relevance; ?>%
                                        </span>
                                        <br><small class="text-muted"><?php echo $course['course_related']; ?>/<?php echo $course['total_employed']; ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center" style="font-size: 0.85rem;">
                                    <?php if ($total_relationship > 0): ?>
                                        <div><strong>D:</strong> <?php echo $course['directly_related']; ?></div>
                                        <div><strong>P:</strong> <?php echo $course['partially_related']; ?></div>
                                        <div><strong>S:</strong> <?php echo $course['skills_transferable']; ?></div>
                                        <div><strong>N:</strong> <?php echo $course['not_related']; ?></div>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <small class="text-muted"><strong>Relationship Detail Legend:</strong> D=Directly Related, P=Partially Related, S=Skills Transferable, N=Not Related</small>
            </div>
        </div>
    </div>
</div>

<script>
const tesdaRed = '#dc3545';
const tesdaYellow = '#fdb913';
const tesdaGreen = '#198754';
const tesdaBlue = '#0038a8';
const tesdaOrange = '#fd7e14';
const locationPieCtx = document.getElementById('locationPieChart').getContext('2d');
const locationPieChart = new Chart(locationPieCtx, {
    type: 'pie',
    data: {
        labels: ['Working Locally (PH)', 'Working Abroad (OFW)', 'Not Specified'],
        datasets: [{
            data: [
                <?php echo $location_stats['local']['count']; ?>,
                <?php echo $location_stats['abroad']['count']; ?>,
                <?php echo $location_stats['not_specified']['count']; ?>
            ],
            backgroundColor: [
                tesdaGreen,
                tesdaOrange,
                '#6c757d'
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.label || '';
                        let value = context.parsed;
                        let total = <?php echo $location_stats['local']['count'] + $location_stats['abroad']['count'] + $location_stats['not_specified']['count']; ?>;
                        let percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                        return label + ': ' + value + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});
const ofwCountriesCtx = document.getElementById('ofwCountriesChart').getContext('2d');
const ofwCountriesChart = new Chart(ofwCountriesCtx, {
    type: 'bar',
    data: {
        labels: [
            <?php foreach ($ofw_countries as $country): ?>
                '<?php echo addslashes($country['work_country']); ?>',
            <?php endforeach; ?>
        ],
        datasets: [{
            label: 'Percentage of OFWs',
            data: [
                <?php
                $total_ofw = $location_stats['abroad']['count'];
                foreach ($ofw_countries as $country):
                    $percentage = $total_ofw > 0 ? round(($country['count'] / $total_ofw) * 100, 1) : 0;
                ?>
                    <?php echo $percentage; ?>,
                <?php endforeach; ?>
            ],
            backgroundColor: [
                <?php
                $colors = ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40', '#FF6384', '#C9CBCF'];
                foreach ($ofw_countries as $index => $country):
                    $color = $colors[$index % count($colors)];
                ?>
                    '<?php echo $color; ?>',
                <?php endforeach; ?>
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.label + ': ' + context.parsed.y + '%';
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return value + '%';
                    }
                }
            }
        }
    }
});
const genderPieCtx = document.getElementById('genderPieChart').getContext('2d');
const genderPieChart = new Chart(genderPieCtx, {
    type: 'pie',
    data: {
        labels: ['Male', 'Female'],
        datasets: [{
            data: [
                <?php echo $gender_distribution['Male']; ?>,
                <?php echo $gender_distribution['Female']; ?>
            ],
            backgroundColor: [
                tesdaBlue,
                tesdaYellow
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const total = <?php echo $gender_distribution['Male'] + $gender_distribution['Female']; ?>;
                        const value = context.parsed;
                        const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                        return context.label + ': ' + value + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});
const courseJobCtx = document.getElementById('courseJobChart').getContext('2d');
const courseJobChart = new Chart(courseJobCtx, {
    type: 'pie',
    data: {
        labels: ['Job Related to Course', 'Job NOT Related to Course'],
        datasets: [{
            data: [
                <?php echo $course_job_data['Yes']; ?>,
                <?php echo $course_job_data['No']; ?>
            ],
            backgroundColor: [
                tesdaGreen,
                tesdaRed
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
            }
        }
    }
});
const sectorCtx = document.getElementById('sectorChart').getContext('2d');
const sectorChart = new Chart(sectorCtx, {
    type: 'bar',
    data: {
        labels: [
            <?php foreach ($sector_data as $sector): ?>
                '<?php echo addslashes($sector['employment_sector']); ?>',
            <?php endforeach; ?>
        ],
        datasets: [{
            label: 'Number of Alumni',
            data: [
                <?php foreach ($sector_data as $sector): ?>
                    <?php echo $sector['count']; ?>,
                <?php endforeach; ?>
            ],
            backgroundColor: tesdaBlue,
            borderColor: tesdaBlue,
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            x: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});
const courseWorkCtx = document.getElementById('courseWorkRelationshipChart').getContext('2d');
const courseWorkChart = new Chart(courseWorkCtx, {
    type: 'doughnut',
    data: {
        labels: [
            'Directly Related',
            'Partially Related',
            'Skills Transferable',
            'Not Related'
        ],
        datasets: [{
            data: [
                <?php echo $course_work_data['Directly Related']; ?>,
                <?php echo $course_work_data['Partially Related']; ?>,
                <?php echo $course_work_data['Skills Transferable']; ?>,
                <?php echo $course_work_data['Not Related']; ?>
            ],
            backgroundColor: [
                tesdaGreen,
                tesdaYellow,
                tesdaBlue,
                tesdaRed
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.label || '';
                        let value = context.parsed;
                        let total = context.dataset.data.reduce((a, b) => a + b, 0);
                        let percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                        return label + ': ' + value + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});
const genderEmploymentCtx = document.getElementById('genderEmploymentChart').getContext('2d');
const genderEmploymentChart = new Chart(genderEmploymentCtx, {
    type: 'bar',
    data: {
        labels: [
            'Employed',
            'Self-Employed',
            'Unemployed',
            'Student',
            'Freelancer'
        ],
        datasets: [
            {
                label: 'Male',
                data: [
                    <?php echo $gender_employment_data['Employed']['Male'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Self-Employed']['Male'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Unemployed']['Male'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Student']['Male'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Freelancer']['Male'] ?? 0; ?>
                ],
                backgroundColor: tesdaBlue,
                borderColor: tesdaBlue,
                borderWidth: 2
            },
            {
                label: 'Female',
                data: [
                    <?php echo $gender_employment_data['Employed']['Female'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Self-Employed']['Female'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Unemployed']['Female'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Student']['Female'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Freelancer']['Female'] ?? 0; ?>
                ],
                backgroundColor: tesdaYellow,
                borderColor: tesdaYellow,
                borderWidth: 2
            },
            {
                label: 'Other',
                data: [
                    <?php echo $gender_employment_data['Employed']['Other'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Self-Employed']['Other'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Unemployed']['Other'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Student']['Other'] ?? 0; ?>,
                    <?php echo $gender_employment_data['Freelancer']['Other'] ?? 0; ?>
                ],
                backgroundColor: tesdaOrange,
                borderColor: tesdaOrange,
                borderWidth: 2
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});
const employmentCtx = document.getElementById('employmentChart').getContext('2d');
const employmentChart = new Chart(employmentCtx, {
    type: 'pie',
    data: {
        labels: ['Employed', 'Self-Employed', 'Unemployed', 'Student', 'Freelancer'],
        datasets: [{
            data: [
                <?php echo $employment_data['Employed'] ?? 0; ?>,
                <?php echo $employment_data['Self-Employed'] ?? 0; ?>,
                <?php echo $employment_data['Unemployed'] ?? 0; ?>,
                <?php echo $employment_data['Student'] ?? 0; ?>,
                <?php echo $employment_data['Freelancer'] ?? 0; ?>
            ],
            backgroundColor: [
                tesdaGreen,
                tesdaYellow,
                tesdaRed,
                tesdaBlue,
                tesdaOrange
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});
const trendCtx = document.getElementById('trendChart').getContext('2d');
const trendChart = new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: [<?php foreach ($trend_data as $t) echo "'" . $t['year'] . "',"; ?>],
        datasets: [{
            label: 'Employment Rate (%)',
            data: [<?php
                foreach ($trend_data as $t) {
                    $rate = $t['total'] > 0 ? round(($t['employed'] / $t['total']) * 100, 1) : 0;
                    echo $rate . ',';
                }
            ?>],
            borderColor: tesdaBlue,
            backgroundColor: 'rgba(0, 56, 168, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                max: 100,
                ticks: {
                    callback: function(value) {
                        return value + '%';
                    }
                }
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>