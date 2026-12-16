<?php

// Copy this file to local.php in the same folder and fill in real credentials.
// local.php is git-ignored. Environment variables (HIMS_DB_HOST, HIMS_DB_NAME,
// HIMS_DB_USER, HIMS_DB_PASSWORD) override these values when set.
//
// The application account only needs SELECT, INSERT, UPDATE and DELETE:
//   CREATE USER 'hims_app'@'127.0.0.1' IDENTIFIED BY '...';
//   GRANT SELECT, INSERT, UPDATE, DELETE ON hardware_inventory.* TO 'hims_app'@'127.0.0.1';

return [
    'host' => '127.0.0.1',
    'name' => 'hardware_inventory',
    'user' => 'hims_app',
    'password' => 'change-me',
];
