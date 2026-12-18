# Changelog: Exponential Platform DXP Starter, 2.x line

The 2.x line is the starter for Exponential Platform DXP v3.0 (the `se7enxweb/exponential-platform-dxp` 6.0 line, Symfony 8). It is built from the skeleton's 6.x line. The 1.x line (DXP 5, skeleton 2.x) continues on `main`.

## 2.0.0.0 (unreleased, proposed together with DXP v3.0 and skeleton 3.0.0.0)

- Added: The 2.x branch, started from the 1.x line at release 1.0.0.2.
- Updated: The rebuild workflow creates the project from the skeleton's 6.x line (`6.x-dev` until skeleton 3.0.0.0) on PHP 8.5 and Node.js 24. The lock must resolve the metapackage to the given tag or branch (default: the 6.0 branch). The result goes to a pull request against 2.x.
- Updated: The starter check boots the committed tree on PHP 8.5 and 8.6. The target range is PHP 8.3 to 8.7. PHP 8.4 and the rest of the range join as the 6.0 forks support them.
- Not yet built: the SQLite demo needs `exponential:install` on the 6.0 line. The rebuild stops with an error until the 6.0 forks provide it.
