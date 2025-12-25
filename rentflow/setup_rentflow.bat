# Create a Windows BAT script that creates the structure directly in C:\xampp\htdocs

bat_script = """@echo off
echo ========================================
echo RentFlow - Project Setup
echo ========================================
echo.
echo Target Location: C:\\xampp\\htdocs\\rentflow
echo.

REM Check if xampp\\htdocs exists
if not exist "C:\\xampp\\htdocs" (
    echo ERROR: C:\\xampp\\htdocs does not exist!
    echo Please make sure XAMPP is installed properly.
    echo.
    pause
    exit /b 1
)

REM Navigate to htdocs
cd /d C:\\xampp\\htdocs

REM Check if rentflow already exists
if exist "rentflow" (
    echo WARNING: rentflow folder already exists!
    echo Do you want to delete it and recreate? (Y/N)
    set /p confirm=
    if /i "%confirm%"=="Y" (
        echo Deleting existing rentflow folder...
        rmdir /s /q rentflow
        echo Deleted successfully.
        echo.
    ) else (
        echo Operation cancelled.
        pause
        exit /b 0
    )
)

echo Creating RentFlow folder structure...
echo.

REM Create root folder
mkdir rentflow
cd rentflow

REM Create main folders
mkdir assets config includes modules database docs

REM Create assets subfolders
mkdir assets\\css assets\\js assets\\images\\logo assets\\uploads\\id_proofs

REM Create module subfolders
mkdir modules\\auth modules\\dashboard modules\\buildings modules\\units modules\\tenants modules\\assignments modules\\bills modules\\payments

REM Create database subfolder
mkdir database\\migrations

echo [1/6] Creating CSS files...
REM Create CSS files (12 files)
cd assets\\css
type nul > main.css
type nul > header.css
type nul > footer.css
type nul > login.css
type nul > dashboard.css
type nul > buildings.css
type nul > units.css
type nul > tenants.css
type nul > assignments.css
type nul > bills.css
type nul > payments.css
type nul > ledger.css
cd ..\\..

echo [2/6] Creating JS files...
REM Create JS files (3 files)
cd assets\\js
type nul > main.js
type nul > header.js
type nul > form-validation.js
cd ..\\..

echo [3/6] Creating image placeholders...
REM Create logo files (3 files)
cd assets\\images\\logo
type nul > logo.svg
type nul > logo-icon.svg
type nul > favicon.svg
cd ..\\..\\..

echo [4/6] Securing uploads folder...
REM Create .htaccess in uploads
cd assets\\uploads\\id_proofs
echo Options -Indexes > .htaccess
cd ..\\..\\..

echo [5/6] Creating config and include files...
REM Create config files (3 files)
cd config
type nul > database.php
type nul > config.php
type nul > constants.php
cd ..

REM Create includes files (4 files)
cd includes
type nul > header.php
type nul > footer.php
type nul > auth.php
type nul > functions.php
cd ..

echo [6/6] Creating module files...
REM Create auth module files
cd modules\\auth
type nul > login.php
type nul > logout.php
cd ..\\..

cd modules\\dashboard
type nul > dashboard.php
cd ..\\..

cd modules\\buildings
type nul > buildings.php
cd ..\\..

cd modules\\units
type nul > units.php
cd ..\\..

cd modules\\tenants
type nul > tenants.php
cd ..\\..

cd modules\\assignments
type nul > assign_tenant.php
type nul > tenant_profile.php
cd ..\\..

cd modules\\bills
type nul > bills.php
cd ..\\..

cd modules\\payments
type nul > payments.php
cd ..\\..

REM Create database files
cd database
type nul > rentflow_db.sql
cd migrations
type nul > 001_initial_schema.sql
cd ..\\..

REM Create documentation files
cd docs
type nul > README.md
type nul > INSTALLATION.md
type nul > API_DOCUMENTATION.md
cd ..

REM Create root files
type nul > index.php
type nul > .htaccess
type nul > .gitignore

echo.
echo ========================================
echo SUCCESS! RentFlow Created!
echo ========================================
echo.
echo Location: C:\\xampp\\htdocs\\rentflow
echo.
echo Project Structure:
echo - 22 folders created
echo - 44 files created (empty, ready for content)
echo.
echo ========================================
echo Next Steps:
echo ========================================
echo 1. Access in browser: http://localhost/rentflow
echo 2. Open folder: C:\\xampp\\htdocs\\rentflow
echo 3. Tell me "Structure ready" to generate file contents
echo.
echo Press any key to open project folder...
pause > nul
explorer "C:\\xampp\\htdocs\\rentflow"
"""

# Save the script
with open('/tmp/setup_rentflow.bat', 'w', newline='\r\n') as f:
    f.write(bat_script)

print("=" * 80)
print("🎯 WINDOWS .BAT SCRIPT - FOR C:\\xampp\\htdocs")
print("=" * 80)
print("\n📋 COPY THIS ENTIRE SCRIPT:\n")
print("=" * 80)
print(bat_script)
print("=" * 80)

print("\n" + "=" * 80)
print("📥 HOW TO USE THIS SCRIPT")
print("=" * 80)
print("""
STEP 1: CREATE THE .BAT FILE
─────────────────────────────
1. Open Notepad (Right-click → Run as Administrator)
2. Copy the ENTIRE script above (starting from @echo off)
3. Paste into Notepad
4. Click File → Save As
5. Save As Type: "All Files (*.*)"
6. File Name: setup_rentflow.bat
7. Save Location: Desktop or any folder (NOT in htdocs yet)

STEP 2: RUN THE SCRIPT
───────────────────────
Method 1 (Recommended):
  • Right-click setup_rentflow.bat
  • Select "Run as administrator"
  • Follow the prompts

Method 2:
  • Double-click setup_rentflow.bat
  • If it asks for admin permission, click Yes

STEP 3: VERIFY
──────────────
The script will:
✅ Navigate to C:\\xampp\\htdocs
✅ Create "rentflow" folder
✅ Build complete structure (22 folders, 44 files)
✅ Show success message
✅ Automatically open the folder for you

STEP 4: ACCESS YOUR PROJECT
────────────────────────────
• Browser: http://localhost/rentflow
• Folder: C:\\xampp\\htdocs\\rentflow
""")

print("\n" + "=" * 80)
print("🛡️ SAFETY FEATURES BUILT-IN")
print("=" * 80)
print("""
✅ Checks if XAMPP exists before proceeding
✅ Warns if rentflow folder already exists
✅ Asks for confirmation before deleting existing folder
✅ Shows progress during creation ([1/6], [2/6], etc.)
✅ Auto-opens folder when complete
✅ Displays success message with next steps
""")

print("\n" + "=" * 80)
print("⚠️ IMPORTANT NOTES")
print("=" * 80)
print("""
1. XAMPP MUST BE INSTALLED at C:\\xampp
   (If installed elsewhere, edit the script path)

2. RUN AS ADMINISTRATOR
   (Required to write to Program Files area)

3. EXISTING FOLDER WARNING
   (Script will ask before deleting if folder exists)

4. APACHE SHOULD BE RUNNING
   (Start XAMPP Control Panel → Start Apache)
""")

print("\n" + "=" * 80)
print("🔧 TROUBLESHOOTING")
print("=" * 80)
print("""
ISSUE: "C:\\xampp\\htdocs does not exist"
FIX: Check XAMPP installation path. If different, edit line:
     cd /d C:\\xampp\\htdocs
     Change to your actual XAMPP path

ISSUE: "Access Denied"
FIX: Run the .bat file as Administrator
     Right-click → Run as administrator

ISSUE: Script closes immediately
FIX: Run from Command Prompt to see errors:
     1. Open CMD as Administrator
     2. Navigate to where you saved the .bat file
     3. Type: setup_rentflow.bat

ISSUE: Folder not opening automatically
FIX: Manually navigate to C:\\xampp\\htdocs\\rentflow
""")

print("\n" + "=" * 80)
print("✅ AFTER RUNNING THE SCRIPT")
print("=" * 80)
print("""
Your folder structure will be:

C:\\xampp\\htdocs\\rentflow\\
├── assets\\
│   ├── css\\           (12 empty CSS files)
│   ├── js\\            (3 empty JS files)
│   ├── images\\logo\\  (3 empty SVG files)
│   └── uploads\\id_proofs\\ (.htaccess created)
├── config\\            (3 empty PHP files)
├── includes\\          (4 empty PHP files)
├── modules\\           (8 subfolders, 10 PHP files)
├── database\\          (2 empty SQL files)
├── docs\\              (3 empty MD files)
├── index.php           (empty)
├── .htaccess           (empty)
└── .gitignore          (empty)

Then access:
→ Browser: http://localhost/rentflow
→ Tell me: "Structure ready"
→ I'll generate file contents one by one!
""")

print("\n" + "=" * 80)
print("🚀 READY TO CREATE!")
print("=" * 80)
print("""
1. Copy the script above
2. Save as: setup_rentflow.bat
3. Run as Administrator
4. Wait 10 seconds
5. Come back and tell me: "Structure ready"

Let me know if you need any modifications to the script!
""")