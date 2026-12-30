# Changelog
All notable changes to XBackBone 4 will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

The changes of the 3.x versions are in the [changelog of the `3.x` branch](https://github.com/sergix44/XBackBone/blob/3.x/CHANGELOG.md).

## [4.0.0-RC1] - 2026-12-30
> XBackBone 4 is a complete rewrite. It is a new installation, not an update of 3.x: see [how to import your users and uploads](https://xbackbone.app/guide/legacy-import).

### Added
- Import of users and uploads from 3.x, from the web installer or the command line. The old links are redirected to the new ones.
- Two-factor login with recovery codes, and passkeys.
- REST API with its own documentation, and more than one token for each user.
- Ready to use configurations for Xerahs, ishare and the macOS share menu.
- Uploads protected by a password, or that expire on a date.
- Text pastes that can be edited, Markdown previews, and short links.
- Thumbnails of videos and PDFs, and waveforms of audio files.
- Activity log for users and administrators.
- Support for PostgreSQL databases and SFTP storage.

### Changed
- PHP 8.4 is the minimum version.
- XBackBone is installed and updated with Composer. It can still be updated from the admin area.
- Users sign in with their email, no longer with their username.
- Identical files are stored only once.
- The license is now Apache 2.0.

### Removed
- LDAP login and reCAPTCHA.
- Google Cloud and Dropbox storage.
- Tags.
- Translations: the interface is only in English for now.
