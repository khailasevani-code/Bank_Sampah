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
$edit_penukaran = null;
$form = ['id_tukar'=>'', 'id_nasabah'=>'', 'id_petugas'=>'', 'kode_hadiah'=>'', 'tgl_tukar'=>'', 'jumblah_tukar'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
    $aksi = $_POST['aksi'] ?? '';
    $form = [
        'id_tukar' => trim((string)($_POST['id_tukar'] ?? '')),
        'id_nasabah' => trim((string)($_POST['id_nasabah'] ?? '')),
        'id_petugas' => trim((string)($_POST['id_petugas'] ?? '')),
        'kode_hadiah' => trim((string)($_POST['kode_hadiah'] ?? '')),
        'tgl_tukar' => trim((string)($_POST['tgl_tukar'] ?? '')),
        'jumblah_tukar' => trim((string)($_POST['jumblah_tukar'] ?? '')),
    ];

    if ($aksi === 'hapus') {
        if ($form['id_tukar'] === '') {
            $message = 'ID penukaran tidak valid.';
        } else {
            $stmt = $koneksi->prepare('DELETE FROM tbl_penukaran_2559201123 WHERE id_tukar = ?');
            $stmt->bind_param('s', $form['id_tukar']);
            if ($stmt->execute()) {
                header('Location: penukaran.php?success=hapus');
                exit;
            }
            $message = 'Gagal menghapus data: ' . $stmt->error;
            $stmt->close();
        }
        $form = ['id_tukar'=>'', 'id_nasabah'=>'', 'id_petugas'=>'', 'kode_hadiah'=>'', 'tgl_tukar'=>'', 'jumblah_tukar'=>''];
    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $form['tgl_tukar']);
        $valid_tanggal = $tanggal && $tanggal->format('Y-m-d\TH:i') === $form['tgl_tukar'];

        if (in_array('', $form, true)) {
            $message = 'Semua data penukaran wajib diisi!';
        } elseif (strlen($form['id_tukar']) > 10 || !ctype_digit($form['jumblah_tukar']) ||
                  (int)$form['jumblah_tukar'] < 1) {
            $message = 'ID penukaran atau jumlah tukar tidak valid.';
        } elseif (!$valid_tanggal) {
            $message = 'Tanggal penukaran tidak valid.';
        } else {
            $id = $form['id_tukar'];
            $nasabah = $form['id_nasabah'];
            $petugas = $form['id_petugas'];
            $hadiah = $form['kode_hadiah'];
            $tgl = $tanggal->format('Y-m-d H:i:s');
            $jumlah = (int)$form['jumblah_tukar'];

            if ($aksi === 'tambah') {
                $cek = $koneksi->prepare('SELECT id_tukar FROM tbl_penukaran_2559201123 WHERE
                id_tukar = ?');
                $cek->bind_param('s', $id);
                $cek->execute();
                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $message = 'ID penukaran sudah terdaftar!';
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO tbl_penukaran_2559201123
                    (id_tukar, id_nasabah, id_petugas, kode_hadiah, tgl_tukar, jumblah_tukar) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('sssssi', $id, $nasabah, $petugas, $hadiah, $tgl, $jumlah);
                    if ($stmt->execute()) {
                        header('Location: penukaran.php?success=tambah');
                        exit;
                    }
                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }
            } else {
                $stmt = $koneksi->prepare('UPDATE tbl_penukaran_2559201123 SET id_nasabah = ?, id_petugas = ?, kode_hadiah = ?, tgl_tukar = ?, jumblah_tukar = ? WHERE id_tukar = ?');
                $stmt->bind_param('ssssis', $nasabah, $petugas, $hadiah, $tgl, $jumlah, $id);
                if ($stmt->execute()) {
                    header('Location: penukaran.php?success=ubah');
                    exit;
                }
                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }
        if ($aksi === 'ubah') {
            $edit_penukaran = $form;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $id_edit = trim((string)$_GET['edit']);
    $stmt = $koneksi->prepare('SELECT * FROM tbl_penukaran_2559201123 WHERE id_tukar = ?');
    $stmt->bind_param('s', $id_edit);
    $stmt->execute();
    $edit_penukaran = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($edit_penukaran) {
        $edit_penukaran['tgl_tukar'] = date('Y-m-d\TH:i', strtotime($edit_penukaran['tgl_tukar']));
        $form = $edit_penukaran;
    } else {
        $message = 'Data penukaran tidak ditemukan!';
    }
}
$result = $koneksi->query('SELECT p.*, n.nama_nasabah, t.nama_petugas, h.nama_hadiah
FROM tbl_penukaran_2559201123 p
LEFT JOIN tbl_nasabah_2559201123 n ON p.id_nasabah = n.id_nasabah
LEFT JOIN tbl_petugas_2559201123 t ON p.id_petugas = t.id_petugas
LEFT JOIN tbl_hadiah_2559201123 h ON p.kode_hadiah = h.kode_hadiah
ORDER BY p.id_tukar ASC');
if (!$result) {
    $message = 'Gagal menampilkan data penukaran: ' . $koneksi->error;
}
$data_nasabah = $koneksi->query('SELECT id_nasabah, nama_nasabah FROM tbl_nasabah_2559201123 ORDER BY id_nasabah ASC');
$data_petugas = $koneksi->query('SELECT id_petugas, nama_petugas FROM tbl_petugas_2559201123 ORDER BY id_petugas ASC');
$data_hadiah = $koneksi->query('SELECT kode_hadiah, nama_hadiah FROM tbl_hadiah_2559201123 ORDER BY kode_hadiah ASC');
$pesan_sukses = [
    'tambah' => 'Data penukaran berhasil ditambahkan.',
    'ubah' => 'Data penukaran berhasil diperbarui.',
    'hapus' => 'Data penukaran berhasil dihapus.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penukaran - Bank Sampah</title>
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
        <a href="penukaran.php" class="active">Data Penukaran</a>
    </div>
    <div class="container">
        <h2>Data Penukaran</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$_GET['success']]) ?></div>
        <?php endif; ?>
        <form method="POST" action="penukaran.php">
            <h3><?= $edit_penukaran ? 'Edit Penukaran' : 'Tambah Penukaran' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit_penukaran ? 'ubah' : 'tambah' ?>">
            <label for="id_tukar">ID Penukaran:</label>
            <input type="text" id="id_tukar" name="id_tukar" maxlength="10"
                   value="<?= aman($form['id_tukar']) ?>"
                   placeholder="Contoh: T004" <?= $edit_penukaran ? 'readonly' : '' ?> required>
            <label for="id_nasabah">Nama Nasabah:</label>
            <select id="id_nasabah" name="id_nasabah" required>
                <option value="">-- Pilih Nasabah --</option>
                <?php if ($data_nasabah): ?>
                    <?php while ($nasabah = $data_nasabah->fetch_assoc()): ?>
                        <option value="<?= aman($nasabah['id_nasabah']) ?>"
                            <?= $form['id_nasabah'] === $nasabah['id_nasabah'] ? 'selected' : '' ?>>
                            <?= aman($nasabah['id_nasabah']) ?> - <?= aman($nasabah['nama_nasabah']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
            <label for="id_petugas">Nama Petugas:</label>
            <select id="id_petugas" name="id_petugas" required>
                <option value="">-- Pilih Petugas --</option>
                <?php if ($data_petugas): ?>
                    <?php while ($petugas = $data_petugas->fetch_assoc()): ?>
                        <option value="<?= aman($petugas['id_petugas']) ?>"
                            <?= $form['id_petugas'] === $petugas['id_petugas'] ? 'selected' : '' ?>>
                            <?= aman($petugas['id_petugas']) ?> - <?= aman($petugas['nama_petugas']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
            <label for="kode_hadiah">Nama Hadiah:</label>
            <select id="kode_hadiah" name="kode_hadiah" required>
                <option value="">-- Pilih Hadiah --</option>
                <?php if ($data_hadiah): ?>
                    <?php while ($hadiah = $data_hadiah->fetch_assoc()): ?>
                        <option value="<?= aman($hadiah['kode_hadiah']) ?>"
                            <?= $form['kode_hadiah'] === $hadiah['kode_hadiah'] ? 'selected' : '' ?>>
                            <?= aman($hadiah['kode_hadiah']) ?> - <?= aman($hadiah['nama_hadiah']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
            <label for="tgl_tukar">Tanggal Penukaran:</label>
            <input type="datetime-local" id="tgl_tukar" name="tgl_tukar"
                   value="<?= aman($form['tgl_tukar']) ?>" required>
            <label for="jumblah_tukar">Jumlah Tukar:</label>
            <input type="number" id="jumblah_tukar" name="jumblah_tukar" min="1"
                   value="<?= aman($form['jumblah_tukar']) ?>" placeholder="Jumlah hadiah yang ditukar" required>
            <button type="submit"><?= $edit_penukaran ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit_penukaran): ?>
                <a href="penukaran.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID Penukaran</th>
                        <th>Nama Nasabah</th>
                        <th>Nama Petugas</th>
                        <th>Nama Hadiah</th>
                        <th>Tanggal Penukaran</th>
                        <th>Jumlah Tukar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= aman($row['id_tukar']) ?></td>
                                <td><?= aman($row['nama_nasabah']) ?></td>
                                <td><?= aman($row['nama_petugas']) ?></td>
                                <td><?= aman($row['nama_hadiah']) ?></td>
                                <td><?= aman(date('d-m-Y H:i', strtotime($row['tgl_tukar']))) ?></td>
                                <td><?= aman($row['jumblah_tukar']) ?></td>
                                <td>
                                    <a href="penukaran.php?edit=<?= urlencode($row['id_tukar']) ?>" class="btn-edit">Edit</a>
                                    <form method="POST" action="penukaran.php" style="display:inline; padding:0; margin:0; border:0; box-shadow:none; background:transparent;"
                                          onsubmit="return confirm('Yakin ingin menghapus data penukaran ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_tukar" value="<?= aman($row['id_tukar']) ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align:center;">Belum ada data penukaran.</td></tr>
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
