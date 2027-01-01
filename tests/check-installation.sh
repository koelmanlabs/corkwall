#!/bin/sh
# Run against a disposable database. See the release-checks workflow for its environment variables.
set -eu

joomla_archive=$(realpath "$1")
previous_package=$(realpath "$2")
package=$(realpath "$3")
php=${PHP_BIN:-php}
root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

install_joomla() {
    site=$1
    prefix=$("$php" -r 'echo "cw", bin2hex(random_bytes(5)), "_";')
    mkdir -p "$site"
    tar -xzf "$joomla_archive" -C "$site"
    "$php" "$site/installation/joomla.php" install --no-interaction \
        --site-name='CorkWall test' --admin-user='Test Moderator' \
        --admin-username=corkwall_test_admin --admin-password='CorkWall-local-test!2947' \
        --admin-email=admin@example.invalid --db-type=mysqli \
        --db-host="$CORKWALL_DB_HOST" --db-name="$CORKWALL_DB_NAME" \
        --db-user="$CORKWALL_DB_USER" --db-pass="$CORKWALL_DB_PASSWORD" --db-prefix="$prefix"
}

install_package() {
    "$php" "$1/cli/joomla.php" extension:install --no-interaction --path="$2"
}

verify_installed_files() {
    cmp "$root/component/corkwall.xml" "$1/administrator/components/com_corkwall/corkwall.xml"
    cmp "$root/component/admin/src/Model/NoteModel.php" \
        "$1/administrator/components/com_corkwall/src/Model/NoteModel.php"
}

fresh="$work/fresh"
install_joomla "$fresh"
install_package "$fresh" "$package"
verify_installed_files "$fresh"
echo 'Clean installation passed.'

upgrade="$work/upgrade"
install_joomla "$upgrade"
install_package "$upgrade" "$previous_package"
"$php" "$root/tests/upgrade-fixture.php" "$upgrade" seed
install_package "$upgrade" "$package"
verify_installed_files "$upgrade"
"$php" "$root/tests/upgrade-fixture.php" "$upgrade" verify
