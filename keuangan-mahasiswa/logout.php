<?php
require 'inc/fungsi.php';
$_SESSION = [];
session_destroy();
pindah('login.php');
