<?php

require_once '../config/config.php';
require_once '../includes/session.php';

require_role('alumni');

$current_page = 'profile';
$page_title = 'My Profile';

$user_id = $_SESSION['user_id'];
$success = '';
$errors = [];

$query = "SELECT u.email, u.created_at, ap.* 
          FROM users u 
          LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id 
          WHERE u.user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
$aurora_locations = mysqli_query($conn, "
    SELECT DISTINCT municipality, barangay
    FROM ph_aurora_locations
    ORDER BY municipality, barangay
");

$locations_by_municipality = [];
while ($loc = mysqli_fetch_assoc($aurora_locations)) {
    $locations_by_municipality[$loc['municipality']][] = $loc['barangay'];
}

$tesda_courses = mysqli_query($conn, "
    SELECT course_id, course_name
    FROM tesda_courses
    WHERE is_active = 1
    ORDER BY course_name ASC
");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_picture'])) {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/profile_pictures/';

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 2097152; 

        $file_errors = validate_file_upload($_FILES['profile_picture'], $allowed_types, $max_size);

        if (empty($file_errors)) {
            $file_ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
            $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
            $target_file = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file)) {
                if (!empty($user['profile_picture']) && $user['profile_picture'] !== 'default-avatar.png') {
                    $old_file = $upload_dir . $user['profile_picture'];
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
                if ($user['profile_id']) {
                    $update_pic = "UPDATE alumni_profiles SET profile_picture = ? WHERE user_id = ?";
                    $stmt = mysqli_prepare($conn, $update_pic);
                    mysqli_stmt_bind_param($stmt, "si", $new_filename, $user_id);
                } else {
                    $insert_pic = "INSERT INTO alumni_profiles (user_id, profile_picture) VALUES (?, ?)";
                    $stmt = mysqli_prepare($conn, $insert_pic);
                    mysqli_stmt_bind_param($stmt, "is", $user_id, $new_filename);
                }
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Profile picture updated successfully!';
                    $user['profile_picture'] = $new_filename;
                } else {
                    $errors[] = 'Failed to update profile picture in database.';
                }
            } else {
                $errors[] = 'Failed to upload file.';
            }
        } else {
            $errors = array_merge($errors, $file_errors);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $profile_data = [
        'first_name' => clean_input($_POST['first_name'] ?? ''),
        'middle_name' => clean_input($_POST['middle_name'] ?? ''),
        'last_name' => clean_input($_POST['last_name'] ?? ''),
        'suffix' => clean_input($_POST['suffix'] ?? ''),
        'date_of_birth' => clean_input($_POST['date_of_birth'] ?? ''),
        'gender' => clean_input($_POST['gender'] ?? ''),
        'contact_number' => clean_input($_POST['contact_number'] ?? ''),
        'address' => clean_input($_POST['address'] ?? ''),
        'city' => clean_input($_POST['city'] ?? ''),
        'province' => clean_input($_POST['province'] ?? ''),
        'region' => clean_input($_POST['region'] ?? ''),
        'city_municipality' => clean_input($_POST['city_municipality'] ?? ''),
        'barangay' => clean_input($_POST['barangay'] ?? ''),
        'course_completed' => clean_input($_POST['course_completed'] ?? ''),
        'nc_level' => clean_input($_POST['nc_level'] ?? ''),
        'batch_year' => clean_input($_POST['batch_year'] ?? ''),
        'graduation_date' => clean_input($_POST['graduation_date'] ?? ''),
        'employment_status' => clean_input($_POST['employment_status'] ?? ''),
        'employment_location' => clean_input($_POST['employment_location'] ?? ''),
        'work_country' => clean_input($_POST['work_country'] ?? ''),
        'company_name' => clean_input($_POST['company_name'] ?? ''),
        'job_position' => clean_input($_POST['job_position'] ?? ''),
        'monthly_salary' => !empty($_POST['monthly_salary']) ? floatval($_POST['monthly_salary']) : null,
        'employment_type' => clean_input($_POST['employment_type'] ?? ''),
        'course_related_to_job' => clean_input($_POST['course_related_to_job'] ?? ''),
        'course_work_relationship' => clean_input($_POST['course_work_relationship'] ?? ''),
        'employment_sector' => clean_input($_POST['employment_sector'] ?? '')
    ];
    
    if (empty($profile_data['first_name']) || empty($profile_data['last_name'])) {
        $errors[] = 'First name and last name are required.';
    }
    if (!empty($profile_data['graduation_date'])) {
        $grad_year = (int)date('Y', strtotime($profile_data['graduation_date']));
        $current_year = (int)date('Y');
        if ($grad_year < 1994 || $grad_year > $current_year) {
            $errors[] = 'Graduation date must be between 1994 and ' . $current_year . '.';
        }
    }
    
    if (empty($errors)) {
        if ($user['profile_id']) {
            $update_query = "UPDATE alumni_profiles SET
                first_name = ?, middle_name = ?, last_name = ?, suffix = ?,
                date_of_birth = ?, gender = ?, contact_number = ?, address = ?,
                city = ?, province = ?, region = ?, city_municipality = ?, barangay = ?,
                course_completed = ?, nc_level = ?, batch_year = ?, graduation_date = ?,
                employment_status = ?,
                employment_location = ?, work_country = ?,
                company_name = ?, job_position = ?, monthly_salary = ?,
                employment_type = ?, course_related_to_job = ?, course_work_relationship = ?,
                employment_sector = ?
                WHERE user_id = ?";
            
            $stmt = mysqli_prepare($conn, $update_query);
    
            mysqli_stmt_bind_param($stmt, "ssssssssssssssssssssssssssdi",
                $profile_data['first_name'],
                $profile_data['middle_name'],
                $profile_data['last_name'],
                $profile_data['suffix'],
                $profile_data['date_of_birth'],
                $profile_data['gender'],
                $profile_data['contact_number'],
                $profile_data['address'],
                $profile_data['city'],
                $profile_data['province'],
                $profile_data['region'],
                $profile_data['city_municipality'],
                $profile_data['barangay'],
                $profile_data['course_completed'],
                $profile_data['nc_level'],
                $profile_data['batch_year'],
                $profile_data['graduation_date'],
                $profile_data['employment_status'],
                $profile_data['employment_location'],
                $profile_data['work_country'],
                $profile_data['company_name'],
                $profile_data['job_position'],
                $profile_data['monthly_salary'],
                $profile_data['employment_type'],
                $profile_data['course_related_to_job'],
                $profile_data['course_work_relationship'],
                $profile_data['employment_sector'],
                $user_id
            );
        } else {
            $insert_query = "INSERT INTO alumni_profiles
                (user_id, first_name, middle_name, last_name, suffix,
                date_of_birth, gender, contact_number, address,
                city, province, region, city_municipality, barangay,
                course_completed, nc_level, batch_year, graduation_date,
                employment_status,
                employment_location, work_country,
                company_name, job_position, monthly_salary,
                employment_type, course_related_to_job, course_work_relationship,
                employment_sector)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $insert_query);

            mysqli_stmt_bind_param($stmt, "i" . "sssssssssssssssssssssdssss",
                $user_id,
                $profile_data['first_name'],
                $profile_data['middle_name'],
                $profile_data['last_name'],
                $profile_data['suffix'],
                $profile_data['date_of_birth'],
                $profile_data['gender'],
                $profile_data['contact_number'],
                $profile_data['address'],
                $profile_data['city'],
                $profile_data['province'],
                $profile_data['region'],
                $profile_data['city_municipality'],
                $profile_data['barangay'],
                $profile_data['course_completed'],
                $profile_data['nc_level'],
                $profile_data['batch_year'],
                $profile_data['graduation_date'],
                $profile_data['employment_status'],
                $profile_data['employment_location'],
                $profile_data['work_country'],
                $profile_data['company_name'],
                $profile_data['job_position'],
                $profile_data['monthly_salary'],
                $profile_data['employment_type'],
                $profile_data['course_related_to_job'],
                $profile_data['course_work_relationship'],
                $profile_data['employment_sector']
            );
        }
        
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Profile updated successfully!';
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
        } else {
            $errors[] = 'Failed to update profile. Please try again. Error: ' . mysqli_stmt_error($stmt);
        }
    }
}
$profile_pic = !empty($user['profile_picture']) ? $user['profile_picture'] : 'default-avatar.png';
$profile_pic_url = '../uploads/profile_pictures/' . $profile_pic;

include 'includes/header.php';
?>

<style>
.profile-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 2rem;
    border-radius: 8px;
    margin-bottom: 2rem;
}

.profile-picture {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid white;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.profile-info h3 {
    margin: 0;
    font-size: 1.5rem;
}

.profile-info p {
    margin: 0;
    opacity: 0.9;
}

.profile-section {
    background: white;
    border-radius: 8px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.section-title {
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: 1.5rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #e9ecef;
}

.employment-fields {
    display: none;
}

.employment-fields.show {
    display: block;
}

.info-helper {
    font-size: 0.875rem;
    color: #6c757d;
    font-style: italic;
}
</style>
<div class="profile-header">
    <div class="d-flex align-items-center gap-3">
        <div>
            <img src="<?php echo htmlspecialchars($profile_pic_url); ?>" 
                 alt="Profile Picture" 
                 class="profile-picture"
                 onerror="this.src='../uploads/profile_pictures/default-avatar.png';">
        </div>
        <div class="profile-info flex-grow-1">
            <h3>
                <?php 
                if (!empty($user['first_name']) && !empty($user['last_name'])) {
                    echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']);
                } else {
                    echo 'Alumni Profile';
                }
                ?>
            </h3>
            <p><?php echo htmlspecialchars($user['email']); ?></p>
            <?php if (!empty($user['course_completed'])): ?>
                <p><i class="bi bi-mortarboard"></i> <?php echo htmlspecialchars($user['course_completed']); ?></p>
            <?php endif; ?>
        </div>
        <div>
            <form method="POST" enctype="multipart/form-data" id="pictureForm">
                <input type="hidden" name="upload_picture" value="1">
                <label for="profile_picture" class="btn btn-light">
                    <i class="bi bi-camera"></i> Change Picture
                </label>
                <input type="file" name="profile_picture" id="profile_picture" 
                       accept="image/*" style="display: none;" 
                       onchange="document.getElementById('pictureForm').submit();">
            </form>
        </div>
    </div>
</div>
<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <strong><i class="bi bi-exclamation-triangle"></i> Errors:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<div class="profile-section">
    <h5 class="section-title"><i class="bi bi-person-circle"></i> Personal Information</h5>
    
    <form method="POST" action="">
        <input type="hidden" name="update_profile" value="1">
        <div class="row mb-3">
            <div class="col-md-3 mb-3">
                <label class="form-label">First Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="first_name" 
                       value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" required>
            </div>
            
            <div class="col-md-3 mb-3">
                <label class="form-label">Middle Name</label>
                <input type="text" class="form-control" name="middle_name" 
                       value="<?php echo htmlspecialchars($user['middle_name'] ?? ''); ?>">
            </div>
            
            <div class="col-md-3 mb-3">
                <label class="form-label">Last Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="last_name" 
                       value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" required>
            </div>
            
            <div class="col-md-3 mb-3">
                <label class="form-label">Suffix</label>
                <select class="form-select" name="suffix">
                    <option value="">None</option>
                    <option value="Jr." <?php echo ($user['suffix'] ?? '') == 'Jr.' ? 'selected' : ''; ?>>Jr.</option>
                    <option value="Sr." <?php echo ($user['suffix'] ?? '') == 'Sr.' ? 'selected' : ''; ?>>Sr.</option>
                    <option value="II" <?php echo ($user['suffix'] ?? '') == 'II' ? 'selected' : ''; ?>>II</option>
                    <option value="III" <?php echo ($user['suffix'] ?? '') == 'III' ? 'selected' : ''; ?>>III</option>
                    <option value="IV" <?php echo ($user['suffix'] ?? '') == 'IV' ? 'selected' : ''; ?>>IV</option>
                </select>
            </div>
        </div>
        
        <div class="row mb-3">
            <div class="col-md-4 mb-3">
                <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                <input type="date" class="form-control" name="date_of_birth"
                       value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>"
                       max="<?php echo date('Y-12-31'); ?>" required>
                <small class="text-muted">Must not exceed <?php echo date('Y'); ?></small>
            </div>
            
            <div class="col-md-4 mb-3">
                <label class="form-label">Sex <span class="text-danger">*</span></label>
                <select class="form-select" name="gender" required>
                    <option value="">Select Sex</option>
                    <option value="Male" <?php echo ($user['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo ($user['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text">+63</span>
                    <input type="tel" class="form-control" name="contact_number" id="contact_number"
                           value="<?php echo htmlspecialchars($user['contact_number'] ?? ''); ?>"
                           placeholder="9XXXXXXXXX"
                           pattern="[0-9]{10}"
                           maxlength="10"
                           required>
                </div>
                <small class="text-muted">Enter 10 digits (e.g., 9123456789)</small>
            </div>
        </div>
        
        <!--address information -->
        <h5 class="section-title mt-4"><i class="bi bi-geo-alt"></i> Address Information</h5>
        
        <div class="row mb-3">
            <div class="col-md-12 mb-3">
                <label class="form-label">Street <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="address"
                       value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" required>
            </div>

            <div class="col-md-3 mb-3">
                <label class="form-label">City/Municipality <span class="text-danger">*</span></label>
                <select class="form-select" name="city_municipality" id="city_municipality" required>
                    <option value="">Select Municipality</option>
                    <?php foreach ($locations_by_municipality as $municipality => $barangays): ?>
                        <option value="<?php echo htmlspecialchars($municipality); ?>"
                                <?php echo ($user['city_municipality'] ?? '') == $municipality ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($municipality); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3 mb-3">
                <label class="form-label">Barangay <span class="text-danger">*</span></label>
                <select class="form-select" name="barangay" id="barangay" required>
                    <option value="">Select Barangay</option>
                    <?php foreach ($locations_by_municipality as $municipality => $barangays): ?>
                        <optgroup label="<?php echo htmlspecialchars($municipality); ?>">
                            <?php foreach ($barangays as $barangay): ?>
                                <option value="<?php echo htmlspecialchars($barangay); ?>"
                                        data-municipality="<?php echo htmlspecialchars($municipality); ?>"
                                        <?php echo ($user['barangay'] ?? '') == $barangay ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($barangay); ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3 mb-3">
                <label class="form-label">Province</label>
                <input type="text" class="form-control" name="province"
                       value="Aurora" readonly>
            </div>

            <div class="col-md-3 mb-3">
                <label class="form-label">Region</label>
                <input type="text" class="form-control" name="region"
                       value="Region 3" readonly>
            </div>
        </div>
        <h5 class="section-title mt-4"><i class="bi bi-award"></i> TESDA Information</h5>
        
        <div class="row mb-3">
            <div class="col-md-6 mb-3">
                <label class="form-label">Course Completed <span class="text-danger">*</span></label>
                <select class="form-select" name="course_completed" required>
                    <option value="">Select Course</option>
                    <?php
                    mysqli_data_seek($tesda_courses, 0); 
                    while ($course = mysqli_fetch_assoc($tesda_courses)):
                    ?>
                        <option value="<?php echo htmlspecialchars($course['course_name']); ?>"
                                <?php echo ($user['course_completed'] ?? '') == $course['course_name'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($course['course_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">NC Level <span class="text-danger">*</span></label>
                <select class="form-select" name="nc_level" required>
                    <option value="">Select NC Level</option>
                    <option value="NC I" <?php echo ($user['nc_level'] ?? '') == 'NC I' ? 'selected' : ''; ?>>NC I (National Certificate Level I)</option>
                    <option value="NC II" <?php echo ($user['nc_level'] ?? '') == 'NC II' ? 'selected' : ''; ?>>NC II (National Certificate Level II)</option>
                    <option value="NC III" <?php echo ($user['nc_level'] ?? '') == 'NC III' ? 'selected' : ''; ?>>NC III (National Certificate Level III)</option>
                    <option value="NC IV" <?php echo ($user['nc_level'] ?? '') == 'NC IV' ? 'selected' : ''; ?>>NC IV (National Certificate Level IV)</option>
                </select>
                <small class="text-muted">Required field - Select your current NC certification level</small>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-6 mb-3">
                <label class="form-label">Batch Year <span class="text-danger">*</span></label>
                <select class="form-select" name="batch_year" required>
                    <option value="">Select Batch Year</option>
                    <?php
                    $current_year = date('Y');
                    for ($year = $current_year; $year >= 1994; $year--) {
                        $selected = ($user['batch_year'] ?? '') == $year ? 'selected' : '';
                        echo "<option value='$year' $selected>$year</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Graduation Date <span class="text-danger">*</span></label>
                <input type="date" class="form-control" name="graduation_date" id="graduation_date"
                       value="<?php echo htmlspecialchars($user['graduation_date'] ?? ''); ?>"
                       min="1994-01-01" max="<?php echo date('Y-12-31'); ?>" required>
                <small class="text-muted">Date must be between 1994 and <?php echo date('Y'); ?></small>
            </div>
        </div>
        <h5 class="section-title mt-4"><i class="bi bi-briefcase"></i> Employment Information</h5>
        
        <div class="row mb-3">
            <div class="col-md-4 mb-3">
                <label class="form-label">Employment Status</label>
                <select class="form-select" name="employment_status" id="employment_status">
                    <option value="Unemployed" <?php echo ($user['employment_status'] ?? 'Unemployed') == 'Unemployed' ? 'selected' : ''; ?>>Unemployed</option>
                    <option value="Employed" <?php echo ($user['employment_status'] ?? '') == 'Employed' ? 'selected' : ''; ?>>Employed</option>
                    <option value="Self-Employed" <?php echo ($user['employment_status'] ?? '') == 'Self-Employed' ? 'selected' : ''; ?>>Self-Employed</option>
                    <option value="Student" <?php echo ($user['employment_status'] ?? '') == 'Student' ? 'selected' : ''; ?>>Student</option>
                </select>
            </div>
            
            <div class="col-md-4 mb-3">
                <label class="form-label">Working Location</label>
                <select class="form-select" name="employment_location" id="employment_location">
                    <option value="">Select Location</option>
                    <option value="local" <?php echo ($user['employment_location'] ?? '') == 'local' ? 'selected' : ''; ?>>Working Locally (Philippines)</option>
                    <option value="abroad" <?php echo ($user['employment_location'] ?? '') == 'abroad' ? 'selected' : ''; ?>>Working Abroad (OFW)</option>
                </select>
                <small class="text-muted">Where are you currently working?</small>
            </div>
            
            <div class="col-md-4 mb-3" id="work_country_field" style="display: <?php echo ($user['employment_location'] ?? '') == 'abroad' ? 'block' : 'none'; ?>;">
                <label class="form-label">Country (if abroad)</label>
                <input type="text" class="form-control" name="work_country" id="work_country"
                       value="<?php echo htmlspecialchars($user['work_country'] ?? ''); ?>"
                       placeholder="e.g., Saudi Arabia, UAE, Canada">
                <small class="text-muted">Specify the country where you work</small>
            </div>
        </div>
        <div class="employment-fields <?php echo (in_array($user['employment_status'] ?? '', ['Employed', 'Self-Employed'])) ? 'show' : ''; ?>" id="employment_fields">
            <div class="row mb-3">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Company Name</label>
                    <input type="text" class="form-control" name="company_name" id="company_name"
                           value="<?php echo htmlspecialchars($user['company_name'] ?? ''); ?>"
                           placeholder="Name of Company/Business">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Job Position</label>
                    <input type="text" class="form-control" name="job_position" id="job_position"
                           value="<?php echo htmlspecialchars($user['job_position'] ?? ''); ?>"
                           placeholder="Your job title/position">
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Monthly Salary (₱)</label>
                    <input type="number" class="form-control" name="monthly_salary" id="monthly_salary"
                           value="<?php echo htmlspecialchars($user['monthly_salary'] ?? ''); ?>"
                           placeholder="0.00" step="0.01">
                    <small class="text-muted">Optional - This information is kept confidential</small>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Employment Type</label>
                    <select class="form-select" name="employment_type" id="employment_type">
                        <option value="">Select Type</option>
                        <option value="Full-time" <?php echo ($user['employment_type'] ?? '') == 'Full-time' ? 'selected' : ''; ?>>Full-time</option>
                        <option value="Part-time" <?php echo ($user['employment_type'] ?? '') == 'Part-time' ? 'selected' : ''; ?>>Part-time</option>
                        <option value="Contract" <?php echo ($user['employment_type'] ?? '') == 'Contract' ? 'selected' : ''; ?>>Contract</option>
                        <option value="Freelance" <?php echo ($user['employment_type'] ?? '') == 'Freelance' ? 'selected' : ''; ?>>Freelance</option>
                        <option value="Self-Employed" <?php echo ($user['employment_type'] ?? '') == 'Self-Employed' ? 'selected' : ''; ?>>Self-Employed</option>
                    </select>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Sector of Employment</label>
                    <select class="form-select" name="employment_sector" id="employment_sector">
                        <option value="">Select Sector</option>
                        <option value="Agriculture, Forestry and Fishing" <?php echo ($user['employment_sector'] ?? '') == 'Agriculture, Forestry and Fishing' ? 'selected' : ''; ?>>Agriculture, Forestry and Fishing</option>
                        <option value="Mining and Quarrying" <?php echo ($user['employment_sector'] ?? '') == 'Mining and Quarrying' ? 'selected' : ''; ?>>Mining and Quarrying</option>
                        <option value="Manufacturing" <?php echo ($user['employment_sector'] ?? '') == 'Manufacturing' ? 'selected' : ''; ?>>Manufacturing</option>
                        <option value="Construction" <?php echo ($user['employment_sector'] ?? '') == 'Construction' ? 'selected' : ''; ?>>Construction</option>
                        <option value="Wholesale and Retail Trade" <?php echo ($user['employment_sector'] ?? '') == 'Wholesale and Retail Trade' ? 'selected' : ''; ?>>Wholesale and Retail Trade</option>
                        <option value="Transportation and Storage" <?php echo ($user['employment_sector'] ?? '') == 'Transportation and Storage' ? 'selected' : ''; ?>>Transportation and Storage</option>
                        <option value="Accommodation and Food Service" <?php echo ($user['employment_sector'] ?? '') == 'Accommodation and Food Service' ? 'selected' : ''; ?>>Accommodation and Food Service</option>
                        <option value="Information and Communication" <?php echo ($user['employment_sector'] ?? '') == 'Information and Communication' ? 'selected' : ''; ?>>Information and Communication</option>
                        <option value="Financial and Insurance" <?php echo ($user['employment_sector'] ?? '') == 'Financial and Insurance' ? 'selected' : ''; ?>>Financial and Insurance</option>
                        <option value="Real Estate" <?php echo ($user['employment_sector'] ?? '') == 'Real Estate' ? 'selected' : ''; ?>>Real Estate</option>
                        <option value="Professional and Technical Services" <?php echo ($user['employment_sector'] ?? '') == 'Professional and Technical Services' ? 'selected' : ''; ?>>Professional and Technical Services</option>
                        <option value="Administrative and Support Services" <?php echo ($user['employment_sector'] ?? '') == 'Administrative and Support Services' ? 'selected' : ''; ?>>Administrative and Support Services</option>
                        <option value="Public Administration and Defense" <?php echo ($user['employment_sector'] ?? '') == 'Public Administration and Defense' ? 'selected' : ''; ?>>Public Administration and Defense</option>
                        <option value="Education" <?php echo ($user['employment_sector'] ?? '') == 'Education' ? 'selected' : ''; ?>>Education</option>
                        <option value="Human Health and Social Work" <?php echo ($user['employment_sector'] ?? '') == 'Human Health and Social Work' ? 'selected' : ''; ?>>Human Health and Social Work</option>
                        <option value="Arts, Entertainment and Recreation" <?php echo ($user['employment_sector'] ?? '') == 'Arts, Entertainment and Recreation' ? 'selected' : ''; ?>>Arts, Entertainment and Recreation</option>
                        <option value="Other Service Activities" <?php echo ($user['employment_sector'] ?? '') == 'Other Service Activities' ? 'selected' : ''; ?>>Other Service Activities</option>
                        <option value="Private Household" <?php echo ($user['employment_sector'] ?? '') == 'Private Household' ? 'selected' : ''; ?>>Private Household</option>
                    </select>
                    <small class="text-muted">Based on PSA Industry Classification</small>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Job Related to TESDA Course?</label>
                    <select class="form-select" name="course_related_to_job" id="course_related_to_job">
                        <option value="">Select Option</option>
                        <option value="Yes" <?php echo ($user['course_related_to_job'] ?? '') == 'Yes' ? 'selected' : ''; ?>>Yes</option>
                        <option value="No" <?php echo ($user['course_related_to_job'] ?? '') == 'No' ? 'selected' : ''; ?>>No</option>
                    </select>
                    <small class="text-muted">Does your job utilize skills from your TESDA training?</small>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">How does your TESDA course relate to your current work?</label>
                    <select class="form-select" name="course_work_relationship" id="course_work_relationship">
                        <option value="">Select Relationship</option>
                        <option value="Directly Related" <?php echo ($user['course_work_relationship'] ?? '') == 'Directly Related' ? 'selected' : ''; ?>>Directly Related - Job is exactly what I trained for</option>
                        <option value="Partially Related" <?php echo ($user['course_work_relationship'] ?? '') == 'Partially Related' ? 'selected' : ''; ?>>Partially Related - Job uses some skills from training</option>
                        <option value="Skills Transferable" <?php echo ($user['course_work_relationship'] ?? '') == 'Skills Transferable' ? 'selected' : ''; ?>>Skills Transferable - Job uses transferable skills</option>
                        <option value="Not Related" <?php echo ($user['course_work_relationship'] ?? '') == 'Not Related' ? 'selected' : ''; ?>>Not Related - Job doesn't use any training skills</option>
                    </select>
                    <small class="info-helper">
                        <i class="bi bi-info-circle"></i> This helps TESDA understand training program effectiveness.
                    </small>
                </div>
            </div>
        </div>
        
        <hr>
        <button type="submit" class="btn btn-primary btn-lg">
            <i class="bi bi-save"></i> Update Profile
        </button>
    </form>
</div>

<script>
document.getElementById('employment_status').addEventListener('change', function() {
    const employmentFields = document.getElementById('employment_fields');
    const status = this.value;
    const companyName = document.getElementById('company_name');
    const jobPosition = document.getElementById('job_position');
    const employmentLocation = document.getElementById('employment_location');
    const employmentType = document.getElementById('employment_type');
    const employmentSector = document.getElementById('employment_sector');
    const courseRelatedToJob = document.getElementById('course_related_to_job');
    const courseWorkRelationship = document.getElementById('course_work_relationship');

    if (status === 'Employed' || status === 'Self-Employed') {
        employmentFields.classList.add('show');
        if (status === 'Employed') {
            companyName.required = true;
            jobPosition.required = true;
            employmentLocation.required = true;
            employmentType.required = true;
            employmentSector.required = true;
            courseRelatedToJob.required = true;
            courseWorkRelationship.required = true;
        } else {
            companyName.required = false;
            jobPosition.required = false;
            employmentLocation.required = false;
            employmentType.required = false;
            employmentSector.required = false;
            courseRelatedToJob.required = false;
            courseWorkRelationship.required = false;
        }
    } else {
        employmentFields.classList.remove('show');
        companyName.required = false;
        jobPosition.required = false;
        employmentLocation.required = false;
        employmentType.required = false;
        employmentSector.required = false;
        courseRelatedToJob.required = false;
        courseWorkRelationship.required = false;
    }
});

document.getElementById('employment_location').addEventListener('change', function() {
    const countryField = document.getElementById('work_country_field');
    const location = this.value;
    
    if (location === 'abroad') {
        countryField.style.display = 'block';
        document.getElementById('work_country').required = true;
    } else {
        countryField.style.display = 'none';
        document.getElementById('work_country').required = false;
        document.getElementById('work_country').value = '';
    }
});

document.getElementById('employment_location').dispatchEvent(new Event('change'));
const contactNumberInput = document.getElementById('contact_number');
if (contactNumberInput) {
    contactNumberInput.addEventListener('keypress', function(e) {
        if (e.key < '0' || e.key > '9') {
            e.preventDefault();
        }
    });

    contactNumberInput.addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '');

        //ensure max 10 digits
        if (this.value.length > 10) {
            this.value = this.value.slice(0, 10);
        }
    });
}

const municipalitySelect = document.getElementById('city_municipality');
const barangaySelect = document.getElementById('barangay');

if (municipalitySelect && barangaySelect) {
    municipalitySelect.addEventListener('change', function() {
        const selectedMunicipality = this.value;
        const options = barangaySelect.querySelectorAll('option');
        const optgroups = barangaySelect.querySelectorAll('optgroup');

        if (!selectedMunicipality) {
            optgroups.forEach(group => {
                group.style.display = '';
            });
            options.forEach(option => {
                if (option.value) option.style.display = '';
            });
        } else {
            optgroups.forEach(group => {
                group.style.display = 'none';
            });
            optgroups.forEach(group => {
                if (group.label === selectedMunicipality) {
                    group.style.display = '';
                }
            });
        }
        barangaySelect.value = '';
    });
}
</script>

<?php include 'includes/footer.php'; ?>