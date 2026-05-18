<?php
if (!defined('ABSPATH')) exit;

add_action('admin_menu', 'tbs_booking_settings_menu');
function tbs_booking_settings_menu() {
    add_menu_page('Travil Booking', 'Travil Booking', 'manage_options', 'tbs-settings', 'tbs_settings_page_html', 'dashicons-location', 25);
}

function tbs_settings_page_html() {
    if (isset($_POST['tbs_save']) && isset($_POST['tbs_nonce']) && wp_verify_nonce($_POST['tbs_nonce'], 'tbs_save_settings')) {
        $fields = ['tbs_woo_product_id', 'tbs_lug', 'tbs_bik', 'tbs_rdo', 'tbs_rpu', 'tbs_airports', 'tbs_transits'];
        foreach($fields as $field) {
            if(isset($_POST[$field])) update_option($field, sanitize_text_field($_POST[$field]));
        }
        
        if(isset($_POST['tbs_fw_schedules'])) update_option('tbs_fw_schedules', sanitize_textarea_field($_POST['tbs_fw_schedules']));
        if(isset($_POST['tbs_rt_schedules'])) update_option('tbs_rt_schedules', sanitize_textarea_field($_POST['tbs_rt_schedules']));

        echo '<div class="notice notice-success is-dismissible"><p>Settings Saved Successfully!</p></div>';
    }

    $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';
    
    // সেটিংস পেজের ব্যাকআপ ডিফল্ট টাইম ও রুট নতুন করে সেট করা হলো
    $def_fw = "5:00 AM | S1-A | Clyde North | 6:45 AM | Melbourne Airport | 0\n11:30 AM | S2-A | Clyde North | 1:20 PM | Melbourne Airport | 0\n4:30 PM | S3-A | Clyde North | 6:20 PM | Melbourne Airport | 0";
    $def_rt = "7:30 AM | R1-A | Melbourne Airport | 9:15 AM | Clyde North | 0\n12:30 PM | R2-A | Melbourne Airport | 2:15 PM | Clyde North | 0";
    ?>
    <style>
        .tbs-wrap { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; max-width: 900px; margin: 20px 20px 0 0;}
        .tbs-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .tbs-header h1 { font-size: 24px; font-weight: 600; color: #1d2327; margin:0;}
        .tbs-badge { background: #2271b1; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
        .tbs-tabs { border-bottom: 1px solid #c3c4c7; margin-bottom: 20px; padding-bottom: 0; }
        .tbs-tab { display: inline-block; padding: 10px 15px; text-decoration: none; color: #50575e; font-size: 14px; font-weight: 600; border: 1px solid transparent; border-bottom: none; margin-bottom: -1px; }
        .tbs-tab.active { background: #fff; border-color: #c3c4c7; border-bottom-color: #fff; color: #2271b1; border-radius: 3px 3px 0 0; }
        .tbs-card { background: #fff; border: 1px solid #dcdcde; border-radius: 4px; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
        .tbs-form-group { margin-bottom: 20px; }
        .tbs-form-group label { display: block; font-weight: 600; margin-bottom: 5px; color: #1d2327; }
        .tbs-form-group input[type="text"], .tbs-form-group input[type="number"], .tbs-form-group textarea { width: 100%; max-width: 100%; border: 1px solid #8c8f94; border-radius: 4px; padding: 8px; font-size: 14px; }
        .tbs-form-group textarea { font-family: monospace; }
        .tbs-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    </style>

    <div class="tbs-wrap">
        <div class="tbs-header"><h1>Travil Booking Engine <span class="tbs-badge">by <span><a href="https://my-protfolio-tumit.web.app/" target="_blank" style="color:white; text-decoration: none;">Tumit Hasan</a></span></span></h1></div>

        <h2 class="nav-tab-wrapper tbs-tabs">
            <a href="?page=tbs-settings&tab=general" class="tbs-tab <?php echo $active_tab == 'general' ? 'active' : ''; ?>">General & Locations</a>
            <a href="?page=tbs-settings&tab=pricing" class="tbs-tab <?php echo $active_tab == 'pricing' ? 'active' : ''; ?>">Fixed Pricing Setup</a>
            <a href="?page=tbs-settings&tab=schedules" class="tbs-tab <?php echo $active_tab == 'schedules' ? 'active' : ''; ?>">Bus Schedules & Fares</a>
        </h2>

        <form method="post" class="tbs-card">
            <?php wp_nonce_field('tbs_save_settings', 'tbs_nonce'); ?>

            <?php if($active_tab == 'general'): ?>
                <div class="tbs-form-group" style="max-width: 300px;"><label>WooCommerce Product ID</label><input type="number" name="tbs_woo_product_id" value="<?php echo esc_attr(get_option('tbs_woo_product_id', '0')); ?>" required></div>
                <hr style="margin:30px 0; border:0; border-top:1px solid #eee;">
                <div class="tbs-form-group"><label>Airport Stops</label><input type="text" name="tbs_airports" value="<?php echo esc_attr(get_option('tbs_airports', 'Melbourne Airport')); ?>"></div>
                <div class="tbs-form-group"><label>Transit Stops / Suburbs</label><input type="text" name="tbs_transits" value="<?php echo esc_attr(get_option('tbs_transits', 'Clyde North, Cranbourne East, Cranbourne, Lynbrook, Dandenong')); ?>"></div>
            <?php endif; ?>

            <?php if($active_tab == 'pricing'): ?>
                <h3 style="margin-top:0; border-bottom:1px solid #eee; padding-bottom:10px;">Extra Items ($)</h3>
                <div class="tbs-grid-2">
                    <div class="tbs-form-group"><label>Excess Suitcases</label><input type="number" step="0.01" name="tbs_lug" value="<?php echo esc_attr(get_option('tbs_lug', 8)); ?>"></div>
                    <div class="tbs-form-group"><label>Bikes / Surfboards</label><input type="number" step="0.01" name="tbs_bik" value="<?php echo esc_attr(get_option('tbs_bik', 12)); ?>"></div>
                    <div class="tbs-form-group"><label>Residential Drop Off</label><input type="number" step="0.01" name="tbs_rdo" value="<?php echo esc_attr(get_option('tbs_rdo', 13)); ?>"></div>
                    <div class="tbs-form-group"><label>Residential Pick Up</label><input type="number" step="0.01" name="tbs_rpu" value="<?php echo esc_attr(get_option('tbs_rpu', 13)); ?>"></div>
                </div>
            <?php endif; ?>

            <?php if($active_tab == 'schedules'): ?>
                <div style="background:#eaf2fa; padding:15px; border-left:4px solid #2271b1; margin-bottom:20px;">
                    <strong>Shuttle Route Info:</strong> Fares are now handled dynamically via passenger matrices in frontend ($66 - $159). Please log your system codes below.<br>
                    <small>Format: <code>Pickup Time | Service No | Pickup Stop | Drop Off Time | Drop Off Stop | 0</code></small>
                </div>
                
                <div class="tbs-form-group">
                    <label style="color:#2271b1;">Forward Services (To Airport)</label>
                    <textarea name="tbs_fw_schedules" rows="15"><?php echo esc_textarea(get_option('tbs_fw_schedules', $def_fw)); ?></textarea>
                </div>
                
                <div class="tbs-form-group">
                    <label style="color:#2271b1;">Return Services (From Airport)</label>
                    <textarea name="tbs_rt_schedules" rows="15"><?php echo esc_textarea(get_option('tbs_rt_schedules', $def_rt)); ?></textarea>
                </div>
            <?php endif; ?>

            <div style="margin-top: 30px;"><button type="submit" name="tbs_save" class="button button-primary button-large">Save All Settings</button></div>
        </form>
    </div>
    <?php
}