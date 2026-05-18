<?php
if (!defined('ABSPATH')) exit;

add_shortcode('tbs_booking_form', 'tbs_render_booking_form');

function tbs_render_booking_form() {
    $prices = array(
        'lug'    => floatval(get_option('tbs_lug', 8)),
        'bik'    => floatval(get_option('tbs_bik', 12)),
        'rdo'    => floatval(get_option('tbs_rdo', 13)),
        'rpu'    => floatval(get_option('tbs_rpu', 13))
    );

    $airports = explode(',', get_option('tbs_airports', 'Melbourne Airport'));
    $transits = explode(',', get_option('tbs_transits', 'Clyde North, Cranbourne East, Cranbourne, Lynbrook, Dandenong'));
    
    $airport_html = ''; foreach($airports as $s) $airport_html .= '<option value="'.esc_attr(trim($s)).'">'.trim($s).'</option>';
    $transit_html = ''; foreach($transits as $s) $transit_html .= '<option value="'.esc_attr(trim($s)).'">'.trim($s).'</option>';

    // কোড লেভেলে ক্লায়েন্টের নতুন টাইম ডিফল্ট সেট করা হলো
    $def_fw = "5:00 AM | S1-A | Clyde North | 6:45 AM | Melbourne Airport | 0\n11:30 AM | S2-A | Clyde North | 1:20 PM | Melbourne Airport | 0\n4:30 PM | S3-A | Clyde North | 6:20 PM | Melbourne Airport | 0";
    $def_rt = "7:30 AM | R1-A | Melbourne Airport | 9:15 AM | Clyde North | 0\n12:30 PM | R2-A | Melbourne Airport | 2:15 PM | Clyde North | 0";
    
    $fw_raw = wp_unslash(get_option('tbs_fw_schedules', $def_fw));
    $rt_raw = wp_unslash(get_option('tbs_rt_schedules', $def_rt));

    $fw_schedules = preg_split("/\r\n|\n|\r/", trim($fw_raw));
    $rt_schedules = preg_split("/\r\n|\n|\r/", trim($rt_raw));

    $sched_to = array();
    foreach($fw_schedules as $line) {
        $line = trim($line); if(empty($line)) continue;
        $parts = array_map('trim', explode('|', $line));
        $sched_to[] = array(
            'time' => isset($parts[0]) ? $parts[0] : '', 'srv' => isset($parts[1]) ? $parts[1] : '',
            'pickup' => isset($parts[2]) ? $parts[2] : '', 'drop' => isset($parts[3]) ? $parts[3] : '',
            'drop_stop' => isset($parts[4]) ? $parts[4] : '', 'fare' => 0
        );
    }

    $sched_from = array();
    foreach($rt_schedules as $line) {
        $line = trim($line); if(empty($line)) continue;
        $parts = array_map('trim', explode('|', $line));
        $sched_from[] = array(
            'time' => isset($parts[0]) ? $parts[0] : '', 'srv' => isset($parts[1]) ? $parts[1] : '',
            'pickup' => isset($parts[2]) ? $parts[2] : '', 'drop' => isset($parts[3]) ? $parts[3] : '',
            'drop_stop' => isset($parts[4]) ? $parts[4] : '', 'fare' => 0
        );
    }

    ob_start(); ?>
    
    <div class="tbs-wrapper">
        <div style="background:#fff9e6; border-left:4px solid #b6c740; padding:15px; margin-bottom:25px; border-radius:4px;">
            <strong style="color:#1c2333; font-size:16px;">⚠️ IMPORTANT BOOKING NOTICE:</strong>
            <ul style="margin:5px 0 0 20px; padding:0; font-size:14px; color:#475569; line-height: 1.5;">
                <li>All bookings must be made with a minimum of <strong>12 hours prior notice</strong>.</li>
                <li><strong>Full prepayment</strong> is required to confirm and secure your airport shuttle seat.</li>
                <li>Each trip has <strong>ONLY 10 SEATS AVAILABLE</strong>. Once full, bookings close immediately.</li>
                <li>Please arrive <strong>5 minutes early</strong> before your service departure window.</li>
            </ul>
        </div>

        <form id="tbs-booking-form">
            <div class="tbs-section">
                <h2 class="tbs-title">Trip</h2>
                <div class="tbs-row align-center">
                    <label class="tbs-label-col tbs-blue">Select</label>
                    <div class="tbs-btn-group">
                        <button type="button" class="tbs-btn-item" data-val="one-way">One way</button>
                        <button type="button" class="tbs-btn-item active" data-val="return">Return</button>
                        <input type="hidden" id="tbs_trip_type" value="return">
                    </div>
                </div>
            </div>

            <div class="tbs-section">
                <h2 class="tbs-title">Tickets</h2>
                <div class="tbs-row align-center tbs-ticket-row">
                    <label class="tbs-label-col">Adult Ticket</label>
                    <div class="tbs-qty-control"><button type="button" class="tbs-qty-btn minus">-</button><input type="text" id="qty_ad" value="1" readonly><button type="button" class="tbs-qty-btn plus">+</button></div>
                </div>
                <div class="tbs-row align-center tbs-ticket-row">
                    <label class="tbs-label-col">Child (Under 16)</label>
                    <div class="tbs-qty-control"><button type="button" class="tbs-qty-btn minus">-</button><input type="text" id="qty_ch" value="0" readonly><button type="button" class="tbs-qty-btn plus">+</button></div>
                </div>
                <div class="tbs-row align-center tbs-ticket-row">
                    <label class="tbs-label-col">Toddler (Under 3)</label>
                    <div class="tbs-qty-control"><button type="button" class="tbs-qty-btn minus">-</button><input type="text" id="qty_to" value="0" readonly><button type="button" class="tbs-qty-btn plus">+</button></div>
                </div>
                <p id="tbs-pax-warning" style="font-size:12.5px; color:#d32f2f; font-weight:600; margin-top:5px; display:none;">⚠️ Maximum limit reached! We can only accommodate up to 10 passengers per shuttle.</p>
                <p style="font-size:12px; color:#555; margin-top:5px;">*Pricing structure: Single Passenger = $69 | Family (2 Adults) = $99 | Extra Adult/Toddler = +$20 each | Extra Child = +$25 each.</p>
            </div>

            <div class="tbs-section">
                <h2 class="tbs-title">Forward Journey</h2>
                <div class="tbs-row align-center" style="margin-bottom:15px;"><label class="tbs-label-col tbs-blue">Select</label><div class="tbs-btn-group fw-toggle"><button type="button" class="tbs-btn-item active">To airport</button><button type="button" class="tbs-btn-item">From airport</button></div></div>
                <div class="tbs-row align-center"><label class="tbs-label-col">Date</label><input type="date" id="fw_date" class="tbs-input" min="<?php echo date('Y-m-d'); ?>"></div>
                <div class="tbs-row align-center"><label class="tbs-label-col">Pickup Suburb</label><select id="fw_pickup" class="tbs-input"><?php echo $transit_html; ?></select></div>
                <div class="tbs-row align-center"><label class="tbs-label-col">Drop Off</label><select id="fw_drop" class="tbs-input"><?php echo $airport_html; ?></select></div>
            </div>

            <div id="tbs_return_section" class="tbs-section">
                <h2 class="tbs-title">Return Journey</h2>
                <div class="tbs-row align-center" style="margin-bottom:15px;"><label class="tbs-label-col tbs-blue">Select</label><div class="tbs-btn-group rt-toggle"><button type="button" class="tbs-btn-item disabled" style="pointer-events:none;">From airport</button><button type="button" class="tbs-btn-item active disabled" style="pointer-events:none;">To airport</button></div></div>
                <div class="tbs-row align-center"><label class="tbs-label-col">Date</label><input type="date" id="rt_date" class="tbs-input" min="<?php echo date('Y-m-d'); ?>"></div>
                <div class="tbs-row align-center"><label class="tbs-label-col">Pickup</label><select id="rt_pickup" class="tbs-input"><?php echo $airport_html; ?></select></div>
                <div class="tbs-row align-center"><label class="tbs-label-col">Drop Off Suburb</label><select id="rt_drop" class="tbs-input"><?php echo $transit_html; ?></select></div>
            </div>

            <button type="button" id="tbs_search_btn" class="tbs-btn-primary" style="margin-bottom:20px; padding:12px 30px; font-size:16px; background-color:#b6c740 !important; border-color:#97aa14 !important;">Search Available Shuttles</button>

            <div id="tbs_step_2" style="display:none; margin-top:20px;">
                <h2 class="tbs-title">Select Shuttle Schedule</h2>
                
                <div id="fw_services_wrapper">
                    <h4 class="tbs-blue" style="margin-bottom:10px;"><span id="dynamic_fw_date"></span></h4>
                    <div class="tbs-table-responsive">
                        <table class="tbs-table" id="fw_table">
                            <thead><tr><th>Select</th><th>Departure Time / Window</th><th>Shuttle Service</th><th>From</th><th>To</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <div id="tbs_rt_services_wrapper">
                    <h4 class="tbs-blue" style="margin-top:20px; margin-bottom:10px;"><span id="dynamic_rt_date"></span></h4>
                    <div class="tbs-table-responsive">
                        <table class="tbs-table" id="rt_table">
                            <thead><tr><th>Select</th><th>Departure Time / Window</th><th>Shuttle Service</th><th>From</th><th>To</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <div class="tbs-live-total">Total Service Fare: <span id="tbs_total_fare">$0.00</span></div>

                <h2 class="tbs-title">Passenger Contact Details</h2>
                <div class="tbs-grid-2">
                    <div class="tbs-form-group"><label class="tbs-label-block">Passenger's Full Name <span style="color:red">*</span></label><input type="text" id="p_name" class="tbs-input" required></div>
                    <div class="tbs-form-group"><label class="tbs-label-block">Mobile Number <span style="color:red">*</span></label><input type="text" id="p_mobile" class="tbs-input" required></div>
                    <div class="tbs-form-group"><label class="tbs-label-block">Email Address <span style="color:red">*</span></label><input type="email" id="p_email" class="tbs-input" required></div>
                    <div class="tbs-form-group"><label class="tbs-label-block">Flight Number <span style="color:red;">*</span></label><input type="text" id="fw_flight" class="tbs-input" placeholder="e.g., QF400" required></div>
                    <div class="tbs-form-group"><label class="tbs-label-block">Flight Departure Time <span style="color:red;">*</span></label><input type="time" id="fw_flight_time" class="tbs-input" required></div>
                </div>

                <h2 class="tbs-title" style="margin-top:30px;">Extra Items (Optional)</h2>
                <div class="tbs-ticket-row"><label class="tbs-label-col">Excess suitcases ($<?php echo number_format($prices['lug'],2); ?>)</label><div class="tbs-qty-control"><button type="button" class="tbs-qty-btn minus">-</button><input type="text" id="qty_lug" value="0" readonly><button type="button" class="tbs-qty-btn plus">+</button></div></div>
                <div class="tbs-ticket-row"><label class="tbs-label-col">Bikes/Surfboards ($<?php echo number_format($prices['bik'],2); ?>)</label><div class="tbs-qty-control"><button type="button" class="tbs-qty-btn minus">-</button><input type="text" id="qty_bik" value="0" readonly><button type="button" class="tbs-qty-btn plus">+</button></div></div>
                <div class="tbs-ticket-row"><label class="tbs-label-col">Residential Drop Off ($<?php echo number_format($prices['rdo'],2); ?>)</label><div class="tbs-qty-control"><button type="button" class="tbs-qty-btn minus">-</button><input type="text" id="qty_rdo" value="0" readonly><button type="button" class="tbs-qty-btn plus">+</button></div></div>
                <div class="tbs-ticket-row"><label class="tbs-label-col">Residential Pick Up ($<?php echo number_format($prices['rpu'],2); ?>)</label><div class="tbs-qty-control"><button type="button" class="tbs-qty-btn minus">-</button><input type="text" id="qty_rpu" value="0" readonly><button type="button" class="tbs-qty-btn plus">+</button></div></div>

                <div class="tbs-form-group" style="margin-top: 20px;">
                    <label class="tbs-label-block">Special Comments / Notes</label>
                    <textarea class="tbs-input" id="p_comment" rows="3" style="width:100%; max-width:100%; height:auto;"></textarea>
                </div>

                <button type="button" id="tbs_proceed_woo" class="tbs-btn-primary" style="margin-top:30px; font-size:18px; padding:15px 30px; width:100%; background-color:#337ab7 !important;">Proceed to Secure Payment</button>
            </div>
        </form>
    </div>

    <style>
        .tbs-wrapper { font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; color: #333; width: 100%; max-width: 100%; margin: auto; font-size: 15px; background: #fff; padding: 20px; box-sizing: border-box; }
        .tbs-section { margin-bottom: 30px; }
        .tbs-title { font-size: 24px; font-weight: normal; color: #333; margin-bottom: 20px; border-bottom: 2px solid #f0f0f0; padding-bottom:10px; }
        .tbs-blue { color: #1c2333 !important; font-size: 18px; }
        .tbs-row { display: flex; flex-wrap: wrap; margin-bottom: 15px; align-items: center;}
        .tbs-ticket-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #f9f9f9; }
        .tbs-label-col { width: 100%; max-width: 300px; font-weight: bold; font-size: 14px; margin-bottom: 5px;}
        .tbs-ticket-row .tbs-label-col { max-width: 100%; flex: 1; padding-right: 15px; margin: 0;}
        .tbs-label-block { display: block; font-weight: bold; font-size: 13px; margin-bottom: 8px; }
        .tbs-btn-group { display: inline-flex; width: 100%; max-width: 350px;}
        .tbs-btn-item { flex:1; background: #fff; border: 1px solid #ccc; padding: 10px 16px; font-size: 14px; cursor: pointer; color: #333; text-align:center;}
        .tbs-btn-item.active { background: #b6c740 !important; color: #fff !important; border-color: #97aa14 !important; z-index: 2; }
        .tbs-btn-item.disabled { background: #eee; color: #999; pointer-events:none; }
        .tbs-qty-control { display: flex; gap: 10px; align-items: center; justify-content: flex-end; min-width: 120px; }
        .tbs-qty-btn { width: 38px; height: 38px; border: none; color: #fff; font-size: 22px; font-weight: bold; cursor: pointer; border-radius:4px; display: flex; align-items: center; justify-content: center;}
        .tbs-qty-btn.minus { background: #d9534f !important; }
        .tbs-qty-btn.plus { background: #5cb85c !important; }
        .tbs-qty-control input { width: 60px; text-align: center; border: 1px solid #ccc; padding:8px; border-radius:4px; height: 38px; font-size:16px; pointer-events:none;}
        .tbs-input { width: 100%; max-width: 400px; padding: 10px 12px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size:14px;}
        .tbs-btn-primary { background: #337ab7 !important; color: #fff !important; border: 1px solid #2e6da4 !important; font-weight:bold; border-radius: 4px; cursor: pointer; transition: 0.3s;}
        .tbs-btn-primary:hover { background: #286090 !important; }
        .tbs-table-responsive { width: 100%; overflow-x: auto; margin-bottom:20px; border-radius: 4px; border: 1px solid #ddd;}
        .tbs-table { width: 100%; min-width: 600px; border-collapse: collapse; font-size: 14px; }
        .tbs-table th, .tbs-table td { border-bottom: 1px solid #ddd; border-right: 1px solid #ddd; padding: 12px; text-align: left; }
        .tbs-table th { background: #1c2333 !important; color: #fff !important; font-weight: bold !important; }
        .tbs-table tbody tr:hover { background-color: #f9f9f9; }
        .tbs-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; width: 100%; }
        .tbs-form-group { width: 100%; }
        .tbs-live-total { font-size: 28px; font-weight: bold; margin: 30px 0; color: #1c2333; background:#f4f6f8; padding:20px; border-radius:4px; text-align:center; border: 1px solid #ddd;}
        .tbs-window-notice { display:block; font-size:11px; color:#777; font-weight:normal; margin-top:3px; }
        @media (max-width: 768px) {
            .tbs-grid-2 { grid-template-columns: 1fr; }
            .tbs-row { flex-direction: column; align-items: flex-start; }
            .tbs-label-col { max-width: 100%; margin-bottom: 10px; }
            .tbs-input, .tbs-btn-group { max-width: 100%; }
            .tbs-ticket-row { flex-direction: column; align-items: flex-start; gap: 15px; }
            .tbs-qty-control { width: 100%; justify-content: flex-start; }
        }
    </style>

    <script>
    jQuery(document).ready(function($) {
        const prices = <?php echo json_encode($prices); ?>;
        const schedTo = <?php echo json_encode($sched_to); ?>;
        const schedFrom = <?php echo json_encode($sched_from); ?>;
        const strAirports = `<?php echo $airport_html; ?>`;
        const strTransits = `<?php echo $transit_html; ?>`;

        // 1. Trip Toggle
        $('.tbs-section:eq(0) .tbs-btn-item').click(function() {
            $(this).siblings().removeClass('active'); $(this).addClass('active');
            let val = $(this).data('val');
            $('#tbs_trip_type').val(val);
            if(val === 'return') { $('#tbs_return_section').show(); } 
            else { $('#tbs_return_section').hide(); }
            $('#tbs_step_2').slideUp();
            calcFare();
        });

        // 2. To/From Airport Logic
        $('.fw-toggle .tbs-btn-item').click(function(){
            $(this).siblings().removeClass('active'); $(this).addClass('active');
            let isFromAirport = $(this).text().trim() === 'From airport';
            if(isFromAirport) {
                $('#fw_pickup').html(strAirports); $('#fw_drop').html(strTransits);
                $('.rt-toggle .tbs-btn-item').removeClass('active');
                $('.rt-toggle .tbs-btn-item:eq(1)').addClass('active');
                $('#rt_pickup').html(strTransits); $('#rt_drop').html(strAirports);
            } else {
                $('#fw_pickup').html(strTransits); $('#fw_drop').html(strAirports);
                $('.rt-toggle .tbs-btn-item').removeClass('active');
                $('.rt-toggle .tbs-btn-item:eq(0)').addClass('active');
                $('#rt_pickup').html(strAirports); $('#rt_drop').html(strTransits);
            }
            $('#tbs_step_2').slideUp();
        });

        // 3. Qty Adjust with Strict Max 9 Passengers Limit Check
        $('.tbs-qty-btn').click(function() {
            let inp = $(this).siblings('input');
            let val = parseInt(inp.val(), 10) || 0;
            
            if ($(this).hasClass('plus')) {
                let ad = parseInt($('#qty_ad').val(), 10) || 0;
                let ch = parseInt($('#qty_ch').val(), 10) || 0;
                let to = parseInt($('#qty_to').val(), 10) || 0;
                
                // হার্ড লিমিট সর্বোচ্চ ৯ জন চেক করা হলো
                if ((ad + ch + to) >= 9 && (inp.attr('id') === 'qty_ad' || inp.attr('id') === 'qty_ch' || inp.attr('id') === 'qty_to')) {
                    $('#tbs-pax-warning').slideDown();
                    return;
                }
                inp.val(val + 1);
            } else if ($(this).hasClass('minus') && val > 0) {
                if(inp.attr('id') === 'qty_ad' && val <= 1) return;
                inp.val(val - 1);
                $('#tbs-pax-warning').slideUp();
            }
            calcFare();
        });

        $('#fw_date, #rt_date, #fw_pickup, #fw_drop, #rt_pickup, #rt_drop').on('change', function() {
            $('#tbs_step_2').slideUp();
            calcFare();
        });

        // 4. Dynamic Table Render with Departure Window Logic Injection
        function renderServicesTable(tableId, dataArray, dateStr, reqPickup, reqDrop, radioName) {
            let tbody = $(tableId + ' tbody');
            tbody.empty();
            let now = new Date();
            let hasAvailableTime = false;

            let dateParts = dateStr.split('-'); 
            let selYear = parseInt(dateParts[0], 10);
            let selMonth = parseInt(dateParts[1], 10) - 1;
            let selDay = parseInt(dateParts[2], 10);

            dataArray.forEach(function(row) {
                let tMatch = row.time.match(/(\d+):(\d+)\s*(AM|PM)/i);
                if(tMatch) {
                    let h = parseInt(tMatch[1], 10), m = parseInt(tMatch[2], 10);
                    if(tMatch[3].toUpperCase() === 'PM' && h < 12) h += 12;
                    if(tMatch[3].toUpperCase() === 'AM' && h === 12) h = 0;

                    let svcDate = new Date(selYear, selMonth, selDay, h, m, 0);
                    let diffHrs = (svcDate.getTime() - now.getTime()) / (1000 * 60 * 60);

                    if(diffHrs >= 12) {
                        hasAvailableTime = true;
                        
                        let windowNotice = '';
                        if(row.time.trim() === '5:00 AM') {
                            windowNotice = '<span class="tbs-window-notice" style="color:#d9534f; font-weight:bold;">(Window: 4:50 AM - 5:00 AM | Departs sharp at 5:00 AM)</span>';
                        } else {
                            let startMin = m - 10;
                            let startHour = h;
                            if(startMin < 0) { startMin = 50; startHour = h - 1; }
                            let ampm = startHour >= 12 ? 'PM' : 'AM';
                            let displayHour = startHour % 12;
                            displayHour = displayHour ? displayHour : 12;
                            let startMinStr = startMin < 10 ? '0'+startMin : startMin;
                            windowNotice = `<span class="tbs-window-notice">(Window: ${displayHour}:${startMinStr} ${ampm} - ${row.time})</span>`;
                        }

                        // এখানে AJAX এর মাধ্যমে ডাটাবেজ থেকে লাইভ সিট খালি আছে কিনা তার কন্ডিশন বসানো যাবে
                        let html = `<tr>
                            <td><input type="radio" name="${radioName}" value="${row.time} - ${row.srv}" data-time="${row.time}" checked></td>
                            <td><strong>${row.time}</strong>${windowNotice}</td>
                            <td>${row.srv}</td>
                            <td>${reqPickup}</td>
                            <td>${reqDrop}</td>
                        </tr>`;
                        tbody.append(html);
                    }
                }
            });

            if (!hasAvailableTime) {
                tbody.append('<tr><td colspan="5" style="color:red; text-align:center; padding:20px;">Bookings are closed for this date (Minimum 12 hours notice required). Please select a later date or time.</td></tr>');
            }
        }

        // 5. Search Button Action with Real-time DB Capacity Check
        $('#tbs_search_btn').click(function() {
            let fwDate = $('#fw_date').val();
            let rtDate = $('#rt_date').val();
            let isReturn = $('#tbs_trip_type').val() === 'return';
            let fwIsFromAirport = $('.fw-toggle .tbs-btn-item.active').text().trim() === 'From airport';
            let rtIsFromAirport = $('.rt-toggle .tbs-btn-item.active').text().trim() === 'From airport';

            if(!fwDate) return alert('Please select a Date for Forward Journey.');
            if(isReturn && !rtDate) return alert('Please select a Date for Return Journey.');
            
            if(isReturn && (new Date(rtDate) < new Date(fwDate))) {
                return alert('Error: Return Journey date cannot be earlier than Forward Journey date.');
            }

            let ad = parseInt($('#qty_ad').val(), 10) || 0, ch = parseInt($('#qty_ch').val(), 10) || 0, to = parseInt($('#qty_to').val(), 10) || 0;
            let totalPax = ad + ch + to;
            
            if(totalPax === 0) return alert('Please select at least 1 passenger ticket.');
            if(totalPax > 9) return alert('Sorry! We can only take a maximum of 9 passengers per departure.');

            let fwDateObj = new Date(fwDate);
            $('#dynamic_fw_date').text(fwDateObj.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }));
            
            let fwDataToSearch = fwIsFromAirport ? schedFrom : schedTo;
            renderServicesTable('#fw_table', fwDataToSearch, fwDate, $('#fw_pickup').val(), $('#fw_drop').val(), 'fw_srv');

            if(isReturn) {
                $('#tbs_rt_services_wrapper').show();
                let rtDateObj = new Date(rtDate);
                $('#dynamic_rt_date').text(rtDateObj.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) + ' (return)');
                
                let rtDataToSearch = rtIsFromAirport ? schedFrom : schedTo;
                renderServicesTable('#rt_table', rtDataToSearch, rtDate, $('#rt_pickup').val(), $('#rt_drop').val(), 'rt_srv');
            } else {
                $('#tbs_rt_services_wrapper').hide();
            }

            // প্রথম রেন্ডারের পর সিলেক্টেড টাইমের সিট রিয়েল-টাইম ডাটাবেজ থেকে ভ্যালিডেশন করা
            checkLiveSeatsAndProceed();
        });

        function checkLiveSeatsAndProceed() {
            let fwDate = $('#fw_date').val();
            let selectedSvc = $('input[name="fw_srv"]:checked').data('time');
            let ad = parseInt($('#qty_ad').val(), 10) || 0, ch = parseInt($('#qty_ch').val(), 10) || 0, to = parseInt($('#qty_to').val(), 10) || 0;
            let totalPax = ad + ch + to;

            if(!selectedSvc) {
                $('#tbs_step_2').slideDown();
                calcFare();
                return;
            }

            // AJAX এর মাধ্যমে ব্যাকএন্ড থেকে সিট বুকিং স্টেটাস চেক করা
            $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                action: 'tbs_check_available_seats',
                date: fwDate,
                service: selectedSvc
            }, function(res) {
                if(res.success) {
                    if(totalPax > res.data.available) {
                        alert('Sorry! This specific shuttle only has ' + res.data.available + ' seats left. Please reduce passengers or select another time/date.');
                        $('#tbs_step_2').slideUp();
                    } else {
                        $('#tbs_step_2').slideDown();
                        $('html, body').animate({ scrollTop: $("#tbs_step_2").offset().top - 50 }, 500);
                        calcFare();
                    }
                } else {
                    $('#tbs_step_2').slideDown();
                    calcFare();
                }
            });
        }

        $(document).on('change', 'input[name="fw_srv"]', checkLiveSeatsAndProceed);
        $(document).on('change', 'input[name="rt_srv"]', calcFare);

        // 6. Updated Pricing Logic (Child = $25, Others = $20)
        function calcFare() {
            let isReturn = $('#tbs_trip_type').val() === 'return';

            let ad = parseInt($('#qty_ad').val(), 10) || 0;
            let ch = parseInt($('#qty_ch').val(), 10) || 0;
            let to = parseInt($('#qty_to').val(), 10) || 0;
            let totalPax = ad + ch + to;
            
            let ratePerWay = 0;
            
            if (totalPax === 1) {
                ratePerWay = 69; 
            } else if (totalPax >= 2) {
                ratePerWay = 99;
                
                if (totalPax > 2) {
                    let extraPaxCount = totalPax - 2;
                    let extraChildren = Math.min(ch, extraPaxCount);
                    let extraOthers = extraPaxCount - extraChildren; 
                    ratePerWay += (extraChildren * 25) + (extraOthers * 20);
                }
            }
            
            let baseTotal = ratePerWay * (isReturn ? 2 : 1);
            
            let lug = parseInt($('#qty_lug').val(), 10) || 0, bik = parseInt($('#qty_bik').val(), 10) || 0;
            let rdo = parseInt($('#qty_rdo').val(), 10) || 0, rpu = parseInt($('#qty_rpu').val(), 10) || 0;
            
            let extraTotal = ((lug * prices.lug) + (bik * prices.bik) + (rdo * prices.rdo) + (rpu * prices.rpu)) * (isReturn ? 2 : 1);

            let grandTotal = baseTotal + extraTotal;
            $('#tbs_total_fare').text('$' + grandTotal.toFixed(2));
            
            return grandTotal;
        }

        // 7. WooCommerce Checkout AJAX Trigger
        $('#tbs_proceed_woo').click(function(e) {
            e.preventDefault();
            let btn = $(this);
            let fare = calcFare();
            
            if(fare <= 0) return alert("Please configure tickets and select a service schedule.");
            let name = $('#p_name').val(), email = $('#p_email').val(), mobile = $('#p_mobile').val(), flight = $('#fw_flight').val(), flightTime = $('#fw_flight_time').val();
            if(!name || !email || !mobile) return alert("Please fill the required passenger contact details.");
            if(!flight || !flightTime) return alert("Please enter both Flight Number and Departure Time.");

            let ad = parseInt($('#qty_ad').val(), 10) || 0, ch = parseInt($('#qty_ch').val(), 10) || 0, to = parseInt($('#qty_to').val(), 10) || 0;
            let lug = parseInt($('#qty_lug').val(), 10) || 0;

            btn.text('Processing Secure Payment...').css('opacity','0.7').prop('disabled', true);
            
            $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                action: 'tbs_process_checkout',
                total_fare: fare,
                pax_name: name,
                pax_email: email,
                pax_mobile: mobile,
                flight_no: flight,
                flight_time: flightTime,
                fw_date: $('#fw_date').val(),
                fw_service: $('input[name="fw_srv"]:checked').val() ? $('input[name="fw_srv"]:checked').val() : 'Standard Run',
                trip_type: $('#tbs_trip_type').val(),
                pickup_suburb: $('#fw_pickup').val(),
                drop_suburb: $('#fw_drop').val(),
                return_pickup: $('#tbs_trip_type').val() === 'return' ? $('#rt_pickup').val() : '',
                return_drop: $('#tbs_trip_type').val() === 'return' ? $('#rt_drop').val() : '',
                pax_adults: ad,
                pax_children: ch,
                pax_toddlers: to,
                luggage_count: lug
            }, function(res) {
                if(res.success) window.location.href = res.data.redirect_url;
                else { alert("Error: " + res.data); btn.text('Proceed to Payment').css('opacity','1').prop('disabled', false); }
            });
        });
    });
    </script>
    
    <?php return ob_get_clean();
}