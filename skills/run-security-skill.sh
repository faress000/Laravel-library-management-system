#!/usr/bin/env bash
# Wrapper that runs the ready-made "security-audit" skill scanner
# (.claude/skills/security-audit, lufox-digital) against this Laravel app.
# The upstream scanner only looks in src/ or Classes/, so we stage a
# read-only copy of the Laravel source under a temp src/ directory.
# It never modifies the project.
set -u
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
TMP="$(mktemp -d)"
mkdir -p "$TMP/src"
cp -r "$ROOT/app" "$ROOT/routes" "$ROOT/config" "$ROOT/database" "$TMP/src/"
mkdir -p "$TMP/src/resources" && cp -r "$ROOT/resources/views" "$TMP/src/resources/"
cp "$ROOT/composer.json" "$ROOT/composer.lock" "$TMP/" 2>/dev/null
bash "$ROOT/.claude/skills/security-audit/scripts/security-audit.sh" "$TMP" 2>&1 \
  | sed 's/\x1b\[[0-9;]*m//g' | sed "s#$TMP/##g"
rm -rf "$TMP"
