<?php
// Cek apakah session belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
