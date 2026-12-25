#!/bin/zsh -il
# Double-click to start the DocuKnow test site (wp-env, port 8870).
cd "${0:A:h}" || exit 1

if ! command -v docker >/dev/null; then
  echo "Docker is not installed. Install Docker Desktop, then double-click this file again."
elif ! docker info >/dev/null 2>&1; then
  echo "Starting Docker..."
  if command -v colima >/dev/null; then colima start; else open -a Docker; fi
  for i in {1..60}; do docker info >/dev/null 2>&1 && break; sleep 2; done
fi

if docker info >/dev/null 2>&1; then
  npx --yes @wordpress/env start && open "http://localhost:8870/wp-admin/admin.php?page=docuknow-tools"
else
  echo "Docker is not running."
fi

echo
read "?Press Return to close."
