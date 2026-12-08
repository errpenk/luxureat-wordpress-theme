# Chinese typography sources and delivery

Chinese headings use KingHwa Old Song v3.0 by TerryWang 王廷瑞, supplied as `/Users/mac/Downloads/京華老宋体v3.0.ttf`. Body text uses [LXGW Neo ZhiSong v1.066](https://github.com/lxgw/LxgwNeoZhiSong/releases/tag/v1.066); its [IPA license](LXGWNeoZhiSong-LICENSE.md) is bundled. The body derivatives use the distinct internal name `LuxurEatZhiSongWeb`.

`chinese/fonts.css` defines the existing `KingHwa Old Song Site` and `LuxurEat ZhiSong Site` CSS families with disjoint Unicode ranges. Common characters are grouped into small ranges; the remaining ranges cover the source fonts, including characters not yet used by current WordPress content. New content therefore does not require a font rebuild. The browser requests only the ranges needed for rendered text. Existing Spectral supplies Latin characters.

`chinese/*-heading.woff2` and `*-body.woff2` contain first-viewport glyphs. `chinese-fonts.php` embeds these small faces in Chinese page heads, avoiding separate font requests for the first screen. The first-view subsets include navigation, hero actions and the cookie notice. A small Latin subset is also embedded. The remaining range stylesheet loads without blocking rendering and every font uses `font-display:swap`, so slow or failed font downloads cannot hide characters. On a slow connection, text outside the embedded subset can briefly use the system serif fallback.

The 33 MB source TTF is kept in the supplied Downloads location and Git history, rather than deployed with the web fonts. Historical standalone WOFF2 URLs remain bundled for compatibility with cached older pages; current page templates do not request them.

To regenerate, install fontTools with WOFF2 support in the maintenance environment, download the original body font from the release above, and provide current public HTML for the Chinese pages in a temporary directory. No page prose is copied into the theme; only glyph assets and delivery metadata are generated.

```sh
python3 tools/subset-chinese-fonts.py \
  --heading-source /path/to/KingHwa-OldSong-v3.ttf \
  --body-source /path/to/LXGWNeoZhiSong.ttf \
  --pages /tmp/current-public-chinese-pages
npm run check
```

The generator checks actual WOFF2 glyph coverage and disjoint ranges. Native checks verify inline first-view faces, payload limits, and ranged delivery. Original fonts are not required for normal theme builds.
