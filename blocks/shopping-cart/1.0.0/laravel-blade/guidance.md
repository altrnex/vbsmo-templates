# Shopping cart

Work in `apps/web`. Copy the reference files and timestamp create_shop_tables.php after the Admin migrations. Require routes/shop.php from routes/web.php before CMS and other catch-all routes. Use the existing Filament panel's resource discovery. Keep products, categories and orders restricted to admins, even when editors can enter the panel. Serve product images from the public disk and enable the storage link.

Set SHOP_ORDER_EMAIL to the shop recipient before accepting requests. Set SHOP_CURRENCY to the catalogue currency (default RUB) before adding products. Store prices in integer minor units. Format catalogue prices with SHOP_CURRENCY and the site’s locale. Each order snapshots its currency for receipts and admin views. The guest session stores quantities; checkout re-reads price, availability and stock, records the order and sends both messages synchronously through the Email block. Keep order request wording, the opaque receipt URL and the status transitions.

Adapt the Blade views to the site's layout, navigation and language. Extend fields together in a new migration, the model, form validation, admin resource and relevant views. Keep the controller responsible for price and stock calculations. Show upload limits per the Admin guidance. Run migrations, the normal frontend build and `project_check block-check shopping-cart` before reporting done.
