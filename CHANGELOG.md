# Release Notes for Ad Slots

## 1.0.0 - 2026-12-27

### Added
- Initial release.
- An Ad Slots section in the control panel to add image or HTML ads, each with a link, a slot name, optional start and end dates and an on/off switch.
- `{{ craft.adSlots.show('sidebar') }}` prints one live ad for a slot, in turn or at random (`{ mode: 'random' }`).
- Daily impression and click counts for each ad, with no IP address, user agent or cookie kept.
- A "Manage ads" user permission. HTML ads can be written only by admins.
