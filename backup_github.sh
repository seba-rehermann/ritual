#!/bin/bash
# Respaldo de código Ritual → GitHub (cron domingos 03:00)
set -euo pipefail

ROOT="/home/opti/proyectos/ritual"
LOG_DIR="$ROOT/compartido/data"
LOG="$LOG_DIR/backup-github.log"
LEGACY_LOG="$ROOT/github_backup.log"

mkdir -p "$LOG_DIR"
cd "$ROOT"

{
  echo "=== $(date '+%Y-%m-%d %H:%M:%S') · backup GitHub ==="

  # Nunca incluir secretos / media pesada (también están en .gitignore)
  git add -A
  git reset -q -- .env 2>/dev/null || true

  if git diff --cached --quiet; then
    echo "Sin cambios que commitear."
  else
    git commit -m "Respaldo automático: $(date +'%Y-%m-%d %H:%M:%S')"
    git push origin main
    echo "Push OK."
  fi
  echo "=== fin ==="
} 2>&1 | tee -a "$LOG" | tee -a "$LEGACY_LOG"
