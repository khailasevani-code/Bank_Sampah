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
$edit_sampah = null;

$form = [
    'kode_sampah' => '',
    'nama_sampah' => '',
    'satuan' => '',
    'poin_per_kg' => '',
    'status' => 'berhasil'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    $aksi = $_POST['aksi'] ?? '';

    $form = [
        'kode_sampah' => trim((string)($_POST['kode_sampah'] ?? '')),
        'nama_sampah' => trim((string)($_POST['nama_sampah'] ?? '')),
        'satuan' => trim((string)($_POST['satuan'] ?? '')),
        'poin_per_kg' => trim((string)($_POST['poin_per_kg'] ?? '')),
        'status' => trim((string)($_POST['status'] ?? ''))
    ];

    if ($aksi === 'hapus') {

        if ($form['kode_sampah'] === '') {
            $message = 'Kode sampah tidak valid.';
        } else {

            $stmt = $koneksi->prepare(
                'DELETE FROM tbl_jenis_sampah_2559201123 WHERE kode_sampah = ?'
            );

            $stmt->bind_param('s', $form['kode_sampah']);

            if ($stmt->execute()) {
                header('Location: jenis_sampah.php?success=hapus');
                exit;
            }

            $message = 'Gagal menghapus data. Jenis sampah mungkin masih digunakan pada detail setoran.';
            $stmt->close();
        }

    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {

        if (in_array('', $form, true)) {
            $message = 'Semua data jenis sampah wajib diisi!';

        } elseif (
            strlen($form['kode_sampah']) > 10 ||
            strlen($form['nama_sampah']) > 50
        ) {
            $message = 'Panjang data melebihi batas kolom database.';

        } elseif (
            !is_numeric($form['satuan']) ||
            !is_numeric($form['poin_per_kg']) ||
            (float)$form['satuan'] < 0 ||
            (float)$form['poin_per_kg'] < 0
        ) {
            $message = 'Satuan dan poin per kg harus berupa angka nol atau lebih.';

        } elseif (!in_array($form['status'], ['berhasil', 'gagal'], true)) {
            $message = 'Status tidak valid.';

        } else {

            $kode = $form['kode_sampah'];
            $nama = $form['nama_sampah'];
            $satuan = (float)$form['satuan'];
            $poin = (float)$form['poin_per_kg'];
            $status = $form['status'];

            if ($aksi === 'tambah') {

                $cek = $koneksi->prepare(
                    'SELECT kode_sampah FROM tbl_jenis_sampah_2559201123
                    WHERE kode_sampah = ?'
                );

                $cek->bind_param('s', $kode);
                $cek->execute();

                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $message = 'Kode sampah sudah terdaftar!';

                } else {

                    $stmt = $koneksi->prepare(
                        'INSERT INTO tbl_jenis_sampah_2559201123
                        (kode_sampah, nama_sampah, satuan, poin_per_kg, status)
                        VALUES (?, ?, ?, ?, ?)'
                    );

                    $stmt->bind_param('ssdds', $kode, $nama, $satuan, $poin, $status);

                    if ($stmt->execute()) {
                        header('Location: jenis_sampah.php?success=tambah');
                        exit;
                    }

                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }

            } else {

                $stmt = $koneksi->prepare(
                    'UPDATE tbl_jenis_sampah_2559201123
                    SET nama_sampah = ?, satuan = ?, poin_per_kg = ?, status = ?
                    WHERE kode_sampah = ?'
                );

                $stmt->bind_param('sddss', $nama, $satuan, $poin, $status, $kode);

                if ($stmt->execute()) {
                    header('Location: jenis_sampah.php?success=ubah');
                    exit;
                }

                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }

        if ($aksi === 'ubah') {
            $edit_sampah = $form;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {

    $kode_edit = trim((string)$_GET['edit']);

    $stmt = $koneksi->prepare(
        'SELECT * FROM tbl_jenis_sampah_2559201123 WHERE kode_sampah = ?'
    );

    $stmt->bind_param('s', $kode_edit);
    $stmt->execute();

    $edit_sampah = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($edit_sampah) {
        $form = $edit_sampah;
    } else {
        $message = 'Data jenis sampah tidak ditemukan!';
    }
}

$result = $koneksi->query(
    'SELECT * FROM tbl_jenis_sampah_2559201123 ORDER BY kode_sampah ASC'
);

if (!$result) {
    $message = 'Gagal menampilkan data: ' . $koneksi->error;
}

$pesan_sukses = [
    'tambah' => 'Data jenis sampah berhasil ditambahkan.',
    'ubah' => 'Data jenis sampah berhasil diperbarui.',
    'hapus' => 'Data jenis sampah berhasil dihapus.'
];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Jenis Sampah - Bank Sampah</title>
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
                <li><a href="setoran.php">Data Setoran</a></li>
                <li><a href="penukaran.php">Data Penukaran</a></li>
                <li><a href="detail_setoran.php">Detail Setoran</a></li>
            </ul>
        </nav>
    </header>

    <div class="sidebar">
        <h2>Bank Sampah</h2>
        <a href="index.php">Dashboard</a>
        <a href="jenis_sampah.php" class="active">Data Jenis Sampah</a>
    </div>

    <div class="container">

        <h2>Data Jenis Sampah</h2>

        <?php if ($message !== ''): ?>

            <div class="alert error">
                <?= aman($message) ?>
            </div>

        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>

            <div class="alert success">
                <?= aman($pesan_sukses[$_GET['success']]) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="jenis_sampah.php">

            <h3><?= $edit_sampah ? 'Edit Jenis Sampah' : 'Tambah Jenis Sampah' ?></h3>

            <input type="hidden" name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="aksi"
                   value="<?= $edit_sampah ? 'ubah' : 'tambah' ?>">

            <label for="kode_sampah">Kode Sampah:</label>
            <input type="text" id="kode_sampah" name="kode_sampah"
                   maxlength="10"
                   value="<?= aman($form['kode_sampah']) ?>"
                   placeholder="Contoh: JS004"
                   <?= $edit_sampah ? 'readonly' : '' ?> required>

            <label for="nama_sampah">Nama Sampah:</label>
            <input type="text" id="nama_sampah" name="nama_sampah"
                   maxlength="50"
                   value="<?= aman($form['nama_sampah']) ?>"
                   placeholder="Nama sampah" required>

            <label for="satuan">Satuan:</label>
            <input type="number" id="satuan" name="satuan"
                   min="0" step="0.01"
                   value="<?= aman($form['satuan']) ?>"
                   placeholder="Contoh: 1.00" required>

            <label for="poin_per_kg">Poin per Kg:</label>
            <input type="number" id="poin_per_kg" name="poin_per_kg"
                   min="0" step="0.01"
                   value="<?= aman($form['poin_per_kg']) ?>"
                   placeholder="Jumlah poin per kg" required>

            <label for="status">Status:</label>
            <select id="status" name="status" required>

                <option value="berhasil"
                    <?= $form['status'] === 'berhasil' ? 'selected' : '' ?>>
                    Berhasil
                </option>

                <option value="gagal"
                    <?= $form['status'] === 'gagal' ? 'selected' : '' ?>>
                    Gagal
                </option>

            </select>

            <button type="submit">
                <?= $edit_sampah ? 'Update' : 'Tambah' ?>
            </button>

            <?php if ($edit_sampah): ?>
                <a href="jenis_sampah.php" class="btn-cancel">Batal</a>
            <?php endif; ?>

        </form>

        <div style="overflow-x:auto;">

            <table>
                <thead>
                    <tr>
                        <th>Kode Sampah</th>
                        <th>Nama Sampah</th>
                        <th>Satuan</th>
                        <th>Poin per Kg</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php while ($row = $result->fetch_assoc()): ?>

                            <tr>
                                <td><?= aman($row['kode_sampah']) ?></td>
                                <td><?= aman($row['nama_sampah']) ?></td>
                                <td><?= aman($row['satuan']) ?></td>
                                <td><?= aman($row['poin_per_kg']) ?></td>
                                <td><?= aman(ucfirst($row['status'])) ?></td>

                                <td>

                                    <a href="jenis_sampah.php?edit=<?= urlencode($row['kode_sampah']) ?>"
                                       class="btn-edit">Edit</a>

                                    <form method="POST" action="jenis_sampah.php"
                                          style="display:inline; padding:0; margin:0; border:0; box-shadow:none; background:transparent;"
                                          onsubmit="return confirm('Yakin ingin menghapus jenis sampah ini?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= aman($_SESSION['csrf_token']) ?>">

                                        <input type="hidden" name="aksi" value="hapus">

                                        <input type="hidden" name="kode_sampah"
                                               value="<?= aman($row['kode_sampah']) ?>">

                                        <button type="submit" class="btn-delete">
                                            Hapus
                                        </button>

                                    </form>

                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" style="text-align:center;">
                                Belum ada data jenis sampah.
                            </td>
                        </tr>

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
