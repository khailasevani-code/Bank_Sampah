<?php
session_start();
require_once 'koneksi.php';
function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$message = '';
$edit_detail = null;
$form = ['id_detail'=>'', 'id_setoran'=>'', 'kode_sampah'=>'', 'berat_kg'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
    $aksi = $_POST['aksi'] ?? '';
    $form = [
        'id_detail' => trim((string)($_POST['id_detail'] ?? '')),
        'id_setoran' => trim((string)($_POST['id_setoran'] ?? '')),
        'kode_sampah' => trim((string)($_POST['kode_sampah'] ?? '')),
        'berat_kg' => trim((string)($_POST['berat_kg'] ?? '')),
    ];

    if ($aksi === 'hapus') {
        if ($form['id_detail'] === '') {
            $message = 'ID detail setoran tidak valid.';
        } else {
            $stmt = $koneksi->prepare('DELETE FROM tbl_detail_setoran_2559201123 WHERE id_detail = ?');
            $stmt->bind_param('s', $form['id_detail']);
            if ($stmt->execute()) {
                header('Location: detail_setoran.php?success=hapus');
                exit;
            }
            $message = 'Gagal menghapus data: ' . $stmt->error;
            $stmt->close();
        }
        $form = ['id_detail'=>'', 'id_setoran'=>'', 'kode_sampah'=>'', 'berat_kg'=>''];
    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        if (in_array('', $form, true)) {
            $message = 'Semua data detail setoran wajib diisi!';
        } elseif (strlen($form['id_detail']) > 10 || !is_numeric($form['berat_kg']) ||
                  (float)$form['berat_kg'] <= 0) {
            $message = 'ID detail atau berat sampah tidak valid.';
        } else {
            $id = $form['id_detail'];
            $setoran = $form['id_setoran'];
            $sampah = $form['kode_sampah'];
            $berat = (float)$form['berat_kg'];

            if ($aksi === 'tambah') {
                $cek = $koneksi->prepare('SELECT id_detail FROM tbl_detail_setoran_2559201123 WHERE
                id_detail = ?');
                $cek->bind_param('s', $id);
                $cek->execute();
                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $message = 'ID detail setoran sudah terdaftar!';
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO tbl_detail_setoran_2559201123
                    (id_detail, id_setoran, kode_sampah, berat_kg) VALUES (?, ?, ?, ?)');
                    $stmt->bind_param('sssd', $id, $setoran, $sampah, $berat);
                    if ($stmt->execute()) {
                        header('Location: detail_setoran.php?success=tambah');
                        exit;
                    }
                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }
            } else {
                $stmt = $koneksi->prepare('UPDATE tbl_detail_setoran_2559201123 SET id_setoran = ?, kode_sampah = ?, berat_kg = ? WHERE id_detail = ?');
                $stmt->bind_param('ssds', $setoran, $sampah, $berat, $id);
                if ($stmt->execute()) {
                    header('Location: detail_setoran.php?success=ubah');
                    exit;
                }
                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }
        if ($aksi === 'ubah') {
            $edit_detail = $form;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $id_edit = trim((string)$_GET['edit']);
    $stmt = $koneksi->prepare('SELECT * FROM tbl_detail_setoran_2559201123 WHERE id_detail = ?');
    $stmt->bind_param('s', $id_edit);
    $stmt->execute();
    $edit_detail = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($edit_detail) {
        $form = $edit_detail;
    } else {
        $message = 'Data detail setoran tidak ditemukan!';
    }
}
$result = $koneksi->query('SELECT d.*, j.nama_sampah
FROM tbl_detail_setoran_2559201123 d
LEFT JOIN tbl_jenis_sampah_2559201123 j ON d.kode_sampah = j.kode_sampah
ORDER BY d.id_detail ASC');
if (!$result) {
    $message = 'Gagal menampilkan data detail setoran: ' . $koneksi->error;
}
$data_setoran = $koneksi->query('SELECT id_setoran FROM tbl_setoran_2559201123 ORDER BY id_setoran ASC');
$data_sampah = $koneksi->query('SELECT kode_sampah, nama_sampah FROM tbl_jenis_sampah_2559201123 ORDER BY kode_sampah ASC');
$pesan_sukses = [
    'tambah' => 'Data detail setoran berhasil ditambahkan.',
    'ubah' => 'Data detail setoran berhasil diperbarui.',
    'hapus' => 'Data detail setoran berhasil dihapus.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Setoran - Bank Sampah</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <h1>Website banksampah</h1>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="nasabah.php">Data Nasabah</a></li>
                <li><a href="petugas.php">Data Petugas</a></li>
                <li><a href="hadiah.php">Data Hadiah</a></li>
                <li><a href="jenis_sampah.php">Data Jenis Sampah</a></li>
                <li><a href="Setoran.php">Data Setoran</a></li>
                <li><a href="penukaran.php">Data Penukaran</a></li>
                <li><a href="detail_setoran.php">Detail Setoran </a></li>
            </ul>
        </nav>
    </header>
    <div class="sidebar">
        <h2>Bank Sampah</h2>
        <a href="index.php">Dashboard</a>
        <a href="detail_setoran.php" class="active">Detail Setoran</a>
    </div>
    <div class="container">
        <h2>Detail Setoran</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$_GET['success']]) ?></div>
        <?php endif; ?>
        <form method="POST" action="detail_setoran.php">
            <h3><?= $edit_detail ? 'Edit Detail Setoran' : 'Tambah Detail Setoran' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit_detail ? 'ubah' : 'tambah' ?>">
            <label for="id_detail">ID Detail:</label>
            <input type="text" id="id_detail" name="id_detail" maxlength="10"
                   value="<?= aman($form['id_detail']) ?>"
                   placeholder="Contoh: D004" <?= $edit_detail ? 'readonly' : '' ?> required>
            <label for="id_setoran">ID Setoran:</label>
            <select id="id_setoran" name="id_setoran" required>
                <option value="">-- Pilih ID Setoran --</option>
                <?php if ($data_setoran): ?>
                    <?php while ($setoran = $data_setoran->fetch_assoc()): ?>
                        <option value="<?= aman($setoran['id_setoran']) ?>"
                            <?= $form['id_setoran'] === $setoran['id_setoran'] ? 'selected' : '' ?>>
                            <?= aman($setoran['id_setoran']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
            <label for="kode_sampah">Jenis Sampah:</label>
            <select id="kode_sampah" name="kode_sampah" required>
                <option value="">-- Pilih Jenis Sampah --</option>
                <?php if ($data_sampah): ?>
                    <?php while ($sampah = $data_sampah->fetch_assoc()): ?>
                        <option value="<?= aman($sampah['kode_sampah']) ?>"
                            <?= $form['kode_sampah'] === $sampah['kode_sampah'] ? 'selected' : '' ?>>
                            <?= aman($sampah['kode_sampah']) ?> - <?= aman($sampah['nama_sampah']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
            <label for="berat_kg">Berat Sampah (Kg):</label>
            <input type="number" id="berat_kg" name="berat_kg" min="0.01" step="0.01"
                   value="<?= aman($form['berat_kg']) ?>" placeholder="Contoh: 2.50" required>
            <button type="submit"><?= $edit_detail ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit_detail): ?>
                <a href="detail_setoran.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID Detail</th>
                        <th>ID Setoran</th>
                        <th>Kode Sampah</th>
                        <th>Nama Sampah</th>
                        <th>Berat (Kg)</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= aman($row['id_detail']) ?></td>
                                <td><?= aman($row['id_setoran']) ?></td>
                                <td><?= aman($row['kode_sampah']) ?></td>
                                <td><?= aman($row['nama_sampah']) ?></td>
                                <td><?= aman($row['berat_kg']) ?></td>
                                <td>
                                    <a href="detail_setoran.php?edit=<?= urlencode($row['id_detail']) ?>" class="btn-edit">Edit</a>
                                    <form method="POST" action="detail_setoran.php" style="display:inline; padding:0; margin:0; border:0; box-shadow:none; background:transparent;"
                                          onsubmit="return confirm('Yakin ingin menghapus data detail setoran ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_detail" value="<?= aman($row['id_detail']) ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;">Belum ada data detail setoran.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="index.php" class="btn-back">Kembali ke Dashboard</a>
    </div>
</body>
</html>
<?php $koneksi->close();
 ?>
