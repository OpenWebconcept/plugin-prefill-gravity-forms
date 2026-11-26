# Yard | BRP Prefill GravityForms

## Description

Prefill GravityForms fields, based on the Dutch BSN number. Retrieve personal information and place these values in the corrensponding fields.

## Dependencies

To use this plug-in, the following dependencies are required:

- GravityForms (premium)

In addition, at least one of the following plug-ins must be installed to enable authentication by BSN:

- Yard | GravityForms DigiD (<https://github.com/yardinternet/owc-gravityforms-digid>)
- OWC Signicat OpenID (<https://github.com/yardinternet/plugin-owc-signicat-openid>)

## Features

- Map GravityForms fields to attributes retrieved from the configured supplier.
- Mapped fields will be prefilled while rendering a form.
- Gutenberg block for displaying personal data of the current logged in user.

## Installation

### Manual installation

1. Upload the 'prefill-gravity-forms' folder in to the `/wp-content/plugins/` directory.
2. `cd /wp-content/plugins/prefill-gravity-forms`
3. Run `composer install, NPM asset build is in version control already.
4. Activate the plugin in via the WordPress admin.

### Composer installation

1. `composer source git@github.com:OpenWebconcept/plugin-prefill-gravity-forms.git`
2. `composer require plugin/prefill-gravity-forms`
3. `cd /wp-content/plugins/prefill-gravity-forms`
4. Run `composer install`, NPM asset build is in version control already.

### Setup

1. Go to '/wp-admin/admin.php?page=gf_settings&subview=owc-gravityforms-iconnect' and configure all the required settings.

-   1. Suppliers will provide the needed certificates which need to be selected in order to make prefilling form fields work.
-   2. Suppliers will also provide an API-key, certificates password (if needed) and a base URL.
-   3. [OIN](https://logius.nl/domeinen/toegang/organisatie-identificatienummer/wat-is-het) is a unique number for organizations provided by Logius.

2. Go to the form settings of the form you want to configure.
3. Scroll down and look for the 'OWC Prefill' panel and configure the settings.

### Migrating from a V1 to a V2 supplier

When the supplier in the add-on settings is changed from a V1 supplier (EnableU, PinkRoccade or VrijBRP) to a V2 supplier (EnableU V2 or PinkRoccade V2), you will be asked to migrate the linked forms and personal data blocks. Every V1 supplier can be migrated to every V2 supplier, e.g. VrijBRP to EnableU V2.
After confirming, the supplier in the form settings is switched and the linked fields are mapped to their V2 counterparts, see `config/supplier-migrations/`.
Fields without a V2 counterpart and forms using a mapping file from the theme are reported after saving and need to be updated manually.
The original values are kept in the form setting `owc-form-setting-supplier-legacy` and the field property `linkedFieldValueLegacy`.

The migration can also be run with WP-CLI, use `--dry-run` to see what will be migrated first:

```sh
wp prefill migrate-supplier enable-u enable-u-v2 --dry-run
wp prefill migrate-supplier vrij-brp enable-u-v2
```

After linking the reported fields manually, use `--check` to verify the migrated forms. It lists fields that are still unlinked or linked to an unknown V2 option, and forms or blocks that are not migrated yet. Nothing is changed and the command exits with an error when issues are found:

```sh
wp prefill migrate-supplier vrij-brp enable-u-v2 --check
```

On a multisite, add `--url=<site>` to migrate a specific site.

### Cache Encryption

To enable secure caching of sensitive data, you **must define an encryption key** in your `wp-config.php` file. This key is used to encrypt and decrypt the cached data and should be kept secret at all times.

Add the following line to your `wp-config.php`:

```php
// Prefill Gravity Forms – Cache Encryption Key
define('PG_CACHE_ENCRYPTION_KEY', 'your-unique-32-character-key');
```

Important:

- Use a randomly generated, 32-character key for strong AES-256 encryption.
- Never store this key in the database.
- Keep it secret and secure — anyone with access to this key can decrypt cached data.

## License

The source code is made available under the [EUPL 1.2 license](https://github.com/OpenWebconcept/plugin-prefill-gravity-forms/blob/main/LICENSE.md). Some of the dependencies are licensed differently, with the BSD or MIT license, for example.

## User model

The `UserModel` provides a simple way to access BRP (Basisregistratie Personen) data that has been retrieved after a valid DigiD login.
It automatically detects which data supplier is configured (in the add-on settings), loads the correct controller, and exposes a small set of helper methods for use in templates or form-prefill logic.

Before accessing any user attributes, always check whether the user is authenticated using DigiD.

### Usage

```php
$user = new \OWC\PrefillGravityForms\Models\UserModel();

if ( $user->isLoggedIn() ) {
    $bsn  = $user->bsn();
    $age  = $user->age();
}
```

### Available methods

| Method | Returns |
|---|---|
| `isLoggedIn()` | `true` when a valid BSN is available |
| `bsn()`, `age()` | BSN and age |
| `initials()`, `firstNames()`, `lastNamePrefix()`, `lastName()`, `fullName(bool $withInitials = false)` | Name parts |
| `street()`, `houseNumber()`, `houseLetter()`, `houseNumberAddition()`, `zipcode()`, `city()` | Residential address |
| `nummeraanduidingIdentificatie()` | BAG identification (16 digits) of the residential address, or `''` |
| `residentsCount()` | Number of persons registered at the residential address, or `null` (see below) |

When no goal binding is given (for example a Personal Data Row block without one), the count uses the general goal binding from the settings. `residentsCount()` uses the BRP search query `ZoekMetNummeraanduidingIdentificatie` and is only available for HaalCentraal BRP API v2 suppliers (e.g. `PinkRoccadeV2`, `EnableUV2`). It returns `null` when the user is not logged in, no address is known, a v1 supplier is configured or the request fails (e.g. a 403 because the goal binding does not allow the search). Only the count is cached (encrypted, one hour, requires `PG_CACHE_ENCRYPTION_KEY`); the persons in the response are discarded.

The address methods read the HaalCentraal BRP API v2 structure (`verblijfplaats.verblijfadres.*`) first and fall back to the v1 structure. All address methods return an empty string when no address is known (e.g. a `Locatie` without address).

This model does not handle authentication itself, it only exposes data retrieved by the underlying BRP supplier controller.
If a controller fails to load (e.g., misconfiguration or missing supplier), the model gracefully returns default values.

To use this model, make sure it is enabled in the settings available at '/wp-admin/admin.php?page=gf_settings&subview=owc-gravityforms-iconnect'.
Otherwise, the object will be instantiated but will not contain any data.

## Gutenberg blocks

This plugin ships with two Gutenberg blocks for displaying personal data of the logged-in user on any page.

- **Personal Data Table** (`owc-prefill-gravity-forms/personal-data-table`) — a container block that wraps rows in an HTML table (`<table>`).
- **Personal Data Row** (`owc-prefill-gravity-forms/personal-data-row`) — displays a single personal data field. When placed inside the table block it renders as a `<tr>`, otherwise as a configurable HTML element (`<div>`, `<p>`, or `<span>`).

Each Personal Data Row block must be configured in the block sidebar:

| Setting                    | Description                                                                                                                                                                                   |
| -------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Supplier                   | Must match the supplier configured in the plugin settings.                                                                                                                                    |
| Goal binding (Doelbinding) | Required for HaalCentraal API v2 — determines which fields are returned. Describes why the personal data is being requested and under which legal task or authority the organization does so. |
| Processing (Verwerking)    | Optional for HaalCentraal API v2. Describes for which work process or process step the BRP data is being requested.                                                                           |
| Personal data field        | The specific BRP attribute to display (e.g. name, date of birth).                                                                                                                             |

### Number of residents

The field **Aantal bewoners** (`aantalBewoners`) shows the number of persons registered at the residential address of the logged-in user. It is available in the Personal Data Row block ("Aantal bewoners (V2)") and in the Gravity Forms field mapping of the HaalCentraal v2 suppliers (group "Verblijfplaats").

- Only for HaalCentraal BRP API v2 suppliers; the goal binding must allow the search query `ZoekMetNummeraanduidingIdentificatie`. Otherwise the field stays empty and the failure is logged.
- In Gravity Forms, map it to a **Text** field; Number and Hidden fields are not prefilled.
- A count of `0` is shown as empty.
- The count is only requested when a form field is mapped to it.

## Logging

Enable logging to monitor errors during communication with the BRP suppliers.

- Logs are written daily to `pg-log{-date}.json` in the parent directory of the WordPress installation (`dirname(ABSPATH)`) by default.
- A rotating file handler keeps up to 7 log files by default, deleting the oldest as needed.
- You can change the maximum number of log files using the filter described below.
- When the log directory does not exist or is not writable, file logging is disabled. If logging is enabled, a warning is passed to the `pg::exception/intercept` action.

### Log directory

When WordPress is installed in a subdirectory (e.g. a Composer/Bedrock based setup), `dirname(ABSPATH)` resolves to the public webroot, which would make the log files publicly accessible. Make sure the log files are stored outside of the webroot by defining the log directory in your `wp-config.php` (or `config/application.php` in Bedrock):

```php
// Prefill Gravity Forms – Log directory (must exist and be writable, outside of the webroot)
define('PREFILL_GRAVITY_FORMS_LOG_DIR', '/path/outside/webroot/logs');
```

The directory can also be changed using the filter described below.

## Hooks

### Change the maximum number of log files

Use the following filter to alter the rotating file handler's max files setting:

```php
apply_filters('pg::logger/rotating_filer_handler_max_files', PG_LOGGER_DEFAULT_MAX_FILES)
```

### Change the log directory

Use the following filter to alter the directory the log files are written to. The filter receives the value of the `PREFILL_GRAVITY_FORMS_LOG_DIR` constant when defined, otherwise `dirname(ABSPATH)`:

```php
apply_filters('pg::logger/log_directory', $directory)
```

Example:

```php
add_filter('pg::logger/log_directory', function (string $directory): string {
    return dirname(ABSPATH, 2) . '/logs';
});
```

### Intercept exceptions for custom handling

You can intercept exceptions caught by the plugin for additional processing or custom logging using this filter:

```php
do_action('pg::exception/intercept', $exception, $method)
```

The `$exception` parameter contains the caught exception object.

### Provide Custom Mapping Options from a Theme Directory

This plugin includes supplier-specific mapping option files. In version 1 of the "HaalCentraal API", all available fields were returned, even when only a subset was needed.

Since version 2 of HaalCentraal, this has changed: the goal binding (doelbinding) now determines which fields are returned. This results in a more concise dataset that contains only the necessary fields. Because each municipality (gemeente) can define its own unique goal bindings and corresponding fields, this plugin cannot include all possible mapping configurations by default.

```php
add_filter('pg::theme/dir_mapping_options', function ($value) {
    return __DIR__ . '/templates/owc-prefill/';
}, 10, 1);
```
