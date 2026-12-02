<?php
// Copy this file to config.php and fill in your own details.
// The XAMPP defaults below work on any laptop with XAMPP installed.

const DB_HOST = 'localhost';
const DB_PORT = 3306;   // the setup file changes this if XAMPP's MySQL uses another port
const DB_NAME = 'scicommunity';
const DB_USER = 'root';
const DB_PASS = '';

const APP_NAME = 'SCI Community';

// Week 6 (Harjinder): true sends every page to https://localhost/... (XAMPP's own certificate).
// The browser shows a warning the first time because the certificate is self-signed: choose Advanced, then Continue.
const FORCE_HTTPS = false;
