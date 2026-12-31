#!/bin/sh
# Makes the installable package in build/. The version comes from component/corkwall.xml.
set -e
cd "$(dirname "$0")"
version=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' component/corkwall.xml)
mkdir -p build
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
cp -R component module system task privacy quickicon finder content cb example package "$work"
for part in component module system task privacy quickicon finder content cb example package; do cp LICENSE.txt "$work/$part/"; done
sed -i "s/@VERSION@/$version/" "$work/module/mod_corkwall.xml" "$work/system/corkwall.xml" "$work/task/corkwall.xml" "$work/privacy/corkwall.xml" "$work/quickicon/corkwall.xml" "$work/finder/corkwall.xml" "$work/content/corkwall.xml" "$work/cb/cbcorkwall.xml" "$work/example/example.xml" "$work/package/pkg_corkwall.xml"
(cd "$work/component" && zip -qr ../package/com_corkwall.zip .)
(cd "$work/module" && zip -qr ../package/mod_corkwall.zip .)
for group in system task privacy quickicon finder content; do (cd "$work/$group" && zip -qr "../package/plg_${group}_corkwall.zip" .); done
rm -f "build/pkg_corkwall-$version.zip"
out="$PWD/build/pkg_corkwall-$version.zip"
(cd "$work/package" && zip -qr "$out" .)
echo "build/pkg_corkwall-$version.zip"
# The file that tells Joomla about this version. Add it to the release on GitHub.
sha=$(sha512sum "$out" | cut -d' ' -f1)
# Joomla offers a version that is not stable only to sites that ask for it.
case "$version" in
	*-alpha*) stability=alpha ;;
	*-beta*) stability=beta ;;
	*-rc*) stability=rc ;;
	*) stability=stable ;;
esac
sed "s/@VERSION@/$version/g; s/@SHA512@/$sha/; s/@STABILITY@/$stability/" update.xml > build/pkg_corkwall-update.xml
echo "build/pkg_corkwall-update.xml"
# Community Builder installs its own plugins, so this one is separate.
rm -f "build/plug_cbcorkwall-$version.zip"
out="$PWD/build/plug_cbcorkwall-$version.zip"
(cd "$work/cb" && zip -qr "$out" .)
echo "build/plug_cbcorkwall-$version.zip"
# The example is only for sites that want it, so it is not in the package.
rm -f "build/plg_corkwall_example-$version.zip"
out="$PWD/build/plg_corkwall_example-$version.zip"
(cd "$work/example" && zip -qr "$out" .)
echo "build/plg_corkwall_example-$version.zip"
