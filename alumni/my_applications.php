<?php

require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../includes/job_helper.php';

require_role('alumni');

$current_page = 'jobs';
$page_title = 'My Applications';
$applications = get_user_applications($conn, $_SESSION['user_id']);
$status_counts = [
    'Pending' => 0,
    'Reviewed' => 0,
    'Shortlisted' => 0,
    'Rejected' => 0,
    'Hired' => 0
];

$temp_apps = [];
while ($app = mysqli_fetch_assoc($applications)) {
    $temp_apps[] = $app;
    $status_counts[$app['status']]++;
}

//reset pointer
$applications = $temp_apps;

include 'includes/header.php';
?>

<style>
.stat-card {
    transition: transform 0.2s;
    border-left: 4px solid #0d6efd;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.application-card {
    transition: transform 0.2s, box-shadow 0.2s;
    border-left: 4px solid #6c757d;
    margin-bottom: 1rem;
}

.application-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.application-card.status-pending {
    border-left-color: #ffc107;
}

.application-card.status-reviewed {
    border-left-color: #0dcaf0;
}

.application-card.status-shortlisted {
    border-left-color: #0d6efd;
}

.application-card.status-rejected {
    border-left-color: #dc3545;
}

.application-card.status-hired {
    border-left-color: #198754;
}

.status-badge {
    font-size: 0.875rem;
    padding: 0.4rem 0.8rem;
}

.timeline-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.job-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.company-initial {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.25rem;
    font-weight: bold;
}

.application-meta {
    font-size: 0.875rem;
    color: #6c757d;
}

.no-applications {
    text-align: center;
    padding: 4rem 2rem;
}

.filter-tabs {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    margin-bottom: 1.5rem;
}

.filter-tab {
    padding: 0.5rem 1rem;
    border: 1px solid #dee2e6;
    border-radius: 20px;
    background: white;
    cursor: pointer;
    transition: all 0.2s;
    font-size: 0.9rem;
}

.filter-tab:hover {
    background: #f8f9fa;
}

.filter-tab.active {
    background: #0d6efd;
    color: white;
    border-color: #0d6efd;
}

.cover-letter-preview {
    background: #f8f9fa;
    border-left: 3px solid #0d6efd;
    padding: 0.75rem;
    border-radius: 4px;
    font-size: 0.875rem;
    max-height: 100px;
    overflow: hidden;
    position: relative;
}

.cover-letter-preview:after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 30px;
    background: linear-gradient(transparent, #f8f9fa);
}
</style>
<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-1"><i class="bi bi-file-text"></i> My Applications</h4>
                <p class="text-muted mb-0">Track your job application status</p>
            </div>
            <a href="jobs.php" class="btn btn-primary">
                <i class="bi bi-search"></i> Browse Jobs
            </a>
        </div>
    </div>
</div>
<div class="row mb-4">
    <div class="col-md-2-4 col-sm-6 mb-3">
        <div class="card stat-card text-center" style="border-left-color: #6c757d;">
            <div class="card-body">
                <h3 class="mb-0"><?php echo count($applications); ?></h3>
                <small class="text-muted">Total Applications</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-2-4 col-sm-6 mb-3">
        <div class="card stat-card text-center" style="border-left-color: #ffc107;">
            <div class="card-body">
                <h3 class="mb-0"><?php echo $status_counts['Pending']; ?></h3>
                <small class="text-muted">Pending</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-2-4 col-sm-6 mb-3">
        <div class="card stat-card text-center" style="border-left-color: #0dcaf0;">
            <div class="card-body">
                <h3 class="mb-0"><?php echo $status_counts['Reviewed']; ?></h3>
                <small class="text-muted">Reviewed</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-2-4 col-sm-6 mb-3">
        <div class="card stat-card text-center" style="border-left-color: #0d6efd;">
            <div class="card-body">
                <h3 class="mb-0"><?php echo $status_counts['Shortlisted']; ?></h3>
                <small class="text-muted">Shortlisted</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-2-4 col-sm-6 mb-3">
        <div class="card stat-card text-center" style="border-left-color: #198754;">
            <div class="card-body">
                <h3 class="mb-0"><?php echo $status_counts['Hired']; ?></h3>
                <small class="text-muted">Hired</small>
            </div>
        </div>
    </div>
</div>
<div class="filter-tabs" id="filterTabs">
    <button class="filter-tab active" data-filter="all">
        All (<?php echo count($applications); ?>)
    </button>
    <button class="filter-tab" data-filter="Pending">
        Pending (<?php echo $status_counts['Pending']; ?>)
    </button>
    <button class="filter-tab" data-filter="Reviewed">
        Reviewed (<?php echo $status_counts['Reviewed']; ?>)
    </button>
    <button class="filter-tab" data-filter="Shortlisted">
        Shortlisted (<?php echo $status_counts['Shortlisted']; ?>)
    </button>
    <button class="filter-tab" data-filter="Rejected">
        Rejected (<?php echo $status_counts['Rejected']; ?>)
    </button>
    <button class="filter-tab" data-filter="Hired">
        Hired (<?php echo $status_counts['Hired']; ?>)
    </button>
</div>
<div class="row">
    <div class="col-12">
        <?php if (!empty($applications)): ?>
            <div id="applicationsList">
                <?php foreach ($applications as $app): ?>
                    <div class="card application-card status-<?php echo strtolower($app['status']); ?>" 
                         data-status="<?php echo $app['status']; ?>">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8 mb-3 mb-md-0">
                                    <div class="job-info mb-3">
                                        <div class="company-initial">
                                            <?php echo strtoupper(substr($app['company_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <h5 class="mb-1">
                                                <a href="job_details.php?id=<?php echo $app['job_id']; ?>" 
                                                   class="text-decoration-none text-dark">
                                                    <?php echo htmlspecialchars($app['job_title']); ?>
                                                </a>
                                            </h5>
                                            <div class="application-meta">
                                                <div>
                                                    <i class="bi bi-building"></i> 
                                                    <?php echo htmlspecialchars($app['company_name']); ?>
                                                </div>
                                                <div>
                                                    <i class="bi bi-geo-alt"></i> 
                                                    <?php echo htmlspecialchars($app['location']); ?>
                                                </div>
                                                <div>
                                                    <span class="badge bg-info">
                                                        <?php echo htmlspecialchars($app['employment_type']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if ($app['cover_letter']): ?>
                                        <div class="mb-2">
                                            <strong class="small d-block mb-1">
                                                <i class="bi bi-file-text"></i> Cover Letter:
                                            </strong>
                                            <div class="cover-letter-preview">
                                                <?php echo nl2br(htmlspecialchars(substr($app['cover_letter'], 0, 150))); ?>...
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($app['resume_path']): ?>
                                        <div class="mt-2">
                                            <a href="../<?php echo htmlspecialchars($app['resume_path']); ?>" 
                                               target="_blank" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-paperclip"></i> View Resume
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="text-end mb-3">
                                        <small class="text-muted d-block">Applied:</small>
                                        <small class="fw-bold">
                                            <?php echo date('M d, Y', strtotime($app['applied_at'])); ?>
                                        </small>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo date('g:i A', strtotime($app['applied_at'])); ?>
                                        </small>
                                    </div>
                                    
                                    <div class="text-center">
                                        <?php
                                        $status_config = [
                                            'Pending' => ['color' => 'warning', 'icon' => 'bi-hourglass-split'],
                                            'Reviewed' => ['color' => 'info', 'icon' => 'bi-eye'],
                                            'Shortlisted' => ['color' => 'primary', 'icon' => 'bi-star'],
                                            'Rejected' => ['color' => 'danger', 'icon' => 'bi-x-circle'],
                                            'Hired' => ['color' => 'success', 'icon' => 'bi-check-circle']
                                        ];
                                        
                                        $config = $status_config[$app['status']];
                                        ?>
                                        
                                        <div class="timeline-icon bg-<?php echo $config['color']; ?> text-white mb-2 mx-auto">
                                            <i class="bi <?php echo $config['icon']; ?>"></i>
                                        </div>
                                        
                                        <span class="badge bg-<?php echo $config['color']; ?> status-badge">
                                            <?php echo $app['status']; ?>
                                        </span>
                                        
                                        <?php if ($app['status'] == 'Hired'): ?>
                                            <div class="alert alert-success mt-3 mb-0">
                                                <small><strong>🎉 Congratulations!</strong></small>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($app['status'] == 'Rejected'): ?>
                                            <div class="mt-3">
                                                <small class="text-muted">Keep applying! Don't give up.</small>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($app['status'] == 'Pending'): ?>
                                            <div class="mt-3">
                                                <small class="text-muted">Under review by employer</small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($app['updated_at'] != $app['applied_at']): ?>
                                        <div class="text-center mt-2">
                                            <small class="text-muted">
                                                Updated: <?php echo date('M d, Y', strtotime($app['updated_at'])); ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body no-applications">
                    <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                    <h5 class="mt-3">No Applications Yet</h5>
                    <p class="text-muted">You haven't applied for any jobs yet.<br>Start browsing available positions!</p>
                    <a href="jobs.php" class="btn btn-primary mt-2">
                        <i class="bi bi-search"></i> Browse Jobs
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.querySelectorAll('.filter-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        
        const filter = this.dataset.filter;
        const cards = document.querySelectorAll('.application-card');
        
        cards.forEach(card => {
            if (filter === 'all' || card.dataset.status === filter) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>