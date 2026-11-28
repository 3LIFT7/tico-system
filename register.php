<?php
header("Location: auth.php?action=register" . (isset($_GET['redirect']) ? '&redirect=' . urlencode($_GET['redirect']) : ''));
exit();
?>