<?php
require "php/auth.php";
require "php/header.php";
require "php/sidebar.php";

// Удаление товара
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM product_images WHERE product_id=$id");
    mysqli_query($conn, "DELETE FROM products WHERE id=$id");
    header("Location: products.php");
    exit();
}

// Добавление / редактирование товара
if (isset($_POST['save'])) {
    $id          = (int)($_POST['id'] ?? 0);
    $name        = $_POST['name'];
    $price       = (float)$_POST['price'];
    $stock       = (int)$_POST['stock'];
    $category_id = (int)$_POST['category_id'];
    $supplier_id = (int)$_POST['supplier_id'];
    $brand       = $_POST['brand'];
    $franchise   = $_POST['franchise'];
    $height      = $_POST['height'];
    $description = $_POST['description'];
    $is_new      = isset($_POST['is_new'])      ? 1 : 0;
    $is_popular  = isset($_POST['is_popular'])  ? 1 : 0;
    $is_preorder = isset($_POST['is_preorder']) ? 1 : 0;
    $is_sale     = isset($_POST['is_sale'])     ? 1 : 0;
    $release_date = $_POST['release_date'] ?: null;

    if ($id > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE products SET name=?, price=?, stock=?, category_id=?, supplier_id=?, brand=?, franchise=?, height=?, description=?, is_new=?, is_popular=?, is_preorder=?, is_sale=?, release_date=? WHERE id=?");
        mysqli_stmt_bind_param(
    $stmt,
    "sdiiissssiiiisi",
    $name,
    $price,
    $stock,
    $category_id,
    $supplier_id,
    $brand,
    $franchise,
    $height,
    $description,
    $is_new,
    $is_popular,
    $is_preorder,
    $is_sale,
    $release_date,
    $id
);
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO products 
        (name, price, stock, category_id, supplier_id, brand, franchise, height, description, is_new, is_popular, is_preorder, is_sale, release_date) 
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

mysqli_stmt_bind_param($stmt, "sdiiissssiiiis", 
    $name, $price, $stock, $category_id, $supplier_id,
    $brand, $franchise, $height, $description,
    $is_new, $is_popular, $is_preorder, $is_sale, $release_date
);
    }
    mysqli_stmt_execute($stmt);
    $product_id = $id > 0 ? $id : mysqli_insert_id($conn);

    // Загрузка изображений
    if (!empty($_FILES['images']['name'][0])) {
        $upload_dir = "uploads/products/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        $is_first = true;
        foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
            $ext      = pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION);
            $filename = uniqid("img_") . "." . $ext;
            move_uploaded_file($tmp, $upload_dir . $filename);
            $url     = $upload_dir . $filename;
            $is_main = $is_first ? 1 : 0;
            $stmt2   = mysqli_prepare($conn, "INSERT INTO product_images (product_id, image_url, is_main) VALUES (?,?,?)");
            mysqli_stmt_bind_param($stmt2, "isi", $product_id, $url, $is_main);
            mysqli_stmt_execute($stmt2);
            $is_first = false;
        }
    }

    header("Location: products.php");
    exit();
}

// Удаление изображения
if (isset($_GET['del_img'])) {
    $img_id = (int)$_GET['del_img'];
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM product_images WHERE id=$img_id"));
    if ($row) {
        if (file_exists($row['image_url'])) unlink($row['image_url']);
        mysqli_query($conn, "DELETE FROM product_images WHERE id=$img_id");
    }
    header("Location: products.php?edit=" . (int)$_GET['pid']);
    exit();
}

// Загрузка данных для формы редактирования
$edit = null;
$edit_images = [];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE id=$edit_id"));
    $edit_images = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM product_images WHERE product_id=$edit_id"), MYSQLI_ASSOC);
}

$categories = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM categories ORDER BY name"), MYSQLI_ASSOC);
$suppliers  = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM suppliers ORDER BY name"), MYSQLI_ASSOC);

// Список товаров с фильтром
$search = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$where  = $search ? "WHERE p.name LIKE '%$search%' OR p.brand LIKE '%$search%'" : '';
$products = mysqli_fetch_all(mysqli_query($conn, "
    SELECT p.*, c.name AS cat_name, pi.image_url
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1
    $where
    ORDER BY p.id DESC
"), MYSQLI_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Товары</h3>
    <button class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#productModal">
        + Добавить товар
    </button>
</div>

<!-- Поиск -->
<form method="GET" class="mb-3 d-flex gap-2">
    <input class="form-control w-25" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Поиск по названию, бренду...">
    <button class="btn btn-outline-dark">Найти</button>
    <?php if ($search): ?>
        <a href="products.php" class="btn btn-outline-secondary">Сбросить</a>
    <?php endif; ?>
</form>

<!-- Таблица товаров -->
<table class="table table-bordered table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Фото</th>
            <th>Название</th>
            <th>Цена</th>
            <th>Остаток</th>
            <th>Категория</th>
            <th>Флаги</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($products as $p): ?>
    <tr>
        <td><?= $p['id'] ?></td>
        <td>
            <?php if ($p['image_url']): ?>
                <img src="<?= htmlspecialchars($p['image_url']) ?>" width="50" height="50" style="object-fit:cover; border-radius:4px;">
            <?php else: ?>
                <span class="text-muted">—</span>
            <?php endif; ?>
        </td>
        <td>
            <strong><?= htmlspecialchars($p['name']) ?></strong>
            <?php if ($p['brand']): ?>
                <br><small class="text-muted"><?= htmlspecialchars($p['brand']) ?></small>
            <?php endif; ?>
        </td>
        <td><?= number_format($p['price'], 2) ?> ₽</td>
        <td>
            <?php if ($p['stock'] == 0): ?>
                <span class="badge bg-danger">Нет</span>
            <?php elseif ($p['stock'] < 5): ?>
                <span class="badge bg-warning text-dark"><?= $p['stock'] ?></span>
            <?php else: ?>
                <span class="badge bg-success"><?= $p['stock'] ?></span>
            <?php endif; ?>
        </td>
        <td><?= htmlspecialchars($p['cat_name'] ?? '—') ?></td>
        <td>
            <?php if ($p['is_new'])      echo '<span class="badge bg-info text-dark me-1">Новинка</span>'; ?>
            <?php if ($p['is_popular'])  echo '<span class="badge bg-warning text-dark me-1">Хит</span>'; ?>
            <?php if ($p['is_sale'])     echo '<span class="badge bg-danger me-1">Акция</span>'; ?>
            <?php if ($p['is_preorder']) echo '<span class="badge bg-secondary me-1">Предзаказ</span>'; ?>
        </td>
        <td>
            <a href="?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline-dark">Редактировать</a>
            <a href="?delete=<?= $p['id'] ?>" class="btn btn-sm btn-danger"
               onclick="return confirm('Удалить товар «<?= htmlspecialchars($p['name']) ?>»?')">Удалить</a>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($products)): ?>
        <tr><td colspan="8" class="text-center text-muted">Товары не найдены</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<!-- Модальное окно: добавление / редактирование -->
<?php
$modal_product = $edit ?? [];
$is_edit = !empty($edit);
?>
<div class="modal fade <?= $is_edit ? 'show d-block' : '' ?>" id="productModal" tabindex="-1" style="<?= $is_edit ? 'background:rgba(0,0,0,0.5)' : '' ?>">
<div class="modal-dialog modal-lg">
<div class="modal-content">
<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?= $modal_product['id'] ?? 0 ?>">
    <div class="modal-header">
        <h5 class="modal-title"><?= $is_edit ? 'Редактировать товар' : 'Новый товар' ?></h5>
        <a href="products.php" class="btn-close"></a>
    </div>
    <div class="modal-body">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label">Название *</label>
                <input class="form-control" name="name" required value="<?= htmlspecialchars($modal_product['name'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Цена (₽) *</label>
                <input class="form-control" name="price" type="number" step="0.01" required value="<?= $modal_product['price'] ?? '' ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Остаток</label>
                <input class="form-control" name="stock" type="number" value="<?= $modal_product['stock'] ?? 0 ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Категория</label>
                <select class="form-select" name="category_id">
                    <option value="">— не выбрано —</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($modal_product['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Поставщик</label>
                <select class="form-select" name="supplier_id">
                    <option value="">— не выбрано —</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="<?= $sup['id'] ?>" <?= ($modal_product['supplier_id'] ?? '') == $sup['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($sup['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Бренд</label>
                <input class="form-control" name="brand" value="<?= htmlspecialchars($modal_product['brand'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Франшиза</label>
                <input class="form-control" name="franchise" value="<?= htmlspecialchars($modal_product['franchise'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Высота</label>
                <select class="form-select" name="height">
                    <option value="">— не выбрано —</option>
                    <option value="До 15 см" <?= ($modal_product['height'] ?? '') == 'До 15 см' ? 'selected' : '' ?>>До 15 см</option>
                    <option value="15–25 см" <?= ($modal_product['height'] ?? '') == '15–25 см' ? 'selected' : '' ?>>15–25 см</option>
                    <option value="25 см +" <?= ($modal_product['height'] ?? '') == '25 см +' ? 'selected' : '' ?>>25 см +</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Дата выхода</label>
                <input class="form-control" name="release_date" type="date" value="<?= $modal_product['release_date'] ?? '' ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Описание</label>
                <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($modal_product['description'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label">Флаги</label><br>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="is_new" <?= !empty($modal_product['is_new']) ? 'checked' : '' ?>>
                    <label class="form-check-label">Новинка</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="is_popular" <?= !empty($modal_product['is_popular']) ? 'checked' : '' ?>>
                    <label class="form-check-label">Хит продаж</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="is_sale" <?= !empty($modal_product['is_sale']) ? 'checked' : '' ?>>
                    <label class="form-check-label">Акция</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="is_preorder" <?= !empty($modal_product['is_preorder']) ? 'checked' : '' ?>>
                    <label class="form-check-label">Предзаказ</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label">Изображения (можно несколько, первое — главное)</label>
                <input class="form-control" type="file" name="images[]" multiple accept="image/*">
            </div>

            <?php if (!empty($edit_images)): ?>
            <div class="col-12">
                <label class="form-label">Текущие фото</label>
                <div class="d-flex flex-wrap gap-2">
                <?php foreach ($edit_images as $img): ?>
                    <div class="position-relative">
                        <img src="<?= htmlspecialchars($img['image_url']) ?>" width="80" height="80" style="object-fit:cover; border-radius:4px; border:<?= $img['is_main'] ? '2px solid #000' : '1px solid #ccc' ?>">
                        <?php if ($img['is_main']): ?>
                            <span class="badge bg-dark position-absolute top-0 start-0" style="font-size:9px">Главное</span>
                        <?php endif; ?>
                        <a href="?del_img=<?= $img['id'] ?>&pid=<?= $edit['id'] ?>" 
                           class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0" 
                           style="width:18px;height:18px;font-size:11px;line-height:18px;text-align:center;"
                           onclick="return confirm('Удалить фото?')">×</a>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="modal-footer">
        <a href="products.php" class="btn btn-outline-secondary">Отмена</a>
        <button type="submit" name="save" class="btn btn-dark">Сохранить</button>
    </div>
</form>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!$is_edit): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = new bootstrap.Modal(document.getElementById('productModal'));
    <?php if (isset($_GET['add'])): ?> modal.show(); <?php endif; ?>
});
</script>
<?php endif; ?>

<?php require "php/footer.php"; ?>
