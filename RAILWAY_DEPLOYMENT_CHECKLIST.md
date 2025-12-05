# Railway Deployment Checklist

Use this checklist to ensure you complete all steps for deploying to Railway.app

## Pre-Deployment

- [ ] Review [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md) Option 3
- [ ] Verify local site works on XAMPP
- [ ] Create GitHub account (if you don't have one)
- [ ] Install Git on your computer

## Step 1: Prepare Project Files

- [ ] `nixpacks.toml` created ✅ (already done)
- [ ] `.htaccess` created ✅ (already done)
- [ ] `config/config.php` updated for Railway ✅ (already done)
- [ ] `.gitignore` created ✅ (already done)
- [ ] Upload directories have `.gitkeep` files ✅ (already done)

## Step 2: GitHub Repository

- [ ] Create new repository on GitHub: `tesda-alumni-tracker`
- [ ] Initialize git in project folder: `git init`
- [ ] Add files: `git add .`
- [ ] Commit: `git commit -m "Initial deployment to Railway"`
- [ ] Add remote: `git remote add origin https://github.com/YOUR_USERNAME/tesda-alumni-tracker.git`
- [ ] Push: `git push -u origin main`

## Step 3: Railway Account

- [ ] Go to https://railway.app
- [ ] Sign up with GitHub account
- [ ] Authorize Railway
- [ ] Verify you have $5 trial credit

## Step 4: Deploy MySQL

- [ ] Click "New Project"
- [ ] Select "Provision MySQL"
- [ ] Wait for deployment (~30 seconds)
- [ ] Note down MySQL credentials:
  - MYSQL_HOST: ___________________________
  - MYSQL_PORT: ___________________________
  - MYSQL_USER: ___________________________
  - MYSQL_PASSWORD: ___________________________
  - MYSQL_DATABASE: ___________________________

## Step 5: Import Database

Choose ONE option:

**Option A: Railway Data Tab**
- [ ] Click MySQL service → Data tab
- [ ] Copy contents of `tesda_alumni_db.sql`
- [ ] Paste in Query window
- [ ] Click Run

**Option B: MySQL Workbench**
- [ ] Download MySQL Workbench
- [ ] Create connection with Railway MySQL credentials
- [ ] Import `tesda_alumni_db.sql`

## Step 6: Deploy PHP Application

- [ ] In Railway project, click "New"
- [ ] Select "GitHub Repo"
- [ ] Choose `tesda-alumni-tracker`
- [ ] Wait for deployment (~2-3 minutes)

## Step 7: Configure Environment Variables

**Option A: Manual Entry**
- [ ] Click PHP service → Variables tab
- [ ] Add: `DB_HOST` = (MySQL host from Step 4)
- [ ] Add: `DB_NAME` = railway
- [ ] Add: `DB_USER` = root
- [ ] Add: `DB_PASS` = (MySQL password from Step 4)

**Option B: Service Reference (Recommended)**
- [ ] Click PHP service → Variables tab
- [ ] Add Reference: `DB_HOST` → MySQL `MYSQL_HOST`
- [ ] Add Reference: `DB_NAME` → MySQL `MYSQL_DATABASE`
- [ ] Add Reference: `DB_USER` → MySQL `MYSQL_USER`
- [ ] Add Reference: `DB_PASS` → MySQL `MYSQL_PASSWORD`

## Step 8: Generate Public URL

- [ ] Click PHP service → Settings tab
- [ ] Scroll to Networking section
- [ ] Click "Generate Domain"
- [ ] Note your URL: ___________________________

## Step 9: Test Deployment

- [ ] Visit your Railway URL
- [ ] Verify login page loads
- [ ] Test Superadmin login: superadmin@tesda.gov.ph / superadmin123
- [ ] Test Admin login: admin@tesda.gov.ph / admin123
- [ ] Test Alumni login: test@gmail.com / password123
- [ ] Test navigation (Dashboard, Profile, Jobs, etc.)
- [ ] Test job application feature
- [ ] Test profile update feature

## Step 10: Security & Monitoring

- [ ] Change default passwords via website
- [ ] Check deployment logs for errors
- [ ] Monitor usage in Railway dashboard
- [ ] Set up weekly database backups

## Troubleshooting

If something doesn't work:

1. **Check Deployment Logs**
   - PHP service → Deployments → View Logs

2. **Verify Environment Variables**
   - PHP service → Variables tab
   - Ensure all DB_* variables are set

3. **Test Database Connection**
   - MySQL service → Data tab
   - Run simple query: `SELECT * FROM users LIMIT 1;`

4. **Review Common Issues**
   - See DEPLOYMENT_GUIDE.md "Troubleshooting" section

## After Deployment

- [ ] Share URL with testers
- [ ] Create new admin/alumni accounts for real users
- [ ] Monitor error logs daily
- [ ] Plan for persistent storage (if needed for production)

## Notes

**Your Railway URL:** _______________________________

**MySQL Host:** _______________________________

**Deployment Date:** _______________________________

**Issues Encountered:**
_________________________________________________________________
_________________________________________________________________
_________________________________________________________________

**Solutions Applied:**
_________________________________________________________________
_________________________________________________________________
_________________________________________________________________

---

**Need Help?**
- Railway Docs: https://docs.railway.app
- Deployment Guide: [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md)
- GitHub Issues: Create issue in your repository
