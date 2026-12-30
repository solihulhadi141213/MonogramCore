<?php
    include "../../_Config/Connection.php";
    echo '
        <label for="keyword">Kata Kunci</label>
    ';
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
