#!/bin/sh
# Makes the installable package in build/. The version comes from component/corkwall.xml.
set -e
cd "$(dirname "$0")"
version=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' component/corkwall.xml)
mkdir -p build
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
cp -R component plugin package "$work"
for part in component plugin package; do cp LICENSE.txt "$work/$part/"; done
sed -i "s/@VERSION@/$version/" "$work/plugin/corkwall.xml" "$work/package/pkg_corkwall.xml"
(cd "$work/component" && zip -qr ../package/com_corkwall.zip .)
(cd "$work/plugin" && zip -qr ../package/plg_system_corkwall.zip .)
rm -f "build/pkg_corkwall-$version.zip"
out="$PWD/build/pkg_corkwall-$version.zip"
(cd "$work/package" && zip -qr "$out" .)
echo "build/pkg_corkwall-$version.zip"
