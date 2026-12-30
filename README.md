# CorkWall

A free message board for Joomla, for short notes. Each board uses one of two templates:

- **Message board** (default): calm cards in columns, newest first.
- **Cork board**: colored notes on pins that people can move around.

Both have pages, search and topics, so a busy board stays readable.

Early test version. Do not use it on a live site yet.

## Requirements

Joomla 5.4 or 6, PHP 8.1 or later, MySQL/MariaDB or PostgreSQL.

Tested on Joomla 6.2.2 with PHP 8.3 and PostgreSQL 16, without the backward compatibility plugin. Not tested yet: Joomla 5.4, MySQL/MariaDB, and dragging with a finger on a real phone.

## Start

1. Install the package.
2. Make a board: **Components > CorkWall > Boards > New**.
3. Make a menu item of the type **CorkWall > Board**.

After a new installation, registered users may post notes and delete their own. Change this in the options, or for each board in its permissions. If guests may post, set a captcha in the options or in the Global Configuration of Joomla.

## Update from 0.1.0

Install the new package over the old one. Existing boards stay cork boards.

## Build

`./build.sh` makes the package in `build/`.

## License

GNU General Public License version 2 or later.
