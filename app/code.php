<?php
require_once __DIR__ . '/../vendor/autoload.php';

$parser = new \Smalot\PdfParser\Parser();

// ফোল্ডার পাথ সেট করা
$srcDir = __DIR__ . '/../src/';
$outputDir = __DIR__ . '/../outputs/';

// if the output folder does not exist, create it
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}

// get the list of all PDF files from the src folder
$files = glob($srcDir . "*.pdf");

if (empty($files)) {
    die("No PDF files found in the src folder!\n");
}

foreach ($files as $filePath) {
    $fileName = basename($filePath);
    $outputFileName = pathinfo($fileName, PATHINFO_FILENAME) . ".txt";
    
    echo "Processing: $fileName ... ";

    try {
        $pdf = $parser->parseFile($filePath);
        $allText = "";
        foreach ($pdf->getPages() as $page) {
            $allText .= $page->getText() . "\n";
        }

        $cleanText = str_replace(['<>', '  '], ['', ' '], $allText);
        
        // every record is split by the serial number
        $blocks = preg_split('/(?=\n\s*\d+[\.।])/u', $cleanText);

        $txtContent = "ভোটার তালিকা (ফাইল: $fileName)\n";
        $txtContent .= "====================================\n\n";

        $successfulCount = 0;

        foreach ($blocks as $block) {
            $block = trim($block);
            if (empty($block)) continue;

            preg_match('/^(\d+)[\.।]/u', $block, $slMatch);
            $originalSL = $slMatch[1] ?? 'N/A';

            if (strpos($block, 'ভোটার নং') !== false) {
                $successfulCount++;

                preg_match('/^\d+[\.।]\s*([^\n]+)/u', $block, $nameMatch);
                preg_match('/ভোটার নং:\s*(\d+)/u', $block, $voterMatch);
                preg_match('/পিতা:\s*([^\n]+)/u', $block, $fatherMatch);
                preg_match('/মাতা:\s*([^\n]+)/u', $block, $motherMatch);
                preg_match('/জন্মতারিখ:\s*([\d\/]+)/u', $block, $dobMatch);
                preg_match('/পেশা:\s*(.*?)(?=\s*ঠিকানা:|$)/u', $block, $occMatch);
                preg_match('/ঠিকানা:\s*(.*)/us', $block, $addrMatch);
                
                $address = $addrMatch[1] ?? 'নেই';
                $address = preg_replace('/(\n\d+[\.।].*|পৃষ্ঠা\s*\d+.*|শহীদ রমিজ.*)/u', '', $address);

                $txtContent .= "SL: $successfulCount\n";
                $txtContent .= "ক্রমিক নং: $originalSL\n";
                $txtContent .= "নাম: " . trim($nameMatch[1] ?? 'N/A') . "\n";
                $txtContent .= "ভোটার আইডি: " . ($voterMatch[1] ?? 'নেই') . "\n";
                $txtContent .= "পিতা: " . trim($fatherMatch[1] ?? 'নেই') . "\n";
                $txtContent .= "মাতা: " . trim($motherMatch[1] ?? 'নেই') . "\n";
                $txtContent .= "জন্মতারিখ: " . ($dobMatch[1] ?? 'নেই') . "\n";
                $txtContent .= "পেশা: " . trim($occMatch[1] ?? 'নেই') . "\n";
                $txtContent .= "ঠিকানা: " . preg_replace('/\s+/', ' ', trim($address)) . "\n";
                $txtContent .= "------------------------------------\n";
            }
        }

        // save the file in the outputs folder with the same name
        file_put_contents($outputDir . $outputFileName, $txtContent);
        echo "Done! (Total: $successfulCount records)\n";

    } catch (\Exception $e) {
        echo "Failed! Error: " . $e->getMessage() . "\n";
    }
}

echo "\nAll files have been processed. Check the 'outputs' folder.\n";