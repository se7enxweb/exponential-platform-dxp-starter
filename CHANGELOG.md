# Changelog: Exponential Platform DXP Starter, 2.x line

The 2.x line is the starter for Exponential Platform DXP v3.0 (the `se7enxweb/exponential-platform-dxp` 6.0 line, Symfony 8). It is built from the skeleton's 6.x line. The 1.x line (DXP 5, skeleton 2.x) continues on `main`.

## 2.0.0.0

- Added: The first build of the 2.x line, made with `composer create-project se7enxweb/exponential-platform-dxp-skeleton:3.0.0.0` on PHP 8.4. It locks Exponential Platform DXP v6.0.0.1 (DXP v3.0) and the se7enxweb 6.0.0.x packages on 7x Synergy 8.2. The platform is installed on SQLite (`var/data_dev.db`) and committed together with `vendor/` and the built assets, so a clone runs with PHP alone.

### Line setup (since the 2.x branch was started)

- Added: The 2.x branch, started from the 1.x line at release 1.0.0.2.
- Updated: The rebuild workflow creates the project from the skeleton's 6.x line (`6.x-dev` until skeleton 3.0.0.0) on PHP 8.4 and Node.js 24. The lock must resolve the metapackage to the given tag or branch (default: the 6.0 branch). The result goes to a pull request against 2.x.
- Updated: The starter check boots the committed tree on PHP 8.4, 8.5 and 8.6; the line supports PHP 8.4 to 8.7.
- Updated: The rebuild installs the SQLite demo with `exponential:install` when it is available, else with `ibexa:install`, which creates the SQLite database on the 6.0 line.
