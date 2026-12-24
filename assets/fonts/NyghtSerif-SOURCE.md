# Nyght Serif font source

- Family: Nyght Serif v0.5
- Designer: Maksym Kobuzan
- Source supplied by the project owner: `/Users/mac/Downloads/nyght-serif-main/`
- Upstream: https://github.com/maxkobuzan/nyght-serif
- License: SIL Open Font License 1.1
- Bundled web files: Regular, Regular Italic, and Bold WOFF2
- Homepage critical subset: `NyghtSerif-home-critical.woff2`

The homepage also uses `Spectral-home-critical.woff2`, a reduced first-view subset of the bundled Spectral Regular font. Both critical subsets retain the homepage's Latin text and punctuation while the full fonts remain available on inner pages.

The full SIL OFL 1.1 text is bundled as `NyghtSerif-OFL.txt`.

## English inner pages

Run `python3 tools/subset-english-fonts.py` with `fontTools[woff]` to regenerate the seven English web subsets and their `english.json` range manifest. This uses the bundled original faces. Ordinary theme builds use the generated files directly.

- `LuxDisplay-*.woff2` derives from Nyght Serif under [SIL OFL 1.1](NyghtSerif-OFL.txt).
- `LuxText-*.woff2` derives from Spectral by the Spectral Project Authors under [SIL OFL 1.1](Spectral-OFL.txt).

The subset files have distinct internal names. The page styles retain their original CSS family selectors. The browser requests the original faces for additional supported characters outside the Latin subsets.
