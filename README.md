# Tessella

Tessella is a Grav theme for blogs, journals and photos. Every title draws its own mosaic, so a page without a photo has a picture too.

[Demo](https://demo.matthiasdanzinger.at/tessella-grav)

## Installation

### GPM Installation (Preferred)

```bash
bin/gpm install tessella
```

`bin/gpm` offers to install the demo pages as well.

### Manual Installation

Download the latest release ZIP, extract it to `user/themes/tessella`, and set `theme: tessella` in `user/config/system.yaml`. From Grav Admin, toggle **Add example content** under *Themes → Tessella* to load the sample pages without overwriting existing folders.

## Pages

| Type | |
|---|---|
| Item | A post. The newest ones are on the first page. |
| Blog | The posts below it. |
| Photos | An album of the photos added to the page. |
| Default | Text. With *Every heading is a tile*, as on the first page. |
| Modular | Hero, features, text, gallery. |

The first photo of a page is its picture. *Tessella → Photo* chooses another one.

## Settings

*Themes → Tessella*, or `user/config/themes/tessella.yaml`:

```yaml
look: lisbon      # marrakesh, vienna, kyoto, palermo, oaxaca, copenhagen, miami, reykjavik, zurich
seed: 0           # another number, other tiles
scheme: look      # auto: light or dark like the visitor's device
layout: mosaic    # cards, list
colors:           # base, contrast, 1, 2, 3, 4
  1: '#1746c9'
footer: ''        # Markdown
credit: true
```

`look: kyoto` in the header of a page gives that page a look of its own.

SimpleSearch, LangSwitcher, Form and Login are styled.

## Licence

MIT. Fonts: SIL Open Font License, see `fonts`. Demo photos: CC0, see `_demo/PHOTOS.md`.
