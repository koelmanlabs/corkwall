#!/bin/sh
# Run against a disposable database. See the release-checks workflow for its environment variables.
set -eu

joomla_archive=$(realpath "$1")
previous_package=$(realpath "$2")
package=$(realpath "$3")
php=${PHP_BIN:-php}
root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
work=$(mktemp -d)
server_pid=
trap 'if [ -n "$server_pid" ]; then kill "$server_pid" 2>/dev/null || true; fi; rm -rf "$work"' EXIT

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

address=127.0.0.1:${CORKWALL_TEST_PORT:-38147}
"$php" "$fresh/cli/joomla.php" user:add --no-interaction --username=corkwall_member \
    --name='Test Member' --password='CorkWall-member-test!1829' --email=member@example.invalid --usergroup=Registered
"$php" "$root/tests/visibility-fixture.php" "$fresh" "http://$address" > "$work/boards.json"
"$php" "$fresh/cli/joomla.php" finder:index --no-interaction
"$php" -S "$address" -t "$fresh" > "$work/http.log" 2>&1 &
server_pid=$!
if ! python3 "$root/tests/check-visibility.py" "http://$address/" "$work/boards.json"; then
    cat "$work/http.log" >&2
    exit 1
fi

upgrade="$work/upgrade"
install_joomla "$upgrade"
install_package "$upgrade" "$previous_package"
"$php" "$root/tests/upgrade-fixture.php" "$upgrade" seed
install_package "$upgrade" "$package"
verify_installed_files "$upgrade"
"$php" "$root/tests/upgrade-fixture.php" "$upgrade" verify
