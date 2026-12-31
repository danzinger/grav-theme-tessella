# v1.3.0
##  12/31/2026

1. [](#new)
    * New modules: Large photo (a photo as large as the screen, with another one for phones and for the dark), Posts, Prices, Price list, Quotes and Questions.
    * Buttons in the modules, and tiles with photos, numbers and colours.
    * Photos: collect all photos below a page, filter them by topic, or show them as a row to swipe.
    * A photo on its own line in a text opens large. Two on one line stand side by side.
    * A site of its own (`mini_site: true`) can have a blog, pages, a menu, a search, a footer, colours and a CSS file of its own.
    * Photo credits: write them into the `.meta.yaml` of a photo, and the page type Photo credits lists them all.
    * `tone` and `line` in the header of a post choose the colour of its tile and the line below its title.
    * With LangSwitcher, the menu has a list of languages.
1. [](#improved)
    * All new modules and fields have forms in Grav Admin.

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
