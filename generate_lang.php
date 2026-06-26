<?php
// generate_lang.php
// Run this ONCE on the server to create lang/am.php with correct UTF-8 encoding
// Then DELETE this file immediately

$amharic = [
    'room_service'     => 'የክፍል አገልግሎት',
    'our_menu'         => 'የእኛ ማውጫ',
    'tap_to_add'       => 'ወደ ቅርጫትዎ ለመጨመር ይጫኑ',
    'your_order'       => 'ትዕዛዝዎ',
    'cart_empty'       => 'ቅርጫትዎ ባዶ ነው።',
    'total'            => 'ድምር፡',
    'proceed_checkout' => 'ወደ ክፍያ ይቀጥሉ',
    'continue_browsing'=> 'ማዘዝዎን ይቀጥሉ',
    'checkout_payment' => 'ክፍያ መፈጸሚያ',
    'amount_to_pay'    => 'የሚከፈልበት መጠን',
    'pay_with_chapa'   => 'በቻፓ ደህንነቱ የተጠበቀ ክፍያ ይፈጽሙ',
    'pay_now'          => 'አሁን ይክፈሉ',
    'your_name'        => 'ስምዎ',
    'name_placeholder' => 'ሙሉ ስም',
    'name_required'    => 'እባክዎ ስምዎን ያስገቡ።',
    'your_email'       => 'ኢሜይል (ለደረሰኝ)',
    'email_optional'   => 'አማራጭ — ለክፍያ ደረሰኝ ይጠቅማል።',
    'submit_order'     => 'ትዕዛዙን አረጋግጥ',
    'item_added'       => 'ምግቡ ወደ ቅርጫት ታክሏል!',
    'birr'             => 'ብር',
    'add'              => 'ጨምር',
    'all'              => 'ሁሉም',
    'room'             => 'ክፍል',
    'table_not_identified' => 'ክፍሉ አልታወቀም',
    'scan_qr_msg'      => 'የምግብ ማውጫውን ለማየት በክፍልዎ ያለውን QR ኮድ ስካን ያድርጉ።',
    'print'            => 'ደረሰኝ አትም',
    'back_to_menu'     => 'ወደ ማውጫ ተመለስ',
    'order_confirmed'  => 'ትዕዛዝ ተረጋግጧል',
    'thank_you'        => 'ለትዕዛዝዎ እናመሰግናለን!',
    'payment_pending'  => 'ክፍያ በመጠባበቅ ላይ',
    'complete_payment' => 'ትዕዛዙን ለማረጋገጥ ክፍያዎን ያጠናቅቁ።',
];

// Build file content
$lines = "<?php\n\$lang = [\n";
foreach ($amharic as $key => $value) {
    $escaped = addslashes($value);
    $lines .= "    '{$key}' => \"{$escaped}\",\n";
}
$lines .= "];\n";

// Write to lang/am.php with explicit UTF-8
$path = __DIR__ . '/lang/am.php';
$result = file_put_contents($path, "\xEF\xBB\xBF" . $lines); // UTF-8 BOM + content

if ($result !== false) {
    echo "<p style='color:green;font-family:sans-serif;'>lang/am.php generated successfully (" . $result . " bytes)</p>";
    echo "<p style='color:red;font-family:sans-serif;'><strong>DELETE this file now!</strong></p>";
} else {
    echo "<p style='color:red;font-family:sans-serif;'>Failed to write file. Check folder permissions.</p>";
}
