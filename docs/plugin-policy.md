# Plugin system

The original upstream plugin system is restored in this release. Plugins are packages placed under the configured plugins directory (`PLUGINS_DIR`, default `plugins/`) and are loaded at boot when the installation is ready and the plugin is enabled. A plugin is **trusted application code**: it runs in the PHP process with the application's own rights, and there is no sandbox. Review plugin code and its bundled dependencies before enabling anything, and prefer plugins from a community registry you trust.

## Install, enable, disable, remove

- Administrators manage plugins in the **Manage Plugins** panel: install a plugin from the configured plugins market, upload a plugin package (zip), or install from a URL. The market registry is configured via `PLUGINS_REGISTRY` (default: the upstream community registry, with per-locale variants for the enabled languages). The panel also lists, enables, disables, configures and removes plugins.
- Install-time unzipping requires the `ext-zip` PHP extension (`App\Services\Unzip` uses `ZipArchive`).
- Enable or disable a plugin from the panel, or with `php artisan plugin:enable <name>` / `php artisan plugin:disable <name>`. Enabling a plugin copies the package's `assets/` directory to `public/plugins/<name>/assets` (the `CopyPluginAssets` listener); the assets are then served under `/plugins/<name>/assets/...`. Version changes refresh the published assets.
- Plugins that ship a configuration view get a **Plugin Configs** entry in the admin side menu while they are enabled. Plugin translations (including front-end i18n JSON in the package) are merged into the site's languages.
- If a plugin fails to boot, it is skipped, and administrators see a notification instead of a broken site.
- Removing a plugin deletes its code directory; disabling or removing also cleans the published asset directory.

## Compatibility and maintenance

- Reference plugin assets with `plugin_assets($name, $relativePath)` or `$plugin->assets($relativePath)`; put static files in `assets/` of the package. Plugin pages served from the package's views are rendered by the application.
- Lifecycle events (`PluginWasEnabled`, `PluginWasDisabled`, plugin version changed) drive asset publishing and locale-file cleanup; listen to them instead of writing to the web root at runtime.
- The retired arbitrary-script options (`custom_js`, inline JS, CDN addresses and similar high-trust settings) are **not** restored; ship JS/CSS as plugin or theme assets that are compatible with the site's CSP, as same-origin release assets.
- Market availability depends on the third-party registry being reachable from the server; a failure is reported in the panel and does not affect already-installed plugins.
