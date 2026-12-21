# Changelog

All notable changes to `larapack/attribute-slugging` are documented in this file.

## [2.0.0] - Unreleased

### Added
- Support for Laravel 6 – 13 and PHP 7.2 – 8.5.
- Works on every database Laravel supports, not only MySQL.
- Test suite and GitHub Actions CI for every supported Laravel version.
- README badges, usage guide, compatibility table, CHANGELOG and CONTRIBUTING guide.

### Fixed
- `$model->slug` returned the trait's settings instead of the slug, because `getSlugAttribute()` was treated as an Eloquent accessor.
- A slug containing a quote broke the duplicate check, and could be used for SQL injection. Slugs are now passed as query bindings.
- Duplicates were not detected on Laravel 5.2 and newer, because `pluck()` started returning a collection.
- Soft deleted rows are now included in the duplicate check.
- The "can not be empty" error message now names the attribute.

### Changed
- **Breaking:** `getSlugAttribute()` is renamed to `getSluggableAttributes()`.
- **Breaking:** the first duplicate gets `-2` (as documented) instead of `-1`.
- The class now lives in `src/Sluggable.php` with a standard PSR-4 autoloader. The namespace is unchanged.

## [1.0.3] - 2015-12-17

- Last 1.x release.
