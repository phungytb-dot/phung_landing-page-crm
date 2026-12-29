@echo off
setlocal
chcp 65001 >nul
set "INSTALL=%~dp0scripts\install.py"
if not exist "%INSTALL%" set "INSTALL=%~dp0landing-page-crm\scripts\install.py"
if not exist "%INSTALL%" goto missing
py -3 -c "import sys;sys.exit(sys.version_info < (3,9))" >nul 2>&1
if not errorlevel 1 (
  py -3 -X utf8 "%INSTALL%"
  goto done
)
python -c "import sys;sys.exit(sys.version_info < (3,9))" >nul 2>&1
if not errorlevel 1 (
  python -X utf8 "%INSTALL%"
  goto done
)
where uv >nul 2>&1
if not errorlevel 1 (
  uv run --no-project --python 3.11 "%INSTALL%"
  goto done
)
:missing
echo Giai nen day du goi ZIP va cai Python 3.9+ hoac uv.
pause
exit /b 1
:done
set "RESULT=%ERRORLEVEL%"
pause
exit /b %RESULT%
