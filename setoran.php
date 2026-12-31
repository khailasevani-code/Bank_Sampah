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
$edit_setoran = null;

$form = [
    'id_setoran' => '',
    'id_petugas' => '',
    'id_nasabah' => '',
    'tgl_setoran' => ''
];

function tanggalValid($nilai) {
    $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $nilai);
    return $tanggal && $tanggal->format('Y-m-d\TH:i') === $nilai;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    $aksi = $_POST['aksi'] ?? '';

    $form = [
        'id_setoran' => trim((string)($_POST['id_setoran'] ?? '')),
        'id_petugas' => trim((string)($_POST['id_petugas'] ?? '')),
        'id_nasabah' => trim((string)($_POST['id_nasabah'] ?? '')),
        'tgl_setoran' => trim((string)($_POST['tgl_setoran'] ?? ''))
    ];

    if ($aksi === 'hapus') {

        $stmt = $koneksi->prepare(
            'DELETE FROM tbl_setoran_2559201123 WHERE id_setoran = ?'
        );

        $stmt->bind_param('s', $form['id_setoran']);

        if ($stmt->execute()) {
            header('Location: setoran.php?success=hapus');
            exit;
        }

        $message = 'Gagal menghapus setoran. Hapus detail setoran yang terkait terlebih dahulu.';
        $stmt->close();

    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {

        if (in_array('', $form, true)) {
            $message = 'Semua data setoran wajib diisi!';

        } elseif (strlen($form['id_setoran']) > 10) {
            $message = 'ID setoran maksimal 10 karakter.';

        } elseif (!tanggalValid($form['tgl_setoran'])) {
            $message = 'Tanggal setoran tidak valid.';

        } else {

            $id = $form['id_setoran'];
            $petugas = $form['id_petugas'];
            $nasabah = $form['id_nasabah'];
            $tgl = str_replace('T', ' ', $form['tgl_setoran']) . ':00';

            // Memeriksa data petugas
            $cek = $koneksi->prepare(
                'SELECT id_petugas FROM tbl_petugas_2559201123 WHERE id_petugas = ?'
            );

            $cek->bind_param('s', $petugas);
            $cek->execute();

            $petugas_ada = $cek->get_result()->num_rows > 0;
            $cek->close();

            // Memeriksa data nasabah
            $cek = $koneksi->prepare(
                'SELECT id_nasabah FROM tbl_nasabah_2559201123 WHERE id_nasabah = ?'
            );

            $cek->bind_param('s', $nasabah);
            $cek->execute();

            $nasabah_ada = $cek->get_result()->num_rows > 0;
            $cek->close();

            if (!$petugas_ada || !$nasabah_ada) {

                $message = 'Petugas atau nasabah yang dipilih tidak ditemukan.';

            } elseif ($aksi === 'tambah') {

                $cek = $koneksi->prepare(
                    'SELECT id_setoran FROM tbl_setoran_2559201123 WHERE id_setoran = ?'
                );

                $cek->bind_param('s', $id);
                $cek->execute();

                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {

                    $message = 'ID setoran sudah terdaftar!';

                } else {

                    $stmt = $koneksi->prepare(
                        'INSERT INTO tbl_setoran_2559201123
                        (id_setoran, id_petugas, id_nasabah, tgl_setoran)
                        VALUES (?, ?, ?, ?)'
                    );

                    $stmt->bind_param('ssss', $id, $petugas, $nasabah, $tgl);

                    if ($stmt->execute()) {
                        header('Location: setoran.php?success=tambah');
                        exit;
                    }

                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }

            } else {

                $stmt = $koneksi->prepare(
                    'UPDATE tbl_setoran_2559201123
                    SET id_petugas = ?, id_nasabah = ?, tgl_setoran = ?
                    WHERE id_setoran = ?'
                );

                $stmt->bind_param('ssss', $petugas, $nasabah, $tgl, $id);

                if ($stmt->execute()) {
                    header('Location: setoran.php?success=ubah');
                    exit;
                }

                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }

        if ($aksi === 'ubah') {
            $edit_setoran = $form;
        }
    }
}

// Mengambil data untuk diedit
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {

    $id_edit = trim((string)$_GET['edit']);

    $stmt = $koneksi->prepare(
        'SELECT * FROM tbl_setoran_2559201123 WHERE id_setoran = ?'
    );

    $stmt->bind_param('s', $id_edit);
    $stmt->execute();

    $edit_setoran = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($edit_setoran) {
        $form = $edit_setoran;
        $form['tgl_setoran'] = date(
            'Y-m-d\TH:i',
            strtotime($edit_setoran['tgl_setoran'])
        );
    } else {
        $message = 'Data setoran tidak ditemukan!';
    }
}

// Mengambil data petugas dan nasabah untuk dropdown
$petugas = $koneksi->query(
    'SELECT id_petugas, nama_petugas
    FROM tbl_petugas_2559201123
    ORDER BY id_petugas ASC'
);

$nasabah = $koneksi->query(
    'SELECT id_nasabah, nama_nasabah
    FROM tbl_nasabah_2559201123
    ORDER BY id_nasabah ASC'
);

// Menampilkan data setoran
$result = $koneksi->query(
    'SELECT s.*, p.nama_petugas, n.nama_nasabah
    FROM tbl_setoran_2559201123 s
    LEFT JOIN tbl_petugas_2559201123 p
    ON s.id_petugas = p.id_petugas
    LEFT JOIN tbl_nasabah_2559201123 n
    ON s.id_nasabah = n.id_nasabah
    ORDER BY s.id_setoran ASC'
);

if (!$result) {
    $message = 'Gagal menampilkan data setoran: ' . $koneksi->error;
}

$pesan_sukses = [
    'tambah' => 'Data setoran berhasil ditambahkan.',
    'ubah' => 'Data setoran berhasil diperbarui.',
    'hapus' => 'Data setoran berhasil dihapus.'
];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Setoran - Bank Sampah</title>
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
        <a href="setoran.php" class="active">Data Setoran</a>
    </div>

    <div class="container">

        <h2>Data Setoran</h2>

        <?php if ($message !== ''): ?>

            <div class="alert error">
                <?= aman($message) ?>
            </div>

        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>

            <div class="alert success">
                <?= aman($pesan_sukses[$_GET['success']]) ?>
            </div>

        <?php endif; ?>

        <?php if (!$petugas || $petugas->num_rows === 0 ||
                  !$nasabah || $nasabah->num_rows === 0): ?>

            <div class="alert error">
                Data petugas dan nasabah harus tersedia sebelum membuat setoran.
            </div>

        <?php endif; ?>

        <form method="POST" action="setoran.php">

            <h3><?= $edit_setoran ? 'Edit Setoran' : 'Tambah Setoran' ?></h3>

            <input type="hidden" name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="aksi"
                   value="<?= $edit_setoran ? 'ubah' : 'tambah' ?>">

            <label for="id_setoran">ID Setoran:</label>
            <input type="text" id="id_setoran" name="id_setoran"
                   maxlength="10"
                   value="<?= aman($form['id_setoran']) ?>"
                   placeholder="Contoh: S004"
                   <?= $edit_setoran ? 'readonly' : '' ?> required>

            <label for="id_petugas">Petugas:</label>
            <select id="id_petugas" name="id_petugas" required>

                <option value="">-- Pilih Petugas --</option>

                <?php if ($petugas): ?>
                    <?php while ($p = $petugas->fetch_assoc()): ?>

                        <option value="<?= aman($p['id_petugas']) ?>"
                            <?= $form['id_petugas'] === $p['id_petugas'] ? 'selected' : '' ?>>

                            <?= aman($p['id_petugas'] . ' - ' . $p['nama_petugas']) ?>

                        </option>

                    <?php endwhile; ?>
                <?php endif; ?>

            </select>

            <label for="id_nasabah">Nasabah:</label>
            <select id="id_nasabah" name="id_nasabah" required>

                <option value="">-- Pilih Nasabah --</option>

                <?php if ($nasabah): ?>
                    <?php while ($n = $nasabah->fetch_assoc()): ?>

                        <option value="<?= aman($n['id_nasabah']) ?>"
                            <?= $form['id_nasabah'] === $n['id_nasabah'] ? 'selected' : '' ?>>

                            <?= aman($n['id_nasabah'] . ' - ' . $n['nama_nasabah']) ?>

                        </option>

                    <?php endwhile; ?>
                <?php endif; ?>

            </select>

            <label for="tgl_setoran">Tanggal Setoran:</label>
            <input type="datetime-local" id="tgl_setoran"
                   name="tgl_setoran"
                   value="<?= aman($form['tgl_setoran']) ?>" required>

            <button type="submit">
                <?= $edit_setoran ? 'Update' : 'Tambah' ?>
            </button>

            <?php if ($edit_setoran): ?>
                <a href="setoran.php" class="btn-cancel">Batal</a>
            <?php endif; ?>

        </form>

        <div style="overflow-x:auto;">

            <table>

                <thead>
                    <tr>
                        <th>ID Setoran</th>
                        <th>Petugas</th>
                        <th>Nasabah</th>
                        <th>Tanggal Setoran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php while ($row = $result->fetch_assoc()): ?>

                            <tr>

                                <td><?= aman($row['id_setoran']) ?></td>

                                <td>
                                    <?= aman($row['nama_petugas'] ?? $row['id_petugas']) ?>
                                </td>

                                <td>
                                    <?= aman($row['nama_nasabah'] ?? $row['id_nasabah']) ?>
                                </td>

                                <td>
                                    <?= aman(date(
                                        'd-m-Y H:i',
                                        strtotime($row['tgl_setoran'])
                                    )) ?>
                                </td>

                                <td>

                                    <a href="setoran.php?edit=<?= urlencode($row['id_setoran']) ?>"
                                       class="btn-edit">Edit</a>

                                    <form method="POST" action="setoran.php"
                                          style="display:inline; padding:0; margin:0; border:0; box-shadow:none; background:transparent;"
                                          onsubmit="return confirm('Yakin ingin menghapus data setoran ini?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= aman($_SESSION['csrf_token']) ?>">

                                        <input type="hidden" name="aksi" value="hapus">

                                        <input type="hidden" name="id_setoran"
                                               value="<?= aman($row['id_setoran']) ?>">

                                        <button type="submit" class="btn-delete">
                                            Hapus
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" style="text-align:center;">
                                Belum ada data setoran.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <a href="index.php" class="btn-back">
            Kembali ke Dashboard
        </a>

    </div>

</body>
</html>

<?php $koneksi->close();
 ?>
