# Changelog
All notable changes to XBackBone 4 will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

The changes of the 3.x versions are in the [changelog of the `3.x` branch](https://github.com/sergix44/XBackBone/blob/3.x/CHANGELOG.md).

## [4.0.0-RC2] - 2026-12-31
### Security
- API tokens can only do what they were created for: a token that can only upload can no longer delete.
- The ScreenCloud install link expires after one hour. The links made by 4.0.0-RC1 no longer work; plugins that are already installed do.

### Fixed
- The installer shows the right paths for the queue worker and the scheduler. If you copied its commands from 4.0.0-RC1, remove `/vendor/xbackbone/core` from their paths.
- Text sent through the API or piped to the `xbb` script is saved as a paste, instead of a file to download. Existing ones are corrected by the update.
- The installer uses the folder chosen for the local storage.
- Files imported from 3.x during the installation are saved in the chosen storage, instead of always on the local disk. If you did this with 4.0.0-RC1 and another storage, copy the files from `storage/app` to it.

## [4.0.0-RC1] - 2026-12-31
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
