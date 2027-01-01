"""Verify the ZIP files and Joomla update XML produced by build.sh."""

import hashlib
import io
from pathlib import Path
from urllib.parse import urlsplit
import xml.etree.ElementTree as ET
import zipfile


def require(condition, message):
    if not condition:
        raise SystemExit(message)


root = Path(__file__).resolve().parents[1]
build = root / "build"
version = ET.parse(root / "component/corkwall.xml").findtext("version")
package = build / f"pkg_corkwall-{version}.zip"
update = ET.parse(build / "pkg_corkwall-update.xml").find("update")
require(update.findtext("version") == version, "Update XML has the wrong version.")
url = urlsplit(update.findtext("downloads/downloadurl", ""))
require(Path(url.path).name == package.name, "Update XML links to the wrong package.")
with package.open("rb") as stream:
    digest = hashlib.file_digest(stream, "sha512").hexdigest()
require(update.findtext("sha512") == digest, "Update XML checksum does not match the ZIP.")

with zipfile.ZipFile(package) as archive:
    require(archive.testzip() is None, "The package ZIP is corrupt.")
    manifest = ET.fromstring(archive.read("pkg_corkwall.xml"))
    require(manifest.findtext("version") == version, "Package manifest has the wrong version.")
    files = [entry.text for entry in manifest.findall("files/file")]
    require("com_corkwall.zip" in files, "The package manifest does not install CorkWall.")
    require(set(files) == {name for name in archive.namelist() if name.endswith(".zip")},
            "The package contents differ from the manifest.")
    for name in files:
        with zipfile.ZipFile(io.BytesIO(archive.read(name))) as child:
            require(child.testzip() is None, f"{name} is corrupt.")
            manifests = [entry for entry in child.namelist() if "/" not in entry and entry.endswith(".xml")]
            require(len(manifests) == 1, f"{name} must have one root manifest.")
            manifest = ET.fromstring(child.read(manifests[0]))
            require(manifest.findtext("version") == version, f"{name} has the wrong version.")

for filename, manifest_name, version_field in [
    (f"plug_cbcorkwall-{version}.zip", "cbcorkwall.xml", "release"),
    (f"plg_corkwall_example-{version}.zip", "example.xml", "version"),
]:
    with zipfile.ZipFile(build / filename) as addon:
        require(addon.testzip() is None, f"{filename} is corrupt.")
        manifest = ET.fromstring(addon.read(manifest_name))
        require(manifest.findtext(version_field) == version, f"{filename} has the wrong version.")

print(package)
