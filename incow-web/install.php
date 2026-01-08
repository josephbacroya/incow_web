<?php
// install.php

// Use the same connection details from your database.php
$host = "localhost";
$username = "root";
$password = "";
$db_name = "incowgnito_db";

try {
    // 1. Connect to MySQL Server (without specifying a database)
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. Create the database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name`");
    $pdo->exec("USE `$db_name`");
    
    echo "<p style='color: green; font-family: Arial;'>Database '$db_name' selected/created successfully.</p>";

    // 3. Create table for Admin/Staff (for your admin panel)
    $sql_staff = "
    CREATE TABLE IF NOT EXISTS `tbl_staff` (
        `staff_id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(100) NOT NULL UNIQUE,
        `password_hash` VARCHAR(255) NOT NULL,
        `full_name` VARCHAR(255),
        `role` VARCHAR(50) DEFAULT 'staff',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;";
    $pdo->exec($sql_staff);
    echo "<p style='color: green; font-family: Arial;'>Table 'tbl_staff' created successfully.</p>";

    // 4. Create table for Cattle (managed by admin, viewed by public)
    $sql_cattle = "
    CREATE TABLE IF NOT EXISTS `tbl_cattle` (
        `cattle_id` INT AUTO_INCREMENT PRIMARY KEY,
        `tag_id` VARCHAR(100) NOT NULL UNIQUE,
        `breed` VARCHAR(100),
        `weight_kg` DECIMAL(7, 2),
        `age_months` INT,
        `gender` ENUM('Male', 'Female'),
        `price` DECIMAL(10, 2),
        `image_url` VARCHAR(255),
        `description` TEXT,
        `added_by_staff_id` INT,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`added_by_staff_id`) REFERENCES `tbl_staff`(`staff_id`)
    ) ENGINE=InnoDB;";
    $pdo->exec($sql_cattle);
    echo "<p style='color: green; font-family: Arial;'>Table 'tbl_cattle' created successfully.</p>";

    // 5. Create table for Public Users (for your public website)
    $sql_users = "
    CREATE TABLE IF NOT EXISTS `tbl_users` (
        `user_id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(100) NOT NULL UNIQUE,
        `email` VARCHAR(255) NOT NULL UNIQUE,
        `password_hash` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;";
    $pdo->exec($sql_users);
    echo "<p style='color: green; font-family: Arial;'>Table 'tbl_users' created successfully.</p>";

    echo "<h2 style='color: blue; font-family: Arial;'>Installation Complete!</h2>";
    echo "<p style='font-family: Arial; font-weight: bold; color: red;'>Please delete this 'install.php' file now.</p>";


} catch(PDOException $e) {
    echo "<div style='padding: 20px; font-family: Arial, sans-serif; background: #fff8f8; border: 2px solid #d00; color: #d00;'>";
    echo "<h1>Installation Error</h1>";
    echo "<p><strong>Message:</strong> " . $e->getMessage() . "</p>";
    echo "</div>";
}
?>