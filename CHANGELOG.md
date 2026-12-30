# v1.2.1
##  12/31/2026

1. [](#bugfix)
    * "Add example content" in the theme settings did nothing. It adds the pages and photos now.
    * The header works in Grav 2 with the Twig 3 compatibility switched off.

# v1.2.0
## 12/26/2026

1. [](#new)
    * Added `mini_site: true` page option so modular pages and sub-sections can act as standalone websites with their own brand name, anchor navigation, and clean footer.
    * Added `scheme: other` (inverted dark/light) option in theme settings and per-page frontmatter (`look`, `other`, `auto`) with accurate pre-paint `theme-color` and `color-scheme`.

# v1.1.0
## 12/25/2026

1. [](#new)
    * Added Header style (Mosaic band or Clean typography) and Navigation bar (Links at the top or Menu button only) settings.
    * Added a non-destructive "Add example content" toggle in Grav Admin so UI installers can load sample pages and photos with one click.
1. [](#improved)
    * Recursive navigation tree and drawer dialog support arbitrarily nested documentation and page structures.
    * Added mobile browser color-scheme, dynamic theme-color synced with the light/dark toggle, accent-color, and safe-area insets.
    * Added Manual Installation instructions to README.

# v1.0.0
## 12/24/2026

1. [](#new)
    * First release
