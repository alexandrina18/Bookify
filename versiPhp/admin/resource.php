<?php
require_once __DIR__ . '/../includes/layout.php';
require_admin();

$config = [
 'books'=>['title'=>'Buku','table'=>'books','columns'=>['cover_url'=>'Sampul','book_id'=>'ID Buku','title'=>'Judul','author'=>'Pengarang','publisher'=>'Penerbit','year'=>'Tahun','pages'=>'Halaman','genre'=>'Genre','stock'=>'Stok','available'=>'Tersedia'],'fields'=>['book_id'=>'text','title'=>'text','author'=>'text','cover_url'=>'text','year'=>'number','pages'=>'number','genre'=>'text','synopsis'=>'textarea','stock'=>'number','publisher_id'=>'select_publisher']],
 'publishers'=>['title'=>'Penerbit','table'=>'publishers','columns'=>['name'=>'Nama','location'=>'Lokasi'],'fields'=>['name'=>'text','location'=>'text']],
];
if (!isset($resource) || !isset($config[$resource])) { http_response_code(404); exit('Halaman tidak ditemukan.'); }
$item = $config[$resource]; $db = pdo();
$csrfToken = $_SESSION['resource_csrf_token'] ?? '';
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['resource_csrf_token'] = $csrfToken;
}

function render_resource_field(string $field, string $type, mixed $value, array $publishers): void
{
    $labels = [
        'book_id'=>'ID Buku', 'title'=>'Judul', 'author'=>'Pengarang', 'cover_url'=>'URL Sampul',
        'year'=>'Tahun', 'pages'=>'Jumlah Halaman', 'genre'=>'Genre', 'synopsis'=>'Sinopsis',
        'stock'=>'Stok', 'publisher_id'=>'Penerbit', 'name'=>'Nama', 'location'=>'Lokasi',
    ];
    $label = $labels[$field] ?? str_replace('_', ' ', $field);
    $required = in_array($field, ['book_id', 'title', 'author', 'name', 'stock'], true);
    $wide = $type === 'textarea' ? ' wide' : '';
    echo '<div class="form-row resource-field' . $wide . '"><label>' . e($label);

    if ($type === 'textarea') {
        echo '<textarea name="' . e($field) . '">' . e($value ?? '') . '</textarea>';
    } elseif ($type === 'select_publisher') {
        echo '<select name="publisher_id"><option value="">— Tanpa penerbit —</option>';
        foreach ($publishers as $publisher) {
            $selected = (string)($value ?? '') === (string)$publisher['id'] ? ' selected' : '';
            echo '<option value="' . (int)$publisher['id'] . '"' . $selected . '>' . e($publisher['name']) . '</option>';
        }
        echo '</select>';
    } else {
        $min = $type === 'number' ? ' min="0"' : '';
        $requiredAttribute = $required ? ' required' : '';
        echo '<input type="' . e($type) . '" name="' . e($field) . '" value="' . e($value ?? '') . '"' . $min . $requiredAttribute . '>';
    }

    echo '</label></div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $idInput = $_POST['id'] ?? null;
    $id = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT) : false;
    $returnSearch = is_string($_POST['return_search'] ?? null)
        ? trim($_POST['return_search'])
        : (is_string($_POST['return_id'] ?? null) ? trim($_POST['return_id']) : '');
    $returnPath = 'admin/' . $resource . '.php' . ($resource === 'books' && $returnSearch !== '' ? '?q=' . rawurlencode($returnSearch) : '');
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        flash('Permintaan tidak valid. Silakan coba lagi.', 'error');
        redirect($returnPath);
    }
    try {
        if (in_array($action, ['update','delete'], true) && ($id === false || $id < 1)) {
            flash('Data tidak valid.', 'error');
        } elseif ($action === 'delete') {
            $record = one('SELECT id FROM ' . $item['table'] . ' WHERE id=?', [$id]);
            if (!$record) {
                flash('Data tidak ditemukan.', 'error');
            } elseif ($resource === 'books' && count_of('borrowings', 'book_id=?', [$id]) > 0) {
                flash('Buku tidak dapat dihapus karena memiliki riwayat peminjaman.', 'error');
            } elseif (!archive_and_delete($item['table'], (int)$id)) {
                flash('Data tidak ditemukan.', 'error');
            } else {
                flash('Data berhasil dihapus.');
            }
        } elseif (in_array($action, ['create','update'], true)) {
            if ($action === 'update' && !in_array($resource, ['books','publishers'], true)) {
                flash('Data ini tidak dapat diedit dari halaman ini.', 'error');
                redirect($returnPath);
            }

            $values = [];
            $inputError = '';
            foreach ($item['fields'] as $field=>$type) {
                $input = $_POST[$field] ?? '';
                if (!is_string($input)) {
                    $inputError = 'Data formulir tidak valid.';
                    break;
                }
                $value = trim($input);
                if (in_array($field, ['year','pages','stock','publisher_id'], true)) {
                    if ($value === '') {
                        $value = null;
                    } else {
                        $number = filter_var($value, FILTER_VALIDATE_INT);
                        if ($number === false || $number < 0) {
                            $inputError = 'Nilai angka tidak valid.';
                            break;
                        }
                        $value = $number;
                    }
                }
                $values[$field] = $value;
            }

            foreach (['book_id','title','author','name','stock'] as $requiredField) {
                if (array_key_exists($requiredField, $values) && ($values[$requiredField] === null || $values[$requiredField] === '')) {
                    $inputError = 'Data wajib diisi.';
                }
            }
            if ($resource === 'books' && isset($values['publisher_id']) && $values['publisher_id'] !== null
                && !one('SELECT id FROM publishers WHERE id=?', [$values['publisher_id']])) {
                $inputError = 'Penerbit yang dipilih tidak ditemukan.';
            }
            if ($inputError !== '') {
                flash($inputError, 'error');
            } elseif ($action === 'create') {
                $columns = array_keys($values);
                $insertValues = array_values($values);
                if ($resource === 'books') {
                    $columns[] = 'available';
                    $insertValues[] = (int)($values['stock'] ?? 0);
                }
                $placeholders = implode(',', array_fill(0, count($columns), '?'));
                execute('INSERT INTO ' . $item['table'] . ' (' . implode(',', $columns) . ') VALUES (' . $placeholders . ')', $insertValues);
                flash('Data baru berhasil ditambahkan.');
            } else {
                $record = one('SELECT * FROM ' . $item['table'] . ' WHERE id=?', [$id]);
                if (!$record) {
                    flash('Data tidak ditemukan.', 'error');
                } elseif ($resource === 'books') {
                    $duplicate = one('SELECT id FROM books WHERE book_id=? AND id<>?', [$values['book_id'], $id]);
                    $borrowed = max(0, (int)$record['stock'] - (int)$record['available']);
                    if ($duplicate) {
                        flash('ID buku tersebut sudah digunakan.', 'error');
                    } elseif ((int)$values['stock'] < $borrowed) {
                        flash('Stok tidak boleh kurang dari jumlah buku yang sedang dipinjam (' . $borrowed . ').', 'error');
                    } else {
                        $values['available'] = (int)$values['stock'] - $borrowed;
                        $assignments = implode(',', array_map(static fn(string $field): string => $field . '=?', array_keys($values)));
                        $updateValues = array_values($values);
                        $updateValues[] = $id;
                        execute('UPDATE books SET ' . $assignments . ',updated_at=CURRENT_TIMESTAMP WHERE id=?', $updateValues);
                        flash('Data buku berhasil diperbarui.');
                    }
                } else {
                    $assignments = implode(',', array_map(static fn(string $field): string => $field . '=?', array_keys($values)));
                    $updateValues = array_values($values);
                    $updateValues[] = $id;
                    execute('UPDATE ' . $item['table'] . ' SET ' . $assignments . ',updated_at=CURRENT_TIMESTAMP WHERE id=?', $updateValues);
                    flash('Data penerbit berhasil diperbarui.');
                }
            }
        } else {
            flash('Aksi tidak dikenali.', 'error');
        }
    } catch (PDOException $error) {
        flash('Gagal menyimpan data. Pastikan data valid dan tidak duplikat.', 'error');
    }
    redirect($returnPath);
}
$filter = trim($_GET['q'] ?? $_GET['id'] ?? '');
$listParams = [];
if ($resource === 'books') {
    $listSql = 'SELECT b.*,p.name publisher FROM books b LEFT JOIN publishers p ON p.id=b.publisher_id';
    if ($filter !== '') {
        $listSql .= " WHERE b.book_id LIKE ? OR b.title LIKE ? OR b.author LIKE ? OR COALESCE(b.genre,'') LIKE ? OR COALESCE(p.name,'') LIKE ?";
        $needle = '%' . $filter . '%';
        $listParams = array_fill(0, 5, $needle);
    }
    $listSql .= ' ORDER BY b.title';
} else {
    $listSql = 'SELECT * FROM ' . $item['table'] . ' ORDER BY id DESC';
}
$data = rows($listSql, $listParams);
$publishers = $resource === 'books' ? rows('SELECT id,name FROM publishers ORDER BY name') : [];
$publisherBooks = [];
if ($resource === 'publishers') {
    foreach (rows('SELECT id,book_id,title,author,publisher_id FROM books WHERE publisher_id IS NOT NULL ORDER BY title') as $book) {
        $publisherBooks[(int)$book['publisher_id']][] = $book;
    }
}
page_head($item['title'], true);
admin_heading($item['title'], 'Kelola data ' . strtolower($item['title']) . ' perpustakaan');
?>
<?php if ($resource === 'books'): ?>
    <form class="toolbar admin-id-search" method="get">
        <input name="q" value="<?= e($filter) ?>" placeholder="Cari judul, pengarang, ID buku, genre, atau penerbit">
        <button type="submit" class="btn btn-primary">Cari</button>
        <a class="button secondary btn btn-secondary" href="<?= e(url('admin/' . $resource . '.php')) ?>">Reset</a>
    </form>
<?php endif; ?>

<details class="modal">
    <summary>+ Tambah <?= e(rtrim($item['title'], 's')) ?></summary>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="return_search" value="<?= e($filter) ?>">
        <div class="form-grid">
            <?php foreach ($item['fields'] as $field=>$type): ?>
                <?php render_resource_field($field, $type, '', $publishers); ?>
            <?php endforeach; ?>
        </div>
        <button class="btn btn-primary">Simpan</button>
    </form>
</details>

<section class="card table-card">
    <table>
        <thead>
            <tr>
                <?php foreach ($item['columns'] as $label): ?><th><?= e($label) ?></th><?php endforeach; ?>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data as $row): ?>
                <tr>
                    <?php foreach ($item['columns'] as $field=>$label): ?>
                        <td>
                            <?php if ($field === 'cover_url'): ?>
                                <?php if (!empty($row['cover_url'])): ?>
                                    <img src="<?= e(str_starts_with($row['cover_url'], 'http') ? $row['cover_url'] : url($row['cover_url'])) ?>" alt="Sampul" style="width:38px;height:52px;object-fit:cover;border-radius:4px;box-shadow:0 2px 5px rgba(0,0,0,0.15);">
                                <?php else: ?>-<?php endif; ?>
                            <?php elseif ($field === 'publisher'): ?>
                                <?= e($row['publisher'] ?? '-') ?>
                            <?php else: ?>
                                <?= e($row[$field] ?? '-') ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td>
                        <?php if (in_array($resource, ['books','publishers'], true)): ?>
                            <details class="resource-edit-modal">
                                <summary class="resource-edit-trigger" aria-label="Buka atau tutup form edit">
                                    <span class="resource-summary-edit">Edit</span>
                                    <span class="resource-summary-close" aria-hidden="true">×</span>
                                </summary>
                                <h2>Edit <?= e($item['title']) ?></h2>
                                <form method="post" id="resource-edit-form-<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="return_search" value="<?= e($filter) ?>">
                                    <div class="form-grid">
                                        <?php foreach ($item['fields'] as $field=>$type): ?>
                                            <?php render_resource_field($field, $type, $row[$field] ?? '', $publishers); ?>
                                        <?php endforeach; ?>
                                    </div>
                                </form>
                                <?php if ($resource === 'publishers'): ?>
                                    <div class="publisher-book-list">
                                        <h3>Buku dari penerbit ini</h3>
                                        <?php $booksFromPublisher = $publisherBooks[(int)$row['id']] ?? []; ?>
                                        <?php if ($booksFromPublisher): ?>
                                            <ul>
                                                <?php foreach ($booksFromPublisher as $publisherBook): ?>
                                                    <li>
                                                        <span><?= e($publisherBook['title']) ?> <small>(<?= e($publisherBook['book_id']) ?> · <?= e($publisherBook['author']) ?>)</small></span>
                                                        <a href="<?= e(url('admin/books.php?q=' . rawurlencode($publisherBook['book_id']))) ?>">Edit Buku</a>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php else: ?>
                                            <p class="muted">Belum ada buku yang terhubung ke penerbit ini.</p>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="resource-edit-actions">
                                    <form method="post" class="resource-delete-form" data-confirm="Yakin ingin menghapus data ini?">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <input type="hidden" name="return_search" value="<?= e($filter) ?>">
                                        <button type="submit" class="resource-delete-button">Hapus</button>
                                    </form>
                                    <button type="submit" form="resource-edit-form-<?= (int)$row['id'] ?>" class="resource-edit-button">Simpan Perubahan</button>
                                </div>
                            </details>
                        <?php else: ?>
                            <form method="post" class="inline" data-confirm="Hapus data ini?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button type="submit" class="resource-delete-button">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$data): ?>
                <tr><td colspan="<?= count($item['columns']) + 1 ?>" class="muted">Belum ada data.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
<?php page_foot(true); ?>
