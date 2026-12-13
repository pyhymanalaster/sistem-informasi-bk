<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function wajibLogin(): void
{
    if (!isset($_SESSION["id_user"], $_SESSION["role"])) {
        header("Location: login.php");
        exit;
    }
}

function wajibSuperAdmin(): void
{
    wajibLogin();

    if ($_SESSION["role"] !== "super_admin") {
        http_response_code(403);
        exit("Akses ditolak. Halaman ini khusus Super Admin.");
    }
}

function wajibAdmin(): void
{
    wajibLogin();

    if (!in_array(
        $_SESSION["role"],
        ["admin", "super_admin"],
        true
    )) {
        http_response_code(403);
        exit("Akses ditolak.");
    }
}
?>