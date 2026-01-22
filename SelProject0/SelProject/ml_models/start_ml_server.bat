@echo off
echo Starting ML Server...
cd /d %~dp0
call venv\Scripts\activate
python api_server.py
pause