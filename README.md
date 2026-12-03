<div align="center">
  <a href="https://vera-tag.com">
    <img src="docs/images/vera-tag-wordmark.svg" alt="vera[tag]" width="250">
  </a>

  <h1>AI content disclosures, seamlessly connected to Neos.</h1>

  <p>
    The official <strong>vera[tag] package for Neos</strong> by <strong>Kladero GmbH</strong>.<br>
    Synchronize disclosure data from vera[tag], manage your integration in the Neos backend,
    and deliver language-aware AI content disclosures to your visitors.
  </p>

  <p>
    <a href="https://vera-tag.com"><strong>Explore vera[tag]</strong></a>
    &nbsp;·&nbsp;
    <a href="#getting-started"><strong>Get started</strong></a>
    &nbsp;·&nbsp;
    <a href="#build-from-source"><strong>Build from source</strong></a>
    &nbsp;·&nbsp;
    <a href="#how-it-works"><strong>How it works</strong></a>
  </p>

  <p>
    <img alt="Release 1.0.0" src="https://img.shields.io/badge/release-1.0.0-0066FF?style=flat-square">
    <img alt="Neos 9.1" src="https://img.shields.io/badge/Neos-9.1-26224C?style=flat-square&logo=neos&logoColor=white">
    <img alt="PHP 8.4" src="https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white">
    <img alt="License GPL version 2 or later" src="https://img.shields.io/badge/license-GPLv2%2B-002255?style=flat-square">
    <img alt="Source available" src="https://img.shields.io/badge/source-available-10B981?style=flat-square">
  </p>
</div>

![vera[tag] for Neos — product overview](docs/images/veratag-neos-banner.png)

> **Disclosure data belongs in one place.** Manage your AI content disclosures in the vera[tag] platform; let the Neos package take care of synchronization and delivery on your site.

---

## At a glance

| Capability | Description |
| :-- | :-- |
| **Centralized disclosure management** | Connect a Neos site to its corresponding vera[tag] channel. |
| **Automatic synchronization** | Fetch current disclosure data every 45 minutes through a scheduled Flow command. |
| **Optional push updates** | Receive authenticated changes from vera[tag] without waiting for the next scheduled pull. |
| **Language-aware delivery** | Use the page's language or the visitor's preferred languages, according to the configured mode and available disclosure translations. |
| **Content visibility** | Review synchronized content, disclosure-related issues and render-script status. |
| **Native backend module** | A **vera[tag]** module under **Management** with its own pages and a setup checklist. |

### Explore the admin experience

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/neos-general.png" alt="vera[tag] General page showing the channel and connection overview" width="100%"><br>
      <strong>01 — General</strong><br>
      <sub>Connection overview, channel information, and synchronization status.</sub>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/neos-content.png" alt="vera[tag] Content page with synchronized content and disclosure information" width="100%"><br>
      <strong>02 — Content</strong><br>
      <sub>Content overview, disclosure status, and render-script information.</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/neos-synchronization.png" alt="vera[tag] Synchronization page showing pull and push activity" width="100%"><br>
      <strong>03 — Synchronization</strong><br>
      <sub>Latest pull and push activity, with status and diagnostics.</sub>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/neos-settings.png" alt="vera[tag] Settings page with package configuration" width="100%"><br>
      <strong>04 — Settings</strong><br>
      <sub>API connection, domain verification, optional push, language preferences, and setup status.</sub>
    </td>
  </tr>
</table>

---

## Getting started

### Requirements

| For a Neos installation | Requirement |
| :-- | :-- |
| **Neos** | **9.1** — use the latest 9.1 patch release |
| **PHP** | **8.4** (web and CLI) with the `curl`, `json`, `mbstring`, `pdo` and `sodium` extensions |
| **Database** | MySQL or MariaDB (tested with MariaDB 11.4) |
| **Server** | A working HTTPS site, outbound HTTPS, Composer, shell access and a cron job |
| **Backend account** | A user with the role `Neos.Neos:Administrator` |
| **vera[tag]** | A vera[tag] account, a Neos-enabled channel, and an API key |
| **Channel verification** | Follow the domain-verification instructions in the vera[tag] platform |

An installed site does not need Node.js.

### 1. Install the package

From the root of your Neos distribution:

```bash
composer config repositories.veratag vcs https://github.com/kladero/veratag-neoscms-package
composer require kladero/veratag-neos-package:^1.0
./flow flow:cache:flush
./flow doctrine:migrate
./flow resource:publish
```

<details>
<summary><strong>Installing from the release ZIP instead</strong></summary>

Download `veratag-neoscms-package-1.0.0.zip` from the [releases](https://github.com/kladero/veratag-neoscms-package/releases), extract it into `DistributionPackages/Kladero.VeraTag/`, and install it as a Composer path repository:

```bash
unzip veratag-neoscms-package-1.0.0.zip -d DistributionPackages/Kladero.VeraTag
composer config repositories.veratag '{"type":"path","url":"DistributionPackages/Kladero.VeraTag","options":{"symlink":false}}'
composer require 'kladero/veratag-neos-package:@dev'
./flow flow:cache:flush
./flow doctrine:migrate
./flow resource:publish
```

</details>

Run Flow commands with the same `FLOW_CONTEXT` as your site, for example `FLOW_CONTEXT=Production ./flow doctrine:migrate`.

### 2. Prepare the server (one-time)

| Step | Automatic? | What to do |
| :-- | :-- | :-- |
| Database tables | **Manual** | `./flow doctrine:migrate`, as in step 1. |
| Encryption key | **Manual** | Set `VERATAG_STORAGE_KEY` for the web server and the command line. |
| Scheduled synchronization | **Manual** | Add the cron entry below. |
| Verification route | **Manual** | Add the rewrite rule below. |
| Proxy settings | **Manual** | Behind a TLS proxy, Flow must know the public address. |
| `Authorization` header for push | **Manual** | Only needed for push. See [step 4](#4-choose-your-synchronization-setup). |
| Page caching | **Manual** | Do not serve disclosed pages from a proxy or CDN cache that ignores updates or the visitor's language. |

**Encryption key.** Generate it once, keep it out of version control and include it in your backups: stored credentials cannot be decrypted without it.

```bash
php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'
```

**Scheduled synchronization.** Run the command every minute as the web server user, with the same environment as the site:

```cron
* * * * * cd /path/to/neos && FLOW_CONTEXT=Production VERATAG_STORAGE_KEY=your-key ./flow veratag:sync
```

The command pulls from vera[tag] only when a pull is due, every 45 minutes.

**Verification route.** The package answers `/.well-known/veratag-verify-<token>.txt`. The Neos `.htaccess` keeps `/.well-known/` away from Flow, so add this line to `Web/.htaccess`, above the rule that excludes `.well-known`:

```apache
RewriteRule "^\.well-known/veratag-verify-[A-Za-z0-9_-]+\.txt$" index.php [L]
```

On nginx, make sure the same path reaches `index.php`.

**Proxy settings.** If TLS ends at a proxy or load balancer, configure `Neos.Flow.http.trustedProxies` so that Flow sees the public scheme, host and port. Set the proxy addresses to your own infrastructure.

### 3. Connect your vera[tag] channel

1. Open **Management → vera[tag]** in the Neos backend.
2. Follow the connection instructions in the [vera[tag] platform](https://vera-tag.com) to obtain the API key for your channel.
3. Complete domain verification under **Settings** as instructed by the platform.
4. Save the API key under **Settings**. Saving a changed key starts the first pull synchronization.
5. Check **General** or **Synchronization** to confirm that the first pull succeeded.

The **Neos package setup** checklist in **Settings** reports the current state:

| Check | Turns to *Done* when |
| :-- | :-- |
| **Encryption key** | `VERATAG_STORAGE_KEY` is a valid key for the web server. |
| **Scheduled synchronization** | `veratag:sync` ran within the last three minutes. |
| **Render script storage** | `Data/Persistent/Kladero.VeraTag` is writable. |

### 4. Choose your synchronization setup

**Pull synchronization is the standard connection mechanism.** It runs when you save the API key, when you start it manually in the backend, and every 45 minutes through the scheduled command.

For more immediate updates, you can **optionally configure push synchronization** in Settings. When it is enabled and configured, the platform sends authenticated updates to `POST /veratag/v1/push-api/receive`. This address must be reachable from the platform, without redirects.

<details>
<summary><strong>Push returns 401 Unauthorized? The <code>Authorization</code> header must reach PHP</strong></summary>

The platform authenticates each push with `Authorization: Bearer <secret>`. Some web-server, proxy and FastCGI setups drop this header, and the receiver then rejects the request.

For Apache, pass it on:

```apache
SetEnvIfNoCase Authorization "^(.*)$" HTTP_AUTHORIZATION=$1
```

For PHP-FPM behind nginx, pass it explicitly:

```nginx
fastcgi_param HTTP_AUTHORIZATION $http_authorization;
```

Behind a reverse proxy, make sure the proxy passes the header on unchanged and never caches push responses.

</details>

### 5. Choose the disclosure language

After the first successful synchronization, **Settings** offers the visitor disclosure language:

- **Visitor-preferred:** follow the languages of the visitor's browser.
- **Site-preferred:** use the language of the current page, as given by its `<html lang>` attribute.

In both cases the configured fallback language is used when no suitable translation is available. A disclosure is shown only when its texts are complete in the fallback language.

### 6. Review the result

Use the **Content** page to review synchronized content and disclosure state. On your site, the package supplies the disclosure data registered for a page's address, and the vera[tag] render script draws the disclosures for visitors.

![Example of a vera[tag] disclosure displayed on a Neos site](docs/images/neos-frontend.png)

If nothing appears, check on the **Content** page that the page URL matches, including `https` and the host name, and that the render script was fetched successfully. To inspect the result in the page source, look for the `application/json` element with the id `disclosure-data` in `<head>` and the render script before `</body>`.

---

## How it works

The package connects your site to the matching vera[tag] channel. Disclosure information is managed in the vera[tag] platform, synchronized into your database, and used to render the relevant disclosures for visitors.

```mermaid
flowchart TD
    A["vera[tag] platform<br/>Channel & disclosure configuration"]
    B["Scheduled pull<br/>Neos → vera[tag]"]
    C["Optional authenticated push<br/>vera[tag] → Neos"]
    D["Neos package<br/>Disclosure records in your database"]
    E["Page request<br/>Match address & language"]
    F["Frontend renderer<br/>Visitor-facing disclosures"]

    A --> B
    A --> C
    B --> D
    C --> D
    D --> E
    E --> F

    classDef platform fill:#002255,color:#fff,stroke:#002255;
    classDef process fill:#F0F6FF,color:#002255,stroke:#99C2FF;
    classDef output fill:#0066FF,color:#fff,stroke:#0066FF;
    class A platform;
    class B,C,D,E process;
    class F output;
```

**Behind the scenes:**

1. **Connect** — An administrator configures domain verification and saves the channel API key.
2. **Synchronize** — The scheduled command fetches disclosure data when it is due; an optional authenticated push endpoint accepts platform-originated changes.
3. **Store** — The package keeps disclosure and synchronization records in its own database tables.
4. **Resolve** — An HTTP middleware selects the disclosure data for the page address and determines the language according to the configured mode.
5. **Render** — It adds the disclosure data to `<head>` and, before `</body>`, the render script, which is served from your own site.

Only successful HTML responses to `GET` requests with matching disclosures are changed; backend, package and resource requests are left alone. A page must be a complete HTML document with `</head>` and `</body>`. Changed pages are sent with `Cache-Control: private, no-store`.

**Removing the connection** under **Settings** asks the platform to remove the push configuration, then deletes the locally stored disclosures, credentials, settings and render scripts. If the platform cannot confirm the removal, the backend tells you. Removing the Composer package keeps its stored data, so remove the connection **before** you uninstall.

For further implementation detail, inspect [`src/php/Features/`](src/php/Features/).

---

## Built for transparency

This repository contains the **readable PHP implementation**, the **React/TypeScript admin UI source**, the **compiled assets**, the **public release builder**, and a **version-locked npm dependency graph**.

| What you can inspect | Where |
| :-- | :-- |
| Backend module, admin API and public endpoints | [`src/php/Controller/`](src/php/Controller/) |
| Synchronization, push, renderer cache and page output | [`src/php/Features/`](src/php/Features/) |
| Persistence and credential encryption | [`src/php/Persistence/`](src/php/Persistence/) · [`src/php/Settings/`](src/php/Settings/) |
| Communication with vera[tag] | [`src/php/Backend/`](src/php/Backend/) |
| Flow configuration, routes and privileges | [`Configuration/`](Configuration/) |
| Database migrations | [`Migrations/`](Migrations/) |
| React admin UI and styles | [`src/ui/admin/`](src/ui/admin/) |
| Public, standalone ZIP builder | [`scripts/build-zip-release.mjs`](scripts/build-zip-release.mjs) |
| Third-party dependencies and licenses | [`package-lock.json`](package-lock.json) · [`THIRD_PARTY_NOTICES.txt`](THIRD_PARTY_NOTICES.txt) |

### Security and service boundaries

- The package communicates with the vera[tag] backend over **HTTPS** with certificate verification, at an address fixed when the release is built, and does not follow redirects.
- The API key and the push credential are stored **encrypted** with the key you provide. Protect that key, your database and their backups.
- Admin requests require a signed-in backend administrator and Flow's CSRF token. The push receiver uses a separate credential check and an explicit enable switch.
- The package can serve a **publicly reachable verification file** so the platform can verify continued site control.
- Render scripts are checked before they are saved to `Data/Persistent/Kladero.VeraTag/`, and are served from your own site.
- An active connection requires the external vera[tag] service. It is **not** a standalone disclosure-management platform.

> **Handling credentials:** Never put real API keys, push secrets, verification tokens, encryption keys, or personal information in screenshots, GitHub issues, pull requests, or example configuration files.

Before deploying, also review the applicable vera[tag] service terms and privacy documentation provided by Kladero GmbH.

---

## Build from source

Want to verify the public source or create your own release ZIP? The repository includes everything needed for the **public release build**.

### Prerequisites

- **Node.js 22.12 or newer**, with npm
- An internet connection for the initial npm dependency installation

The ZIP build needs neither Composer, PHP nor Docker.

### Build commands

```bash
# Install the exact dependencies from package-lock.json
npm ci

# Optional: lint the React/TypeScript admin UI
npm run lint:ui

# Compile the admin UI and create the release ZIP
npm run zip:release
```

**Output**

```text
dist/
└── veratag-neoscms-package-<version>.zip
```

<details>
<summary><strong>What's inside the generated ZIP?</strong></summary>

```text
Configuration/
Migrations/
Resources/
src/php/
composer.json
LICENSE
TRADEMARKS.md
THIRD_PARTY_NOTICES.txt
```

</details>

<details>
<summary><strong>How reproducible is the release build?</strong></summary>

- `npm ci` installs dependency versions locked in `package-lock.json`.
- The Node.js ZIP writer uses a fixed entry order and fixed timestamps.
- Vite output can still vary with the Node/npm version, operating system, or toolchain environment. Match the original build environment when comparing release hashes.

</details>

### Repository map

```text
.
├── Configuration/               # Flow routes, privileges and settings
├── Migrations/                  # Database migrations
├── Resources/                   # Module template and published assets
├── assets/                      # Brand assets, icons, fonts + compiled admin UI
├── docs/                        # Changelog and README images
├── scripts/                     # Standalone public release builder
├── src/
│   ├── php/                     # Package implementation (PHP)
│   └── ui/admin/                # React + TypeScript + Vite
├── composer.json                # Composer package metadata
├── package.json                 # Build scripts and package version
├── package-lock.json            # Locked npm dependency graph
├── LICENSE
├── TRADEMARKS.md
└── THIRD_PARTY_NOTICES.txt
```

---

## FAQ

<details>
<summary><strong>Is a vera[tag] account required?</strong></summary>

Yes. The package connects a Neos site to a channel on the external vera[tag] platform. You need the relevant channel and API key to synchronize disclosures.

</details>

<details>
<summary><strong>Do I need to enable push synchronization?</strong></summary>

No. Pull synchronization runs independently. Push synchronization is an optional mechanism for receiving platform changes more directly.

</details>

<details>
<summary><strong>Do disclosures update automatically?</strong></summary>

Yes, once the cron entry is in place. The package pulls the disclosures every 45 minutes. Push updates arrive without it, once push is enabled and configured.

</details>

<details>
<summary><strong>Why are some disclosures not shown?</strong></summary>

A disclosure appears only when it is mapped to the current page address, has a usable configuration and render script, and its texts are complete in the fallback language. The **Content** page shows the state of each item.

</details>

<details>
<summary><strong>Does the package change my content?</strong></summary>

No. It adds disclosure data and the render script to the delivered HTML; your content repository, Fusion and templates are not modified.

</details>

<details>
<summary><strong>Does my Neos server need Node.js?</strong></summary>

No. The admin UI ships already compiled. Node.js is only needed to rebuild it from source.

</details>

<details>
<summary><strong>The vera[tag] module is missing under Management. Why?</strong></summary>

Check that your user has the role `Neos.Neos:Administrator`, flush the Flow caches for your context, and sign in again.

</details>

<details>
<summary><strong>What happens if my package version is no longer supported?</strong></summary>

The admin UI checks compatibility with the vera[tag] backend. When the backend reports an unsupported version, the package shows an update-required screen instead of the normal pages.

</details>

---

## Contributing and reporting issues

Source transparency is an important part of vera[tag]. You can inspect the implementation, reproduce the release build, and use this repository to discuss code-level issues or potential improvements. Please [open an issue](https://github.com/kladero/veratag-neoscms-package/issues) for bug reports. See [`docs/CHANGELOG.md`](docs/CHANGELOG.md) for release notes.

For a useful report, include your Neos and PHP versions, the vera[tag] package version, the affected screen or feature, and steps to reproduce the problem. **Redact all credentials and personal data.**

**Security issues:** Please report suspected vulnerabilities privately to Kladero GmbH through the [official company website](https://kladero.com), rather than publicly disclosing exploit details in an issue.

## Licensing and trademarks

The package is published under the **GNU General Public License, version 2 or later**. See [`LICENSE`](LICENSE) for the complete license text. Neos itself is a separate product with its own license.

Additional details:

- [`THIRD_PARTY_NOTICES.txt`](THIRD_PARTY_NOTICES.txt) lists relevant third-party components and their licenses.
- [`TRADEMARKS.md`](TRADEMARKS.md) explains the trademark and branding status of **vera[tag]** and **Kladero**.
- The package is an integration with the separately operated vera[tag] service. Publishing the package source does not mean that the service itself is part of this repository.

---

<div align="center">
  <img src="docs/images/vera-tag-wordmark.svg" alt="vera[tag]" width="155">
  <p><strong>Content transparency, connected.</strong></p>
  <p>
    Developed and maintained by <a href="https://kladero.com"><strong>Kladero GmbH</strong></a>.<br>
    <a href="https://vera-tag.com">vera-tag.com</a>
  </p>
</div>
