#!/bin/bash
# 최신 덤프를 임시 DB에 넣어 복구 가능한지 확인한 뒤 삭제한다.
set -euo pipefail

CNF="${LABELUP_BACKUP_CNF:-/etc/labelup-backup.cnf}"
DEST="${LABELUP_BACKUP_DIR:-/home/backup/db}"
DB_NAME="${LABELUP_BACKUP_DB:-uptube1}"
TEST_DB="${LABELUP_BACKUP_TEST_DB:-uptube1_restore_test}"
MYSQL="${LABELUP_MYSQL:-/usr/local/mysql/bin/mysql}"
LOG="${DEST}/verify.log"

mkdir -p "$DEST"

LATEST="$(ls -1t "$DEST"/${DB_NAME}_*.sql.gz 2>/dev/null | head -1 || true)"
if [ -z "$LATEST" ]; then
  echo "$(date '+%F %T') ERROR no dump in $DEST" | tee -a "$LOG"
  exit 1
fi

"$MYSQL" --defaults-extra-file="$CNF" -e "DROP DATABASE IF EXISTS \`${TEST_DB}\`; CREATE DATABASE \`${TEST_DB}\` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
gunzip -c "$LATEST" | "$MYSQL" --defaults-extra-file="$CNF" --default-character-set=utf8mb4 "$TEST_DB"

COUNTS="$("$MYSQL" --defaults-extra-file="$CNF" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${TEST_DB}'; SELECT COUNT(*) FROM \`${TEST_DB}\`.users;")"
TABLES="$(echo "$COUNTS" | awk 'NR==1{print}')"
USERS="$(echo "$COUNTS" | awk 'NR==2{print}')"

"$MYSQL" --defaults-extra-file="$CNF" -e "DROP DATABASE IF EXISTS \`${TEST_DB}\`;"

if [ "${TABLES:-0}" -lt 1 ] || [ "${USERS:-0}" -lt 1 ]; then
  echo "$(date '+%F %T') ERROR restore check failed file=$LATEST tables=$TABLES users=$USERS" | tee -a "$LOG"
  exit 1
fi

echo "$(date '+%F %T') OK $LATEST tables=$TABLES users=$USERS" | tee -a "$LOG"
