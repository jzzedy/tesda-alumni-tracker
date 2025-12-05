<?php

require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../includes/job_helper.php';

require_role('alumni');

$current_page = 'jobs';
$page_title = 'Job Opportunities';

$search_term = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$employment_type = isset($_GET['type']) ? clean_input($_GET['type']) : '';
$location = isset($_GET['location']) ? clean_input($_GET['location']) : '';

$aurora_locations = mysqli_query($conn, "
    SELECT DISTINCT municipality, barangay
    FROM ph_aurora_locations
    ORDER BY municipality, barangay
");

$locations_by_municipality = [];
while ($loc = mysqli_fetch_assoc($aurora_locations)) {
    $locations_by_municipality[$loc['municipality']][] = $loc['barangay'];
}

if (!empty($search_term) || !empty($employment_type) || !empty($location)) {
    $jobs = search_jobs($conn, $search_term, $employment_type, $location);
} else {
    $jobs = get_active_jobs($conn);
}

include 'includes/header.php';
?>

<style>
.job-card {
    transition: transform 0.2s, box-shadow 0.2s;
    border-left: 4px solid #0d6efd;
    height: 100%;
}

.job-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.15);
}

.company-logo {
    width: 60px;
    height: 60px;
    border-radius: 8px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    font-weight: bold;
}

.job-meta {
    font-size: 0.9rem;
    color: #6c757d;
}

.job-meta i {
    width: 16px;
}

.badge-type {
    font-size: 0.875rem;
    padding: 0.35rem 0.75rem;
}

.salary-badge {
    background: #e7f3ff;
    color: #0d6efd;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.875rem;
}

.deadline-badge {
    background: #fff3cd;
    color: #856404;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.875rem;
}

.search-box {
    background: white;
    padding: 1.5rem;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.filter-badge {
    background: #e7f3ff;
    color: #0d6efd;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    margin-right: 0.5rem;
    margin-bottom: 0.5rem;
}

.filter-badge .btn-close {
    font-size: 0.7rem;
    padding: 0;
    opacity: 0.6;
}

.no-jobs {
    text-align: center;
    padding: 4rem 2rem;
}
</style>

<div class="row mb-4">
    <div class="col-12">
        <h4 class="mb-1"><i class="bi bi-briefcase"></i> Job Opportunities</h4>
        <p class="text-muted">Find your next career opportunity</p>
    </div>
</div>
<div class="row mb-4">
    <div class="col-12">
        <div class="search-box">
            <form method="GET" action="" id="searchForm">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small"><i class="bi bi-search"></i> Search</label>
                        <input type="text" 
                               name="search" 
                               class="form-control" 
                               placeholder="Job title, company, or keywords..." 
                               value="<?php echo htmlspecialchars($search_term); ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label small"><i class="bi bi-briefcase"></i> Job Type</label>
                        <select name="type" class="form-select">
                            <option value="">All Types</option>
                            <option value="Full-time" <?php echo ($employment_type == 'Full-time') ? 'selected' : ''; ?>>Full-time</option>
                            <option value="Part-time" <?php echo ($employment_type == 'Part-time') ? 'selected' : ''; ?>>Part-time</option>
                            <option value="Contract" <?php echo ($employment_type == 'Contract') ? 'selected' : ''; ?>>Contract</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label small"><i class="bi bi-geo-alt"></i> Location (Aurora Province)</label>
                        <select name="location" class="form-select" id="locationSelect">
                            <option value="">All Locations</option>
                            <?php foreach ($locations_by_municipality as $municipality => $barangays): ?>
                                <optgroup label="<?php echo htmlspecialchars($municipality); ?>">
                                    <option value="<?php echo htmlspecialchars($municipality); ?>"
                                            <?php echo ($location == $municipality) ? 'selected' : ''; ?>>
                                        All Brgys. in <?php echo htmlspecialchars($municipality); ?>
                                    </option>
                                    <?php foreach ($barangays as $barangay): ?>
                                        <?php $full_location = $barangay . ', ' . $municipality; ?>
                                        <option value="<?php echo htmlspecialchars($full_location); ?>"
                                                <?php echo ($location == $full_location) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($barangay); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </div>
                </div>
            </form>
            <?php if (!empty($search_term) || !empty($employment_type) || !empty($location)): ?>
                <div class="mt-3 pt-3 border-top">
                    <small class="text-muted me-2">Active Filters:</small>
                    <?php if (!empty($search_term)): ?>
                        <span class="filter-badge">
                            "<?php echo htmlspecialchars($search_term); ?>"
                            <a href="?<?php echo http_build_query(array_filter(['type' => $employment_type, 'location' => $location])); ?>" 
                               class="btn-close"></a>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($employment_type)): ?>
                        <span class="filter-badge">
                            <?php echo htmlspecialchars($employment_type); ?>
                            <a href="?<?php echo http_build_query(array_filter(['search' => $search_term, 'location' => $location])); ?>" 
                               class="btn-close"></a>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($location)): ?>
                        <span class="filter-badge">
                            <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($location); ?>
                            <a href="?<?php echo http_build_query(array_filter(['search' => $search_term, 'type' => $employment_type])); ?>" 
                               class="btn-close"></a>
                        </span>
                    <?php endif; ?>
                    <a href="jobs.php" class="btn btn-sm btn-outline-secondary ms-2">
                        <i class="bi bi-x-circle"></i> Clear All
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $job_count = mysqli_num_rows($jobs); ?>
<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <p class="text-muted mb-0">
                <strong><?php echo number_format($job_count); ?></strong> 
                <?php echo ($job_count == 1) ? 'job' : 'jobs'; ?> found
            </p>
            <a href="my_applications.php" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-text"></i> My Applications
            </a>
        </div>
    </div>
</div>
<div class="row">
    <?php if ($job_count > 0): ?>
        <?php while ($job = mysqli_fetch_assoc($jobs)): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card job-card">
                    <div class="card-body">
                        <div class="d-flex align-items-start mb-3">
                            <div class="company-logo me-3">
                                <?php echo strtoupper(substr($job['company_name'], 0, 1)); ?>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="card-title mb-1">
                                    <a href="job_details.php?id=<?php echo $job['job_id']; ?>" 
                                       class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($job['job_title']); ?>
                                    </a>
                                </h5>
                                <p class="text-muted mb-0"><?php echo htmlspecialchars($job['company_name']); ?></p>
                            </div>
                        </div>
                        <div class="job-meta mb-3">
                            <div class="mb-1">
                                <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($job['location']); ?>
                            </div>
                            <div class="mb-1">
                                <i class="bi bi-clock"></i> Posted <?php echo date('M d, Y', strtotime($job['created_at'])); ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <span class="badge bg-primary badge-type">
                                <?php echo htmlspecialchars($job['employment_type']); ?>
                            </span>
                            <?php if ($job['salary_range']): ?>
                                <span class="salary-badge">
                                    <i class="bi bi-currency-peso"></i> ₱<?php echo htmlspecialchars($job['salary_range']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <p class="card-text text-muted small mb-3">
                            <?php 
                            $description = strip_tags($job['job_description']);
                            echo htmlspecialchars(substr($description, 0, 100)) . '...'; 
                            ?>
                        </p>
                        <?php if ($job['application_deadline']): ?>
                            <?php
                            $deadline = strtotime($job['application_deadline']);
                            $days_left = ceil(($deadline - time()) / (60 * 60 * 24));
                            ?>
                            <div class="mb-3">
                                <span class="deadline-badge">
                                    <i class="bi bi-calendar-event"></i> 
                                    <?php if ($days_left > 0): ?>
                                        <?php echo $days_left; ?> day<?php echo ($days_left > 1) ? 's' : ''; ?> left
                                    <?php else: ?>
                                        Deadline passed
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endif; ?>
                        <div class="d-grid">
                            <?php if (has_user_applied($conn, $job['job_id'], $_SESSION['user_id'])): ?>
                                <button class="btn btn-success" disabled>
                                    <i class="bi bi-check-circle"></i> Applied
                                </button>
                            <?php else: ?>
                                <a href="job_details.php?id=<?php echo $job['job_id']; ?>" 
                                   class="btn btn-primary">
                                    <i class="bi bi-eye"></i> View Details
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="card">
                <div class="card-body no-jobs">
                    <i class="bi bi-search" style="font-size: 4rem; color: #ccc;"></i>
                    <h5 class="mt-3">No Jobs Found</h5>
                    <p class="text-muted">
                        <?php if (!empty($search_term) || !empty($employment_type) || !empty($location)): ?>
                            Try adjusting your search filters or
                            <a href="jobs.php">view all jobs</a>
                        <?php else: ?>
                            There are no active job postings at the moment.<br>
                            Check back later for new opportunities!
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>