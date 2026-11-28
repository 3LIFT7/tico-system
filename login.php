<?php
header("Location: auth.php" . (isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''));
exit();
?>