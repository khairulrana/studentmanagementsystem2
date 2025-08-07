<?php
/*
Plugin Name: Student Management System
Description: A complete student management solution
Version: 1.0
Author: Your Name
*/

// 0. Strict error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. Basic security check
defined('ABSPATH') || exit('Direct access denied');

// 2. Manual class loading (safer approach)
$required_files = [
    'includes/class-student-management.php',
    'includes/class-admit-card.php',
    'includes/class-result-system.php'
];

foreach ($required_files as $file) {
    $path = plugin_dir_path(__FILE__) . $file;
    if (!file_exists($path)) {
        wp_die("Missing required file: {$file}");
    }
    require_once $path;
}

// 3. Verify classes exist
if (!class_exists('SMS_Student_Management') || 
    !class_exists('SMS_Admit_Card') || 
    !class_exists('SMS_Result_System')) {
    wp_die('Required classes not found');
}

// 4. Initialize plugin
add_action('plugins_loaded', function() {
    try {
        new SMS_Student_Management();
        new SMS_Admit_Card();
        new SMS_Result_System();
    } catch (Exception $e) {
        error_log("SMS Init Error: " . $e->getMessage());
    }
});