<?php
require 'inc/fungsi.php';
pindah(empty($_SESSION['id_pengguna']) ? 'login.php' : 'dashboard.php');
