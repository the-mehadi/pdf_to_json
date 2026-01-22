<?php
require_once __DIR__ . '/../vendor/autoload.php';

$parser = new \Smalot\PdfParser\Parser();

try {
    $pdf = $parser->parseFile('./src/test.pdf');
    $allText = "";
    foreach ($pdf->getPages() as $page) {
        $allText .= $page->getText() . "\n";
    }

    $cleanText = str_replace(['<>', '  '], ['', ' '], $allText);

    // ১. সিরিয়াল নম্বর অনুযায়ী টেক্সটকে ভাগ করা
    $blocks = preg_split('/(?=\n\d+\.)/u', $cleanText);

    $outputFile = 'voter_list_final.txt';
    $txtContent = "ভোটার তালিকা রিপোর্ট (অনুপস্থিত তথ্যসহ)\n";
    $txtContent .= "====================================\n\n";

   
    foreach ($blocks as $key => $block) {
        if (trim($block) == "") continue;

        // ২. সিরিয়াল এবং নাম/স্ট্যাটাস বের করা
        preg_match('/(\d+)\.\s*([^\n]+)/u', $block, $headerMatch);
        $slNo = $headerMatch[1] ?? '';
        $nameOrStatus = trim($headerMatch[2] ?? '');

        if (strpos($block, 'ভোটার নং') !== false) {
            // যদি ভোটার তথ্য থাকে
            preg_match('/ভোটার নং:\s*(\d+)/u', $block, $voterMatch);
            preg_match('/পিতা:\s*([^\n]+)/u', $block, $fatherMatch);
            preg_match('/মাতা:\s*([^\n]+)/u', $block, $motherMatch);
            preg_match('/জন্মতারিখ:\s*([\d\/]+)/u', $block, $dobMatch);
            preg_match('/পেশা:\s*([^\n]+?)\s*ঠিকানা:/u', $block, $occMatch);
            preg_match('/ঠিকানা:\s*(.*)/us', $block, $addrMatch);

            // show serial number 
            $txtContent .= "SL: " . ($key) . "\n";
            $txtContent .= "ক্রমিক নং: $slNo\n";
            $txtContent .= "নাম: $nameOrStatus\n";
            $txtContent .= "ভোটার আইডি: " . ($voterMatch[1] ?? 'নাই') . "\n";
            $txtContent .= "পিতা: " . trim($fatherMatch[1] ?? 'নাই') . "\n";
            $txtContent .= "মাতা: " . trim($motherMatch[1] ?? 'নাই') . "\n";
            $txtContent .= "জন্মতারিখ: " . ($dobMatch[1] ?? 'নাই') . "\n";
            $txtContent .= "পেশা: " . trim($occMatch[1] ?? 'নাই') . "\n";
            $txtContent .= "ঠিকানা: " . preg_replace('/\s+/', ' ', trim($addrMatch[1] ?? 'নাই')) . "\n";
        } 
        // else {
        //     // ৩. যদি তথ্য না থাকে (অনুপস্থিত বা অন্য কিছু)
        //     if ($slNo) {
        //         $txtContent .= "ক্রমিক নং: $slNo\n";
        //         $txtContent .= "অবস্থা: $nameOrStatus (কোনো ডাটা পাওয়া যায়নি)\n";
        //         $txtContent .= "নাম/ভোটার আইডি/পিতা/মাতা: তথ্য নেই\n";
        //     }
        // }
        $txtContent .= "------------------------------------\n";
    }

    file_put_contents($outputFile, $txtContent);

    echo "\nফাইল তৈরি হয়েছে: " . $outputFile . "\n";
    echo "সিরিয়াল চেক করুন, অনুপস্থিত ডাটাগুলোও ফাইলে যুক্ত করা হয়েছে।\n";

} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}