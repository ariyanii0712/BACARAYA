<?php
session_start();
session_unset();
session_destroy();
?>
<script>
    sessionStorage.removeItem('tamu_session_active');
    window.location.href = 'tamu.php';
</script>
