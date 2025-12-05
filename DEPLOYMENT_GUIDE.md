# TESDA Alumni Tracker - Deployment Guide for Students

This guide provides **FREE and CHEAP** hosting options to deploy your PHP/MySQL website for testing.

---

## Table of Contents
1. [Option 1: InfinityFree (Easiest & Free)](#option-1-infinityfree-easiest--free)
2. [Option 2: 000webhost (Easy & Free)](#option-2-000webhost-easy--free)
3. [Option 3: Railway.app (Modern & Free Trial)](#option-3-railwayapp-modern--free-trial)
4. [Option 4: DigitalOcean with GitHub Student Pack (Best for Learning)](#option-4-digitalocean-with-github-student-pack-best-for-learning)
5. [Before Deployment Checklist](#before-deployment-checklist)

---

## Option 1: InfinityFree (Easiest & Free)

**Best for:** Students who want the easiest setup with zero cost.

### Pros:
- ✅ Completely FREE (no credit card needed)
- ✅ PHP 8.x & MySQL support
- ✅ No time limit
- ✅ Free subdomain (yoursite.free.nf)
- ✅ cPanel file manager

### Cons:
- ❌ Ads on free subdomain (removable with custom domain)
- ❌ Daily bandwidth limit (50GB)
- ❌ Some advanced features disabled

### Steps:

#### 1. Sign Up
1. Go to https://infinityfree.com
2. Click **Sign Up** (free account)
3. Choose a subdomain (e.g., `tesda-alumni.free.nf`)
4. Verify email

#### 2. Create Database
1. Login to **Control Panel**
2. Go to **MySQL Databases**
3. Click **Create Database**
   - Database Name: `epiz_XXXXX_tesda_db` (auto-generated prefix)
   - Username: `epiz_XXXXX_tesda_user`
   - Password: (create strong password)
   - Save these credentials!

#### 3. Upload Files
1. Go to **File Manager** in cPanel
2. Navigate to `/htdocs/` folder
3. Delete default `index.html`
4. Upload all your project files:
   - Drag and drop OR use Upload button
   - Upload everything EXCEPT:
     - `database_update.sql` (not needed)
     - `README.md` (optional)
     - Any `.md` files (optional)

#### 4. Import Database
1. Go to **phpMyAdmin** in cPanel
2. Select your database (left sidebar)
3. Click **Import** tab
4. Choose `tesda_alumni_db.sql`
5. Click **Go**

#### 5. Update Database Config
1. In File Manager, open `/config/config.php`
2. Update these lines:
```php
<?php
// Database Configuration
define('DB_HOST', 'sqlXXX.infinityfreeapp.com'); // Check cPanel for exact host
define('DB_NAME', 'epiz_XXXXX_tesda_db'); // Your database name
define('DB_USER', 'epiz_XXXXX_tesda_user'); // Your database username
define('DB_PASS', 'your_database_password'); // Your database password

// Base URL
define('BASE_URL', 'http://tesda-alumni.free.nf/'); // Your site URL
?>
```
3. Save file

#### 6. Test Your Site
1. Visit: `http://your-subdomain.free.nf`
2. Login with:
   - **Superadmin:** superadmin@tesda.gov.ph / superadmin123
   - **Admin:** admin@tesda.gov.ph / admin123
   - **Alumni:** test@gmail.com / password123

#### 7. Change Default Passwords!
```sql
-- Run in phpMyAdmin SQL tab:
UPDATE users SET password_hash = '$2y$10$YOUR_NEW_HASH' WHERE email = 'superadmin@tesda.gov.ph';
```
Or change via the website admin panel.

---

## Option 2: 000webhost (Easy & Free)

**Best for:** Students who want a slightly more reliable free host.

### Pros:
- ✅ FREE forever
- ✅ No ads
- ✅ PHP 8.x & MySQL
- ✅ Free subdomain
- ✅ Easy setup

### Cons:
- ❌ 1 hour daily downtime (for maintenance)
- ❌ 300MB storage limit
- ❌ Limited bandwidth

### Steps:

#### 1. Sign Up
1. Go to https://www.000webhost.com
2. Click **Free Sign Up**
3. Create account (email + password)
4. Verify email

#### 2. Create Website
1. Click **Create New Website**
2. Choose subdomain: `yoursite.000webhostapp.com`
3. Set password

#### 3. Create Database
1. Go to **Dashboard → Database**
2. Click **Create Database**
3. Save credentials:
   - Database Name: `id12345_tesda_db`
   - Username: `id12345_tesda_user`
   - Password: (your password)
   - Hostname: `localhost`

#### 4. Upload Files
1. Go to **File Manager**
2. Navigate to `/public_html/`
3. Delete default files
4. Upload all project files

#### 5. Import Database
1. Go to **phpMyAdmin** (link in Database section)
2. Select your database
3. Import `tesda_alumni_db.sql`

#### 6. Update config.php
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'id12345_tesda_db');
define('DB_USER', 'id12345_tesda_user');
define('DB_PASS', 'your_password');
define('BASE_URL', 'http://yoursite.000webhostapp.com/');
```

#### 7. Test Site
Visit: `http://yoursite.000webhostapp.com`

---

## Option 3: Railway.app (Modern & Free Trial) ⭐ RECOMMENDED

**Best for:** Students who want modern cloud hosting with easy setup and good performance.

### Pros:
- ✅ $5 free credit (~500 hours / 20+ days of uptime)
- ✅ Modern interface (easy to use)
- ✅ Supports 10-50+ concurrent users
- ✅ MySQL database included
- ✅ Automatic HTTPS/SSL
- ✅ Fast deployment

### Cons:
- ❌ Free credit eventually runs out (but $5/month is affordable)
- ❌ Requires GitHub account
- ❌ More technical than traditional hosting

### Complete Deployment Steps:

---

#### Step 1: Prepare Your Project Files

Before deploying, create necessary configuration files:

**1.1. Create Nixpacks configuration file**

Create a new file in project root: `nixpacks.toml`

```toml
[phases.setup]
nixPkgs = ["php82", "php82Extensions.mysqli", "php82Extensions.pdo", "php82Extensions.pdo_mysql"]

[phases.build]

[start]
cmd = "php -S 0.0.0.0:$PORT"
```

**1.2. Create `.htaccess` file in root** (if not exists)

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ index.php [L]
</IfModule>
```

**1.3. Update `config/config.php`** to support environment variables:

```php
<?php
// Database Configuration - Railway compatible
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'tesda_alumni_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// Base URL - Railway compatible
$railway_url = getenv('RAILWAY_PUBLIC_DOMAIN');
if ($railway_url) {
    define('BASE_URL', 'https://' . $railway_url . '/');
} else {
    define('BASE_URL', 'http://localhost/tesda-alumni-tracker/');
}

// Database connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

// Security settings
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Session settings
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper function for input cleaning
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
?>
```

---

#### Step 2: Create GitHub Repository

**2.1. Create a new repository on GitHub**
1. Go to https://github.com/new
2. Repository name: `tesda-alumni-tracker`
3. Set to **Public** or **Private**
4. Don't initialize with README
5. Click **Create repository**

**2.2. Push your code to GitHub**

Open Command Prompt/Terminal in your project folder:

```bash
cd C:\xampp\htdocs\tesda-alumni-tracker

# Initialize git (if not already)
git init

# Add all files
git add .

# Commit files
git commit -m "Initial deployment to Railway"

# Add remote repository (replace YOUR_USERNAME)
git remote add origin https://github.com/YOUR_USERNAME/tesda-alumni-tracker.git

# Push to GitHub
git branch -M main
git push -u origin main
```

**Note:** If git is not installed, download from https://git-scm.com/downloads

---

#### Step 3: Sign Up for Railway.app

**3.1. Create Railway Account**
1. Go to https://railway.app
2. Click **Login** → **Login with GitHub**
3. Authorize Railway to access your GitHub
4. Complete account setup

**3.2. Verify Trial Credits**
- After login, you should see **$5.00** trial credit
- This gives you ~500 hours of usage (~20 days if running 24/7)

---

#### Step 4: Deploy MySQL Database

**4.1. Create New Project**
1. Click **New Project**
2. Select **Provision MySQL**
3. Wait for database to deploy (~30 seconds)

**4.2. Get Database Credentials**
1. Click on the **MySQL** service in your project
2. Go to **Variables** tab
3. You'll see these variables (note them down):
   - `MYSQL_HOST` (e.g., containers-us-west-123.railway.app)
   - `MYSQL_PORT` (e.g., 5432)
   - `MYSQL_USER` (usually `root`)
   - `MYSQL_PASSWORD` (auto-generated password)
   - `MYSQL_DATABASE` (usually `railway`)

**4.3. Get MySQL Public URL**
1. In MySQL service, go to **Settings** tab
2. Scroll to **Networking** section
3. Click **Generate Domain** (this creates a public MySQL endpoint)
4. Note the public connection URL

---

#### Step 5: Import Your Database

**Option A: Using Railway MySQL Client (Easiest)**

1. In MySQL service, click **Data** tab
2. You'll see a **Query** button
3. Copy contents of your `tesda_alumni_db.sql` file
4. Paste into query window
5. Click **Run**

**Option B: Using MySQL Workbench**

1. Download MySQL Workbench: https://dev.mysql.com/downloads/workbench/
2. Create new connection:
   - Hostname: (from `MYSQL_HOST` variable)
   - Port: (from `MYSQL_PORT` variable)
   - Username: `root`
   - Password: (from `MYSQL_PASSWORD` variable)
3. Connect and import `tesda_alumni_db.sql`:
   - Server → Data Import
   - Import from Self-Contained File
   - Select `tesda_alumni_db.sql`
   - Start Import

**Option C: Using Railway CLI** (Advanced)

```bash
# Install Railway CLI
npm i -g @railway/cli

# Login
railway login

# Link to your project
railway link

# Connect to MySQL shell
railway run mysql -u root -p

# In MySQL prompt, import database
source tesda_alumni_db.sql
```

---

#### Step 6: Deploy PHP Application

**6.1. Add PHP Service**
1. In your Railway project, click **New**
2. Select **GitHub Repo**
3. Choose your `tesda-alumni-tracker` repository
4. Click **Deploy**

**6.2. Configure Service**

Railway will auto-detect PHP and deploy. Wait for initial deployment (~2-3 minutes).

---

#### Step 7: Configure Environment Variables

**7.1. Set Database Variables**
1. Click on your **PHP service** (tesda-alumni-tracker)
2. Go to **Variables** tab
3. Click **New Variable** and add these:

```
DB_HOST=containers-us-west-123.railway.app
DB_NAME=railway
DB_USER=root
DB_PASS=your_mysql_password_here
```

**Important:** Replace values with actual credentials from Step 4.2

**7.2. Reference MySQL Service Variables** (Better method)

Instead of manually entering, reference MySQL service:

1. In PHP service **Variables** tab
2. Click **New Variable** → **Add Reference**
3. Select MySQL service and map variables:
   - `DB_HOST` → `MYSQL_HOST`
   - `DB_NAME` → `MYSQL_DATABASE`
   - `DB_USER` → `MYSQL_USER`
   - `DB_PASS` → `MYSQL_PASSWORD`

This automatically uses MySQL credentials without hardcoding.

---

#### Step 8: Generate Public Domain

**8.1. Create Public URL**
1. In **PHP service**, go to **Settings** tab
2. Scroll to **Networking** section
3. Click **Generate Domain**
4. You'll get a URL like: `tesda-alumni-production.up.railway.app`

**8.2. Test Your Site**
1. Visit the generated URL
2. You should see the login page
3. Test login with:
   - **Superadmin:** superadmin@tesda.gov.ph / superadmin123
   - **Admin:** admin@tesda.gov.ph / admin123
   - **Alumni:** test@gmail.com / password123

---

#### Step 9: Fix Upload Directories

Since Railway uses ephemeral storage, uploads won't persist. For testing:

**9.1. Create writable directories** (temporary solution)

Update your code to create directories on startup. Add to `config/config.php`:

```php
// Create upload directories if they don't exist
$upload_dirs = [
    'uploads/certificates',
    'uploads/resumes',
    'uploads/profile_pictures'
];

foreach ($upload_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}
```

**9.2. For persistent storage** (recommended for production)

Use external storage like:
- AWS S3
- Cloudinary
- Railway Volumes (paid feature)

For student testing, ephemeral storage is fine.

---

#### Step 10: Monitor and Manage

**10.1. View Logs**
1. In PHP service, click **Deployments** tab
2. Click on latest deployment
3. Click **View Logs** to see errors

**10.2. Check Usage**
1. Go to **Project Settings**
2. Click **Usage** to see:
   - Hours used
   - Remaining credit
   - Estimated time left

**10.3. Redeploy After Changes**

When you update code:
```bash
# Make changes to your code
git add .
git commit -m "Updated feature X"
git push

# Railway auto-deploys on push!
```

---

#### Step 11: Troubleshooting

**Issue: "Database connection failed"**

**Solution:**
1. Check environment variables in PHP service
2. Verify MySQL service is running
3. Check MySQL credentials match
4. Test MySQL connection from Data tab

**Issue: "404 Not Found" or blank page**

**Solution:**
1. Check deployment logs for errors
2. Verify `nixpacks.toml` exists
3. Check that `index.php` or `login.php` exists in root
4. Review start command: should be `php -S 0.0.0.0:$PORT`

**Issue: "File upload not working"**

**Solution:**
1. Ensure upload directories are created (Step 9)
2. Check file permissions in code
3. Consider using external storage for production

**Issue: "Site is slow or not responding"**

**Solution:**
1. Check if you've run out of credits (Usage tab)
2. Verify both MySQL and PHP services are running
3. Check deployment logs for crashes
4. Consider upgrading to paid plan ($5/month)

---

### Railway Best Practices

1. **Always use environment variables** for sensitive data
2. **Enable GitHub auto-deploy** for easy updates
3. **Monitor your usage** to avoid surprise shutdowns
4. **Use Railway CLI** for advanced debugging
5. **Check logs regularly** for errors
6. **Backup database weekly** (export from MySQL Data tab)

---

### Cost Management

**Free Trial ($5 credit):**
- ~500 hours total
- ~20 days if running 24/7
- ~40 days if running 12 hours/day

**After trial:**
- Pay-as-you-go: ~$5-10/month for small apps
- Resource-based pricing
- Can pause services when not testing

**Student Tip:** Deploy only when testing, pause services when not in use to extend free credits.

---

### Railway vs Other Options

| Feature | Railway | InfinityFree | DigitalOcean |
|---------|---------|--------------|--------------|
| Setup Difficulty | Medium | Easy | Hard |
| Performance | Excellent | Good | Excellent |
| Cost | $5 trial → $5-10/mo | Free forever | $200 free → $4/mo |
| Learning Value | High | Low | Very High |
| Best For | Modern deployment | Quick testing | Production apps |

---

## Option 4: DigitalOcean with GitHub Student Pack (Best for Learning)

**Best for:** Students who want to learn real server management with $200 FREE credit.

### Pros:
- ✅ $200 FREE credit via GitHub Student Pack
- ✅ Full server control
- ✅ Professional hosting
- ✅ Learn Linux/DevOps

### Cons:
- ❌ Requires student verification
- ❌ More technical setup
- ❌ Need to manage server

### Steps:

#### 1. Get GitHub Student Pack
1. Go to https://education.github.com/pack
2. Verify student status (upload student ID)
3. Get $200 DigitalOcean credit

#### 2. Create DigitalOcean Account
1. Sign up at https://www.digitalocean.com
2. Apply GitHub Student Pack promo code

#### 3. Create Droplet
1. Click **Create → Droplets**
2. Choose:
   - Image: **Ubuntu 22.04 LTS**
   - Plan: **Basic ($4/month)**
   - Datacenter: **Singapore** (closest to Philippines)
3. Add SSH key or use password
4. Create Droplet

#### 4. Install LAMP Stack
SSH into your server:
```bash
ssh root@your_droplet_ip
```

Install Apache, PHP, MySQL:
```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install Apache
sudo apt install apache2 -y

# Install MySQL
sudo apt install mysql-server -y

# Install PHP 8.1
sudo apt install php8.1 php8.1-mysql php8.1-cli php8.1-curl php8.1-zip php8.1-gd php8.1-mbstring -y

# Restart Apache
sudo systemctl restart apache2
```

#### 5. Upload Files via SFTP
Use FileZilla or WinSCP:
1. Connect to: `your_droplet_ip`
2. Upload files to `/var/www/html/`

#### 6. Create Database
```bash
sudo mysql -u root

CREATE DATABASE tesda_alumni_db;
CREATE USER 'tesda_user'@'localhost' IDENTIFIED BY 'strong_password';
GRANT ALL PRIVILEGES ON tesda_alumni_db.* TO 'tesda_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

#### 7. Import SQL File
```bash
mysql -u tesda_user -p tesda_alumni_db < tesda_alumni_db.sql
```

#### 8. Configure Apache
```bash
sudo nano /etc/apache2/sites-available/000-default.conf
```
Set `DocumentRoot /var/www/html`

#### 9. Set Permissions
```bash
sudo chown -R www-data:www-data /var/www/html
sudo chmod -R 755 /var/www/html
```

#### 10. Update config.php
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'tesda_alumni_db');
define('DB_USER', 'tesda_user');
define('DB_PASS', 'strong_password');
define('BASE_URL', 'http://your_droplet_ip/');
```

#### 11. Access Site
Visit: `http://your_droplet_ip`

---

## Before Deployment Checklist

### 1. Security Updates

**Update default passwords in database:**
```sql
-- Login to phpMyAdmin and run:
UPDATE users SET password_hash = PASSWORD('NewSecurePass123!') WHERE email = 'superadmin@tesda.gov.ph';
UPDATE users SET password_hash = PASSWORD('NewAdminPass123!') WHERE email = 'admin@tesda.gov.ph';
```

**Or use PHP password_hash (recommended):**
```php
// Create a test file: generate_hash.php
<?php
$password = 'YourNewPassword123!';
echo password_hash($password, PASSWORD_DEFAULT);
?>
```
Copy the hash and update database:
```sql
UPDATE users SET password_hash = 'paste_hash_here' WHERE email = 'superadmin@tesda.gov.ph';
```

### 2. Update config.php

Make sure these are set correctly:
```php
// Database
define('DB_HOST', 'your_host');
define('DB_NAME', 'your_db_name');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_pass');

// Base URL (IMPORTANT!)
define('BASE_URL', 'http://your-actual-domain.com/');

// Security
ini_set('display_errors', 0); // Disable error display in production
error_reporting(E_ALL);
```

### 3. Check File Permissions

Ensure these folders are writable:
- `/uploads/certificates/`
- `/uploads/resumes/`
- `/uploads/profile_pictures/`

For Linux servers:
```bash
chmod 755 /var/www/html/uploads
chmod 755 /var/www/html/uploads/certificates
chmod 755 /var/www/html/uploads/resumes
chmod 755 /var/www/html/uploads/profile_pictures
```

### 4. Test Email Functionality

If using email features (password reset, etc.), configure SMTP:
```php
// In config.php or email config file
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
```

### 5. Create .htaccess for Security

Create `/public/.htaccess`:
```apache
# Disable directory browsing
Options -Indexes

# Protect config.php
<Files "config.php">
    Order Allow,Deny
    Deny from all
</Files>

# Protect SQL files
<FilesMatch "\.(sql)$">
    Order Allow,Deny
    Deny from all
</FilesMatch>
```

### 6. Remove Sensitive Files

Delete these before uploading:
- `tesda_alumni_db.sql` (after importing)
- `README.md` (optional)
- `DEPLOYMENT_GUIDE.md` (this file)
- Any `.md` files
- `.git` folder (if present)

---

## Recommendation for Students

### **Start with InfinityFree (Option 1)**
- Easiest to setup
- Zero cost
- Good for initial testing
- Can migrate later if needed

### **Upgrade to DigitalOcean (Option 4) for Final Project**
- Use GitHub Student Pack ($200 free)
- Learn valuable DevOps skills
- Professional portfolio piece
- Full control

---

## Troubleshooting Common Issues

### Issue: "Database connection failed"
**Solution:** Double-check credentials in `config.php`. Host might be `localhost`, `127.0.0.1`, or a custom hostname.

### Issue: "404 Not Found" on all pages
**Solution:** Check that files are in the correct directory:
- InfinityFree: `/htdocs/`
- 000webhost: `/public_html/`
- DigitalOcean: `/var/www/html/`

### Issue: Images/CSS not loading
**Solution:** Update `BASE_URL` in config.php to match your actual domain.

### Issue: File upload not working
**Solution:** Check folder permissions (should be writable). On Linux:
```bash
sudo chmod 755 /var/www/html/uploads
```

### Issue: PHP errors showing
**Solution:** In `config.php`, add:
```php
ini_set('display_errors', 0);
error_reporting(0);
```

---

## Getting Help

If you encounter issues:
1. Check hosting provider's documentation
2. Search error messages on Stack Overflow
3. Contact your hosting support
4. Check Apache/PHP error logs

---

## After Deployment

### Share with Testers:
- URL: `http://your-site-url.com`
- Test Accounts:
  - **Superadmin:** superadmin@tesda.gov.ph / (new password)
  - **Admin:** admin@tesda.gov.ph / (new password)
  - **Alumni:** test@gmail.com / (new password)

### Monitor:
- Check error logs daily
- Monitor disk space usage
- Watch for security issues
- Backup database weekly

---

## Good Luck! 🚀

Choose the option that fits your skill level and needs. Start simple (InfinityFree), then upgrade as you learn more!
