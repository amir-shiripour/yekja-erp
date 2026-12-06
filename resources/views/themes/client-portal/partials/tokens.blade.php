@php
    $portalCfg = app(\Modules\Clients\App\Services\ClientPortalConfigService::class);
    $portalAppearance = $portalCfg->appearance();
    $portalBranding = $portalCfg->branding();
@endphp
<style>
    :root{
        /* Theme colour: configured via ClientPortalConfigService (Settings -> Client Portal) */
        --portal-brand: {{ $portalAppearance['brand_css_value'] }};
        --portal-primary: oklch(from var(--portal-brand) min(l, .45) c h);                  /* fills with white text */
        --portal-primary-strong: oklch(from var(--portal-brand) calc(min(l, .45) - .08) c h); /* hover */
        --portal-tint: oklch(from var(--portal-brand) .95 min(c, .045) h);                  /* soft highlight bg */
        --portal-tint-ink: oklch(from var(--portal-brand) .42 min(c, .16) h);               /* text/icons on tint */
        /* fixed decoration: icon bubbles of the dashboard tiles and cards (not theme colours) */
        --color-bg: lab(96.5432% -.0000596046 0);
        --surface-secondary: lab(94.4672% .129223 -.473213);
        --surface-tertiary: lab(92.7156% .129253 -.473213);
        --portal-accent: #ffe9b4;
        --portal-field: color-mix(in srgb, currentColor 10%, transparent);
        /* pastel tints, each with a text color that keeps 4.5:1 on it */
        --portal-lavender: #e9e3ff;  --portal-lavender-ink: #5b3fd6;
        --portal-lime: #DDF4E8;      --portal-lime-ink: #3f6b12;
        --portal-sky: #dcecff;       --portal-sky-ink: #1d5fbf;
        --portal-peach: #ffe3d6;     --portal-peach-ink: #a63f17;
        --portal-accent-ink: #7a5300;
        /* status badges (bg-*-100 + text-*-700, written by the team) get softer pastel backgrounds on portal pages only.
           Same hues, lower chroma; the -700 text stays, so contrast only gets better */
        --color-emerald-100: oklch(94.7% 0.029 163.2);
        --color-amber-100: oklch(96.1% 0.039 86.1);
        --color-orange-100: oklch(95.4% .035 60);
        --color-red-100:  oklch(93.8% 0.026 17.6);
        --color-rose-100: oklch(95.5% .022 13);
        --color-blue-100: oklch(95.5% .022 255);
        --color-indigo-100: oklch(95.4% 0.005 258.3);
        --color-purple-100: oklch(95.5% .024 307);
        --portal-radius: {{ (int) ($portalAppearance['radius'] ?? 28) }}px;
        --portal-shadow: 0 2px 4px rgb(0 0 0 / .04), 0 1px 2px rgb(0 0 0 / .06), 0 0 1px rgb(0 0 0 / .06);
        --portal-on-primary: #fff;                                                           /* text/icons on primary fills */
        --default: lab(93.0314% .0993609 -.364041);
    }
    /* Dark mode (html.dark, set by the shell only on pages marked dark-ready). Same brand hue, flipped lightness:
       the primary becomes a LIGHT fill with dark text (so it stays the brightest thing on screen), tints become deep.
       Status hues are remapped here, so bg-*-50/100 + text-*-600/700 badges and alerts work without dark: classes.
       Neutrals use dark: classes in markup: bg-white → gray-900 (cards), bg-gray-50 / bg-gray-100 → gray-800 (blocks, fields),
       hover → gray-700, text-gray-900 → gray-100, 700 → gray-300, 500/600 → gray-400 */
    :root.dark{
        color-scheme: dark;
        /* neutral greys (HeroUI dark): Tailwind's gray is blue-tinted, so on dark pages every gray-* is remapped to zero-chroma values */
        --color-gray-950: lab(1.54547% .178337 -.64671);  /* page */
        --color-gray-900: lab(8.34178% .607349 -2.12998);  /* cards, sheets */
        --color-gray-800: lab(13.7794% .374213 -1.34113);  /* fields, inner blocks */
        --color-gray-700: lab(15.5629% -.291005 -.84582);  --color-gray-600: lab(77% .5 -1.8);  --color-gray-500: lab(65.6464% 1.53497 -5.42429); /* 600: secondary text (lighter = more contrast on dark); 500: HeroUI --muted */  --color-gray-400: #a1a1aa;
        --color-gray-300: #d4d4d8;  --color-gray-200: #e4e4e7;  --color-gray-100: #f4f4f5;  --color-gray-50: #fafafa;
        --portal-primary: oklch(from var(--portal-brand) max(l, .88) min(c, .09) h);
        --portal-primary-strong: oklch(from var(--portal-brand) max(l, .80) min(c, .09) h);
        --portal-on-primary: oklch(.2 0 0);
        --portal-tint: oklch(from var(--portal-brand) .32 min(c, .05) h);
        --portal-tint-ink: oklch(from var(--portal-brand) .88 min(c, .1) h);
        --portal-shadow: 0 0 0 1px rgb(255 255 255 / .06);
        --portal-accent: #4a3a12; --portal-accent-ink: #ffdf9a;
        --color-emerald-50: oklch(27% .04 163);  --color-emerald-100: oklch(31% .05 163);
        --color-emerald-500: oklch(76.5% .177 163.2); --color-emerald-600: oklch(76.5% .177 163.2); --color-emerald-700: oklch(84.5% .143 165); --color-emerald-800: oklch(84.5% .143 165);
        --color-amber-50: oklch(28% .04 80);     --color-amber-100: oklch(32% .05 80);
        --color-amber-500: oklch(82.8% .189 84.4); --color-amber-600: oklch(82.8% .189 84.4); --color-amber-700: oklch(87.9% .169 91.6); --color-amber-800: oklch(87.9% .169 91.6);
        --color-rose-50: oklch(27% .045 13);     --color-rose-100: oklch(31% .055 13);
        --color-rose-500: oklch(71.2% .194 13.4); --color-rose-600: oklch(71.2% .194 13.4); --color-rose-700: oklch(81% .117 11.6); --color-rose-800: oklch(81% .117 11.6);
        --color-red-50: oklch(27% .045 20);      --color-red-100: oklch(31% .055 20);
        --color-red-500: oklch(70.4% .191 22.2); --color-red-600: oklch(70.4% .191 22.2); --color-red-700: oklch(80.8% .114 19.6);
        --color-blue-50: oklch(27% .045 255);    --color-blue-100: oklch(31% .055 255);
        --color-blue-600: oklch(70.7% .165 254.6); --color-blue-700: oklch(80.9% .105 251.8); --color-blue-800: oklch(80.9% .105 251.8);
        --color-orange-50: oklch(28% .045 50);   --color-orange-100: oklch(32% .055 50);
        --color-orange-600: oklch(75% .183 55.9); --color-orange-700: oklch(83.7% .128 66.3); --color-orange-800: oklch(83.7% .128 66.3);
        --color-indigo-100: oklch(31% .05 277);  --color-indigo-600: oklch(67.3% .182 276.9); --color-indigo-700: oklch(78.5% .115 274.7);
        --default-dark: lab(15.7305% .613764 -2.16959);
        --segment-dark: lab(29.8929% 1.02498 -3.61326);
    }
    @supports not (color: oklch(from red l c h)) {
        :root.dark{ --portal-primary: #e4e4e7; --portal-primary-strong: #d4d4d8; --portal-tint: #2e2e33; --portal-tint-ink: #e4e4e7; }
    }
    /* browsers without relative colours (Safari < 18, Firefox < 128): today's fixed values */
    @supports not (color: oklch(from red l c h)) {
        :root{ --portal-primary: #252526; --portal-primary-strong: #0e0e0f; --portal-tint: #f0f0f2; --portal-tint-ink: #4a4a55; }
    }
    html{font-variation-settings:normal}
    /* Type scale, portal pages only, through Tailwind's own variables (so every text-* / font-* class follows).
       Weights: 500 minimum, 600 maximum (medium = 500, semibold/bold/extrabold/black = 600).
       Sizes: phones small (11-12px text, 13-14px headings); desktop close to Tailwind's defaults, big headings a bit tighter */
    :root{
        --font-weight-normal: 500; --font-weight-medium: 500; --font-weight-semibold: 600;
        --font-weight-bold: 600;   --font-weight-extrabold: 600; --font-weight-black: 600;
        /*--text-xs: 11px; --text-sm: 12px; --text-base: 13px; --text-lg: 15px;*/
        /*--text-xl: 16px; --text-2xl: 18px; --text-3xl: 20px; --text-4xl: 22px;*/
    }
    @media (min-width: 1024px) {
        :root{
            --text-xs: 12px; --text-sm: 14px; --text-base: 16px; --text-lg: 17px;
            --text-xl: 18px; --text-2xl: 20px; --text-3xl: 24px; --text-4xl: 28px;
        }
    }
    body{font-weight: 500}
    /* iOS zooms into any field under 16px when it gets focus */
    @media (max-width: 1023.98px) { input, select, textarea { font-size: 16px; } }
    @if(!empty($portalBranding['custom_css']))
        {!! $portalBranding['custom_css'] !!}
    @endif
</style>
