(() => {
  const assetBase = new URL("../", document.currentScript?.src || location.href);
  const asset = (path) => new URL(path, assetBase).href;
  const image = (name, altZh, altEn) => ({ type: "image", src: asset(`media/brand-news/${name}`), alt: { zh: altZh, en: altEn } });
  const media = {
    fhcBooth: image("fhc-shanghai-2026-booth.webp", "FHC 上海 2026 N3A10 展位设计，展示 TrufflElixir 与 PRO 8", "FHC Shanghai 2026 booth N3A10 featuring TrufflElixir and PRO 8"),
    fhcIndustry: image("fhc-2026-food-industry.webp", "FHC 官网首页视频中的食品行业场景", "Food industry scene from the FHC homepage video"),
    fhcChefs: { ...image("fhc-chefs-shifair.webp", "FHC展会现场厨师演示", "Chefs demonstrating at an FHC event"), sourceUrl: "https://www.shifair.com/", sourceName: { zh: "世展网", en: "Shifair" } },
    fhcBreakfastPairings: image("fhc-breakfast-pairings-2026.webp", "松饼与华夫饼的不同淋酱搭配示意", "Illustrative pancake and waffle pairings"),
    fhcTradeConversations: { ...image("fhc-trade-conversations-2026.webp", "FHC展会现场的行业交流", "Industry conversations at FHC"), sourceUrl: "https://www.fhcchina.com/", sourceName: { zh: "FHC官网", en: "FHC official site" } },
    sialBanner: image("sial-paris-2026-lemons.webp", "SIAL Paris 2026 展会宣传图", "SIAL Paris 2026 campaign image"),
    sialMap: image("sial-paris-2026-floor-plan.webp", "SIAL Paris 2026 展馆地图", "SIAL Paris 2026 floor plan"),
    sialCity: image("sial-paris-2026-city.webp", "巴黎城市夜景与 SIAL Paris 2026 标志", "Paris skyline and SIAL Paris 2026"),
    ciccLogo: image("cicc-luxureat-logo.webp", "LuxurEat（露意膳） 品牌标志", "LuxurEat（露意膳） brand mark"),
    ciccBooth: image("cicc-truffleat-booth.webp", "Truffleat 展位与现场品鉴", "Truffleat booth and live tasting"),
    ciccCaviar: image("cicc-caviar-table.webp", "Caviareat 鱼子酱陈列", "Caviareat caviar presentation"),
    ciccSauce: image("cicc-truffle-sauce.webp", "Truffleat 黑松露酱", "Truffleat black truffle sauce"),
    ciccSalt: image("cicc-smoked-sea-salt.webp", "Truffleat 烟熏海盐", "Truffleat smoked sea salt"),
    ciccRange: image("cicc-product-range.webp", "LuxurEat（露意膳）、Truffleat 与 Caviareat 产品系列", "LuxurEat（露意膳）, Truffleat and Caviareat product range"),
    cifceHero: image("cifce-changsha-2026.webp", "第十一届中国国际食品餐饮博览会", "The 11th China International Food and Catering Expo"),
    cifceBrand: image("cifce-brand-introduction.webp", "LuxurEat（露意膳） 品牌介绍", "LuxurEat（露意膳） brand introduction"),
    cifceFamily: image("cifce-family-table.webp", "LuxurEat（露意膳） 意式家庭餐桌", "LuxurEat（露意膳） Italian family table"),
    cifceTruffle: image("cifce-truffle-sauce.webp", "Ugolini 松露酱产品", "Ugolini truffle sauce products"),
    cifceProducts: image("cifce-featured-products.webp", "LuxurEat（露意膳） 特色产品", "LuxurEat（露意膳） featured products"),
    cifcePesto: image("cifce-pesto.webp", "Ugolini 意式青酱", "Ugolini Italian pesto"),
    marcaRecapHero: image("marca-recap-hero.webp", "LuxurEat（露意膳） 展位与 Marca China 2026 海报", "LuxurEat（露意膳） booth and Marca China 2026 poster"),
    marcaRecapBooth: image("marca-recap-booth.webp", "Marca China 意大利展团与 LuxurEat（露意膳） 展位", "Italian Pavilion and LuxurEat（露意膳） booth at Marca China"),
    marcaRecapVisitors: image("marca-recap-visitors.webp", "参观者在 LuxurEat（露意膳） 展位了解产品", "Visitors discovering products at the LuxurEat（露意膳） booth"),
    marcaRecapProducts: image("marca-recap-products.webp", "Truffleat、Caviareat、Luxureat 与 Ugolini 展品", "Products from Truffleat, Caviareat, Luxureat and Ugolini"),
    marcaTasteHero: image("marca-taste-italy.webp", "Marca China 意大利展团品牌与产品", "Italian Pavilion brands and products at Marca China"),
    marcaLogo: image("marca-luxureat-logo.webp", "LuxurEat（露意膳） 品牌标志", "LuxurEat（露意膳） brand mark"),
    marcaSauce: image("marca-luxureat-sauce.webp", "LuxurEat（露意膳） 松露酱产品", "LuxurEat（露意膳） truffle sauce products"),
    marcaFair: image("marca-italian-pavilion.webp", "Marca China 意大利展团", "Italian Pavilion at Marca China"),
    marcaItaHero: image("marca-italian-pavilion.webp", "Marca China 2026 意大利国家展团", "Italian National Pavilion at Marca China 2026"),
    marcaItaPoster: image("marca-italian-pavilion-poster.webp", "意大利国家展团海报", "Italian National Pavilion poster"),
    marcaCountdown: image("marca-countdown-products.webp", "Marca China 2026 热门产品预览", "Marca China 2026 featured product preview"),
    marcaProfile: image("marca-exhibitor-profile.webp", "Marca China 展商风采", "Marca China exhibitor profile"),
    fuyuanFarm: { ...image("fuyuan-sturgeon-farm-xinhua.webp", "黑龙江抚远鲟鱼养殖工厂", "Sturgeon cultivation facility in Fuyuan, Heilongjiang"), sourceUrl: "https://english.news.cn/20260821/b38f39454d614ec7b16eb05e6319f4cc/c.html", sourceName: { zh: "新华社 / Na Yuqi", en: "Xinhua / Na Yuqi" } },
    fuyuanCaviar: { ...image("fuyuan-caviar-products-xinhua.webp", "抚远产业园展示的鱼子酱产品", "Caviar products displayed in Fuyuan"), sourceUrl: "https://english.news.cn/20260821/b38f39454d614ec7b16eb05e6319f4cc/c.html", sourceName: { zh: "新华社 / Na Yuqi", en: "Xinhua / Na Yuqi" } },
    tinCaviar: image("tincaviar-tins.webp", "TinCaviar 鱼子酱金属罐和产品手册", "TinCaviar metal tins and product brochure"),
  };

  window.LUXUREAT_BRAND_NEWS = [
{
      "id": "italian-truffle-meets-eastern-umami",
      "date": "2026-12-05",
      "cardImage": asset("media/brand-news/soy-wasabi-truffle-cover.webp"),
      "relatedLinks": [
            {
                  "zh": "浏览 LuxurEat 产品系列",
                  "en": "Explore Our Product Collection",
                  "zhHref": "/product/",
                  "enHref": "/en/product/"
            },
            {
                  "zh": "探索商务合作",
                  "en": "Discover Business Opportunities",
                  "zhHref": "/",
                  "enHref": "/en/"
            }
      ],
      "zh": {
            "title": "当意大利松露遇见东方鲜味：一场跨越地域的美食对话",
            "intro": "从松露芥末酱油到鱼子酱，探索意大利高端食材在现代亚洲料理中的创新表达。",
            "date": "2026年12月5日",
            "author": "LuxurEat（露意膳）",
            "category": "美食文化 / 产品应用",
            "opening": [
                  "松露芥末酱油将意大利松露的浓郁香气、东方酱油的醇厚鲜味与芥末的清新辛香结合。搭配海洋食材的天然鲜甜，便构成了一种独特而富有层次的味觉体验。",
                  "LuxurEat（露意膳）希望通过高品质食材与创新风味的结合，为传统料理带来更多可能性，让意大利美食自然融入亚洲餐桌。\n"
            ],
            "sections": [
                  [
                        "01｜松露芥末酱油：三种风味的融合",
                        [
                              "LuxurEat Soy Wasabi Truffle 松露芥末酱油，将松露风味与酱油、芥末相结合。在东方经典调味方式的基础上，它引入意大利松露的独特香气。",
                              "酱油提供醇厚的鲜味，芥末带来清新而鲜明的辛香，松露则进一步丰富香气的层次。三种风味相互衬托，为刺身、寿司、海鲜及创意融合料理提供新的调味思路。",
                              "这种融合并非简单地叠加不同地域的食材，而是在保留食材本身特色的基础上，探索更加丰富的味觉平衡。\n"
                        ],
                        [
                              {
                                    "type": "image",
                                    "src": asset("media/brand-news/soy-wasabi-truffle-sashimi.webp"),
                                    "alt": {
                                          "zh": "LuxurEat松露芥末酱油搭配日式海鲜刺身",
                                          "en": "LuxurEat Soy Wasabi Truffle seasoning beside a seafood sashimi platter"
                                    }
                              }
                        ]
                  ],
                  [
                        "02｜当海洋鲜味遇见意大利松露",
                        [
                              "三文鱼的丰润、金枪鱼的细腻、红虾的鲜甜、生蚝的海洋气息，每一种海鲜都有独特的风味。",
                              "松露的加入，可以为这些食材增添新的香气维度。少量松露风味调味汁或薄切黑松露，便能为原本清爽的海鲜料理带来更丰富的层次。",
                              "在高端餐饮中，松露不仅适用于经典意大利面、烩饭和肉类料理，也可以成为日式料理、现代中餐及亚洲融合菜的重要创意元素。\n"
                        ],
                        []
                  ],
                  [
                        "03｜鱼子酱：为鲜味增添细腻层次",
                        [
                              "鱼子酱的细腻口感与咸鲜风味，使其成为海鲜料理中极具表现力的食材。",
                              "搭配扇贝、三文鱼、金枪鱼或生蚝，鱼子酱能够进一步丰富料理的口感与视觉呈现。与松露搭配时，则可以形成海洋鲜味与大地香气之间的独特对比。",
                              "通过 LuxurEat 的鱼子酱系列与松露系列，专业厨师可以探索更多具有辨识度的菜品组合。\n"
                        ],
                        [
                              {
                                    "type": "image",
                                    "src": asset("media/brand-news/soy-wasabi-truffle-table.webp"),
                                    "alt": {
                                          "zh": "LuxurEat松露芥末酱油与鱼子酱海鲜刺身拼盘",
                                          "en": "LuxurEat Soy Wasabi Truffle seasoning with caviar and a seafood sashimi platter"
                                    }
                              }
                        ]
                  ],
                  [
                        "04｜从意大利食材到亚洲餐桌",
                        [
                              "随着亚洲高端餐饮市场的发展，越来越多的厨师开始探索不同饮食文化之间的融合。",
                              "LuxurEat 致力于连接意大利高端食品与中国市场，为酒店、餐厅、专业厨师、经销商及零售合作伙伴提供多样化的食材选择与餐饮应用灵感。",
                              "从松露风味油、黑松露片到精选鱼子酱，每一种产品都可以成为跨文化料理创新的一部分。",
                              "真正的美食创新，不在于改变食材原有的特色，而在于发现不同风味之间的联系。",
                              "让意大利的香气与东方的鲜味，在同一张餐桌上相遇。"
                        ],
                        []
                  ]
            ],
            "seoTitle": "意大利松露与东方鲜味的融合｜LuxurEat 露意膳",
            "metaDescription": "探索LuxurEat松露芥末酱油、鱼子酱与海鲜的创新搭配，了解意大利高端食材在刺身、寿司及亚洲融合料理中的应用。",
            "focusKeyword": "松露芥末酱油"
      },
      "en": {
            "title": "When Italian Truffle Meets Eastern Umami: A Culinary Dialogue Beyond Borders",
            "intro": "From soy wasabi truffle seasoning to fine caviar, discover how premium Italian ingredients inspire contemporary Asian cuisine.",
            "date": "December 5, 2026",
            "author": "LuxurEat（露意膳）",
            "category": "Culinary Culture / Product Applications",
            "opening": [
                  "Soy Wasabi Truffle brings Italian truffle aroma to the umami of soy sauce and the fresh intensity of wasabi. Together with the natural sweetness of seafood, these flavours create a layered culinary experience.",
                  "At LuxurEat, the combination of premium ingredients and innovative flavours opens new possibilities for traditional cuisine, bringing Italian gastronomy naturally to Asian tables.\n"
            ],
            "sections": [
                  [
                        "01｜Soy Wasabi Truffle: Three Flavours in Harmony",
                        [
                              "LuxurEat Soy Wasabi Truffle combines truffle with soy sauce and wasabi. It adds an Italian touch to familiar Asian seasoning traditions.",
                              "Soy sauce provides depth and umami, wasabi brings a refreshing intensity, and truffle adds aromatic complexity. Together, these flavours offer new possibilities for sashimi, sushi, seafood and contemporary fusion cuisine.",
                              "Rather than simply combining ingredients from different regions, this approach explores the balance between distinctive flavours while respecting the original character of each ingredient.\n"
                        ],
                        [
                              {
                                    "type": "image",
                                    "src": asset("media/brand-news/soy-wasabi-truffle-sashimi.webp"),
                                    "alt": {
                                          "zh": "LuxurEat松露芥末酱油搭配日式海鲜刺身",
                                          "en": "LuxurEat Soy Wasabi Truffle seasoning beside a seafood sashimi platter"
                                    }
                              }
                        ]
                  ],
                  [
                        "02｜When Ocean Freshness Meets Italian Truffle",
                        [
                              "The richness of salmon, the delicate texture of tuna, the natural sweetness of red prawns and the marine character of oysters each offer a distinctive gastronomic experience.",
                              "Truffle introduces another aromatic dimension to these ingredients. A small amount of truffle-infused seasoning or thinly sliced black truffle can bring additional depth to delicate seafood preparations.",
                              "Beyond traditional Italian pasta, risotto and meat dishes, truffle can also become a creative ingredient in Japanese cuisine, contemporary Chinese gastronomy and Asian fusion cooking.\n"
                        ],
                        []
                  ],
                  [
                        "03｜Caviar: Adding an Elegant Dimension to Umami",
                        [
                              "With its delicate texture and refined savoury character, caviar brings another dimension to seafood dishes.",
                              "Paired with scallops, salmon, tuna or oysters, caviar enhances both texture and presentation. Combined with truffle, it creates a distinctive contrast between marine freshness and earthy aromas.",
                              "Through LuxurEat's selection of caviar and truffle products, professional chefs can explore new combinations and create memorable culinary experiences.\n"
                        ],
                        [
                              {
                                    "type": "image",
                                    "src": asset("media/brand-news/soy-wasabi-truffle-table.webp"),
                                    "alt": {
                                          "zh": "LuxurEat松露芥末酱油与鱼子酱海鲜刺身拼盘",
                                          "en": "LuxurEat Soy Wasabi Truffle seasoning with caviar and a seafood sashimi platter"
                                    }
                              }
                        ]
                  ],
                  [
                        "04｜From Italian Ingredients to Asian Tables",
                        [
                              "As Asia's premium dining sector continues to evolve, culinary professionals are increasingly exploring the connections between different gastronomic traditions.",
                              "LuxurEat connects premium Italian food products with the Chinese market. It offers ingredient selections and culinary inspiration for hotels, restaurants, chefs, distributors and retail partners.",
                              "From truffle-flavoured oils and sliced black truffles to selected caviar, each ingredient offers opportunities for cross-cultural culinary innovation.",
                              "True culinary innovation is not about changing the identity of an ingredient, but discovering the harmony between different flavours.",
                              "Bringing the aromas of Italy and the umami of the East together at one table."
                        ],
                        []
                  ]
            ],
            "seoTitle": "Italian Truffle Meets Eastern Umami | LuxurEat",
            "metaDescription": "Discover how LuxurEat Soy Wasabi Truffle, fine caviar and premium seafood inspire contemporary Asian fusion cuisine.",
            "focusKeyword": "Soy Wasabi Truffle"
      }
},
    {
      id: "fuyuan-sturgeon-caviar-origin",
      date: "2026-12-01",
      cardImage: media.fuyuanFarm.src,
      relatedLinks: [
        { zh: "阅读鱼子酱加工工艺", en: "Read About Caviar Processing", zhHref: "/blog/caviar-processing/", enHref: "/en/blog/caviar-processing/" },
        { zh: "了解鱼子酱主要种类与产地", en: "Explore Caviar Types and Origins", zhHref: "/blog/main-types-of-caviar/", enHref: "/en/blog/main-types-of-caviar/" },
        { zh: "探索鱼子酱产品", en: "Explore Caviar Products", zhHref: "/product/?category=caviar#product-catalogue", enHref: "/en/product/?category=caviar#product-catalogue" },
      ],
      zh: {
        date: "2026年12月1日", author: "LuxurEat（露意膳）", category: "原料产地",
        title: "从抚远鲟鱼养殖看鱼子酱原料来源与可追溯供应链",
        intro: "新华社镜头记录黑龙江抚远鲟鱼养殖与鱼子酱产品。以这一产地报道为起点，了解 LuxurEat（露意膳） 鱼子酱原料来源相关的养殖、加工与批次追溯。",
        source: "查看新华社原始报道", sourceUrl: "https://english.news.cn/20260821/b38f39454d614ec7b16eb05e6319f4cc/c.html",
        opening: ["2026年8月21日，新华社发布黑龙江抚远渔业图片报道，拍摄了鲟鱼鱼苗、现代产业园中的养殖设施，以及当地展示的鱼子酱产品。抚远是我们关注的鱼子酱原料产地之一；具体产品来源应以对应批次文件和标签为准。"],
        sections: [
          ["从鱼苗到养殖场：产地可见", ["新华社在抚远现代产业园拍摄的鲟鱼鱼苗与养殖工厂，呈现了鱼子酱原料形成之前的养殖环节。鱼子酱的品质讨论，应从鲟鱼品种、养殖环境和成熟周期开始，而不只看成品外观。", "报道介绍当地正推动渔业高质量发展；它展示区域产业背景，并未披露 LuxurEat（露意膳） 与任何特定养殖企业之间的供货合同。"], [media.fuyuanFarm]],
          ["从原料到成品：核对批次与文件", ["鱼子酱原料进入加工和销售环节时，品种、产地、加工及储运记录需要与具体批次相互对应。对于受 CITES 管理的鲟鱼制品，合法来源和相关贸易文件同样重要。", "新华社镜头中的鱼子酱产品展示，是理解抚远产业链的另一环。消费者和专业采购方仍应以所购产品的正式标签、批次记录及适用文件判断实际来源。"], [media.fuyuanCaviar]],
          ["延伸阅读：产量、品种和加工", ["中国是全球鱼子酱生产的重要地区。产量数据会随统计口径与年份变化；认识产业规模之后，还应了解不同鲟鱼品种及鱼子酱加工如何影响成品风味。下方相关阅读连接站内鱼子酱知识博客。"]],
        ],
      },
      en: {
        date: "December 1, 2026", author: "LuxurEat（露意膳）", category: "Ingredient Origins",
        title: "Fuyuan Sturgeon Farming and Caviar Origins",
        intro: "Xinhua's images document sturgeon cultivation and caviar products in Fuyuan, Heilongjiang. The report offers a useful view of the region connected with caviar ingredient sourcing and traceability.",
        source: "Read the original Xinhua report", sourceUrl: "https://english.news.cn/20260821/b38f39454d614ec7b16eb05e6319f4cc/c.html",
        opening: ["On August 21, 2026, Xinhua published a photo report from Fuyuan showing sturgeon fry, cultivation facilities and caviar products. Fuyuan is among the caviar sourcing regions relevant to our supply chain; the origin of any particular product must be checked against its batch documentation and label."],
        sections: [
          ["From fry to farm: a visible place of origin", ["Xinhua's images of sturgeon fry and a cultivation facility show the farming stages that precede caviar production. Species, farming conditions and maturation matter as much as the appearance of the finished roe.", "The report describes Fuyuan's fishing industry; it does not identify a supply contract between LuxurEat（露意膳） and any named farm."], [media.fuyuanFarm]],
          ["From ingredient to tin: records matter", ["As caviar moves into processing and trade, species, origin, processing and cold-chain records should be traceable to a specific batch. Legal origin and applicable CITES documentation matter for regulated sturgeon products.", "The caviar photographed in Fuyuan illustrates another stage of the local value chain. Buyers should rely on the formal label and documents for the product they purchase."], [media.fuyuanCaviar]],
          ["Further reading: output, species and processing", ["China is a major caviar-producing country, but output figures depend on the year and method of calculation. Our knowledge articles explain caviar types and the processing steps behind the finished product."]],
        ],
      },
    },
    {
      id: "tincaviar-original-tins",
      date: "2026-11-28",
      cardImage: media.tinCaviar.src,
      relatedLinks: [
        { zh: "查看 TinCaviar 包装与配件及规格", en: "Explore TinCaviar Packaging, Accessories and Formats", zhHref: "/product/?category=packaging#product-zh-tincaviar-packaging", enHref: "/en/product/?category=packaging#product-en-tincaviar-packaging" },
        { zh: "查看 TinCaviar 产品目录", en: "View the TinCaviar Product Catalogue", zhHref: "/import-export-services/#catalogues", enHref: "/en/import-export-services/#catalogues" },
        { zh: "阅读鱼子酱保存方法", en: "Read About Caviar Storage", zhHref: "/blog/caviar-after-opening/", enHref: "/en/blog/caviar-after-opening/" },
        { zh: "探索鱼子酱产品", en: "Explore Caviar Products", zhHref: "/product/?category=caviar#product-catalogue", enHref: "/en/product/?category=caviar#product-catalogue" },
      ],
      zh: {
        date: "2026年11月28日", author: "Roberto Ugolini", category: "产品与包装",
        title: "TinCaviar 鱼子酱罐：从原装罐到专业分装与真空封装",
        intro: "金属罐为何成为鱼子酱的经典包装？TinCaviar 从原装罐、零售小罐、14 种规格到专业真空封装机，提供面向欧洲客户的包装方案。",
        opening: ["鱼子酱对空气、光照和温度变化敏感。金属罐以坚固、避光及可密封的结构，逐渐成为鱼子酱生产、分装和餐桌呈现中的经典容器。"],
        sections: [
          ["原装罐与零售小罐各有用途", ["鱼子酱可在产地装入较大的原装马口铁罐，再按需要分装为供应餐厅、精品食品店和消费者的小规格罐。罐体不仅承载产品，也为标签、批次与可追溯信息留出清晰位置。", "TinCaviar 提供马口铁和铝制容器，并配有开罐钥匙与相关包装配件。海鲜塔塔或植物基珍珠等产品也可采用相应罐装方案，但具体适用性应按产品和食品接触文件核对。"], [media.tinCaviar]],
          ["专业真空封装：控制封口质量", ["对于鱼子酱和生鲜塔塔，罐体与封口设备需要共同工作。TinCaviar 的专业真空封装机用于帮助分装企业控制封装过程；设备技术资料与报价可按需索取。", "封装不能替代规范的生产、冷链和保质期管理。最终工艺参数应以设备说明、产品要求及适用法规为准。"]],
          ["规格与专业供货", ["提供 5 克至 1 千克共 14 种规格。不同型号的罐体尺寸、每箱数量与纸箱尺寸如下，可在包装与配件产品页选择规格并下载完整规格表。", { type: "table", rows: [["规格", "罐体尺寸（mm）", "每箱套数", "纸箱尺寸（cm）"], ["5g", "63.7 × 12.0", "500", "60 × 40 × 25"], ["10g", "63.7 × 12.0", "500", "60 × 40 × 25"], ["15g 小号", "53.4 × 13.7", "1000", "60 × 40 × 25"], ["20g 小号", "53.4 × 16.2", "1000", "60 × 40 × 25"], ["20g", "63.7 × 12.8", "500", "60 × 40 × 25"], ["30g 平底", "63.7 × 14.1", "500", "60 × 40 × 25"], ["30g", "63.7 × 15.8", "500", "60 × 40 × 25"], ["50g", "63.7 × 22.0", "500", "60 × 40 × 32"], ["100g", "87.7 × 21.8", "300", "60 × 40 × 32"], ["125g", "87.7 × 26.0", "300", "60 × 40 × 32"], ["200g", "102.4 × 31.6", "140", "53 × 42 × 30"], ["250g", "102.4 × 37.2", "120", "53 × 42 × 30"], ["500g", "141.7 × 35.6", "100", "58 × 44 × 40"], ["1000g", "183.1 × 41.3", "36", "58 × 37 × 35"]] }]],
        ],
      },
      en: {
        date: "November 28, 2026", author: "Roberto Ugolini", category: "Product and Packaging",
        title: "TinCaviar Tins: Original and Retail Formats",
        intro: "Why is the metal tin the classic caviar package? TinCaviar explains original tins, ten retail formats and dedicated vacuum sealing equipment for European packers.",
        opening: ["Caviar is sensitive to air, light and temperature changes. Strong, opaque and sealable metal tins have become a familiar format for production, repacking and presentation."],
        sections: [
          ["Original tins and retail tins serve different purposes", ["Caviar may be packed at origin in a larger tinplate Original Tin, then portioned into smaller tins for restaurants, delicatessens and customers. The format also provides space for batch and traceability labels.", "TinCaviar offers tinplate and aluminium containers, opening keys and packing accessories. Similar formats can present shellfish tartare or plant-based pearls where product requirements and food-contact documentation permit."], [media.tinCaviar]],
          ["Dedicated vacuum sealing for delicate products", ["The container and the seal must work together. TinCaviar offers vacuum machines designed for caviar and fresh tartare so repackers can control this step in-house. Technical sheets and quotations are available on request.", "Sealing does not replace good manufacturing practice, cold-chain control or shelf-life validation; settings depend on the product, equipment guidance and applicable rules."]],
          ["Formats and professional supply", ["Choose from 14 formats, from 5 g to 1 kg. Tin dimensions, sets per carton and carton dimensions are listed below. Select a format and download the complete packing form on the packaging product page.", { type: "table", rows: [["Format", "Tin dimensions (mm)", "Sets per carton", "Carton dimensions (cm)"], ["5g", "63.7 × 12.0", "500", "60 × 40 × 25"], ["10g", "63.7 × 12.0", "500", "60 × 40 × 25"], ["15g small", "53.4 × 13.7", "1000", "60 × 40 × 25"], ["20g small", "53.4 × 16.2", "1000", "60 × 40 × 25"], ["20g", "63.7 × 12.8", "500", "60 × 40 × 25"], ["30g flat-bottom", "63.7 × 14.1", "500", "60 × 40 × 25"], ["30g", "63.7 × 15.8", "500", "60 × 40 × 25"], ["50g", "63.7 × 22.0", "500", "60 × 40 × 32"], ["100g", "87.7 × 21.8", "300", "60 × 40 × 32"], ["125g", "87.7 × 26.0", "300", "60 × 40 × 32"], ["200g", "102.4 × 31.6", "140", "53 × 42 × 30"], ["250g", "102.4 × 37.2", "120", "53 × 42 × 30"], ["500g", "141.7 × 35.6", "100", "58 × 44 × 40"], ["1000g", "183.1 × 41.3", "36", "58 × 37 × 35"]] }]],
        ],
      },
    },
    {
      id: "thai-durian-white-truffle",
      date: "2026-11-21",
      cardImage: asset("media/brand-news/durian-news-cover.webp"),
      zh: {
        date: "2026年11月21日", author: "LuxurEat（露意膳）", category: "产品故事",
        title: "泰国榴莲与意大利白松露：开启一天的惊喜风味",
        intro: "以两种来自不同传统的香气开启新一天，别有一番滋味。一边是泰国榴莲，果肉柔软细腻；另一边是意大利白松露，以优雅而独特的香气备受珍视。",
        opening: ["TrufflElixir 泰国榴莲与意大利白松露风味糖浆由此诞生，为早餐、甜点和味觉享受增添一抹异国风情与精致气息。"],
        sections: [
          ["灵感搭配：甜米饭、椰奶与榴莲", [
            "在泰国，榴莲常用于制作香甜浓郁的美食。想要体验一款充满泰式风情的早餐，可以将甜米饭与椰奶、榴莲果肉搭配，再淋上少许 TrufflElixir。榴莲的香甜与椰奶的柔滑相融合，最后带出意大利白松露的独特香气。",
            "这款糖浆也适合搭配华夫饼、冰淇淋、酸奶、奶油及其他甜点。只需几滴，便能增添别具一格的芳香风味。",
          ], [image("truffelixir-durian-pairing.webp", "TrufflElixir 榴莲风味糖浆搭配榴莲糯米饭", "TrufflElixir durian syrup served with durian sticky rice")]],
          ["榴莲的营养特点", [
            "除了风味独特，榴莲也具有一定的营养价值。根据美国农业部（USDA）关于新鲜或冷冻榴莲果肉的数据，每 100 克榴莲约含 147 千卡能量、27.1 克碳水化合物、3.8 克膳食纤维和 1.47 克蛋白质。榴莲果肉还含有钾和维生素 C，以及包括硫胺素（维生素 B1）在内的 B 族维生素。具体数值会因品种和成熟度而有所不同。",
            "这款产品将泰国榴莲的热带甜香与意大利白松露的馥郁香气融为一体，为喜爱探索新风味的人带来别致搭配，也让早餐成为一场充满风味的体验。",
          ]],
        ],
      },
      en: {
        date: "November 21, 2026", author: "LuxurEat（露意膳）", category: "Product Story",
        title: "Thai Durian and Italian White Truffle: A Surprising Way to Start the Day",
        intro: "There is a special way to start the day: with the aromas of two distant traditions. On one side, Thai durian, a tropical fruit with soft, creamy flesh; on the other, Italian White Truffle, prized for its elegant, unmistakable aroma.",
        opening: ["Their meeting gives us TrufflElixir with Thai Durian and Italian White Truffle: an original syrup created to add an exotic, refined touch to breakfast, desserts and moments of indulgence."],
        sections: [
          ["Inspired by sweet rice, coconut and durian", [
            "In Thailand, durian lends itself to sweet, comforting dishes. For a breakfast inspired by local traditions, serve it with sweet rice and coconut milk, add fresh durian flesh and finish with a drizzle of TrufflElixir. The fruit’s sweetness and the coconut’s creaminess meet the aromatic notes of Italian White Truffle.",
            "The syrup can also be enjoyed with waffles, ice cream, yogurt, cream and other desserts. Just a few drops add a distinctive aromatic touch.",
          ], [image("truffelixir-durian-pairing.webp", "TrufflElixir 榴莲风味糖浆搭配榴莲糯米饭", "TrufflElixir durian syrup served with durian sticky rice")]],
          ["Durian’s nutritional profile", [
            "Beyond its distinctive taste, durian has an interesting nutritional profile. According to USDA data for fresh or frozen flesh, 100 grams of durian provide approximately 147 kcal, 27.1 g of carbohydrates, 3.8 g of fibre and 1.47 g of protein. The flesh also contains potassium and vitamin C, as well as B vitamins, including thiamine (vitamin B1). Values may vary depending on the cultivar and degree of ripeness.",
            "The result is a product that brings together the tropical sweetness of Thai durian and the aromatic richness of Italian White Truffle: an unexpected combination for anyone who enjoys discovering new pairings and turning breakfast into a flavour experience.",
          ]],
        ],
      },
    },
    {
      id: "truffelixir-sweet-world",
      relatedLinks: [
        { zh: "探索六款风味糖浆", en: "Explore the Six Syrups", zhHref: "/product/?category=truffelixir#product-catalogue", enHref: "/en/product/?category=truffelixir#product-catalogue" },
        { zh: "松露提拉米苏：甜点搭配灵感", en: "Truffle Tiramisu: Dessert Inspiration", zhHref: "/recipe/truffle-tiramisu/", enHref: "/en/recipe/truffle-tiramisu/" },
        { zh: "悠哈软糖：更多甜食搭配灵感", en: "UHA Soft Candy: More Sweet Pairing Ideas", zhHref: "http://www.uha-uha.cn", enHref: "http://www.uha-uha.cn" },
      ],
      relatedNewsId: "fhc-shanghai-2026-new-products",
      date: "2026-11-10",
      cardImage: asset("media/brand-news/truffelixir-sweet-world.webp"),
      zh: {
        date: "2026年11月10日", author: "LuxurEat（露意膳）", category: "产品故事",
        title: "TrufflElixir：当松露邂逅甜蜜世界",
        intro: "提到松露，人们往往会联想到咸味菜肴和成人餐桌上的精致料理。而通过 TrufflElixir，我们希望开辟一条全新的道路：推出一款以甜点搭配为主要用途的松露风味糖浆，让松露独特的香气融入日常生活中的每一个简单时刻。",
        opening: [
          "我们的创意从早餐开始。只需在华夫饼上淋上一些 TrufflElixir，代替传统的枫糖浆，就能以一种新奇而愉悦的方式，让年轻一代也有机会探索松露的独特风味。",
          "TrufflElixir 拥有丰富的搭配可能：无论是冰淇淋、鲜奶油、提拉米苏，还是各种烘焙甜点，都能与之巧妙融合。对于热爱创意料理的人来说，适量添加几滴 TrufflElixir，甚至可以为意式烩饭增添一抹别具一格的风味。",
          "糖浆也可以搭配各类甜食使用，例如悠哈软糖，让熟悉的甜味多一层松露香气。",
          "TrufflElixir 系列包含六种口味：黑巧克力、草莓、香辣芒果、开心果、罗望子和马达加斯加香草。六种不同的风味演绎，共同呈现甜蜜滋味与松露香气的独特交融。",
          "通过 TrufflElixir，我们希望让松露变得更加亲切、触手可及，邀请每一个人，包括年轻一代，在熟悉的日常时刻发现它的魅力：无论是早餐、下午茶，还是餐后甜点。",
          "原来，松露也能在甜蜜世界中带来惊喜。",
        ], sections: [],
      },
      en: {
        date: "November 10, 2026", author: "LuxurEat（露意膳）", category: "Product Story",
        title: "TrufflElixir: Where Truffle Meets the World of Sweets",
        intro: "When we think of truffles, we often associate them with savory dishes and sophisticated adult cuisine. With TrufflElixir, we want to explore a new direction: a sweet truffle-infused syrup designed primarily for desserts, bringing the distinctive aroma of truffles into the simple moments of everyday life.",
        opening: [
          "Our idea begins with breakfast. A drizzle over waffles, replacing traditional maple syrup, can offer a fun and delightful way to introduce younger generations to the unique flavor of truffles.",
          "TrufflElixir offers endless pairing possibilities: over ice cream, with whipped cream, in tiramisu, and across a wide variety of pastries and desserts. For those who love experimenting in the kitchen, a few carefully measured drops can even complement a risotto, adding an unexpected and original touch to the dish.",
          "The syrup can also accompany many kinds of sweets, including UHA candy, adding a touch of truffle aroma to a familiar treat.",
          "The collection features six flavors: dark chocolate, strawberry, spicy mango, pistachio, tamarind, and Madagascar vanilla. Six distinctive interpretations, all united by the harmonious combination of sweetness and the unmistakable aroma of truffles.",
          "With TrufflElixir, we aim to make truffles more approachable and accessible, inviting everyone — including younger generations — to discover their appeal in familiar everyday moments: at breakfast, during an afternoon snack, or as a sweet ending to a meal.",
          "Truffles can bring delightful surprises to the world of sweets, too.",
        ], sections: [],
      },
    },
    {
      id: "fhc-shanghai-2026-new-products",
      relatedNewsId: "truffelixir-sweet-world",
      eventId: "fhc-shanghai-2026",
      date: "2026-10-29",
      cardImage: media.fhcBooth.src,
      zh: {
        date: "2026年10月29日", author: "LuxurEat（露意膳）", category: "展会预告",
        title: "FHC 上海 2026｜让松露从早餐开始融入日常",
        intro: "我们将在上海带来一个全新的理念：让松露融入日常生活，从早餐开始。",
        opening: [],
        sections: [
          ["TrufflElixir 松露糖浆", ["在2026年上海FHC展会上，我们将首次展示 TrufflElixir松露糖浆，可搭配华夫饼及其他早餐美食。我们希望让年轻一代也能品尝并喜爱松露，让这种珍贵食材不只出现在特别晚宴上。"]],
          ["PRO 8 松露酱", ["我们还将展示 PRO 8松露酱，精选八种珍贵菌菇与松露制成，不添加双孢蘑菇。产品有两种口味：白松露款和Uncinatum松露款。"]],
          ["美味与营养", ["我们在追求美味的同时，也注重营养：产品不含麸质、不含过敏原，与目前市场上的产品相比，热量减少50%以上。"]],
          ["欢迎莅临", ["欢迎莅临我们的展位，了解新品，发现松露更多不同的享用方式。", "2026年上海FHC展会", "2026年11月10日至12日", "上海新国际博览中心", "N3馆 · N3A10展位"]],
        ],
      },
      en: {
        date: "October 29, 2026", author: "LuxurEat（露意膳）", category: "Exhibition Preview",
        title: "FHC Shanghai 2026 | Bringing Truffles into Everyday Life, Starting with Breakfast",
        intro: "In Shanghai, we will bring a new idea: making truffles part of everyday life, starting with breakfast.",
        opening: [],
        sections: [
          ["TrufflElixir Truffle Syrup", ["At FHC Shanghai 2026, we will present TrufflElixir, our truffle syrup, created to accompany waffles and other breakfast favourites. We want younger generations to discover the taste of truffles and show that this ingredient can be enjoyed well before a special dinner."]],
          ["PRO 8 Truffle Sauce", ["We will also present PRO 8, our truffle sauce made with eight selected mushrooms and truffle, without champignon mushrooms. The range includes two versions: one with white truffle and one with Uncinatum truffle."]],
          ["Flavour and Nutritional Care", ["Our approach combines flavour with nutritional care: products that are gluten-free and allergen-free, with over 50% fewer calories than products currently on the market."]],
          ["Visit Us", ["Visit our booth to explore the new products and discover more ways to enjoy truffles.", "FHC Shanghai 2026", "November 10–12, 2026", "Shanghai New International Expo Centre", "Hall N3 · Booth N3A10"]],
        ],
      },
    },
    {
      id: "sial-paris-2026-lazio-global",
      eventId: "sial-paris-2026",
      date: "2026-10-26",
      cardImage: asset("media/brand-news/sial-paris-2026-lazio-cover.webp"),
      cardImageSourceUrl: "https://www.sialparis.com/",
      cardImageSourceName: "SIAL Paris",
      video: asset("media/brand-news/sial-paris-2026-arsial.mp4"),
      videoPoster: asset("media/brand-news/sial-paris-2026-arsial-poster.webp"),
      videoSourceUrl: "https://www.instagram.com/arsial.lazio/",
      videoWidth: 720,
      videoHeight: 1280,
      zh: {
        date: "2026年10月26日", author: "LuxurEat（露意膳）", category: "展会回顾",
        title: "从拉齐奥到全球｜LuxurEat（露意膳） China 与 Ugolini Group 亮相 SIAL Paris 2026",
        intro: "2026 年巴黎国际食品展再次成为连接意大利优质食品与全球市场的重要舞台。",
        source: "SIAL Paris 官网", sourceUrl: "https://www.sialparis.com/",
        opening: [
          "2026 年巴黎国际食品展（SIAL Paris 2026）再次成为连接意大利优质食品与全球市场的重要舞台。作为意大利食品产业的重要产区之一，拉齐奥大区携 17 家生产主体——包括 16 家企业和 1 家合作社——亮相本届展会，向来自世界各地的专业观众展示当地食品产业的品质、传统与创新。",
          "本届 SIAL Paris 汇聚约 8,000 家参展商，并预计吸引约 295,000 名专业人士，为食品企业与国际买家、经销商和行业合作伙伴建立联系提供了重要平台。"
        ],
        sections: [
          ["从意大利出发，连接中国市场", [
            "对于 Ugolini Group 与 LuxurEat（露意膳） China 而言，参加 SIAL Paris 不仅是一次品牌与产品展示，更是连接意大利生产端与国际市场的重要机会。",
            "Ugolini Group 致力于将具有代表性的意大利食品与饮食文化带向更广阔的国际市场；而 LuxurEat（露意膳） China 则进一步面向中国市场，搭建意大利品牌、产品与中国消费者及商业合作伙伴之间的桥梁。",
            "通过国际食品展会，我们能够与来自不同国家和地区的买家、经销商及行业伙伴直接交流，了解市场需求，并探索新的合作与渠道机会。"
          ], [{ type: "video" }]],
          ["拉齐奥食品产业走向国际", [
            "2026 年，拉齐奥大区持续推动当地农业食品企业参与国内外重要行业展会，相关推广计划投入约 370 万欧元，覆盖超过 20 场专业展会。",
            "SIAL Paris 正是这一国际化进程的重要组成部分。对于包括 Ugolini Group 在内的拉齐奥食品企业而言，国际展会不仅提供产品展示的窗口，也创造了与全球专业市场建立长期联系的机会。",
            "今年，展会活动还通过与 AIC Lazio（意大利乳糜泻协会拉齐奥分会）的合作，将无麸质食品、合理膳食以及更加多元的消费需求带入现场烹饪展示与品鉴活动之中，进一步展现拉齐奥食品产业在传统之外对于品质、创新与包容性的关注。"
          ]],
          ["将意大利味道带向更远的地方", [
            "从拉齐奥到巴黎，再到中国，国际化不仅意味着进入新的市场，也意味着建立新的连接。",
            "通过 Ugolini Group 在意大利食品领域的产品与品牌基础，以及 LuxurEat（露意膳） China 对中国市场的持续拓展，我们希望让更多消费者、买家和合作伙伴认识来自意大利的优质食品，并为意大利品牌进入中国市场创造更多交流与合作机会。",
            "SIAL Paris 2026 是这一过程中的重要一站，也是我们继续连接意大利与国际食品市场的新起点。"
          ]]
        ]
      },
      en: {
        date: "October 26, 2026", author: "LuxurEat（露意膳）", category: "Event Review",
        title: "From Lazio to Global Markets | LuxurEat（露意膳） China and Ugolini Group at SIAL Paris 2026",
        intro: "SIAL Paris 2026 provided an international stage connecting Italian food excellence with global markets.",
        source: "SIAL Paris official website", sourceUrl: "https://www.sialparis.com/",
        opening: [
          "SIAL Paris 2026 once again provided an important international stage connecting Italian food excellence with global markets. Representing one of Italy’s distinctive agri-food regions, Lazio brought 17 producers — including 16 companies and one cooperative — to the exhibition, showcasing the quality, tradition and innovation of the region’s food industry to an international professional audience.",
          "With around 8,000 exhibitors and approximately 295,000 industry professionals expected to attend, SIAL Paris offers a major platform for food companies to connect with international buyers, distributors and business partners."
        ],
        sections: [
          ["From Italy to the Chinese Market", [
            "For Ugolini Group and LuxurEat（露意膳） China, SIAL Paris is more than an opportunity to showcase brands and products. It is an important meeting point between Italian producers and international markets.",
            "Ugolini Group is committed to bringing distinctive Italian food products and culinary culture to a wider global audience, while LuxurEat（露意膳） China extends this vision towards the Chinese market, creating a bridge between Italian brands and Chinese consumers, buyers and business partners.",
            "Through international trade fairs such as SIAL Paris, we can engage directly with buyers, distributors and professionals from different markets, better understand evolving consumer demand and explore new opportunities for commercial cooperation and distribution."
          ], [{ type: "video" }]],
          ["Bringing Lazio’s Food Industry to the World", [
            "Throughout 2026, the Lazio Region has continued to support the international development of its agri-food sector, with approximately €3.7 million invested in a promotional programme covering more than 20 national and international trade events.",
            "SIAL Paris represents an important part of this internationalisation strategy. For Lazio-based food businesses, including Ugolini Group, these events are not only showcases for their products, but also opportunities to establish lasting relationships across the global food industry.",
            "This year’s programme also highlighted gluten-free products and more inclusive food choices through a collaboration with AIC Lazio, the Italian Coeliac Association’s Lazio branch. Show cooking sessions and tastings brought together quality, flavour and attention to increasingly diverse dietary needs."
          ]],
          ["Bringing Italian Flavours Further", [
            "From Lazio to Paris, and from Italy to China, internationalisation is not simply about entering new markets — it is about creating new connections.",
            "Building on Ugolini Group’s experience in Italian food and LuxurEat（露意膳） China’s growing presence in the Chinese market, our goal is to introduce more consumers, buyers and partners to quality Italian food while creating new opportunities for Italian brands to connect with China.",
            "SIAL Paris 2026 represents another important step in this journey — and a new starting point for strengthening the connection between Italian food excellence and international markets."
          ]]
        ]
      }
    },
    {
      id: "fhc-shanghai-2026-breakfast",
      eventId: "fhc-shanghai-2026",
      relatedNewsId: "fhc-shanghai-2026-pancakes",
      date: "2026-10-24",
      cardImage: media.fhcIndustry.src,
      zh: {
        date: "2026年10月24日", author: "LuxurEat（露意膳）", category: "展会预告",
        title: "LuxurEat（露意膳）亮相2026 FHC上海环球食品展：从早餐开始，探索意式风味",
        intro: "2026年11月10日至12日，上海新国际博览中心，N3馆 · N3A10展位，期待与您相见。",
        source: "FHC上海环球食品展官网", sourceUrl: "https://www.fhcchina.com/",
        opening: ["一家人围坐餐桌，享用刚做好的松饼，为新的一天挑选喜欢的风味——这正是LuxurEat（露意膳）希望在2026 FHC上海环球食品展上分享的日常场景。", "此次参展，我们将以早餐为切入点，介绍旗下特色产品的不同搭配方式。其中，TrufflElixir松露风味淋酱系列将成为重点展示的产品之一。"],
        sections: [
          ["枫糖浆之外，早餐还可以有什么选择？", ["TrufflElixir将松露与不同的甜味及果味相结合，为松饼、华夫饼等早餐食品提供枫糖浆之外的新选择。", "我们的想法很简单：让消费者通过熟悉的早餐搭配，认识不同的松露风味。轻轻淋在松饼上的一个动作，就可以开启一次新的味觉探索。"]],
          ["让松露走进家庭早餐", ["提到松露，人们常常想到餐厅和节日餐桌。通过TrufflElixir，我们希望探索更多日常食用场景，尤其是家庭早餐。", "围绕有儿童和青少年的家庭早餐场景，我们希望以直观的搭配方式，让全家一起认识不同风味，发现各自喜欢的组合。", "从认识产品，到尝试搭配，再到找到适合自家餐桌的吃法，是我们希望与中国市场共同探索的方向。"]],
          ["与中国食品行业伙伴面对面交流", ["在本届FHC展会上，LuxurEat（露意膳）将与Truffleat、CaviarEat及Ugolini Gourmet品牌共同亮相。", "我们诚邀中国进口商、经销商、零售及电商采购商，以及酒店、咖啡馆、烘焙和餐饮行业的专业人士莅临展位，了解产品、交流应用场景，并探讨合作机会。", "从家庭餐桌到酒店早餐，从咖啡馆到零售渠道，我们期待与合作伙伴一起，为消费者带来更多风味选择。"], [media.fhcChefs]],
          ["2026 FHC上海环球食品展", ["日期：2026年11月10日至12日", "地点：上海新国际博览中心（SNIEC）", "展馆：N3馆", "展位号：N3A10", "欢迎通过 www.luxureat.cn 联系我们，预约展会期间的商务洽谈。", "相约上海，从一顿早餐开始，发现LuxurEat（露意膳）的风味世界。"]]
        ]
      },
      en: {
        date: "October 24, 2026", author: "LuxurEat（露意膳）", category: "Exhibition Preview",
        title: "LuxurEat（露意膳） at FHC Shanghai 2026: Exploring Italian Flavours, Starting with Breakfast",
        intro: "Meet us November 10–12, 2026, at Shanghai New International Expo Centre, Hall N3 · Booth N3A10.",
        source: "FHC Shanghai official website", sourceUrl: "https://www.fhcchina.com/",
        opening: ["A family gathers around the table for freshly made pancakes, each person choosing a flavour to start the day. This is the everyday moment LuxurEat（露意膳） hopes to share at FHC Shanghai 2026.", "We will use breakfast to explore new ways to enjoy our specialty products. One of the highlights will be the TrufflElixir range of truffle-flavoured drizzles."],
        sections: [
          ["What else can go on breakfast besides maple syrup?", ["TrufflElixir combines truffle with sweet and fruity notes, offering an alternative topping for pancakes, waffles and other breakfast favourites.", "The idea is simple: let people discover different truffle flavours through familiar breakfast pairings. A drizzle over a pancake can begin a new taste experience."]],
          ["Bringing truffle to the family breakfast table", ["Truffle often brings restaurants and festive meals to mind. With TrufflElixir, we want to explore more everyday occasions, especially breakfast at home.", "For families with children and teenagers, straightforward pairings can help everyone discover flavours and find their own favourite combination.", "Learning about the product, trying different pairings and finding a place for it at the family table are ideas we look forward to exploring with the Chinese market."]],
          ["Meeting China's food industry in person", ["LuxurEat（露意膳） will appear at FHC alongside Truffleat, CaviarEat and Ugolini Gourmet.", "We invite importers, distributors, retail and ecommerce buyers, and professionals from hotels, cafés, bakeries and restaurants to visit our booth, explore product uses and discuss partnership opportunities.", "From home and hotel breakfasts to cafés and retail shelves, we look forward to bringing more flavour choices to consumers with our partners."], [media.fhcChefs]],
          ["FHC Shanghai Global Food Trade Show 2026", ["Dates: November 10–12, 2026", "Venue: Shanghai New International Expo Centre (SNIEC)", "Hall: N3", "Booth: N3A10", "Contact us through www.luxureat.cn to arrange a business meeting during the show.", "See you in Shanghai. Let's start with breakfast and discover the world of LuxurEat（露意膳） flavours."]]
        ]
      }
    },
    {
      id: "fhc-shanghai-2026-pancakes",
      eventId: "fhc-shanghai-2026",
      relatedNewsId: "fhc-shanghai-2026-breakfast",
      date: "2026-10-24",
      cardImage: media.fhcBreakfastPairings.src,
      zh: {
        date: "2026年10月24日", author: "LuxurEat（露意膳）", category: "展会预告",
        title: "早餐松饼上，除了枫糖浆，还可以淋上什么？",
        intro: "今年11月，LuxurEat（露意膳）将携TrufflElixir松露风味淋酱系列亮相2026 FHC上海环球食品展，为家庭早餐带来新的搭配灵感。",
        source: "FHC上海环球食品展官网", sourceUrl: "https://www.fhcchina.com/",
        opening: [],
        sections: [
          ["从熟悉的早餐开始", ["将松露与不同的甜味及果味相结合，搭配松饼、华夫饼，让熟悉的早餐成为一次新的味觉探索——这是我们此次希望与中国市场分享的产品理念。"]],
          ["相约FHC上海", ["我们诚邀进口商、经销商、零售与电商采购商，以及酒店、咖啡馆、烘焙和餐饮行业的专业人士到访，了解LuxurEat（露意膳）、Truffleat、CaviarEat及Ugolini Gourmet，并探讨合作机会。", "📅 2026年11月10日至12日", "📍 上海新国际博览中心（SNIEC）", "🤝 N3馆 · N3A10展位", "🌐 www.luxureat.cn", "欢迎提前联系我们，预约商务洽谈。上海见！"], [media.fhcTradeConversations]]
        ]
      },
      en: {
        date: "October 24, 2026", author: "LuxurEat（露意膳）", category: "Exhibition Preview",
        title: "What Else Can You Drizzle on Breakfast Pancakes Besides Maple Syrup?",
        intro: "This November, LuxurEat（露意膳） will bring its TrufflElixir range of truffle-flavoured drizzles to FHC Shanghai 2026, with fresh ideas for the family breakfast table.",
        source: "FHC Shanghai official website", sourceUrl: "https://www.fhcchina.com/",
        opening: [],
        sections: [
          ["Start with a familiar breakfast", ["Combining truffle with sweet and fruity notes, TrufflElixir can be paired with pancakes and waffles. It turns a familiar breakfast into an opportunity to explore new flavours—the product idea we want to share with the Chinese market."]],
          ["Meet us at FHC Shanghai", ["We invite importers, distributors, retail and ecommerce buyers, and professionals from hotels, cafés, bakeries and restaurants to meet LuxurEat（露意膳）, Truffleat, CaviarEat and Ugolini Gourmet and discuss opportunities to work together.", "📅 November 10–12, 2026", "📍 Shanghai New International Expo Centre (SNIEC)", "🤝 Hall N3 · Booth N3A10", "🌐 www.luxureat.cn", "Contact us in advance to arrange a business meeting. See you in Shanghai!"], [media.fhcTradeConversations]]
        ]
      }
    },
    {
      "id": "sial-paris-2026-preview",
      "eventId": "sial-paris-2026",
      "date": "2026-10-06",
      "cardImage": media.sialBanner.src,
      "zh": {
        "date": "2026年10月6日",
        "author": "LuxurEat（露意膳）",
        "category": "展会预告",
        "title": "LuxurEat（露意膳）、Truffleat、Caviareat 与 Ugolini Gourmet 携手亮相 SIAL Paris 2026",
        "intro": "2026年10月17日至21日，四大品牌将齐聚巴黎，在这一全球食品行业的重要国际舞台上，呈现松露、鱼子酱及意大利特色美食。",
        "opening": [],
        "sections": [
          [
            "四大品牌，相聚巴黎",
            [
              "2026年10月17日至21日，LuxurEat（露意膳）、Truffleat、Caviareat 与 Ugolini Gourmet 将共同亮相 SIAL Paris 2026，在 Hall 1 – Regione Lazio（拉齐奥大区展区）展示以意大利卓越美食为核心的精选产品。",
              "SIAL Paris 是全球食品行业重要的国际交流平台之一，汇聚来自世界各地的生产商、经销商、采购商、进口商、餐饮专业人士及行业决策者。2026年展会将在 Paris Nord Villepinte 举行，预计汇集约 8,000家参展商，继续发挥其在全球食品商业、创新及行业趋势交流中的重要作用。"
            ],
            [
              media.sialBanner
            ]
          ],
          [
            "松露、鱼子酱与意大利美食",
            [
              "四大品牌此次共同参展，希望通过精选食材、高端食品以及面向专业与国际市场的产品方案，从不同角度呈现意大利美食文化。",
              "Truffleat 将带来以松露及松露制品为核心的产品，展现松露独特的香气与丰富的餐饮应用；Caviareat 聚焦鱼子酱与高端美食体验；LuxurEat（露意膳） 以精选高端食品为基础，呈现意大利美食文化与国际市场之间的连接；Ugolini Gourmet 则以对品质和意大利特色食品的持续探索，进一步丰富此次联合展示。",
              "四个拥有不同品牌定位的名字，因为对产品品质和意大利美食文化的共同追求，在巴黎汇聚于同一舞台。"
            ],
            []
          ],
          [
            "连接意大利品质与国际市场",
            [
              "参加 SIAL Paris 不仅是一次产品展示，更是与全球食品行业建立联系的重要机会。",
              "在为期五天的展会期间，LuxurEat（露意膳）、Truffleat、Caviareat 与 Ugolini Gourmet 将与采购商、经销商、餐饮行业专业人士及潜在合作伙伴展开交流，了解不同市场的需求，并探索新的国际合作可能。",
              "从产品本身出发，四大品牌希望进一步建立意大利美食传统、当代消费需求与国际商业机会之间的连接。",
              "因此，SIAL Paris 不仅是一扇展示产品的窗口，更是让新想法、新合作关系与未来项目得以产生的平台。"
            ],
            [
              media.sialMap
            ]
          ],
          [
            "当意大利卓越美食遇见食品行业的未来",
            [
              "SIAL Paris 2026 将继续关注创新以及正在改变全球食品行业的发展趋势，为成熟企业、新兴品牌和行业决策者提供交流空间，共同探索新的产品、技术和消费趋势。",
              "在这一国际背景下，LuxurEat（露意膳）、Truffleat、Caviareat 与 Ugolini Gourmet 将以品质与意大利美食文化为共同基础，与来自不同国家和市场的专业人士展开交流。",
              "从松露、鱼子酱到意大利特色美食，每一种产品不仅代表一种味道，也将成为探索新应用、新市场与新合作的起点。"
            ],
            [
              media.sialCity
            ]
          ],
          [
            "巴黎见",
            [
              "2026年10月17日至21日，LuxurEat（露意膳）、Truffleat、Caviareat 与 Ugolini Gourmet 将在 SIAL Paris 2026 – Hall 1 · Regione Lazio 与来自世界各地的食品行业伙伴见面。",
              "五天时间，让意大利风味与国际市场相遇，也让产品、理念与新的商业关系产生更多可能。",
              "SIAL Paris 2026",
              "📅 2026年10月17–21日",
              "📍 Paris Nord Villepinte · 法国巴黎",
              "📍 Hall 1 · Regione Lazio",
              "LuxurEat（露意膳） · Truffleat · Caviareat · Ugolini Gourmet",
              "品味意大利卓越品质，启发新的风味、连接与机遇。"
            ],
            []
          ]
        ]
      },
      "en": {
        "date": "October 6, 2026",
        "author": "LuxurEat（露意膳）",
        "category": "Exhibition Preview",
        "title": "LuxurEat（露意膳）, Truffleat, Caviareat and Ugolini Gourmet Together at SIAL Paris 2026",
        "intro": "From 17 to 21 October 2026, four brands will come together in Paris to present truffles, caviar and Italian gourmet specialties at one of the international food industry’s major global events.",
        "opening": [],
        "sections": [
          [
            "Four Brands Meet in Paris",
            [
              "From 17 to 21 October 2026, LuxurEat（露意膳）, Truffleat, Caviareat and Ugolini Gourmet will participate together in SIAL Paris 2026, presenting a selection dedicated to Italian gastronomic excellence at Hall 1 – Regione Lazio.",
              "SIAL Paris is one of the international meeting points for the global food industry, bringing together producers, distributors, buyers, importers, foodservice professionals and decision-makers from around the world. The 2026 edition will take place at Paris Nord Villepinte, with around 8,000 exhibitors expected to participate, reinforcing the event’s role as a global platform for food business, innovation and emerging trends."
            ],
            [
              media.sialBanner
            ]
          ],
          [
            "Truffles, Caviar and Italian Gastronomy",
            [
              "The joint participation of the four brands brings together different expressions of Italian gastronomy through a portfolio combining selected ingredients, gourmet products and solutions for professional and international markets.",
              "Truffleat will place truffles and truffle products at the heart of the experience, highlighting their distinctive aromas and versatility. Caviareat will present its identity centered on caviar and fine gastronomy, while LuxurEat（露意膳） will showcase a premium selection connecting Italian food culture with international markets. Ugolini Gourmet will further enrich the presentation with its focus on quality and selected Italian specialties.",
              "Four distinct brand identities come together in Paris, united by a shared commitment to product quality and Italian gastronomic culture."
            ],
            []
          ],
          [
            "Connecting Italian Quality with International Markets",
            [
              "Participating in SIAL Paris is not only an opportunity to showcase products. It is also a chance to create new connections across the international food industry.",
              "Throughout the five-day event, LuxurEat（露意膳）, Truffleat, Caviareat and Ugolini Gourmet will meet buyers, distributors, foodservice professionals and potential partners, exchanging perspectives on different markets and exploring new opportunities for international collaboration.",
              "Starting with the products themselves, the four brands aim to create stronger connections between Italian gastronomic tradition, contemporary consumer needs and international business opportunities.",
              "In this sense, SIAL Paris becomes more than a showcase: it is a place where new ideas, partnerships and future projects can take shape."
            ],
            [
              media.sialMap
            ]
          ],
          [
            "Italian Excellence Meets the Future of Food",
            [
              "SIAL Paris 2026 will continue to place innovation and the transformation of the global food industry at the center of the event, bringing together established companies, emerging brands and industry decision-makers to explore new products, technologies and consumer trends.",
              "Within this international environment, LuxurEat（露意膳）, Truffleat, Caviareat and Ugolini Gourmet will bring together quality and Italian gastronomic identity, opening a dialogue with professionals from different countries and markets.",
              "From truffles and caviar to Italian gourmet specialties, each product becomes not only an expression of flavor, but also a starting point for exploring new applications, markets and partnerships."
            ],
            [
              media.sialCity
            ]
          ],
          [
            "See You in Paris",
            [
              "From 17 to 21 October 2026, LuxurEat（露意膳）, Truffleat, Caviareat and Ugolini Gourmet will meet food industry professionals from around the world at SIAL Paris 2026 – Hall 1 · Regione Lazio.",
              "Five days where Italian flavors meet the international market, creating new possibilities for products, ideas and business relationships.",
              "SIAL Paris 2026",
              "📅 17–21 October 2026",
              "📍 Paris Nord Villepinte · Paris, France",
              "📍 Hall 1 · Regione Lazio",
              "LuxurEat（露意膳） · Truffleat · Caviareat · Ugolini Gourmet",
              "Taste Italian excellence. Inspire new flavors, connections and opportunities."
            ],
            []
          ]
        ]
      }
    },
    {
      id: "cifce-changsha-2026-spotlight",
      eventId: "cifie-changsha-2026",
      date: "2026-09-17",
      cardImage: media.cifceHero.src,
      zh: {
        date: "2026年9月17日", author: "CIFCE中国国际食品餐饮博览会", category: "展商推介",
        title: "展商推介｜TRUFFLE EAT S.R.L：携 LuxurEat（露意膳） 露意膳登陆长沙",
        intro: "第十一届中国国际食品餐饮博览会将于2026年9月18日至20日在长沙国际会展中心举行。TRUFFLE EAT S.R.L 将携 LuxurEat（露意膳）亮相 W2展馆 M10展位。",
        source: "原文链接", sourceUrl: "https://mp.weixin.qq.com/s/t6Qa2EmtE7wwcR1JIq9D5w",
        opening: ["中国国际食品餐饮博览会（简称“食餐会”）是内贸流通领域重点展会。首届食餐会于2016年举办，经过不断发展，专业化、市场化、国际化水平持续提升。"],
        sections: [
          ["展会介绍", ["第十一届食餐会将于2026年9月18日至20日在长沙国际会展中心举办。本届展会专业展区提质升级，涵盖餐饮、食材、粮油、咖饮、预制食材、进口及休闲食品、复合调味品等，并设有智慧餐饮、酒店用品、生产包装设备、厨房设备、连锁加盟、生态农业及深加工产品等专业展区，打通食品餐饮上下游产业链。", "展会规模约7万平方米，设置专家论坛、赛事评比、对接会等20余场专业活动，预计观众将超过15万人次。"], [media.cifceHero]],
          ["企业介绍", ["企业名称：TRUFFLE EAT S.R.L", "展位号：W2展馆 M10展位", "LuxurEat（露意膳）在尊重传统饮食文化的同时，也始终秉持开放创新的理念。我们以产品的品质、特色与可追溯性作为甄选标准，并与资质合格且理念相投的合作伙伴携手，共同恪守负责任的采购原则与严谨可靠的生产标准。"], [media.cifceBrand, media.cifceFamily]],
          ["产品介绍", ["LuxurEat（露意膳）的品牌根基深植于意大利美食文化、产品研发与匠心工艺。我们的特色产品多在意大利生产并包装；鱼子酱及其他高端食材原料，则精选自意大利及海外经过严格筛选的专业合作方。", "凭借这一模式，我们既能呈现纯正的意大利风味精髓，又能充分适配国际市场对品质与灵活供应的双重需求。特色产品包括白松露油、番茄罗勒酱、黑松露酱、辣味番茄酱、蘑菇酱与意式青酱。"], [media.cifceTruffle, media.cifceProducts, media.cifcePesto]],
        ],
      },
      en: {
        date: "September 17, 2026", author: "CIFCE – China International Food & Catering Expo", category: "Exhibitor Spotlight",
        title: "Exhibitor Spotlight | TRUFFLE EAT S.R.L. Brings LuxurEat（露意膳） to Changsha",
        intro: "The 11th China International Food & Catering Expo will take place from September 18 to 20, 2026, at the Changsha International Convention and Exhibition Center. TRUFFLE EAT S.R.L. will present LuxurEat（露意膳） at Booth M10 in Hall W2.",
        source: "Original article", sourceUrl: "https://mp.weixin.qq.com/s/t6Qa2EmtE7wwcR1JIq9D5w",
        opening: ["The China International Food & Catering Expo is a major exhibition in China’s domestic trade and distribution sector. Since its inaugural edition in 2016, CIFCE has continued to expand while strengthening its professional, market-oriented and international profile."],
        sections: [
          ["Exhibition Introduction", ["The 11th China International Food & Catering Expo will take place from September 18 to 20, 2026, at the Changsha International Convention and Exhibition Center. Upgraded professional zones will cover catering, food ingredients, grains and oils, coffee and beverages, prepared food ingredients, imported and snack foods, compound seasonings, smart catering, hotel supplies, production and packaging equipment, kitchen equipment, franchises, ecological agriculture and processed agricultural products.", "The exhibition will cover approximately 70,000 square metres and host more than 20 professional activities, including expert forums, competitions, evaluations and business matchmaking sessions. More than 150,000 visits are expected."], [media.cifceHero]],
          ["Company Introduction", ["Company: TRUFFLE EAT S.R.L.", "Booth: M10, Hall W2", "LuxurEat（露意膳） embraces openness and innovation while maintaining a deep respect for traditional food culture. Quality, distinctiveness and traceability are at the heart of our product selection. We work closely with qualified partners who share our values, adhering together to responsible sourcing principles and rigorous, reliable production standards."], [media.cifceBrand, media.cifceFamily]],
          ["Product Introduction", ["The foundations of LuxurEat（露意膳） are deeply rooted in Italian gastronomic culture, product development and craftsmanship. Most of our signature products are produced and packaged in Italy. Caviar and other premium ingredients are carefully sourced from selected professional partners in Italy and abroad.", "This approach enables us to preserve and express authentic Italian flavours while meeting international expectations for both quality and supply flexibility. Featured products include white truffle oil, tomato and basil sauce, black truffle sauce, spicy tomato sauce, mushroom sauce and Italian pesto."], [media.cifceTruffle, media.cifceProducts, media.cifcePesto]],
        ],
      },
    },
    {
      id: "roma-bar-show-2026",
      eventId: "roma-bar-show-2026",
      date: "2026-09-16",
      cardImage: asset("media/brand-news/roma-bar-show-2026-cover.webp"),
      video: asset("media/brand-news/roma-bar-show-2026.mp4?v=h264"),
      videoPoster: asset("media/brand-news/roma-bar-show-2026-video-poster.jpg"),
      videoWidth: 1080,
      videoHeight: 1920,
      zh: {
        date: "2026年9月16日", author: "arsial.lazio", category: "展会回顾",
        title: "LuxurEat（露意膳）携TRUFFLEAT与CAVIAREAT亮相Roma Bar Show",
        intro: "LuxurEat（露意膳）集团携旗下品牌 TRUFFLEAT 与 CAVIAREAT 亮相 Roma Bar Show，与饮品、调酒及餐饮行业的专业人士共同探索高品质食材在现代 Mixology 与国际餐饮场景中的更多可能。",
        source: "视频来源", sourceUrl: "https://www.instagram.com/reel/DdWIa09AHPA/",
        opening: [],
        sections: [
          ["Roma Bar Show", ["作为饮品与 Mixology 领域的重要国际活动，Roma Bar Show 汇聚了众多企业、行业专业人士与创新趋势。本届展会期间，在 ARSIAL 与 Regione Lazio（拉齐奥大区）的组织与支持下，包括 LuxurEat（露意膳） 在内的13家拉齐奥地区优秀企业组成联合展团参展，并围绕无麸质产品、食品安全以及更加包容的饮品消费体验展开交流。"], [{ type: "video" }]],
          ["TRUFFLEAT 与 CAVIAREAT", ["此次参展，LuxurEat（露意膳） 重点展示了旗下 TRUFFLEAT 与 CAVIAREAT 两大品牌。依托松露、鱼子酱及相关高端食材产品，集团希望进一步拓展优质意大利食材在餐饮、酒吧及 Mixology 场景中的应用，并与来自不同市场的行业伙伴建立更直接的联系。"]],
          ["无麸质与食品包容性", ["此次联合参展也特别关注无麸质（Gluten Free）与食品包容性。将安全、经过认证的无麸质产品与专业饮品及调酒场景相结合，不仅能够拓展产品的应用方式，也让更多消费者能够在兼顾食品安全的同时享受高品质的味觉体验。", "对于 LuxurEat（露意膳） 而言，Roma Bar Show 不仅是一次品牌与产品展示，也是连接意大利优质食品产业与国际餐饮、饮品市场的重要交流机会。未来，LuxurEat（露意膳） 将继续携手 TRUFFLEAT 与 CAVIAREAT，让意大利美食价值被更多市场看见。"]],
        ],
      },
      en: {
        date: "September 16, 2026", author: "arsial.lazio", category: "Event Review",
        title: "LuxurEat（露意膳） Showcases TRUFFLEAT and CAVIAREAT at Roma Bar Show",
        intro: "LuxurEat（露意膳） Group participated in the Roma Bar Show, presenting TRUFFLEAT and CAVIAREAT and exploring new possibilities for premium Italian ingredients within contemporary mixology and international hospitality.",
        source: "Video source", sourceUrl: "https://www.instagram.com/reel/DdWIa09AHPA/",
        opening: [],
        sections: [
          ["Roma Bar Show", ["As a major international event for the beverage and mixology industry, Roma Bar Show brings together companies, professionals and emerging trends from across the sector. With the support of ARSIAL and Regione Lazio, LuxurEat（露意膳） joined a collective exhibition of 13 outstanding companies from the Lazio region, highlighting product quality, food safety and a more inclusive approach to beverage experiences."], [{ type: "video" }]],
          ["TRUFFLEAT and CAVIAREAT", ["LuxurEat（露意膳） showcased TRUFFLEAT and CAVIAREAT, bringing premium truffle, caviar and related gourmet products into dialogue with the beverage and mixology world. The event offered an opportunity to explore new applications across restaurants, bars and hospitality while connecting with professionals and partners from different markets."]],
          ["Gluten-free production and inclusivity", ["A particular focus of the collective exhibition was gluten-free production and inclusivity. Bringing safe and certified gluten-free products into an international beverage environment demonstrates how quality, taste and food safety can come together to create experiences accessible to a wider range of consumers.", "For LuxurEat（露意膳）, the Roma Bar Show was both a showcase and a valuable platform connecting Italian food excellence with international beverage, hospitality and foodservice industries. LuxurEat（露意膳） will continue to develop the international presence of TRUFFLEAT and CAVIAREAT through quality, culture and professional collaboration."]],
        ],
      },
    },
    {
      id: "marca-china-2026-recap",
      eventId: "marca-china-2026",
      date: "2026-09-14",
      cardImage: media.marcaRecapHero.src,
      zh: {
        date: "2026年9月14日", author: "Truffleat Thailand", category: "展会回顾",
        title: "从广州出发，探索全球食品原料新体验——Truffleat、Luxureat 与 Ugolini 亮相 Marca China Private Label Fair 2026",
        intro: "9月8日至9日，Truffleat Thailand 团队前往广州参加 Marca China Private Label Fair 2026，并携四个品牌集中展示集团的产品实力。",
        opening: ["展会在广州保利世贸博览馆举行，现场汇聚食品、饮料、健康、美容、科技、工业产品以及面向未来的创新产品。此次参展，我们携 Truffleat、Caviareat、Luxureat 和 Ugolini 四个品牌共同亮相。"],
        sections: [
          ["什么是 Marca China？为什么它如此重要？", ["Marca China Private Label Fair 与 Marca by BolognaFiere 一脉相承。后者是意大利及欧洲领先的自有品牌专业展会，而 Marca China 将这一展会网络拓展至广州，旨在搭建高品质生产商与亚洲乃至全球采购商之间的交流桥梁。", "Marca China 至今已举办至第五届，汇聚超过500个食品及非食品类展位，吸引超市、现代零售企业、电商平台、MCN机构，以及酒店、餐厅等 HoReCa 行业客户。"], [media.marcaRecapHero, media.marcaRecapBooth]],
          ["小知识：HoReCa 与 MCN", ["HO = Hotel：酒店、度假村及其他住宿设施；RE = Restaurant：各种规模的餐厅；CA = Café / Catering：咖啡馆、咖啡店、酒吧及餐饮服务企业。", "MCN（Multi-Channel Network）是负责管理、运营和支持大量内容创作者或网络影响者的网络或中介公司，主要活跃于各类社交媒体平台。"], [media.marcaRecapVisitors]],
          ["两天展会期间的交流", ["参加这样规模的国际展会，不仅意味着设置展位、销售产品，更重要的是获得与来自世界各地的采购商和经销商建立商业合作网络的机会。", "在为期两天的展会中，我们的展位迎来了大量参观者。许多人对新鲜松露、鱼子酱、酱料、食用油以及各类意大利面产品表现出浓厚兴趣，并与团队交流了将 Truffleat 产品引入中国及周边市场的可能性。"]],
          ["四大品牌齐聚同一展位", ["将 Truffleat、Caviareat、Luxureat 和 Ugolini 集中在同一展位，是管理团队有意采取的品牌策略，旨在呈现一个专注于多品类、高品质、高端产品的集团形象，为寻找综合型合作伙伴的客户提供更完整的一站式选择。"], [media.marcaRecapProducts]],
          ["我们从中国市场了解到什么？", ["此次亲身进入中国市场，让团队更加清晰地认识到，中国消费者和采购商越来越重视产品来源的透明度，以及品牌背后的故事。这与 Truffleat 长期以来重视产品品质并持续深耕松露专业能力的品牌定位高度一致。"]],
          ["Truffleat 的下一步", ["参加 Marca China Private Label Fair 2026 是我们发展道路上的又一个重要里程碑，也是未来更多新合作机会的起点。我们衷心感谢每一位来到展位参观产品、与我们交流并对我们的产品表现出兴趣的朋友。", "如有兴趣购买 Truffleat 高品质松露产品，或希望成为我们的商业合作伙伴，可通过 Luxureat.cn、小红书（LuxurEat（露意膳））或抖音（露意膳（上海）贸易有限公司）联系我们。"]],
        ],
      },
      en: {
        date: "September 14, 2026", author: "Truffleat Thailand", category: "Event Review",
        title: "From Guangzhou to a New Experience of Global Food Ingredients — Truffleat, Luxureat and Ugolini at Marca China Private Label Fair 2026",
        intro: "From September 8 to 9, the Truffleat Thailand team travelled to Guangzhou for Marca China Private Label Fair 2026, bringing four group brands together in one exhibition space.",
        opening: ["Held at the Guangzhou Poly World Trade Expo Centre, the exhibition brought together food, beverages, health, beauty, technology, industrial products and future-oriented innovations. Truffleat, Caviareat, Luxureat and Ugolini showcased the breadth of the group’s portfolio at one booth."],
        sections: [
          ["What Is Marca China and Why Is It Important?", ["Marca China Private Label Fair is connected to Marca by BolognaFiere, one of the leading professional exhibitions for the private-label industry in Italy and Europe. Marca China extends this network to Guangzhou, connecting high-quality manufacturers with buyers from Asia and around the world.", "Now in its fifth edition, Marca China brings together more than 500 booths across food and non-food categories, attracting supermarkets, modern retailers, e-commerce platforms, MCNs and customers from hotel, restaurant and broader HoReCa sectors."], [media.marcaRecapHero, media.marcaRecapBooth]],
          ["What Are HoReCa and MCN?", ["HO means hotel; RE means restaurant; CA means café or catering. An MCN is a network or intermediary company that manages, operates and supports groups of content creators and influencers, primarily across social media platforms."], [media.marcaRecapVisitors]],
          ["Two Days of Connections", ["Participating in an international exhibition of this scale is about more than setting up a booth and selling products. It creates valuable opportunities to build business networks with buyers and distributors from around the world.", "Our booth welcomed many visitors interested in fresh truffles, caviar, sauces, oils and pasta products. We also discussed the potential for bringing Truffleat products into China and neighbouring markets."]],
          ["Four Brands, One Booth", ["Bringing Truffleat, Caviareat, Luxureat and Ugolini together was a deliberate strategy to present the group as a comprehensive partner focused on premium products across multiple categories, from rare ingredients to high-end lifestyle products."], [media.marcaRecapProducts]],
          ["What We Learned from the Chinese Market", ["First-hand experience of the market gave our team a clearer view of what Chinese consumers and buyers increasingly value: transparency about product origins and the story behind the brand. This aligns closely with Truffleat’s emphasis on quality and specialised truffle expertise."]],
          ["The Next Step for Truffleat", ["Our participation in Marca China Private Label Fair 2026 represents another milestone and the beginning of new opportunities and collaborations. We sincerely thank everyone who visited our booth, explored our products and spoke with our team.", "For product or partnership enquiries, contact us through Luxureat.cn, Xiaohongshu (LuxurEat（露意膳）) or Douyin (露意膳（上海）贸易有限公司)."]],
        ],
      },
    },
    {
      id: "marca-china-2026-countdown",
      eventId: "marca-china-2026",
      date: "2026-09-01",
      cardImage: media.marcaCountdown.src,
      zh: {
        date: "2026年9月1日", author: "Marca China 广州国际自有品牌展", category: "展会预告",
        title: "倒计时7天｜爆品集结，抢先锁定下一款热卖单品！",
        intro: "广州国际自有品牌展汇聚食品、美容个护、家居日用、宠物用品等领域的优质展商，为零售商、品牌商、电商及渠道采购提供新的选品灵感。",
        source: "原文链接", sourceUrl: "https://mp.weixin.qq.com/s/X9CxFZIQIJQdjPiCqROGDg",
        opening: ["从0糖轻椰汁、康普茶、潮汕牛肉丸，到特级初榨橄榄油、速冻披萨；从多肽密发、VC提亮精华，到香氛护肤；再到洗衣液、清洁用品、宠物湿粮与智能用品，一场围绕品质、创新与消费趋势的爆品盛宴正在集结。"],
        sections: [
          ["多元品类连接优质供应链", ["本次广州国际自有品牌展汇聚来自食品、美容个护、家居日用、宠物用品等多个领域的优质展商，带来一批兼具市场潜力与产品力的新品、特色品和热门单品。", "从中国供应链的创新实力，到意大利展团带来的国际品质与风味，丰富的产品矩阵为零售商、品牌商、电商及渠道采购提供更多选品灵感。对于采购商而言，这不仅是一场“看产品”的展会，更是一次发现新品、挖掘爆品、链接供应链、寻找合作机会的高效选品之旅。"], [media.marcaCountdown]],
          ["LUXUREAT 酱料", ["LuxurEat（露意膳） 将对传统美食文化的尊重与开放创新的理念相融合，致力于甄选兼具卓越品质、独特特色与可靠溯源的产品。提前锁定展会现场，抢先发现下一款爆品。"], [media.marcaProfile, media.marcaSauce]],
        ],
      },
      en: {
        date: "September 1, 2026", author: "Marca China – Guangzhou International Private Label Fair", category: "Event Preview",
        title: "7-Day Countdown | Top Products Gather at Marca China — Discover the Next Bestseller!",
        intro: "The Guangzhou International Private Label Fair brings together quality exhibitors from food, beauty, household and pet sectors, offering retailers, brand owners, e-commerce businesses and buyers fresh sourcing inspiration.",
        source: "Original article", sourceUrl: "https://mp.weixin.qq.com/s/X9CxFZIQIJQdjPiCqROGDg",
        opening: ["From zero-sugar coconut beverages, kombucha and Chaoshan beef balls to extra virgin olive oil and frozen pizza; from peptide-based hair care and vitamin C brightening serums to fragranced skincare; and from cleaning products to pet food and smart pet products—a showcase centred on quality, innovation and emerging consumer trends is coming together."],
        sections: [
          ["Multiple categories, quality supply chains", ["The fair brings together quality exhibitors from food, beauty and personal care, household products, pet supplies and other sectors, presenting new products, specialty products and popular items with strong market potential.", "From the innovative capabilities of China’s supply chain to the international quality and flavours of the Italian Pavilion, the portfolio gives retailers, brand owners, e-commerce businesses and buyers new sourcing inspiration. It is an efficient journey for discovering products, identifying potential bestsellers, connecting with suppliers and exploring partnerships."], [media.marcaCountdown]],
          ["LUXUREAT Sauces", ["LuxurEat（露意膳） combines respect for traditional food culture with an open and innovative approach, carefully selecting products distinguished by outstanding quality, distinctive characteristics and reliable traceability. Secure your visit and discover the next potential bestseller."], [media.marcaProfile, media.marcaSauce]],
        ],
      },
    },
    {
      id: "marca-china-2026-italian-pavilion",
      eventId: "marca-china-2026",
      date: "2026-08-27",
      cardImage: media.marcaItaHero.src,
      zh: {
        date: "2026年8月27日", author: "ITAGuangzhou", category: "展会预告",
        title: "意大利国家展团首度亮相 Marca China 2026，携10家本土品牌集中呈现“意式制造”品质实力",
        intro: "意大利对外贸易委员会首次以国家展团形式参展，携10家意大利本土优质企业亮相 Marca China 2026。LuxurEat（露意膳） 展位号为 1D04。",
        source: "原文链接", sourceUrl: "https://mp.weixin.qq.com/s/AaAbA-tySlYoQuU44FKW9g",
        opening: ["Marca China 2026（第五届广州国际自有品牌展）将于2026年9月8日至9日在广州保利世贸博览馆1号馆举办。展会预计面积达10,000平方米，汇聚逾300家优质制造企业，吸引全国10,000余名专业采购商。"],
        sections: [
          ["意大利国家展团", ["本届展会的一大亮点，是意大利对外贸易委员会（ITA）首次以国家展团形式参展，携10家意大利本土优质企业联袂亮相。产品涵盖特级初榨橄榄油、精品咖啡、意式披萨、调味酱料、奶酪、松露、烘焙零食、蔬菜罐头、即食餐品及家居洗涤用品，集中呈现“意大利制造”的工艺传统与品质标准。", "意大利企业希望通过展会与中国零售商及渠道商建立更紧密的合作关系，并探索与中国市场匹配的定制化、差异化产品路径。"], [media.marcaItaHero, media.marcaItaPoster]],
          ["意大利展团简介", ["展位号：1D04", "公司：LUXUREAT", "LuxurEat（露意膳）在尊重传统饮食文化的同时，也秉持开放创新的理念。我们以产品品质、特色与可追溯性作为甄选标准，并与资质合格且理念相投的合作伙伴携手，共同恪守负责任的采购原则与严谨可靠的生产标准。"], [media.marcaLogo]],
          ["主要产品", ["LuxurEat（露意膳） 的品牌根基深植于意大利美食文化、产品研发与匠心工艺。特色产品多在意大利生产并包装；鱼子酱及其他高端食材原料，则精选自意大利及海外经过严格筛选的专业合作方，以兼顾正宗意大利风味与国际市场对品质及灵活供应的需求。"], [media.marcaSauce]],
        ],
      },
      en: {
        date: "August 27, 2026", author: "ITAGuangzhou", category: "Event Preview",
        title: "Italian National Pavilion Makes Its Debut at Marca China 2026 with 10 Italian Companies",
        intro: "The Italian Trade Agency will participate with an official Italian National Pavilion for the first time, bringing 10 Italian companies to Marca China 2026. LuxurEat（露意膳） will be at Booth 1D04.",
        source: "Original article", sourceUrl: "https://mp.weixin.qq.com/s/AaAbA-tySlYoQuU44FKW9g",
        opening: ["Marca China 2026 will be held on September 8–9 in Hall 1 of the Poly World Trade Center Expo in Guangzhou. The show is expected to cover 10,000 square metres, bring together more than 300 manufacturers and attract over 10,000 professional buyers."],
        sections: [
          ["Italian National Pavilion", ["A major highlight is the first participation of the Italian Trade Agency with an official Italian National Pavilion, bringing together 10 companies. Products will include extra virgin olive oil, premium coffee, Italian pizza, sauces, cheeses, truffle products, baked snacks, canned vegetables, ready-to-eat meals and household cleaning products.", "Italian companies aim to build closer relationships with Chinese retailers and distributors while exploring customised and differentiated product solutions for the Chinese market."], [media.marcaItaHero, media.marcaItaPoster]],
          ["Italian Pavilion Exhibitor Profile", ["Booth: 1D04", "Company: LUXUREAT", "LuxurEat（露意膳） combines respect for traditional food culture with an open and innovative approach. We select products based on quality, distinctiveness and traceability, working with qualified partners who share our values and adhere to responsible sourcing and rigorous production standards."], [media.marcaLogo]],
          ["Main Products", ["The foundations of LuxurEat（露意膳） are rooted in Italian gastronomic culture, product development and craftsmanship. Most signature products are produced and packaged in Italy; caviar and other premium ingredients are sourced from selected partners in Italy and abroad, balancing authentic Italian flavour with quality and supply flexibility."], [media.marcaSauce]],
        ],
      },
    },
    {
      id: "marca-china-2026-taste-of-italy",
      eventId: "marca-china-2026",
      date: "2026-08-18",
      cardImage: media.marcaTasteHero.src,
      zh: {
        date: "2026年8月18日", author: "Marca China 广州国际自有品牌展", category: "展会预告",
        title: "意大利好味道来了！一站式探索自有品牌食品的意式创新",
        intro: "当意大利悠久的美食传统遇见不断升级的消费需求，一场关于风味、品质与创新的碰撞正在发生。",
        source: "原文链接", sourceUrl: "https://mp.weixin.qq.com/s/adZji0AWAVdNTQsF94_6NQ",
        opening: ["从地中海橄榄油、传统意式酱料，到冷冻披萨、咖啡、乳制品及特色食品，本届 Marca China 意大利展团将汇聚一批来自意大利的优质食品企业，以地道风味、匠心工艺与现代生产实力呈现意大利食品产业的多元魅力。"],
        sections: [
          ["从传统配方到现代工艺", ["从原产地甄选到自有品牌定制，意大利展团不仅带来经典美食，也将展示面向国际市场的产品开发与供应链能力，为零售商、品牌商及专业采购商带来更多高品质选品与合作可能。"], [media.marcaTasteHero]],
          ["LuxurEat（露意膳）", ["LuxurEat（露意膳） 将对传统美食文化的尊重与开放创新的理念相融合，致力于甄选兼具卓越品质、独特风味与可靠溯源的优质食品。", "公司与专业、可靠的合作伙伴携手，坚持负责任的采购理念与严格可靠的生产标准，从源头把控产品品质，为消费者带来兼具传统风味、品质保障与创新体验的美食产品。"], [media.marcaLogo]],
          ["产品介绍", ["LuxurEat（露意膳） 酱料根植于意大利美食文化、产品研发与匠心工艺。众多特色产品在意大利完成生产与包装；精选鱼子酱及其他高端原材料，则由意大利及海外经过严格筛选的专业合作伙伴供应。", "展会地点：广州保利世贸博览馆；展会时间：2026年9月8日至9日。"], [media.marcaSauce]],
          ["关于 Marca China", ["Marca China 2026 是中国聚焦自有品牌及 OEM/ODM 产业链合作的专业展会，预计展出面积10,000平方米，汇聚300余家优质制造企业，吸引10,000余名专业观众，覆盖食品饮料、家居日用、美妆个护、宠物用品、健康消费等品类。"], [media.marcaFair]],
        ],
      },
      en: {
        date: "August 18, 2026", author: "Marca China – Guangzhou International Private Label Fair", category: "Event Preview",
        title: "A Taste of Italy Is Here! Discover Italian Innovation in Private Label Food",
        intro: "When Italy’s centuries-old culinary traditions meet evolving global consumer demand, an encounter between flavour, quality and innovation begins.",
        source: "Original article", sourceUrl: "https://mp.weixin.qq.com/s/adZji0AWAVdNTQsF94_6NQ",
        opening: ["From Mediterranean olive oil and traditional Italian sauces to frozen pizza, coffee, dairy products and specialty foods, the Italian Pavilion will bring together outstanding Italian food companies, showcasing authentic flavours, craftsmanship and modern production capabilities."],
        sections: [
          ["From traditional recipes to modern production", ["From carefully selected ingredients at origin to customised private-label solutions, the Italian Pavilion will offer classic specialties while demonstrating product development and supply-chain capabilities for international markets, creating opportunities for retailers, brand owners and professional buyers."], [media.marcaTasteHero]],
          ["LuxurEat（露意膳）", ["LuxurEat（露意膳） combines respect for traditional food culture with an open and innovative approach, focusing on products distinguished by quality, distinctive flavours and reliable traceability.", "The company works closely with trusted partners who share its values, adhering to responsible sourcing and rigorous production standards to bring consumers traditional flavour, reliable quality and innovative experiences."], [media.marcaLogo]],
          ["Product Introduction", ["LuxurEat（露意膳） sauces are rooted in Italian gastronomic culture, product development and craftsmanship. Many signature products are produced and packaged in Italy, while selected caviar and other premium ingredients come from carefully vetted partners in Italy and abroad.", "Venue: Poly World Trade Center Expo, Guangzhou. Dates: September 8–9, 2026."], [media.marcaSauce]],
          ["About Marca China", ["Marca China 2026 is a professional exhibition focused on private label and OEM/ODM supply-chain cooperation. It is expected to cover 10,000 square metres, bring together more than 300 manufacturers and attract over 10,000 professional visitors across food, household, beauty, pet and wellness categories."], [media.marcaFair]],
        ],
      },
    },
    {
      id: "cicc-member-luxureat-2025",
      date: "2025-09-29",
      cardImage: media.ciccLogo.src,
      zh: {
        date: "2025年9月29日", author: "中国意大利商会（CICC）", category: "会员企业介绍",
        title: "CICC会员企业介绍：LuxurEat（露意膳）",
        intro: "LuxurEat（露意膳） 由 Roberto Ugolini 创立，凝聚其超过25年的亚洲市场经验与深厚的意大利美食文化传统。",
        source: "原文链接", sourceUrl: "https://mp.weixin.qq.com/s/4yZIHxJ3SOVJSdzk-27Eag",
        opening: ["Ugolini 来自意大利罗马，数十年来深耕亚洲市场，尤其是在泰国，致力于建立消费者和行业伙伴对正宗、高品质意大利精品食品的信任。"],
        sections: [
          ["意大利传统与产品创新", ["LuxurEat（露意膳） 专注于采购、生产和经销高端意大利美食产品，包括优质松露、鱼子酱、精品酱料、食用油、调味品以及其他精选食品。所有产品均为意大利制造，在坚持传统与手工品质的同时，也注重产品创新。", "在产品研发方面，Ugolini 与家人紧密合作，并持续探索新的产品形式，包括符合犹太洁食标准的产品以及适合纯素消费者的选择，以回应不断变化的高端消费需求与不同饮食偏好。"], [media.ciccLogo, media.ciccSauce]],
          ["连接意大利与全球市场", ["凭借长期从事国际食品贸易与餐饮行业的经验，Roberto Ugolini 与亚洲及欧洲的厨师、经销商和进口商建立了广泛而深入的合作关系。他在市场开发、物流以及高端产品定位方面积累的专业经验，使 LuxurEat（露意膳） 能够将意大利优质食品与全球精品美食消费者的口味和需求连接起来。", "LuxurEat（露意膳） 服务的不仅是专业厨师，还包括追求品质的消费者、进口商以及高端餐饮机构。产品目录涵盖新鲜及加工松露、松露风味食用油与酱料、手工调味品、纯素鱼子酱、Kosher 系列以及经典意大利腌制与保存食品，每一类产品都强调风味、可追溯性与真实性。"], [media.ciccBooth, media.ciccCaviar]],
          ["一座连接传统与市场的桥梁", ["LuxurEat（露意膳） 不仅仅是一个品牌，更是一座连接意大利美食传统与海外高端食品市场的桥梁。其在亚太地区、尤其是泰国市场积累的丰富经验，为有意开展精品食品进口、经销或商业合作的伙伴提供了宝贵的市场洞察。", "如今，LuxurEat（露意膳） 正在积极筹备进入中国市场，计划将优质松露、鱼子酱及精品美食产品带给新的中国消费者，让更多追求品质的消费者发现和体验真正的意大利风味。"], [media.ciccSalt, media.ciccRange]],
        ],
      },
      en: {
        date: "September 29, 2025", author: "China-Italy Chamber of Commerce (CICC)", category: "Member Company Introduction",
        title: "CICC Member Company Introduction: LuxurEat（露意膳）",
        intro: "Established by Roberto Ugolini, LuxurEat（露意膳） expresses more than 25 years of Asian-market experience combined with a deep Italian gastronomic heritage.",
        source: "Original article", sourceUrl: "https://mp.weixin.qq.com/s/4yZIHxJ3SOVJSdzk-27Eag",
        opening: ["Originally from Rome, Ugolini spent decades in Asia, especially Thailand, building trust in the authenticity and quality of Italian gourmet food among consumers and industry partners."],
        sections: [
          ["Italian tradition and product innovation", ["LuxurEat（露意膳） is dedicated to sourcing, producing and distributing high-end Italian delicacies such as premium truffles, caviar, gourmet sauces, oils, condiments and other refined products. Everything is made in Italy, with a strong emphasis on tradition, artisanal care and innovation.", "Ugolini works closely with his family on product development, exploring new formats including Kosher and vegan-friendly options to meet evolving luxury and dietary preferences."], [media.ciccLogo, media.ciccSauce]],
          ["Connecting Italy with global markets", ["Drawing on his career in international food trade and hospitality, Roberto Ugolini has developed deep relationships with chefs, distributors and importers across Asia and Europe. His expertise in market development, logistics and premium positioning enables LuxurEat（露意膳） to connect Italian excellence with global gourmet consumers.", "LuxurEat（露意膳） serves chefs, discerning consumers, importers and fine-dining establishments. Its catalogue includes fresh and preserved truffles, truffle-infused oils and sauces, artisanal condiments, vegan caviar, Kosher lines and classic Italian preserves, each emphasising taste, traceability and authenticity."], [media.ciccBooth, media.ciccCaviar]],
          ["A bridge between tradition and market", ["LuxurEat（露意膳） represents more than a brand: it is a bridge between Italian culinary tradition and luxury food markets abroad. Its Asia-Pacific experience, especially in Thailand, brings credibility and market insight to partners interested in gourmet import, distribution or collaboration.", "Today, LuxurEat（露意膳） is also preparing its entry into China, bringing premium truffles, caviar and gourmet creations to Chinese consumers eager to discover authentic Italian flavours."], [media.ciccSalt, media.ciccRange]],
        ],
      },
    },
  ];
})();
