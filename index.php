<?php
session_start();
// Hapus sesi tamu sebelumnya agar pengguna selalu diminta mengisi buku tamu setiap kali mengakses root
unset($_SESSION['has_filled_tamu']);
unset($_SESSION['visitor_name']);
unset($_SESSION['visitor_nim']);

header("Location: visitor/tamu.php");
exit;