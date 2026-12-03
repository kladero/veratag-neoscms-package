# Changelog

All notable changes to the vera[tag] package for Neos are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-03

Initial release of the vera[tag] package for Neos.

### Added

- A **vera[tag]** module under **Management** in the Neos backend, for administrators, with General, Content, Synchronization and Settings pages.
- Domain verification through a public verification file served by the package.
- Pull synchronization when the API key is saved, on request, and every 45 minutes through the `veratag:sync` command.
- Optional authenticated push synchronization.
- Language-aware disclosures, following either the page language or the visitor's browser languages, with a configured fallback.
- A local, verified cache of the render scripts, served from your own site.
- A **Neos package setup** checklist for the encryption key, the scheduled command and the render script storage.
- Removal of the connection, which deletes the locally stored disclosures, credentials, settings and render scripts.
- Encrypted storage of the API key and the push credential.

It requires Neos 9.1 and PHP 8.4, and a MySQL or MariaDB database. It has been tested with MariaDB 11.4.
