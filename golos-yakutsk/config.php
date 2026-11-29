<?php
declare(strict_types=1);

/*
 * Локальная конфигурация. После установки поменяйте пароль администратора.
 * Для XAMPP по умолчанию MariaDB/MySQL: host=127.0.0.1, user=root, password пустой.
 */
const DB_HOST = '127.0.0.1';
const DB_NAME = 'golos_yakutsk';
const DB_USER = 'root';
const DB_PASS = '';

const APP_NAME = 'Голос горожанина — Якутск';
const DEMO_SMS_CODE = '123456'; // Только демонстрация, реальная SMS не отправляется.
const ADMIN_PASSWORD = 'ChangeThisAdminPassword!'; // ОБЯЗАТЕЛЬНО замените перед использованием.

date_default_timezone_set('Asia/Yakutsk');
