# Chinese typography sources and delivery

Chinese headings use KingHwa Old Song v3.0 by TerryWang 王廷瑞, supplied as `/Users/mac/Downloads/京華老宋体v3.0.ttf`. Body text uses [LXGW Neo ZhiSong v1.066](https://github.com/lxgw/LxgwNeoZhiSong/releases/tag/v1.066); its [IPA license](LXGWNeoZhiSong-LICENSE.md) is bundled. The body derivatives use the distinct internal name `LuxurEatZhiSongWeb`.

`chinese/fonts.css` defines the existing `KingHwa Old Song Site` and `LuxurEat ZhiSong Site` CSS families with disjoint Unicode ranges. Common characters are grouped into small ranges; the remaining ranges cover the source fonts, including characters not yet used by current WordPress content. New content therefore does not require a font rebuild. The browser requests only the ranges needed for rendered text. Existing Spectral supplies Latin characters.

`chinese/*-heading.woff2` and `*-body.woff2` contain first-viewport glyphs for navigation, headings, actions and the cookie notice. Chinese pages preload the versioned heading and Latin subsets. Listing and other standard pages also preload the first-view body subset. On detail pages the browser requests the body subset as needed. Matching URLs let the browser reuse these files across pages.

The manifest records actual glyph coverage. Before rendering, `chinese-fonts.php` reads the current public WordPress H1 and first two paragraphs, subtracts covered glyphs, and declares only matching missing ranges early. It preloads missing heading ranges and lets CSS request body ranges on demand. This selection updates automatically after content edits, including direct article titles. The Vision page has its own compact fonts.

Every face uses `font-display:swap`. Headings and body text can render in a fallback font while the selected faces load. The complete asynchronous stylesheet supplies other characters.

The 33 MB source TTF is kept in the supplied Downloads location and Git history, rather than deployed with the web fonts. Historical standalone WOFF2 URLs remain bundled for compatibility with cached older pages; current page templates do not request them.

To regenerate, install fontTools with WOFF2 support in the maintenance environment, download the original body font from the release above, and provide current public HTML for the Chinese pages in a temporary directory. No page prose is copied into the theme; only glyph assets and delivery metadata are generated.

```sh
python3 tools/subset-chinese-fonts.py \
  --heading-source /path/to/KingHwa-OldSong-v3.ttf \
  --body-source /path/to/LXGWNeoZhiSong.ttf \
  --pages /tmp/current-public-chinese-pages
npm run check
```

Use `--critical-only` to refresh compact fonts and coverage without changing the existing complete ranges. This can use the deployed common body font as its body source; characters outside that source remain covered by the complete ranged fonts.

The generator checks actual WOFF2 glyph coverage and disjoint ranges. Native checks verify versioned preload URLs, payload limits, and ranged delivery. Original fonts are not required for normal theme builds.

After rebuilding the complete ranges, run `python3 tools/split-font-punctuation.py` to separate common punctuation from large mixed blocks. The original URLs stay available for previously cached CSS. The new rules have disjoint coverage. The CSS and the early range selector both use the same versioned files.

For optional title acceleration run `python3 tools/build-heading-subsets.py --heading-source /path/to/KingHwa-OldSong-v3.ttf --pages /tmp/current-public-chinese-pages` with public HTML snapshots. The `data-lux-heading-glyphs` attribute contains up to 32 sorted, unique missing characters. The generator also accepts older snapshots containing the font-wait script. The SHA-256 digest of the glyph set selects the compact face. Only the font files are shipped. Titles without an exact match, on hosts without mb_ord, or with missing files continue using the full ranges. Run `npm run check` after generation.
