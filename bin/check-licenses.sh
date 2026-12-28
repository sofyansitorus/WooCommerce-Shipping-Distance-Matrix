#!/bin/sh
set -eu

# npm ls can report hoisted Yarn development tools as extraneous production
# packages. Check the frozen production tree without changing node_modules.
root=$(pwd)
workdir=$(mktemp -d)
trap 'rm -rf "$workdir"' EXIT
cp package.json yarn.lock "$workdir/"
cd "$workdir"
yarn install --production --frozen-lockfile --ignore-scripts --non-interactive
"$root/node_modules/.bin/wp-scripts" check-licenses --prod --gpl2
