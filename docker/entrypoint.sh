#!/bin/sh
set -e

# Execute the passed command (defaults to CMD in Dockerfile)
exec "$@"
