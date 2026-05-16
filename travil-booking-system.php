<?php
/**
 * Plugin Name: Travil Booking System
 * Description: Dynamic airport transfer booking engine with WooCommerce integration.
 * Version: 1.0.0
 * Author: Exprovia
 */

if (!defined('ABSPATH')) exit;

define('TBS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TBS_PLUGIN_URL', plugin_dir_url(__FILE__));

// Load all required files
require_once TBS_PLUGIN_DIR . 'includes/class-tbs-settings.php';
require_once TBS_PLUGIN_DIR . 'includes/class-tbs-woo.php';
require_once TBS_PLUGIN_DIR . 'includes/class-tbs-shortcode.php';