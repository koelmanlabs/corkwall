"""Verify CorkWall visibility against the disposable Joomla site."""

import http.cookiejar
import json
import re
import sys
import time
import xml.etree.ElementTree as ET
from html.parser import HTMLParser
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode, urljoin
from urllib.request import HTTPCookieProcessor, ProxyHandler, build_opener


class LoginForm(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.active = False
        self.action = None
        self.fields = {}
        self.feed(html)

    def handle_starttag(self, tag, attributes):
        attrs = dict(attributes)
        if tag == "form" and attrs.get("id") == "com-users-login__form":
            self.action = attrs["action"]
            self.active = True
        if self.active and tag == "input" and attrs.get("type") == "hidden" and "name" in attrs:
            self.fields[attrs["name"]] = attrs.get("value", "")

    def handle_endtag(self, tag):
        if tag == "form":
            self.active = False


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def browser():
    return build_opener(ProxyHandler({}), HTTPCookieProcessor(http.cookiejar.CookieJar()))


def request(session, path, fields=None):
    data = urlencode(fields).encode() if fields is not None else None
    try:
        response = session.open(urljoin(base, path), data=data, timeout=10)
    except HTTPError as error:
        response = error
    with response:
        return response.status, response.read().decode()


def check_listing(session, path, pattern, sees_members, context):
    status, page = request(session, path)
    listing = re.search(pattern, page, re.S)
    require(status == 200 and listing and public["note"] in listing[0], f"{context}: public note is missing.")
    require((members["note"] in listing[0]) == sees_members, f"{context}: incorrect visibility for members' notes.")


def board_url(board, **query):
    return "index.php?" + urlencode({"option": "com_corkwall", "view": "board", "id": board["id"], **query})


base, fixture_file = sys.argv[1:]
with open(fixture_file, encoding="utf-8") as fixture:
    boards = json.load(fixture)
public, members = boards["public"], boards["members"]
guest = browser()
member = browser()

for attempt in range(30):
    try:
        request(guest, "index.php")
        break
    except URLError:
        if attempt == 29:
            raise
        time.sleep(0.25)

login_path = "index.php?option=com_users&view=login"
form = LoginForm(request(member, login_path)[1])
require(form.action, "The Joomla login form is missing.")
form.fields.update(username="corkwall_member", password="CorkWall-member-test!1829")
request(member, form.action, form.fields)

status, page = request(guest, board_url(members))
require(status == 200 and LoginForm(page).action and members["title"] not in page,
        "Guests should see the login page for the members' board.")
status, page = request(member, board_url(members))
main = re.search(r"<main\b.*?</main>", page, re.S)
require(status == 200 and main and members["note"] in main[0], "The members' board is missing for a signed-in member.")

note_url = "index.php?" + urlencode({
    "option": "com_corkwall", "view": "note", "id": members["noteId"], "board_id": members["id"],
})
status, page = request(guest, note_url)
require(status == 200 and LoginForm(page).action and members["note"] not in page,
        "A direct link to a members' note should ask guests to log in.")
status, page = request(member, note_url)
main = re.search(r"<main\b.*?</main>", page, re.S)
require(status == 200 and main and members["note"] in main[0], "The direct link does not work for a signed-in member.")

search_url = "index.php?option=com_finder&view=search&q=buurthuis"
for session, sees_members, role in [(guest, False, "guest"), (member, True, "member")]:
    check_listing(session, "index.php", r'<ul class="corkwall-upcoming".*?</ul>', sees_members, f"CorkWall module for {role}")
    check_listing(session, search_url, r'<ul id="search-result-list".*?</main>', sees_members, f"Smart Search for {role}")
    status, page = request(session, board_url(members, format="feed", type="rss"))
    require(status == 404 and members["note"] not in page, f"The members' RSS feed should be unavailable for {role}.")

status, page = request(guest, board_url(public, format="feed", type="rss"))
require(status == 200 and public["note"] in ET.fromstring(page).findtext("channel/item/title", ""),
        "The public RSS feed is missing its public note.")
require(members["note"] not in page, "The public RSS feed contains a members' note.")
print("Board, direct note, module, Smart Search and RSS visibility passed.")
