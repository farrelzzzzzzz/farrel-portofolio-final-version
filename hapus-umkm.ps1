# Jalankan di folder project (yang berisi file artisan)
Remove-Item -LiteralPath 'app/Models/UmkmCategory.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'app/Models/UmkmSetting.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'app/Models/UmkmOrderItem.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'app/Models/UmkmOrder.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'app/Models/UmkmProduct.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'app/Http/Controllers/UmkmFrontController.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'app/Http/Controllers/UmkmAdminController.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'routes/umkm.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'database/seeders/UmkmSeeder.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'README_UMKM.md' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'resources/views/umkm/admin/dashboard.blade.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'resources/views/umkm/admin/categories.blade.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'resources/views/umkm/admin/products.blade.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'resources/views/umkm/admin/settings.blade.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'resources/views/umkm/admin/orders.blade.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'resources/views/umkm/admin/layout.blade.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'resources/views/umkm/front/index.blade.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'resources/views/umkm/front/show.blade.php' -ErrorAction SilentlyContinue
Remove-Item -LiteralPath 'resources/views/umkm' -Recurse -ErrorAction SilentlyContinue
php artisan optimize:clear
