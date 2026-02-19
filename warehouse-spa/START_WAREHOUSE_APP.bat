@echo off
echo ========================================
echo  Starting Warehouse App (React SPA)
echo ========================================
echo.

cd /d "%~dp0"

echo Checking if Node modules are installed...
if not exist "node_modules\" (
    echo Installing dependencies...
    call npm install
    echo.
)

echo Starting development server on port 3000...
echo.
echo ==================================================
echo  Warehouse App will be available at:
echo  http://localhost:3000
echo ==================================================
echo.
echo  Login Credentials:
echo  Email:    warehouse@example.com
echo  Password: password
echo ==================================================
echo.
echo Press Ctrl+C to stop the server
echo.

call npm run dev

pause
