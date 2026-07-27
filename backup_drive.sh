#!/bin/bash
# Respaldo de archivos Ritual (compartido/) → Google Drive (cron domingos 04:00)
set -euo pipefail

ROOT="/home/opti/proyectos/ritual"
LOG_DIR="$ROOT/compartido/data"
LOG="$LOG_DIR/backup-drive.log"
LEGACY_LOG="$ROOT/backup.log"
SRC="$ROOT/compartido"
REMOTE="google_drive:Respaldo_Ritual_Optiplex"

mkdir -p "$LOG_DIR"

{
  echo "=== $(date '+%Y-%m-%d %H:%M:%S') · backup Drive ==="
  if ! command -v rclone >/dev/null 2>&1; then
    echo "ERROR: rclone no está instalado"
    exit 1
  fi
  if ! rclone listremotes 2>/dev/null | grep -qx 'google_drive:'; then
    echo "ERROR: remote google_drive: no configurado"
    exit 1
  fi

  rclone sync "$SRC" "$REMOTE" --progress --exclude '.git/**' --exclude 'lib/**'
  echo "Sync OK → $REMOTE"
  echo "=== fin ==="
} 2>&1 | tee -a "$LOG" | tee -a "$LEGACY_LOG"
