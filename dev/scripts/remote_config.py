#!/usr/bin/env python3
"""서비스 사이트(dev/) 원격 배포 설정 — PHPS 전용.

프로젝트관리(project/)와 분리한다. SSH 비밀번호는 LABELUP_SSH_PASSWORD.
"""
import os

# SSH (서비스 전용) — 2026-10-20 VPS 이전
HOST = '115.71.237.69'
USER = 'root'
PASSWORD = os.environ.get('LABELUP_SSH_PASSWORD', '')
REMOTE_ROOT = '/home/wwwroot/labelup'
# 로컬 dev/public  ↔  원격 www (nginx 문서루트)
REMOTE_PUBLIC = REMOTE_ROOT + '/www'

# 공개 URL (도메인 전환 전까지 테스트 호스트)
APP_URL = 'http://labelup12.vps.phps.kr'
PUBLIC_HOST = 'labelup12.vps.phps.kr'

# MySQL (VPS 로컬)
DB_HOST = '127.0.0.1'
DB_PORT = '3306'
DB_DATABASE = 'uptube1'
DB_USERNAME = 'root'
DB_PASSWORD = os.environ.get('LABELUP_DB_PASSWORD', '')
