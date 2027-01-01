# Changelog

All notable changes to `wszdb/flarum-postalbums` are documented here.

## [1.4.0] - 2027-01-01

### Added

- Flarum 2 native API Resources for albums and album items.
- Album list pagination, filtering (`mine`, `following`, `q`) and sorting, including the previous random order.
- Album detail item pagination.
- Album follow/unfollow endpoints.
- Album create/update/delete and album item create/update/delete.
- Permission checks, album creation limits, duplicate item checks, and album item/follower counters.

### Changed

- Frontend calls now use Flarum 2 native endpoints and response metadata.
- Album create/edit, item edit, and "add to album" modals use real `<form>` submission.
- Album list reads pagination total from `meta.page.total`.
- Album detail only requests the `user` and `items` includes.

### Removed

- Flarum 1 API controller and serializer classes.
- Dependency on the local Flarum 1 API compatibility layer.
