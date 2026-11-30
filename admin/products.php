<?php
require_once __DIR__ . "/../includes/functions.php";
requireAdmin();

function productEsc($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function productRupiah($value) {
    return "Rp " . number_format(
        (float) $value, 0, ",", "."
    );
}

// Folder foto berada di assets/images/products/
$uploadDirectory = dirname(__DIR__)
    . "/assets/images/products/";

$error = "";
$editProduct = null;

// Pastikan folder tersedia
if (!is_dir($uploadDirectory)) {
    if (!mkdir($uploadDirectory, 0755, true)
        && !is_dir($uploadDirectory)) {
        $error = "Folder foto produk gagal dibuat.";
    }
}

// Fungsi upload foto, hasil berupa path untuk database
function uploadProductImage($file, $directory) {
    if (!$file || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new Exception("Upload foto gagal.");
    }

    if ($file["size"] > 2 * 1024 * 1024) {
        throw new Exception(
            "Ukuran foto maksimal 2 MB."
        );
    }

    if (!is_uploaded_file($file["tmp_name"])) {
        throw new Exception("File upload tidak valid.");
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))
        ->file($file["tmp_name"]);

    $allowed = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($allowed[$mime])) {
        throw new Exception(
            "Foto harus JPG, PNG, atau WebP."
        );
    }

    // Pastikan file benar-benar berupa gambar
    if (@getimagesize($file["tmp_name"]) === false) {
        throw new Exception(
            "File bukan gambar yang valid."
        );
    }

    if (!is_dir($directory) || !is_writable($directory)) {
        throw new Exception(
            "Folder foto tidak dapat ditulisi."
        );
    }

    $filename = bin2hex(random_bytes(16))
        . "." . $allowed[$mime];

    $destination = $directory . $filename;

    if (!move_uploaded_file(
        $file["tmp_name"],
        $destination
    )) {
        throw new Exception(
            "Foto gagal disimpan ke folder produk."
        );
    }

    return "assets/images/products/" . $filename;
}

// Memproses tambah/edit/nonaktifkan produk
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();

    $action = $_POST["action"] ?? "";
    $newImage = null;

    try {
        if ($action === "save") {

            $idRaw = trim((string)($_POST["id"] ?? ""));

$id = null;

if ($idRaw !== "" && $idRaw !== "0") {
    $id = filter_var(
        $idRaw,
        FILTER_VALIDATE_INT
    );

    if ($id === false || $id < 1) {
        throw new Exception("ID produk tidak valid.");
    }
}

            $name = trim($_POST["name"] ?? "");
            $description = trim(
                $_POST["description"] ?? ""
            );

            $price = $_POST["price"] ?? "";
            $stock = $_POST["stock"] ?? "";
            $isActive = isset($_POST["is_active"]) ? 1 : 0;

            if ($name === "" || strlen($name) > 150) {
                throw new Exception(
                    "Nama produk wajib diisi, maksimal 150 karakter."
                );
            }

            if (
                !is_numeric($price) ||
                (float)$price <= 0
            ) {
                throw new Exception(
                    "Harga produk harus lebih dari 0."
                );
            }

            if (
                filter_var(
                    $stock,
                    FILTER_VALIDATE_INT
                ) === false ||
                (int)$stock < 0
            ) {
                throw new Exception(
                    "Stok harus berupa angka 0 atau lebih."
                );
            }

            // Gunakan NULL untuk produk baru
            $oldImage = null;

            if ($id) {
                $stmt = $pdo->prepare(
                    "SELECT image FROM products WHERE id = ?"
                );
                $stmt->execute([$id]);

                $existing = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$existing) {
                    throw new Exception(
                        "Produk tidak ditemukan."
                    );
                }

                $oldImage = $existing["image"];
            }

            // Foto baru opsional saat edit
            $newImage = uploadProductImage(
                $_FILES["image"] ?? null,
                $uploadDirectory
            );

            $imagePath = $newImage ?? $oldImage;

            if ($id) {
                $stmt = $pdo->prepare(
                    "UPDATE products
                     SET name = ?,
                         description = ?,
                         price = ?,
                         stock = ?,
                         image = ?,
                         is_active = ?
                     WHERE id = ?"
                );

                $stmt->execute([
                    $name,
                    $description,
                    $price,
                    (int)$stock,
                    $imagePath,
                    $isActive,
                    $id
                ]);

            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO products
                     (name, description, price,
                      stock, image, is_active)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $name,
                    $description,
                    $price,
                    (int)$stock,
                    $imagePath,
                    $isActive
                ]);
            }

            // Foto lama dihapus hanya setelah database sukses.
            // Hanya hapus file yang berada di folder produk kita.
            if (
                $newImage &&
                $oldImage &&
                $oldImage !== $newImage &&
                str_starts_with(
                    $oldImage,
                    "assets/images/products/"
                )
            ) {
                $oldFilename = basename($oldImage);
                $oldPath = $uploadDirectory . $oldFilename;

                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            header("Location: products.php?saved=1");
            exit;

        } elseif ($action === "toggle") {

            $id = filter_var(
                $_POST["id"] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$id) {
                throw new Exception(
                    "ID produk tidak valid."
                );
            }

            $stmt = $pdo->prepare(
                "UPDATE products
                 SET is_active = CASE
                     WHEN is_active = 1 THEN 0
                     ELSE 1
                 END
                 WHERE id = ?"
            );

            $stmt->execute([$id]);

            header("Location: products.php?saved=1");
            exit;

        } else {
            throw new Exception("Aksi tidak valid.");
        }

    } catch (Throwable $e) {

        // Bersihkan foto baru jika penyimpanan DB gagal
        if ($newImage) {
            $newPath = dirname(__DIR__) . "/" . $newImage;

            if (is_file($newPath)) {
                @unlink($newPath);
            }
        }

        $error = $e->getMessage();
    }
}

// Mengambil produk yang akan diedit
$editId = filter_input(
    INPUT_GET,
    "edit",
    FILTER_VALIDATE_INT
);

if ($editId) {
    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE id = ?"
    );
    $stmt->execute([$editId]);
    $editProduct = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Daftar produk
$stmt = $pdo->query(
    "SELECT * FROM products ORDER BY id DESC"
);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Kelola Produk - Cheese Fruit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

    <link rel="stylesheet"
          href="../assets/css/admin-dashboard.css">
</head>
<body class="admin-body">

<div class="admin-shell">
    <?php require __DIR__ . "/../includes/admin_sidebar.php"; ?>

    <div class="admin-main">

<main class="admin-page">

    <div class="admin-topbar">
        <div>
            <span class="admin-eyebrow">KATALOG</span>
            <h1>Kelola Produk</h1>
            <p>
                Tambahkan dan perbarui produk,
                termasuk foto produk.
            </p>
        </div>

        <div class="admin-profile">
            <span class="admin-avatar">A</span>

            <div>
                <strong>Administrator</strong>
                <small>Admin Panel</small>
            </div>
        </div>
    </div>

    <?php if (isset($_GET["saved"])): ?>
        <div class="admin-message success">
            Perubahan produk berhasil disimpan.
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="admin-message error">
            <?= productEsc($error) ?>
        </div>
    <?php endif; ?>

    <section class="admin-panel">

        <h2>
            <?= $editProduct
                ? "Edit Produk"
                : "Tambah Produk" ?>
        </h2>

        <form method="POST"
              enctype="multipart/form-data"
              class="admin-form-grid">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= productEsc(csrfToken()) ?>">

            <input type="hidden"
                   name="action"
                   value="save">

            <input type="hidden"
                   name="id"
                   value="<?= (int)($editProduct["id"] ?? 0) ?>">

            <div class="admin-field full">
                <label>Nama Produk</label>

                <input type="text"
                       name="name"
                       maxlength="150"
                       required
                       value="<?= productEsc(
                           $editProduct["name"] ?? ""
                       ) ?>">
            </div>

            <div class="admin-field full">
                <label>Deskripsi</label>

                <textarea name="description"
                          rows="3"><?= productEsc(
                    $editProduct["description"] ?? ""
                ) ?></textarea>
            </div>

            <div class="admin-field">
                <label>Harga (Rp)</label>

                <input type="number"
                       name="price"
                       min="1"
                       step="1"
                       required
                       value="<?= productEsc(
                           $editProduct["price"] ?? ""
                       ) ?>">
            </div>

            <div class="admin-field">
                <label>Stok</label>

                <input type="number"
                       name="stock"
                       min="0"
                       step="1"
                       required
                       value="<?= productEsc(
                           $editProduct["stock"] ?? 0
                       ) ?>">
            </div>

            <div class="admin-field full">
                <label>Foto Produk</label>

                <?php if (
                    $editProduct &&
                    !empty($editProduct["image"])
                ): ?>

                    <img
                        src="../<?= productEsc(
                            $editProduct["image"]
                        ) ?>"
                        alt="Foto produk"
                        class="admin-preview">

                    <p class="admin-note">
                        Foto saat ini. Pilih foto baru
                        jika ingin menggantinya.
                    </p>

                <?php endif; ?>

                <input type="file"
                       name="image"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                <span class="admin-note">
                    JPG, PNG, atau WebP. Maksimal 2 MB.
                    Kosongkan jika tidak ingin mengganti foto.
                </span>
            </div>

            <div class="admin-field full">
                <label class="admin-check">
                    <input type="checkbox"
                           name="is_active"
                           value="1"
                           <?= (int)(
                               $editProduct["is_active"] ?? 1
                           ) === 1 ? "checked" : "" ?>>
                    Tampilkan produk di katalog
                </label>
            </div>

            <div class="admin-field full">
                <div class="admin-btn-group">

                    <button type="submit"
                            class="admin-btn primary">
                        Simpan Produk
                    </button>

                    <?php if ($editProduct): ?>
                        <a href="products.php"
                           class="admin-btn secondary">
                            Batal Edit
                        </a>
                    <?php endif; ?>

                </div>
            </div>

        </form>
    </section>

    <section class="admin-panel">
        <h2>Daftar Produk</h2>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td>
                            <?php if (!empty($product["image"])): ?>
                                <img
                                    class="admin-thumb"
                                    src="../<?= productEsc(
                                        $product["image"]
                                    ) ?>"
                                    alt="<?= productEsc(
                                        $product["name"]
                                    ) ?>">
                            <?php else: ?>
                                <span class="admin-note">
                                    Belum ada foto
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <strong>
                                <?= productEsc(
                                    $product["name"]
                                ) ?>
                            </strong>
                        </td>

                        <td>
                            <?= productRupiah(
                                $product["price"]
                            ) ?>
                        </td>

                        <td>
                            <?= (int)$product["stock"] ?>
                        </td>

                        <td>
                            <span class="admin-badge <?= (int)$product["is_active"] === 1
                                ? "success" : "neutral" ?>">
                                <?= (int)$product["is_active"] === 1
                                    ? "Aktif" : "Nonaktif" ?>
                            </span>
                        </td>

                        <td>
                            <div class="admin-btn-group">

                                <a
                                    class="admin-btn small secondary"
                                    href="products.php?edit=<?= (int)$product["id"] ?>">
                                    Edit
                                </a>

                                <form method="POST">
                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= productEsc(
                                               csrfToken()
                                           ) ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="toggle">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= (int)$product["id"] ?>">

                                    <button type="submit"
                                            class="admin-btn secondary small">
                                        <?= (int)$product["is_active"] === 1
                                            ? "Nonaktifkan"
                                            : "Aktifkan" ?>
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$products): ?>
                    <tr>
                        <td colspan="6">
                            <div class="admin-empty">
                                Belum ada produk.
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>
    </div>
</div>


</body>
</html>
