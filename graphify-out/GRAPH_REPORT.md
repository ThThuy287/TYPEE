# Graph Report - typee-child  (2026-11-30)

## Corpus Check
- 216 files · ~159,696 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 39 file(s) not represented in the graph (top: .woff2 39)

## Summary
- 408 nodes · 647 edges · 75 communities (17 shown, 58 thin omitted)
- Extraction: 92% EXTRACTED · 8% INFERRED · 0% AMBIGUOUS · INFERRED: 54 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Keyboard Builder Frontend
- My Account Backend
- Catalog Filter Backend
- Cart & Checkout UI
- Single Product Frontend
- Tracking & Warranty Backend
- Custom Theme Routes
- Single Product Backend
- Product Compare Frontend
- Builder & Product Data
- Catalog Filter Frontend
- Live Search Backend
- Main Theme Frontend
- Quick Add Modal
- Live Search Frontend
- Tracking & Warranty Frontend
- Theme Setup & Assets
- Contact Form Backend

## God Nodes (most connected - your core abstractions)
1. `typee_url()` - 14 edges
2. `kitItem()` - 13 edges
3. `render()` - 13 edges
4. `typee_the_icon()` - 13 edges
5. `saveBuild()` - 12 edges
6. `typee_ajax_filter_catalog()` - 12 edges
7. `renderSummary()` - 11 edges
8. `renderEav()` - 10 edges
9. `swItem()` - 9 edges
10. `typee_money()` - 9 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --calls--> `typee_is_catalog()`  [INFERRED]
  functions.php → inc/catalog.php
- `{closure#1}()` --calls--> `typee_url()`  [INFERRED]
  functions.php → inc/helpers.php
- `{closure#1}()` --calls--> `typee_current_virtual()`  [INFERRED]
  functions.php → inc/routes.php
- `{closure#6}()` --calls--> `typee_the_icon()`  [INFERRED]
  template-parts/search/results.php → inc/helpers.php
- `{closure#5}()` --calls--> `typee_search_icon()`  [INFERRED]
  template-parts/search/results.php → inc/search.php

## Import Cycles
- None detected.

## Communities (75 total, 58 thin omitted)

### Community 0 - "Keyboard Builder Frontend"
Cohesion: 0.14
Nodes (44): addItem(), apply(), autoPacks(), builds(), byId(), defaultVar(), esc(), go() (+36 more)

### Community 1 - "My Account Backend"
Cohesion: 0.06
Nodes (21): {closure#15}(), {closure#20}(), {closure#21}(), {closure#23}(), {closure#25}(), {closure#3}(), typee_account_address_label_options(), typee_account_current_endpoint() (+13 more)

### Community 2 - "Catalog Filter Backend"
Cohesion: 0.12
Nodes (32): {closure#1}(), {closure#5}(), {closure#8}(), {closure#9}(), typee_active_cats(), typee_active_filters(), typee_ajax_filter_catalog(), typee_ajax_filter_count() (+24 more)

### Community 3 - "Cart & Checkout UI"
Cohesion: 0.08
Nodes (21): {closure#10}(), {closure#11}(), {closure#19}(), {closure#9}(), {closure#1}(), typee_cart_ribbon_html(), typee_compare_client_config(), typee_compare_presets() (+13 more)

### Community 4 - "Single Product Frontend"
Cohesion: 0.15
Nodes (15): activateThumb(), applyFragments(), clampQty(), lbOpen(), lbRender(), lbSource(), lbStep(), openSideCart() (+7 more)

### Community 5 - "Tracking & Warranty Backend"
Cohesion: 0.20
Nodes (13): typee_money(), typee_plain_price(), {closure#3}(), {closure#5}(), typee_ajax_lookup_order(), typee_ajax_submit_warranty(), typee_tracking_calc_warranty(), typee_tracking_normalize_phone() (+5 more)

### Community 6 - "Custom Theme Routes"
Cohesion: 0.16
Nodes (8): {closure#2}(), {closure#6}(), {closure#7}(), {closure#8}(), typee_current_virtual(), typee_virtual_pages(), {closure#1}(), {closure#6}()

### Community 7 - "Single Product Backend"
Cohesion: 0.14
Nodes (7): {closure#4}(), typee_ajax_single_add_to_cart(), typee_single_modding_enabled(), typee_single_modding_price(), typee_single_review_images(), typee_single_review_stats(), typee_single_reviews_list()

### Community 8 - "Product Compare Frontend"
Cohesion: 0.27
Nodes (16): applyMatrixData(), esc(), fetchPickerProducts(), handleAddToCart(), icon(), loadMatrix(), openPicker(), renderEmptySlotCard() (+8 more)

### Community 9 - "Builder & Product Data"
Cohesion: 0.17
Nodes (11): typee_builder_catalog(), typee_builder_item(), typee_variation_label(), typee_discount_percent(), typee_product_group(), typee_product_image(), typee_product_specs(), typee_spec_map() (+3 more)

### Community 10 - "Catalog Filter Frontend"
Cohesion: 0.32
Nodes (11): activeCountFromForm(), applyViewMode(), finishLoading(), formParams(), loadCatalogUrl(), paintSlider(), parsePagedFromUrl(), scheduleCount() (+3 more)

### Community 11 - "Live Search Backend"
Cohesion: 0.25
Nodes (6): typee_stock_label(), typee_ajax_live_search(), typee_search_filter_ids_by_terms(), typee_search_find_product_ids(), typee_search_popular_keywords(), typee_search_run_query()

### Community 12 - "Main Theme Frontend"
Cohesion: 0.33
Nodes (7): bindToggle(), closeBox(), ensureOverlay(), initCountdown(), tick(), openBoxEl(), pad()

### Community 13 - "Quick Add Modal"
Cohesion: 0.39
Nodes (6): init(), refresh(), selection(), showMsg(), matches(), post()

### Community 14 - "Live Search Frontend"
Cohesion: 0.54
Nodes (7): closeDd(), escHtml(), fetchSuggestions(), highlight(), openDd(), renderLoading(), renderResponse()

### Community 15 - "Tracking & Warranty Frontend"
Cohesion: 0.62
Nodes (6): esc(), prefillRmaForm(), renderOrderResult(), runLookup(), setAlert(), switchTab()

### Community 16 - "Theme Setup & Assets"
Cohesion: 0.52
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), typee_asset_ver(), typee_style()

## Knowledge Gaps
- **58 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `typee_url()` connect `Cart & Checkout UI` to `Theme Setup & Assets`, `Catalog Filter Backend`, `Live Search Backend`?**
  _High betweenness centrality (0.072) - this node is a cross-community bridge._
- **Are the 12 inferred relationships involving `typee_url()` (e.g. with `{closure#1}()` and `{closure#10}()`) actually correct?**
  _`typee_url()` has 12 INFERRED edges - model-reasoned connections that need verification._
- **Should `Keyboard Builder Frontend` be split into smaller, more focused modules?**
  _Cohesion score 0.13623188405797101 - nodes in this community are weakly interconnected._
- **Why does `typee_money()` connect `Tracking & Warranty Backend` to `My Account Backend`, `Catalog Filter Backend`, `Cart & Checkout UI`, `Builder & Product Data`, `Live Search Backend`?**
  _High betweenness centrality (0.056) - this node is a cross-community bridge._
- **Are the 11 inferred relationships involving `typee_the_icon()` (e.g. with `{closure#10}()` and `{closure#11}()`) actually correct?**
  _`typee_the_icon()` has 11 INFERRED edges - model-reasoned connections that need verification._
- **Should `My Account Backend` be split into smaller, more focused modules?**
  _Cohesion score 0.06423034330011074 - nodes in this community are weakly interconnected._
- **Why does `typee_current_virtual()` connect `Custom Theme Routes` to `Theme Setup & Assets`, `Catalog Filter Backend`?**
  _High betweenness centrality (0.055) - this node is a cross-community bridge._