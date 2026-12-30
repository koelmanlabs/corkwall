# CorkWall

A free cork board for Joomla. Visitors pin notes on it and move them around.

Early test version. Do not use it on a live site yet.

## Requirements

Joomla 5.4 or 6, PHP 8.1 or later, MySQL/MariaDB or PostgreSQL.

Tested on Joomla 6.2.2 with PHP 8.3 and PostgreSQL 16, without the backward compatibility plugin. Not tested yet: Joomla 5.4 and MySQL/MariaDB.

## Start

1. Install the package.
2. Make a board: **Components > CorkWall > Boards > New**.
3. Make a menu item of the type **CorkWall > Board**.

After a new installation, registered users may post notes and delete their own. Change this in the options, or for each board in its permissions. If guests may post, set a captcha in the options or in the Global Configuration of Joomla.

## Build

`./build.sh` makes the package in `build/`.

## License

GNU General Public License version 2 or later.
