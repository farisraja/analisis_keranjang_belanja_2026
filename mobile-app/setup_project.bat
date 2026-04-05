@echo off
echo ==========================================
echo   DataMiner Pro - Flutter Setup Script
echo ==========================================

WHERE flutter >nul 2>nul
IF %ERRORLEVEL% NEQ 0 (
    echo [ERROR] Flutter is NOT installed or not in your PATH.
    echo Please install Flutter from https://flutter.dev/docs/get-started/install
    echo and ensure 'flutter' command works in your terminal.
    pause
    exit /b
)

echo [1/5] Initializing Flutter Project...
call flutter create . --project-name=dataminer_pro --org=com.example

echo [2/5] Restoring Custom Code...
copy /Y lib\main_code.dart lib\main.dart >nul
copy /Y pubspec_custom.yaml pubspec.yaml >nul

echo [3/5] Restoring Android Manifest...
if not exist "android\app\src\main" mkdir "android\app\src\main"
copy /Y android_manifest_custom.xml android\app\src\main\AndroidManifest.xml >nul

echo [4/5] Installing Dependencies...
call flutter pub get

echo ==========================================
echo   SETUP COMPLETE!
echo ==========================================
echo.
echo To run the app, connect your device and run:
echo    flutter run
echo.
pause
