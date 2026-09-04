# Logos

WP Product Talk marks live here.

```
assets/
  mark.svg                 # square gradient icon (favicon, sidebar, tight badges)
  logos/
    mark-admin.svg         # admin/compact variant of the icon
    wordmark-white.svg     # full lockup for dark backgrounds (white type + colour badge)
    wordmark-dark.svg      # same file as wordmark-white (legacy filename from v1)
```

**Known gap:** there is no confirmed light-background wordmark (`wordmark.svg`) and no mono black lockup (`wordmark-mono.svg`). Until those exist, use the square mark on light paper, and the white wordmark on `surface-dark` bands. Do not invent, recolour, or stretch a substitute.

The Media Kit page (`media-kit.html`) is the outsider-facing pack. Fill `mediaKit` in `brand.json`, then run `npm run customize`.

Two rules worth keeping:

1. The wordmark names the brand; the square mark is for spaces too small for a wordmark. They are not interchangeable.
2. Never add shadows, outlines, recolours, or stretch transforms to a mark file. If a surface needs a different treatment, export a new file.
