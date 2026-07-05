<?php
$dir = new RecursiveDirectoryIterator('c:/xampp/htdocs/driveforhire');
$ite = new RecursiveIteratorIterator($dir);
$files = new RegexIterator($ite, '/\.php$/', RegexIterator::GET_MATCH);

$emojiPattern = '/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F700}-\x{1F77F}\x{1F780}-\x{1F7FF}\x{1F800}-\x{1F8FF}\x{1F900}-\x{1F9FF}\x{1FA00}-\x{1FA6F}\x{1FA70}-\x{1FAFF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u';

foreach($files as $file) {
    $path = str_replace('\\', '/', $file[0]);
    if (strpos($path, '/logs/') !== false || strpos($path, '/vendor/') !== false) continue;
    $content = file_get_contents($path);
    if(preg_match_all($emojiPattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
        echo "File: $path\n";
        $lines = explode("\n", $content);
        foreach($lines as $lineNum => $line) {
            if(preg_match($emojiPattern, $line)) {
                echo "Line " . ($lineNum+1) . ": " . trim($line) . "\n";
            }
        }
        echo "-----------------------\n";
    }
}
echo json_encode([
    'admin' => $admin,
    'payment_19' => $payment,
    'verify_result' => $verifyResult,
    'escrows' => $escrows,
    'booking' => $booking,
    'invoice' => $invoice
]);
