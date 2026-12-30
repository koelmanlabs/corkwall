#!/bin/sh
# Makes the installable package in build/.
set -e
cd "$(dirname "$0")"
version=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' component/corkwall.xml)
mkdir -p build
rm -f "build/com_corkwall-$version.zip"
cp LICENSE.txt component/LICENSE.txt
(cd component && zip -qr "../build/com_corkwall-$version.zip" .)
rm component/LICENSE.txt
echo "build/com_corkwall-$version.zip"
