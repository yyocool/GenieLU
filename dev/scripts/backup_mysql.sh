#!/bin/bash
# LabelUp MySQL 일일 백업. 비밀번호는 /etc/labelup-backup.cnf 에만 둔다.
set -euo pipefail

CNF="${LABELUP_BACKUP_CNF:-/etc/labelup-backup.cnf}"
DEST="${LABELUP_BACKUP_DIR:-/home/backup/db}"
COPY="${LABELUP_BACKUP_COPY_DIR:-/home/backup/db-copy}"
KEEP_DAYS="${LABELUP_BACKUP_KEEP_DAYS:-7}"
DB_NAME="${LABELUP_BACKUP_DB:-uptube1}"
MYSQLDUMP="${LABELUP_MYSQLDUMP:-/usr/local/mysql/bin/mysqldump}"
MYSQLADMIN="${LABELUP_MYSQLADMIN:-/usr/local/mysql/bin/mysqladmin}"

STAMP="$(date +%Y%m%d_%H%M)"
FILE="${DEST}/${DB_NAME}_${STAMP}.sql.gz"
LOG="${DEST}/backup.log"

mkdir -p "$DEST" "$COPY"
chmod 700 "$DEST" "$COPY"

if [ ! -f "$CNF" ]; then
  echo "$(date '+%F %T') ERROR missing $CNF" | tee -a "$LOG"
  exit 1
fi

if ! "$MYSQLADMIN" --defaults-extra-file="$CNF" ping >/dev/null 2>&1; then
  echo "$(date '+%F %T') ERROR mysql not alive" | tee -a "$LOG"
  exit 1
fi

"$MYSQLDUMP" --defaults-extra-file="$CNF" \
  --single-transaction \
  --routines \
  --triggers \
  --events \
  --default-character-set=utf8mb4 \
  --hex-blob \
  "$DB_NAME" | gzip -9 > "$FILE.tmp"

mv "$FILE.tmp" "$FILE"
chmod 600 "$FILE"

if ! gzip -t "$FILE"; then
  echo "$(date '+%F %T') ERROR gzip test failed $FILE" | tee -a "$LOG"
  rm -f "$FILE"
  exit 1
fi

cp -p "$FILE" "$COPY/"
BYTES="$(wc -c < "$FILE" | tr -d ' ')"
echo "$(date '+%F %T') OK $FILE ${BYTES}b" | tee -a "$LOG"

find "$DEST" -type f -name "${DB_NAME}_*.sql.gz" -mtime +"${KEEP_DAYS}" -delete
find "$COPY" -type f -name "${DB_NAME}_*.sql.gz" -mtime +"${KEEP_DAYS}" -delete
find "$DEST" -type f -name '*.log' -mtime +30 -delete
