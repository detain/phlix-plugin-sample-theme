<?php

/**
 * Phlix sample plugin: a ui-theme provider.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */

declare(strict_types=1);

namespace Phlix\PluginSampleTheme;

use Phlix\Shared\Plugin\LifecycleInterface;
use Phlix\Theming\ThemeSourceInterface;
use Psr\Container\ContainerInterface;

/**
 * Reference implementation of a Phlix **theme plugin** (S86).
 *
 * This is the shortest complete answer to "how do I ship a theme?": one entry
 * class that implements {@see LifecycleInterface} (so the host can enable it)
 * and {@see ThemeSourceInterface} (so the host registers its themes). There is
 * no `onEnable()` body, no container sniffing and no manifest `theme` key —
 * `Phlix\Plugins\PluginLoader::enable()` sees the `instanceof` and calls
 * `Phlix\Theming\ThemeSourceRegistry::register()` itself, which validates
 * every payload before anything is committed.
 *
 * ## What this sample is here to PROVE
 *
 * It ships two themes rather than one, deliberately, because the pair
 * exercises both halves of the `extends` contract that S86 resolved
 * client-side:
 *
 *  - **`sample-dusk` extends a BUILT-IN (`midnight`).** The server does know
 *    `midnight`'s values — `Phlix\Theming\BuiltInThemes` carries a full
 *    53-token map for every built-in, and the LIST response publishes them —
 *    but the wire never flattens a chain: `tokens` is always the theme's OWN
 *    declared map, so layering is the client's job. Here the layering is
 *    mechanical: the SPA points `data-theme` at `midnight`, whose real values
 *    then come from its bundled `@phlix/tokens` stylesheet, and `setProperty`s
 *    the overrides on top.
 *    Note what is deliberately NOT overridden: the status colours
 *    (`--error*`, `--success*`, `--warning*`, `--info*`) come straight from the
 *    base through the cascade.
 *  - **`sample-dusk-high-contrast` extends a PLUGIN theme (`sample-dusk`).**
 *    No stylesheet knows that base, so the client resolves it from data — and
 *    only the LIST response carries every registered theme.
 *    `GET /api/v1/themes/{id}` alone would hand a client nine text/border
 *    tokens and no background.
 *
 * ## Every value here is inside the host's grammar
 *
 * `Phlix\Theming\ThemeTokenValidator` accepts a token value only if the
 * whole string is a hex colour, an `rgb()/rgba()/hsl()/hsla()` over numeric
 * arguments, a bare number, `transparent` or `currentColor`. That is why there
 * is not a single `var(--…)` reference below even though the built-in themes
 * are written that way in CSS: **a plugin ships literals**. Keys are checked
 * against `Phlix\Theming\ThemeTokenAllowlist` — the 53 semantic colour
 * tokens, and nothing layout-related, so a theme can recolour the UI but never
 * move it.
 *
 * ## Why only 28 of the 53 allowlisted tokens are set
 *
 * Allowlisted is not the same as *read*. 13 of the 53 tokens
 * (`--color-primary`, `--color-primary-hover`, `--color-primary-active`,
 * `--color-surface-hover`, `--color-surface-elevated`, `--color-surface-active`,
 * `--color-text-secondary`, `--color-text-subtle`, `--color-border-subtle`,
 * `--color-error-bg`, `--color-success-bg`, `--color-warning-bg`,
 * `--color-info-bg`) are the leftover `--color-*` aliases the host's S228
 * finding named dead. Shared census (sample-side measurement 2026-08-04;
 * host re-census 2026-09-05, recorded in
 * `Phlix\Theming\ThemeTokenAllowlist::LEGACY_ALIAS`). A fresh re-census
 * 2026-12-02 at `phlix-ui` origin/master `14eb7ca8` splits them ten/three,
 * not twelve/one. The method each cohort README now carries: component-only
 * — exact-form `var(--NAME)` reads in `phlix-ui`'s `src` tree
 * (`*.vue` / `*.ts` components), excluding the pin-table literals in
 * `src/pages/deadColorTokens.test.ts` (they encode the table, they do not
 * consume it), with the dev-only `src/dev/swatches.html` page listed apart
 * because it ships to no client. Ten of the thirteen have no shipped-SPA
 * read site in any form: `--color-primary-hover`, `--color-primary-active`,
 * `--color-text-subtle`, `--color-surface-hover`, `--color-surface-elevated`,
 * `--color-surface-active`, `--color-border-subtle`, `--color-success-bg`,
 * `--color-warning-bg`, `--color-info-bg`. Three gained live readers since
 * the 2026-09-05 census: `--color-text-secondary` (2026-10-30, `bd3c24a1` —
 * 8 sites in `SyncPlayPage`, `ParentalControlsPage`, admin
 * `UpdateAvailableBanner`), while the 2026-11-29 photo work (`190a6bcb`)
 * added `--color-primary` (3 shipped-SPA sites, plus the dev-only preview
 * page) and `--color-error-bg` (2 sites in `ParentalControlsPage`). All 13 stay
 * omitted on purpose. The three read ones resolve through midnight's
 * `phlix-tokens` `src/css/colors.css` `var()` indirection
 * (`--color-text-secondary: var(--text-muted)`,
 * `--color-primary: var(--accent)` style chains), not through this payload:
 * in the browser an alias follows whatever twin the payload overrides; only
 * the server wire map (`ThemeSourceRegistry::resolveTokens`) keeps the
 * omitted aliases midnight's literals — the same ship-set-not-consumed-set
 * seam the phantom-violet and spectral-dusk READMEs disclose rather than
 * smuggle. The nine `--color-*` aliases that ARE still read (`--color-bg`,
 * `--color-surface`, `--color-text`, `--color-text-muted`, `--color-border`,
 * plus the four status aliases) are kept where the corresponding modern
 * token is overridden; with the three above, 12 of the 22 aliases carry
 * live shipped-SPA readers at this pin.
 *
 * ## Resident-memory contract
 *
 * {@see providedThemes()} returns a literal array. It is called synchronously
 * on the worker thread during plugin enable, so it must not do I/O, must not
 * sleep, and must not memoise into anything that grows.
 *
 * @package Phlix\PluginSampleTheme
 * @since 1.0.0
 */
final class SampleThemePlugin implements LifecycleInterface, ThemeSourceInterface
{
    /**
     * Canonical provenance key for this source.
     *
     * The host keys the registry's provenance map on this, so re-enabling
     * REPLACES this plugin's themes instead of duplicating them, and disabling
     * removes exactly these two ids. Keep it constant across versions.
     */
    public const SOURCE_NAME = 'sample-theme';

    /**
     * Nothing to do — the host registers the themes off the `instanceof`.
     *
     * @param ContainerInterface $container The host container (unused).
     */
    public function onEnable(ContainerInterface $container): void
    {
    }

    /**
     * Nothing to do — the host deregisters this source by name on disable.
     */
    public function onDisable(): void
    {
    }

    /**
     * A theme plugin subscribes to no events.
     *
     * @return array<class-string, string|callable> Map keyed by event FQCN to
     *   a listener (method name or callable) — the host contract's shape, kept
     *   byte-faithful so a fork that DOES subscribe copies a true signature.
     *   Always empty for a theme plugin.
     */
    public function subscribedEvents(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function themeSourceName(): string
    {
        return self::SOURCE_NAME;
    }

    /**
     * @inheritDoc
     *
     * @return list<array<array-key, mixed>>
     */
    public function providedThemes(): array
    {
        return [
            [
                'id' => 'sample-dusk',
                'name' => 'Sample Dusk',
                'dark' => true,
                // A BUILT-IN base: only the SPA can resolve this one.
                'extends' => 'midnight',
                'tokens' => [
                    // Accent ramp — the six semantic tokens are how a plugin
                    // re-hues the UI. The `--amber-*` ramp they are derived
                    // from in the built-ins is theme-invariant and NOT settable.
                    // `--accent-text` is the accent hue used AS FOREGROUND —
                    // text and icons painted on `--bg`/`--surface`, so it has
                    // to clear AA body contrast (4.5:1) there. The built-ins
                    // reach for amber-500 by the same rule; #8fbcff is this
                    // theme's blue doing that job on the near-black base.
                    '--accent' => '#6ea8fe',
                    '--accent-hover' => '#8fbcff',
                    '--accent-active' => '#4d8ce0',
                    '--accent-soft' => 'rgba(110, 168, 254, 0.14)',
                    // Focus ring: an alpha OVER this theme's accent, composited
                    // by the host onto whatever ground the control sits on. The
                    // law is the 3:1 non-text floor on EVERY ground — so the
                    // alpha is re-derived for the accent's own luminance, not
                    // copied from another theme. 0.55 (nocturne's amber-derived
                    // value) measures 3.14/3.15/3.09/2.93 over bg/surface/
                    // surface-2/surface-3 here: this blue is dimmer than that
                    // amber, so the transplanted alpha fails on surface-3.
                    // 0.65 measures 3.98/3.94/3.79/3.53 — every ground clears
                    // 3:1 with headroom. Pinned by
                    // testTheFocusRingClearsThreeToOneOnEveryGround().
                    '--accent-ring' => 'rgba(110, 168, 254, 0.65)',
                    '--accent-text' => '#8fbcff',

                    // Background + elevation stack.
                    '--bg' => '#05060a',
                    '--surface' => '#0b0f18',
                    '--surface-2' => '#131a26',
                    '--surface-3' => '#1c2534',
                    '--surface-glass' => 'rgba(11, 15, 24, 0.62)',
                    '--surface-glass-strong' => 'rgba(5, 6, 10, 0.82)',

                    // Text ramp. `--text-subtle` is body ink where it is
                    // consumed — card captions and menu meta sit on the
                    // elevated panels — so it carries the ring's law one
                    // rung up: derive against EVERY ground, do not copy.
                    // The majors-era #75839a measured 5.27/4.99/4.54/4.01
                    // over bg/surface/surface-2/surface-3 — below the
                    // 4.5:1 floor where the roles actually live; the
                    // suggested one-notched #7d8ba4 still lands 4.47 on
                    // surface-3 (measure the destination, not the
                    // direction), so this ships #7f8da7 at
                    // 6.05/5.72/5.21/4.60. Pinned by
                    // testTheSubtleInkClearsWcagAaOnEveryGround().
                    '--text' => '#e6ecf5',
                    '--text-muted' => '#a3b0c2',
                    '--text-subtle' => '#7f8da7',
                    // Faintest tier — NOT decoration. Shipped phlix-ui
                    // (v0.99.27) paints placeholders in it — SyncPlayModal's
                    // input composited over the modal's --surface-2 panel,
                    // CommandPalette's transparent input straight on its
                    // --surface-2 panel — plus the Login/Signup divider and
                    // hint and the admin Logs update note on the page
                    // grounds. A law test computes 4.5:1 from these hexes on
                    // every ground it asserts; raw --surface-2 (4.17:1 here)
                    // is the one stated exclusion — the test derives why.
                    '--text-faint' => '#6e7d94',
                    // The INVERSE of `--accent-text`, and a different token:
                    // this is the ink placed ON accent fills (button labels,
                    // selected chips) — not accent-coloured text. Set the two
                    // equal and every filled button renders accent-on-accent
                    // at ≈1:1; several sibling themes in this estate shipped
                    // exactly that misread. Near-black here mirrors the
                    // built-ins' ink-on-amber.
                    '--text-on-accent' => '#05060a',

                    // Borders. Stated trade-off, not a to-do: at dusk's ink
                    // level the boundary is a 1.35:1 hairline on --bg (1.27 on
                    // --surface) — under WCAG 1.4.11's 3:1 for meaningful
                    // non-text boundaries. The compensations are deliberate:
                    // focus jumps the boundary to --accent-ring, and the
                    // high-contrast variant below measures 3.33:1 — the pair
                    // teaches that the default is a mood choice, and 3:1 is
                    // the fork's option, not an oversight. A fork lifting this
                    // value must keep the ramp STRICT: --border-subtle <
                    // --border < --border-strong (pinning test
                    // testTheBorderTiersFormAStrictLuminanceRamp) — an
                    // in-between value brighter than --border-strong inverts
                    // the hierarchy, which is why no single token here moves.
                    '--border' => '#1e2735',
                    '--border-subtle' => '#141b26',
                    '--border-strong' => '#2c3849',

                    // Atmosphere. `--grain-opacity` is the one bare number on
                    // the allowlist.
                    '--grain-opacity' => '0.04',
                    '--vignette' => 'rgba(0, 0, 0, 0.6)',
                    '--ambient' => 'rgba(110, 168, 254, 0.22)',

                    // Legacy `--color-*` aliases — ONLY the ones the shipped SPA
                    // still reads. colors.css declares each of these as
                    // `var(--modern-token)` inside every theme block, so they
                    // would in principle follow the overrides above through the
                    // cascade; they are set explicitly anyway because that is
                    // one fewer cascade assumption between a plugin author and a
                    // correct render. The thirteen dead `--color-*` aliases are
                    // omitted — see the class docblock.
                    '--color-bg' => '#05060a',
                    '--color-surface' => '#0b0f18',
                    '--color-text' => '#e6ecf5',
                    '--color-text-muted' => '#a3b0c2',
                    '--color-border' => '#1e2735',
                ],
            ],
            [
                'id' => 'sample-dusk-high-contrast',
                'name' => 'Sample Dusk (High Contrast)',
                'dark' => true,
                // A PLUGIN base: no stylesheet carries it, so the client
                // merges the chain from the LIST response.
                'extends' => 'sample-dusk',
                'tokens' => [
                    '--text' => '#ffffff',
                    '--text-muted' => '#d7deea',
                    '--text-subtle' => '#b3bfd1',
                    // The faintest tier comes along too: a raised-contrast
                    // variant that still painted its placeholders and form
                    // hints at dusk's ink would be a failed high-contrast
                    // variant. Kept below --text-subtle's luminance so the
                    // ramp survives; it clears 4.5:1 even on raw --surface-2
                    // (6.67:1), the ground dusk's own faint stops short of.
                    '--text-faint' => '#93a1b8',
                    '--border' => '#55637a',
                    '--border-strong' => '#7d8ba3',
                    // Keep the live aliases in step with the modern tokens
                    // above. A variant that raised `--text-muted` but left
                    // `--color-text-muted` at the base's value would leave the
                    // un-migrated components a shade behind the migrated ones.
                    '--color-text' => '#ffffff',
                    '--color-text-muted' => '#d7deea',
                    '--color-border' => '#55637a',
                ],
            ],
        ];
    }
}
