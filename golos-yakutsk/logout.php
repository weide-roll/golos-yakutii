<?php
require_once __DIR__ . '/includes/bootstrap.php';
unset($_SESSION['user']);
session_regenerate_id(true);
flash('success', 'Вы вышли из системы.');
header('Location: index.php');
