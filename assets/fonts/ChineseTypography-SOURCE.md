# Chinese typography sources and delivery

Chinese headings use KingHwa Old Song v3.0 by TerryWang 王廷瑞, supplied as `/Users/mac/Downloads/京華老宋体v3.0.ttf`. Body text uses [LXGW Neo ZhiSong v1.066](https://github.com/lxgw/LxgwNeoZhiSong/releases/tag/v1.066); its [IPA license](LXGWNeoZhiSong-LICENSE.md) is bundled. The body derivatives use the distinct internal name `LuxurEatZhiSongWeb`.

`chinese/fonts.css` defines the existing `KingHwa Old Song Site` and `LuxurEat ZhiSong Site` CSS families with disjoint Unicode ranges. Common characters are grouped into small ranges; the remaining ranges cover the source fonts, including characters not yet used by current WordPress content. New content therefore does not require a font rebuild. The browser requests only the ranges needed for rendered text. Existing Spectral supplies Latin characters.

`chinese/*-heading.woff2` and `*-body.woff2` contain first-viewport glyphs. `chinese-fonts.php` embeds these small faces in Chinese page heads, avoiding separate font requests for the first screen. The first-view subsets include navigation, hero actions and the cookie notice. A small Latin subset is also embedded. The manifest records actual glyph coverage. Before rendering, `chinese-fonts.php` reads the current WordPress H1 and first two paragraphs, subtracts covered glyphs, and declares only matching missing ranges early. Missing heading ranges are also preloaded; body ranges follow normal CSS demand. This selection updates automatically after content edits, including direct article titles, and respects unavailable content. The Vision page has its own compact fonts.

Every face retains `font-display:swap`. Only Chinese H1 elements get a font readiness gate capped at 250 ms; body text, images and English are never hidden by this gate. Failure, timeout, or missing Font Loading API releases or bypasses it. Other characters continue through the complete asynchronously loaded stylesheet. A slow cold connection can still briefly show fallback text after the cap; the page never waits indefinitely for a font.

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

The generator checks actual WOFF2 glyph coverage and disjoint ranges. Native checks verify inline first-view faces, payload limits, and ranged delivery. Original fonts are not required for normal theme builds.

After rebuilding the complete ranges, run `python3 tools/split-font-punctuation.py` to separate common punctuation from large mixed blocks. The original URLs stay available for previously cached CSS. The new rules have disjoint coverage. The CSS and the early range selector both use the same versioned files.

For optional title acceleration run `python3 tools/build-heading-subsets.py --heading-source /path/to/KingHwa-OldSong-v3.ttf --pages /tmp/current-public-chinese-pages` with public HTML snapshots containing the font-wait script. A compact face is selected by the SHA-256 digest of sorted unique missing characters. Only the font files are shipped. Titles without an exact match, on hosts without mb_ord, or with missing files continue using the full ranges. Run `npm run check` after generation.
