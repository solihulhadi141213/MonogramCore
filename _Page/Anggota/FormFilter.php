<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    // Batasi form pencarian hanya untuk pengguna yang dapat membuka daftar member.
    if (empty($SessionIdAkses) || IjinAksesSaya($Conn, $SessionIdAkses, 'Daftar Member') !== 'Ada') {
        http_response_code(empty($SessionIdAkses) ? 401 : 403);
        echo '<small class="text-danger">Maaf anda tidak memiliki ijin melakukan proses ini</small>';
        exit;
    }
    echo '
        <label for="keyword">Kata Kunci</label>
    ';
    // Pilih jenis input kata kunci berdasarkan kolom pencarian yang diminta.
    $keyword_by = $_POST['keyword_by'] ?? '';
    if ($keyword_by === "tanggal_masuk") {
        echo '<input type="date" name="keyword" id="keyword" class="form-control" autofocus>';
    } elseif ($keyword_by === "status") {
        echo '<select name="keyword" id="keyword" class="form-control" autofocus>';
        echo '  <option value="">Pilih</option>';
        $stmt = $Conn->prepare("SELECT DISTINCT status FROM anggota ORDER BY status ASC");
        if ($stmt !== false && $stmt->execute()) {
            $res = $stmt->get_result();
            while ($data = $res->fetch_assoc()) {
                $statusVal = htmlspecialchars($data['status'] ?? '', ENT_QUOTES, 'UTF-8');
                echo '  <option value="' . $statusVal . '">' . $statusVal . '</option>';
            }
            $stmt->close();
        }
        echo '</select>';
    } else {
        echo '<input type="text" name="keyword" id="keyword" class="form-control" autofocus>';
    }
?>
