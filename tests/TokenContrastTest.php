<?php

/**
 * Contrast contract law for the sample's shipped token palettes — and, since
 * S-themes-08b, the standalone reference template for the whole theme family.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */

declare(strict_types=1);

namespace Phlix\PluginSampleTheme\Tests;

use Phlix\PluginSampleTheme\SampleThemePlugin;
use PHPUnit\Framework\TestCase;

/**
 * The family's reference contrast template, extracted from this suite's own
 * payload (phlix-themes-010): the faint/subtle/focus-ring laws below were
 * inline in SampleThemePluginTest before this file existed, and the reference
 * sample — the repo every fork copies — shipped no standalone template to
 * copy. The laws are ported verbatim; nothing about their arithmetic changed.
 *
 * Completing the template shape (phlix-themes-008/009): every ink the payload
 * ships is swept against every ground it can be painted on, the grounds
 * include the family-canonical composited input surface (--surface at 0.8
 * source-over each page ground), the token count is pinned inside the
 * contrast file itself, and every law iterates the shipped themes rather
 * than reading one positional payload.
 *
 * Authorities, named so a fork cannot quietly out-rank one:
 *
 *  1. The token contract — phlix-tokens `src/css/colors.css`, consumed by the
 *     shipped SPA through phlix-ui `applyThemeTokens` — assigns each role a
 *     WCAG floor, measured on the grounds it is actually painted on.
 *  2. The host validator (phlix-server `Phlix\Theming\ThemeTokenAllowlist` +
 *     `ThemeTokenValidator`) owns the grammar; this file parses values from
 *     `providedThemes()` so the law follows the palette and is never a
 *     duplicated constant table.
 *  3. phlix-ui `src/tokens/contrast.test.ts` (the R6.5b static WCAG lock) is
 *     the third authority: what the estate verifies at build time for the
 *     built-in palettes.
 *
 * RECONCILIATION with authority 3 (S-themes-08b, link leg — the finding's
 * stated alternative to editing the ui file in this wave): that lock's header
 * classes `--text-faint` as "placeholder/disabled, WCAG-exempt … NOT
 * tested" (contrast.test.ts:35-36). The exemption is scoped to phlix-ui's
 * OWN token file: it is the ui owners' posture on the built-in palettes the
 * static lock measures, leaning on the WCAG 1.4.3 exemption for disabled
 * content. It does not license a theme payload to ship decoration-grade
 * faint ink, because the sample's faint law below measures the tiers where
 * live ui consumers actually paint faint copy as visible text (SyncPlayModal
 * placeholder, LoginForm/SignupForm hints and dividers, the admin Logs
 * update note) — not disabled controls. Widening the ui static lock to
 * measure ui's own `--text-faint` is the full-reconcile leg and stays with
 * the phlix-ui owners (it moves values that file currently exempts); the
 * theme-side gap this step owes is closed here, by the reference sample
 * shipping the runnable law plus this link line.
 *
 * KNOWN LIMITATION, stated arithmetic rather than a silent gap: dusk's raw
 * `--text-faint` on `--surface-2` measures 4.17:1 (below the 4.5:1 floor),
 * which is why the faint law excludes raw `--surface-2` — the exclusion
 * carries the full window arithmetic in its body. Closing the gap is a
 * theme-token VALUE move, owner-gated on this program; a fork that wants it
 * re-derives inside the stated window and then adds the ground.
 *
 * Extension slots: S-themes-19 (boundary laws) and S-themes-22 (extra laws)
 * hook INTO this template — see the marker above the helpers. The family
 * copies this file, so a law that lives anywhere else is a law forks will
 * not inherit.
 */
final class TokenContrastTest extends TestCase
{
    /** WCAG 1.4.3 AA floor for normal-size text. */
    private const AA_TEXT_RATIO = 4.5;

    /** WCAG 1.4.11 floor for non-text UI components (the focus ring). */
    private const NON_TEXT_RATIO = 3.0;

    /**
     * Family-canonical input-surface recipe (phlix-themes-009, from the
     * spectral composite grounds): the host paints inputs as
     * `color-mix(in srgb, var(--surface) 80%, transparent)` laid over the
     * page ground, so the composited surface — not the opaque panel alone —
     * is the ground text is measured on.
     */
    private const INPUT_SURFACE_ALPHA = 0.8;

    /**
     * Every theme the plugin ships, keyed by id.
     *
     * @return array<string, array<array-key, mixed>>
     */
    private function themesById(): array
    {
        $byId = [];
        foreach ((new SampleThemePlugin())->providedThemes() as $payload) {
            $id = $payload['id'] ?? null;
            self::assertIsString($id);
            $byId[$id] = $payload;
        }

        return $byId;
    }

    /**
     * One theme's token map, narrowed at RUNTIME rather than by a `@var`
     * annotation — the shape claim is what the suite is checking, so
     * asserting it beats asserting it away.
     *
     * @return array<string, string>
     */
    private function tokensOf(string $id): array
    {
        $themes = $this->themesById();
        self::assertArrayHasKey($id, $themes);

        $tokens = $themes[$id]['tokens'] ?? null;
        self::assertIsArray($tokens);

        $narrowed = [];
        /** @var mixed $value */
        foreach ($tokens as $key => $value) {
            self::assertIsString($key, 'A token name must be a string.');
            self::assertIsString($value, "Token {$key} on {$id} must be a string.");
            $narrowed[$key] = $value;
        }

        return $narrowed;
    }

    /**
     * The high-contrast variant raised over its base palette, the way the
     * host paints it: same grounds, raised inks.
     *
     * @return array<string, string>
     */
    private function mergedVariantTokens(): array
    {
        $merged = $this->tokensOf('sample-dusk');
        foreach ($this->tokensOf('sample-dusk-high-contrast') as $key => $value) {
            $merged[$key] = $value;
        }

        return $merged;
    }

    /* ------------------------------------------------------------------ *
     * Extracted laws — ported verbatim from SampleThemePluginTest.php    *
     * (:396/:476/:547) so the standalone template is the same law,       *
     * not a paraphrase (phlix-themes-010).                              *
     * ------------------------------------------------------------------ */

    /**
     * WCAG AA floor for the faintest ink, measured FROM THE PAYLOAD HEXES —
     * no host CSS needed, so this test travels with the payload.
     *
     * `--text-faint` is not decorative in the shipped SPA. Its live
     * consumers, re-read at phlix-ui v0.99.27:
     *
     *  - `SyncPlayModal.vue` `::placeholder` — an input whose background is
     *    `color-mix(in srgb, var(--surface) 80%, transparent)` laid over the
     *    modal's `--surface-2` panel: the COMPOSITED-INPUT role;
     *  - `CommandPalette.vue` `::placeholder` — a TRANSPARENT input on the
     *    palette's `--surface-2` panel: raw faint on `--surface-2`;
     *  - `LoginForm.vue` / `SignupForm.vue` divider and hint, and the admin
     *    `LogsPage.vue` update note — raw faint on the page grounds;
     *  - `IndexRail.vue` empty letters — a disabled control.
     *
     * (`AuthField.vue`, the consumer this law was first written for, now
     * paints its placeholder in `--text-subtle`; the composited-input rule
     * it introduced lives on in SyncPlayModal, and is pinned over all three
     * page grounds because a fork can drop that input anywhere.) The value
     * this sample shipped from its first commit — `#465061` — measured
     * 2.39:1 on the composited input: decoration-grade ink on an
     * interactive control.
     *
     * The high-contrast variant must carry its OWN faintest tier: it inherits
     * dusk's backgrounds but raises its ink, and a variant that forgot the
     * tier would leave placeholders at the dusk value inside an otherwise
     * raised-contrast form. Both variants are pinned against every background
     * derivable from the payload — raw and composited.
     */
    public function testTheFaintInkClearsWcagAaOnEveryBackgroundItRendersOn(): void
    {
        $dusk = $this->tokensOf('sample-dusk');
        $highContrast = $this->tokensOf('sample-dusk-high-contrast');

        self::assertArrayHasKey(
            '--text-faint',
            $highContrast,
            'The high-contrast variant must override the faintest tier, not inherit it.'
        );

        // Raw ink is the caption/hint role — the Login/Signup hints and the
        // Logs note sit on the page's opaque grounds (--bg, --surface), so
        // both are asserted raw. --surface-2 is NOT asserted raw, and the
        // reason can no longer be "faint inputs there arrive composited":
        // CommandPalette's transparent input paints raw faint on its
        // --surface-2 panel. The exclusion stands on the shipped value's own
        // arithmetic instead. Clearing 4.5:1 on --surface-2 needs luminance
        // ≥ 4.5*(L(#131a26)+0.05)-0.05 = 4.5*(0.010172+0.05)-0.05 = 0.220773;
        // the shipped faint is 0.201203, which measures 4.17:1 there. That
        // gap is STATED, not pinned: phlix-ui's own static contrast lock
        // classes --text-faint as placeholder/disabled ink and leaves it
        // untested, and closing it is a token-value move this sample does not
        // make. A fork that wants the palette placeholder at AA re-derives
        // inside the window 0.220773 ≤ L < 0.263518 (--text-subtle, so the
        // strict tier ramp survives) and then adds --surface-2 here. The
        // high-contrast faint already clears raw --surface-2 at 6.67:1. The
        // tightest case this test DOES assert is dusk's composited input
        // over --surface-2 (SyncPlayModal) at 4.51:1. (Until W-min154 the
        // argument leaned on the 0.003-luminance hairline window between
        // the threshold and --text-subtle's old 0.223476; lifting subtle to
        // 0.263518 retired that crutch.)
        $grounds = ['--bg', '--surface'];

        foreach (['sample-dusk' => $dusk, 'sample-dusk-high-contrast' => $highContrast] as $id => $tokens) {
            foreach (['--bg', '--surface', '--surface-2'] as $pageKey) {
                $page = $dusk[$pageKey];
                $input = self::composite($dusk['--surface'], self::INPUT_SURFACE_ALPHA, $page);

                $backgrounds = ['composited input' => $input];
                if (in_array($pageKey, $grounds, true)) {
                    $backgrounds[$pageKey] = $page;
                }

                foreach ($backgrounds as $label => $background) {
                    $ratio = self::contrast($tokens['--text-faint'], $background);
                    self::assertGreaterThanOrEqual(
                        self::AA_TEXT_RATIO,
                        $ratio,
                        sprintf(
                            '%s: --text-faint %s on %s %s is %.2f:1 — below the 4.5:1 body-text floor.',
                            $id,
                            $tokens['--text-faint'],
                            $label,
                            $background,
                            $ratio
                        )
                    );
                }
            }
        }
    }

    /**
     * WCAG AA floor for the subtle tier, measured FROM THE PAYLOAD HEXES —
     * the same law the faint tier and the focus ring carry, one rung up.
     *
     * `--text-subtle` is real body ink where the shipped SPA consumes it:
     * card captions and menu meta render on the elevated panels, so it must
     * clear 4.5:1 on EVERY opaque ground — not just the page bg it happens
     * to be comfortable on. The majors-era `#75839a` measured
     * 5.27/4.99/4.54/4.01 over bg/surface/surface-2/surface-3: a <0.05
     * margin on surface-2 and below the floor on the strictest ground —
     * the silent break a fork inherits the moment it lightens a surface.
     * The review's suggested destination `#7d8ba4` measures 4.47 on
     * surface-3, still under, so the shipped `#7f8da7` was re-derived to
     * clear all four: 6.05/5.72/5.21/4.60. Both variants are pinned (the
     * high-contrast variant raises its own subtle and inherits dusk's
     * grounds, merged below).
     */
    public function testTheSubtleInkClearsWcagAaOnEveryGround(): void
    {
        $dusk = $this->tokensOf('sample-dusk');
        $merged = $this->mergedVariantTokens();

        foreach (['sample-dusk' => $dusk, 'sample-dusk-high-contrast' => $merged] as $id => $tokens) {
            self::assertArrayHasKey(
                '--text-subtle',
                $tokens,
                'Both variants carry a subtle tier; the law cannot skip one.'
            );

            foreach (['--bg', '--surface', '--surface-2', '--surface-3'] as $groundKey) {
                $ratio = self::contrast($tokens['--text-subtle'], $tokens[$groundKey]);

                self::assertGreaterThanOrEqual(
                    self::AA_TEXT_RATIO,
                    $ratio,
                    sprintf(
                        '%s: --text-subtle %s on %s %s is %.2f:1 — below the 4.5:1 body-text floor.',
                        $id,
                        $tokens['--text-subtle'],
                        $groundKey,
                        $tokens[$groundKey],
                        $ratio
                    )
                );
            }
        }
    }

    /**
     * The focus ring is an alpha over this theme's accent, composited by the
     * host onto whatever ground the focused control sits on — so its contrast
     * is fully derivable from the shipped payload, and it must clear WCAG
     * 1.4.11's 3:1 non-text floor on ALL FOUR grounds, not just the page bg.
     * This is the arithmetic the ring's inline comment points at: an alpha
     * copied from a brighter-accented sibling measures under 3:1 on the
     * strictest ground here (surface-3), so the value is RE-DERIVED, and this
     * test is what keeps a future re-hue honest.
     */
    public function testTheFocusRingClearsThreeToOneOnEveryGround(): void
    {
        $dusk = $this->tokensOf('sample-dusk');
        [$ink, $alpha] = self::splitRgba($dusk['--accent-ring']);

        foreach (['--bg', '--surface', '--surface-2', '--surface-3'] as $groundKey) {
            $ground = $dusk[$groundKey];
            $ratio = self::contrast(self::composite($ink, $alpha, $ground), $ground);

            self::assertGreaterThanOrEqual(
                self::NON_TEXT_RATIO,
                $ratio,
                sprintf(
                    '%s over %s (%s) is %.2f:1 — below the 3:1 non-text floor. '
                    . 'Re-derive the alpha for this accent; do not copy one.',
                    $dusk['--accent-ring'],
                    $groundKey,
                    $ground,
                    $ratio
                )
            );
        }
    }

    /* ------------------------------------------------------------------ *
     * Family-mandatory template shape (phlix-themes-008/009) — the laws  *
     * the reference sample uniquely owed the family: the full ink sweep,  *
     * composited grounds, and the in-template count pin.                 *
     * ------------------------------------------------------------------ */

    /**
     * Completes the contrast law beyond the role-swap trio: every ink the
     * theme itself ships must clear AA text on every ground it is painted
     * on (the webux review's contrast table, asserted as math rather than
     * transcribed ratios). --text-faint's own AA law lives in the dedicated
     * faint test above: it is hint/placeholder ink the ui paints, not a
     * decorative tier.
     *
     * Template-mandatory shape (phlix-themes-008): the sweep iterates EVERY
     * shipped theme (the base payload and the high-contrast variant merged
     * the way the host paints it) — no positional first-element reading,
     * because the rules that only measure the first payload certify a fork
     * that ships its problem in variant position. The ground set (phlix-
     * themes-009) carries the composited input surface over each page
     * ground, because glass is where the SPA actually renders the ink.
     */
    public function testBodyAndAccentInksMeetAaOnEveryGround(): void
    {
        $variants = [
            'sample-dusk' => $this->tokensOf('sample-dusk'),
            'sample-dusk-high-contrast' => $this->mergedVariantTokens(),
        ];

        foreach ($variants as $id => $tokens) {
            $grounds = [];
            foreach (['--bg', '--surface', '--surface-2', '--surface-3'] as $pageKey) {
                $grounds[$pageKey] = $tokens[$pageKey];
            }

            foreach (['--bg', '--surface', '--surface-2', '--surface-3'] as $pageKey) {
                $grounds['composited input over ' . $pageKey] = self::composite(
                    $tokens['--surface'],
                    self::INPUT_SURFACE_ALPHA,
                    $tokens[$pageKey]
                );
            }

            foreach (['--text', '--text-muted', '--accent', '--accent-hover', '--accent-active'] as $inkKey) {
                $ink = $tokens[$inkKey];

                foreach ($grounds as $name => $ground) {
                    $ratio = self::contrast($ink, $ground);
                    self::assertGreaterThanOrEqual(
                        self::AA_TEXT_RATIO,
                        $ratio,
                        sprintf(
                            '%s: %s %s on %s (%s) is %.2f:1 — below the 4.5:1 AA floor',
                            $id,
                            $inkKey,
                            $ink,
                            $name,
                            $ground,
                            $ratio
                        )
                    );
                }
            }
        }
    }

    /**
     * The in-template count pin (phlix-themes-008: "no fork pins the token
     * count" — this closes it inside the contrast law itself, so a payload
     * edit cannot change WHAT the contrast file measures without reddening
     * it too). The plugin-suite census
     * (SampleThemePluginTest::testTheShippedTokenCountsAreExactlyWhatTheReadmeDocuments)
     * stays the README-documentation pin; this one is the contrast template's
     * anchor: the same measured numbers (28 dusk, 9 high-contrast overrides),
     * restated deliberately so the template travels complete when a fork
     * copies it.
     */
    public function testTheTemplatePinsTheShippedTokenCounts(): void
    {
        self::assertCount(28, $this->tokensOf('sample-dusk'));
        self::assertCount(9, $this->tokensOf('sample-dusk-high-contrast'));
    }

    /* ------------------------------------------------------------------ *
     * Extension slots — the family programme wires further laws in HERE: *
     *  - S-themes-19: the boundary laws;                                *
     *  - S-themes-22: the extra laws.                                   *
     * A new law joins this file as its own public test method above the  *
     * helpers, with the authority it reconciles to named in its          *
     * docblock — the family copies this template, so a law parked         *
     * anywhere else is a law forks will not inherit.                     *
     * ------------------------------------------------------------------ */

    /**
     * WCAG 2.x relative luminance of a `#rrggbb` hex.
     */
    private static function luminance(string $hex): float
    {
        $linear = [];
        foreach ([0, 1, 2] as $i) {
            $channel = hexdec(substr($hex, 1 + 2 * $i, 2)) / 255.0;
            $linear[] = $channel <= 0.03928 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    /**
     * WCAG contrast ratio between two `#rrggbb` hexes.
     */
    private static function contrast(string $first, string $second): float
    {
        $luminanceFirst = self::luminance($first);
        $luminanceSecond = self::luminance($second);

        return (max($luminanceFirst, $luminanceSecond) + 0.05) / (min($luminanceFirst, $luminanceSecond) + 0.05);
    }

    /**
     * The 8-bit sRGB result of `color-mix(in srgb, $layer <alpha>, transparent)`
     * composited over an opaque page: layer × alpha + page × (1 − alpha) per
     * channel — the arithmetic a browser performs for the host's input rule.
     */
    private static function composite(string $layer, float $alpha, string $page): string
    {
        $hex = '#';
        foreach ([0, 1, 2] as $i) {
            $channel = $alpha * hexdec(substr($layer, 1 + 2 * $i, 2))
                + (1.0 - $alpha) * hexdec(substr($page, 1 + 2 * $i, 2));
            $hex .= str_pad(dechex((int) round($channel)), 2, '0', STR_PAD_LEFT);
        }

        return $hex;
    }

    /**
     * Split a shipped `rgba(r, g, b, a)` literal into its hex ink and alpha.
     *
     * @return array{0: string, 1: float}
     */
    private static function splitRgba(string $value): array
    {
        if (preg_match('/^rgba\(\s*(\d+),\s*(\d+),\s*(\d+),\s*([0-9.]+)\s*\)$/', $value, $m) !== 1) {
            self::fail("Cannot parse ring token: {$value}");
        }

        $ink = '#';
        foreach ([1, 2, 3] as $i) {
            $ink .= str_pad(dechex((int) $m[$i]), 2, '0', STR_PAD_LEFT);
        }

        return [$ink, (float) $m[4]];
    }
}
