<?php
declare(strict_types=1);

$pageTitle = 'Shop Electronics — BuyVerse.lk';
require_once __DIR__ . '/includes/header.php';

$categories = getActiveCategories($pdo);

// Category counts
$countRows = $pdo->query(
    'SELECT category_id, COUNT(*) AS total FROM products WHERE is_active = 1 GROUP BY category_id'
)->fetchAll();
$catCounts = [];
foreach ($countRows as $cr) {
    $catCounts[(int)$cr['category_id']] = (int)$cr['total'];
}

$search = trim((string)($_GET['q'] ?? ''));
$categorySlug = trim((string)($_GET['category'] ?? ''));
$filter = trim((string)($_GET['filter'] ?? ''));
$sort = trim((string)($_GET['sort'] ?? 'newest'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;

$where = ['p.is_active = 1'];
$params = [];

if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.brand LIKE ? OR p.short_description LIKE ? OR p.description LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

$activeCategory = null;
if ($categorySlug !== '') {
    foreach ($categories as $cat) {
        if ($cat['slug'] === $categorySlug) {
            $activeCategory = $cat;
            break;
        }
    }
    if ($activeCategory) {
        $where[] = 'p.category_id = ?';
        $params[] = (int)$activeCategory['id'];
    }
}

if ($filter === 'offers') {
    $where[] = '(p.is_special_offer = 1 OR (p.offer_price IS NOT NULL AND p.offer_price < p.price))';
} elseif ($filter === 'bestseller') {
    $where[] = 'p.is_best_seller = 1';
} elseif ($filter === 'featured') {
    $where[] = 'p.is_featured = 1';
} elseif ($filter === 'in_stock') {
    $where[] = 'p.stock > 0';
}

$orderBy = match ($sort) {
    'price_asc'  => 'COALESCE(NULLIF(p.offer_price, 0), p.price) ASC',
    'price_desc' => 'COALESCE(NULLIF(p.offer_price, 0), p.price) DESC',
    'name_asc'   => 'p.name ASC',
    default      => 'p.created_at DESC, p.id DESC',
};

$whereSql = implode(' AND ', $where);

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE {$whereSql}");
$totalStmt->execute($params);
$totalProducts = (int)$totalStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalProducts / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
    COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1), 5) AS avg_rating,
    (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE {$whereSql}
    ORDER BY {$orderBy}
    LIMIT {$perPage} OFFSET {$offset}";

$prodStmt = $pdo->prepare($sql);
$prodStmt->execute($params);
$products = $prodStmt->fetchAll();

$buildShopUrl = static function (array $overrides = []) use ($search, $categorySlug, $filter, $sort): string {
    $query = array_filter([
        'q'        => $overrides['q'] ?? $search,
        'category' => $overrides['category'] ?? $categorySlug,
        'filter'   => $overrides['filter'] ?? $filter,
        'sort'     => $overrides['sort'] ?? $sort,
        'page'     => $overrides['page'] ?? null,
    ], static fn($v) => $v !== null && $v !== '');
    return url('shop.php') . ($query ? '?' . http_build_query($query) : '');
};
?>

<section class="bg-bv-dark text-white py-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h2 mb-1"><?= $activeCategory ? e($activeCategory['name']) : 'All Electronics & Accessories' ?></h1>
                <p class="small text-light opacity-75 mb-0">
                    <?= $totalProducts ?> product<?= $totalProducts === 1 ? '' : 's' ?> available
                    <?= $search !== '' ? ' matching "' . e($search) . '"' : '' ?>
                </p>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a class="text-info text-decoration-none" href="<?= e(url('index.php')) ?>">Home</a></li>
                    <li class="breadcrumb-item active text-light" aria-current="page">Shop</li>
                </ol>
            </nav>
        </div>
    </div>
</section>

<div class="container py-5">
    <div class="row g-4">
        <!-- Sidebar Filters -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm p-3 mb-4">
                <h2 class="h5 text-bv-primary fw-bold mb-3">Search</h2>
                <form action="<?= e(url('shop.php')) ?>" method="get">
                    <?php if ($categorySlug !== ''): ?><input type="hidden" name="category" value="<?= e($categorySlug) ?>"><?php endif; ?>
                    <?php if ($sort !== ''): ?><input type="hidden" name="sort" value="<?= e($sort) ?>"><?php endif; ?>
                    <div class="input-group">
                        <input type="text" name="q" class="form-control" placeholder="Search products..." value="<?= e($search) ?>">
                        <button class="btn btn-primary" type="submit" aria-label="Search"><i class="fa fa-search"></i></button>
                    </div>
                </form>
            </div>

            <div class="card border-0 shadow-sm p-3 mb-4">
                <h2 class="h5 text-bv-primary fw-bold mb-3">Categories</h2>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <a href="<?= e($buildShopUrl(['category' => '', 'page' => 1])) ?>" class="text-decoration-none <?= $categorySlug === '' ? 'fw-bold text-bv-primary' : 'text-dark' ?>">
                            All Categories
                        </a>
                        <span class="badge bg-light text-dark"><?= array_sum($catCounts) ?></span>
                    </li>
                    <?php foreach ($categories as $cat): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <a href="<?= e($buildShopUrl(['category' => $cat['slug'], 'page' => 1])) ?>" class="text-decoration-none <?= $categorySlug === $cat['slug'] ? 'fw-bold text-bv-primary' : 'text-dark' ?>">
                                <?= e($cat['name']) ?>
                            </a>
                            <span class="badge bg-light text-dark"><?= $catCounts[(int)$cat['id']] ?? 0 ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="card border-0 shadow-sm p-3">
                <h2 class="h5 text-bv-primary fw-bold mb-3">Quick Filters</h2>
                <div class="d-grid gap-2">
                    <a href="<?= e($buildShopUrl(['filter' => '', 'page' => 1])) ?>" class="btn btn-sm <?= $filter === '' ? 'btn-primary' : 'btn-outline-bv' ?>">All Items</a>
                    <a href="<?= e($buildShopUrl(['filter' => 'featured', 'page' => 1])) ?>" class="btn btn-sm <?= $filter === 'featured' ? 'btn-primary' : 'btn-outline-bv' ?>">Featured</a>
                    <a href="<?= e($buildShopUrl(['filter' => 'bestseller', 'page' => 1])) ?>" class="btn btn-sm <?= $filter === 'bestseller' ? 'btn-primary' : 'btn-outline-bv' ?>">Best Sellers</a>
                    <a href="<?= e($buildShopUrl(['filter' => 'offers', 'page' => 1])) ?>" class="btn btn-sm <?= $filter === 'offers' ? 'btn-primary' : 'btn-outline-bv' ?>">Special Offers</a>
                    <a href="<?= e($buildShopUrl(['filter' => 'in_stock', 'page' => 1])) ?>" class="btn btn-sm <?= $filter === 'in_stock' ? 'btn-primary' : 'btn-outline-bv' ?>">In Stock Only</a>
                    <?php if ($search !== '' || $categorySlug !== '' || $filter !== ''): ?>
                        <a href="<?= e(url('shop.php')) ?>" class="btn btn-sm btn-outline-danger mt-2">Reset All Filters</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Product Grid -->
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center bg-white p-3 rounded-3 shadow-sm mb-4 gap-2">
                <div class="small text-muted">
                    Showing <?= $totalProducts > 0 ? ($offset + 1) : 0 ?>–<?= min($offset + $perPage, $totalProducts) ?> of <?= $totalProducts ?> results
                </div>
                <form method="get" action="<?= e(url('shop.php')) ?>" class="d-flex align-items-center gap-2">
                    <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
                    <?php if ($categorySlug !== ''): ?><input type="hidden" name="category" value="<?= e($categorySlug) ?>"><?php endif; ?>
                    <?php if ($filter !== ''): ?><input type="hidden" name="filter" value="<?= e($filter) ?>"><?php endif; ?>
                    <label for="sortSelect" class="small text-muted mb-0 text-nowrap">Sort by:</label>
                    <select id="sortSelect" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
                    </select>
                </form>
            </div>

            <?php if (empty($products)): ?>
                <div class="card border-0 shadow-sm p-5 text-center">
                    <i class="fa fa-box-open fa-3x text-muted mb-3"></i>
                    <h3 class="h4 text-bv-primary">No products found</h3>
                    <p class="text-muted">Try adjusting your search query or clearing your category filter.</p>
                    <div><a href="<?= e(url('shop.php')) ?>" class="btn btn-primary">Browse All Products</a></div>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($products as $product): ?>
                        <div class="col-12 col-sm-6 col-md-4">
                            <?php include __DIR__ . '/includes/product-card.php'; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="mt-5" aria-label="Product pagination">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= e($buildShopUrl(['page' => max(1, $page - 1)])) ?>">Previous</a>
                            </li>
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= e($buildShopUrl(['page' => $p])) ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= e($buildShopUrl(['page' => min($totalPages, $page + 1)])) ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
