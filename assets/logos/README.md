# Logos

WP Product Talk marks live here.

```
assets/
  mark.svg                      # Icon (favicon, sidebar, tight badges)
  logos/
    icon.png                    # Icon, ~1750px
    icon-purple.png             # Icon on simply purple, ~1750px
    icon-alternate.svg          # Alternate Icon (second treatment, not the default)
    icon-alternate.png          # Alternate Icon, ~1750px
    icon-alternate-dark.png     # Alternate Icon on eggplant, ~1750px
    icon-avatar.svg             # Avatar (icon on a dark plate)
    icon-avatar.png             # Avatar, 1408px
    wordmark-white.svg          # full lockup for dark backgrounds (white type + colour badge)
    wordmark-white.png          # same lockup, 1076px wide
    wordmark-dark.svg           # same file as wordmark-white (legacy filename from v1)
```

PNGs are the existing brand-pack exports, not new rasters. Icon files sit around 1750px. The avatar is 1408px. The wordmark is 1076px wide. Larger print files (7000px+ lockups, 8000px “2000x” sheets) stay out of this kit.

**Known gap:** there is no confirmed light-background wordmark (`wordmark.svg`) and no mono black lockup (`wordmark-mono.svg`) at a usable size. Until those exist, use the icon on light paper, and the white wordmark on `surface-dark` bands. Do not invent, recolour, or stretch a substitute.

The Media Kit page (`media-kit.html`) is the outsider-facing pack. Fill `mediaKit` in `brand.json`, then run `npm run customize`.

Two rules worth keeping:

1. The wordmark names the brand; the icon is for spaces too small for a wordmark. They are not interchangeable. The alternate icon is a second treatment, not a substitute for the icon. The avatar is the icon on a plate, for square crops.
2. Never add shadows, outlines, recolours, or stretch transforms to a mark file. If a surface needs a different treatment, export a new file.
