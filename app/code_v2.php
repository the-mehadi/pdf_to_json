<?php
require_once __DIR__ . '/../vendor/autoload.php';

$parser = new \Smalot\PdfParser\Parser();

try {
    $pdf = $parser->parseFile('./src/test.pdf');
    $allText = "";
    foreach ($pdf->getPages() as $page) {
        $allText .= $page->getText() . "\n";
    }

    // ১. টেক্সট থেকে হেডার/ফুটার এবং অপ্রয়োজনীয় জ্যাম কমানো
    $cleanText = str_replace(['<>', '  '], ['', ' '], $allText);
    
    // ২. প্রতিটি রেকর্ডকে সিরিয়াল নম্বর (যেমন: ১৩। বা ১৪।) অনুযায়ী ভাগ করা
    // এখানে ডট (.) অথবা দাড়ি (।) দুইটাই হ্যান্ডেল করা হয়েছে
    $blocks = preg_split('/(?=\n\s*\d+[\.।])/u', $cleanText);

    $outputFile = 'voter_list_final.txt';
    $txtContent = "ভোটার তালিকা (সংশোধিত সিরিয়াল)\n";
    $txtContent .= "====================================\n\n";

    $successfulCount = 0;

    foreach ($blocks as $block) {
        $block = trim($block);
        if (empty($block)) continue;

        // ৩. সিরিয়াল নম্বরটি আগে বের করে নেওয়া
        preg_match('/^(\d+)[\.।]/u', $block, $slMatch);
        $originalSL = $slMatch[1] ?? 'N/A';

        // ৪. চেক করা এই ব্লকে কি আসল ডাটা আছে নাকি শুধু "অনুপস্থিত" লেখা
        if (strpos($block, 'ভোটার নং') !== false) {
            $successfulCount++;

            // নাম বের করা (সিরিয়ালের পর থেকে প্রথম লাইন)
            preg_match('/^\d+[\.।]\s*([^\n]+)/u', $block, $nameMatch);
            // ভোটার আইডি
            preg_match('/ভোটার নং:\s*(\d+)/u', $block, $voterMatch);
            // পিতা ও মাতা
            preg_match('/পিতা:\s*([^\n]+)/u', $block, $fatherMatch);
            preg_match('/মাতা:\s*([^\n]+)/u', $block, $motherMatch);
            // জন্মতারিখ ও পেশা
            preg_match('/জন্মতারিখ:\s*([\d\/]+)/u', $block, $dobMatch);
            preg_match('/পেশা:\s*(.*?)(?=\s*ঠিকানা:|$)/u', $block, $occMatch);
            // ঠিকানা (ঠিকানা থেকে শুরু করে ব্লকের শেষ পর্যন্ত, কিন্তু পরবর্তী সিরিয়াল বাদ দিয়ে)
            preg_match('/ঠিকানা:\s*(.*)/us', $block, $addrMatch);
            
            $address = $addrMatch[1] ?? 'নেই';
            // ঠিকানার ভেতরে যদি অন্য সিরিয়াল বা হেডার ঢুকে পড়ে তবে তা ছেঁটে ফেলা
            $address = preg_replace('/(\n\d+[\.।].*|পৃষ্ঠা\s*\d+.*|শহীদ রমিজ.*)/u', '', $address);

            $txtContent .= "SL: $successfulCount\n";
            $txtContent .= "ক্রমিক নং: " . ($originalSL) . "\n";
            $txtContent .= "নাম: " . trim($nameMatch[1] ?? 'N/A') . "\n";
            $txtContent .= "ভোটার আইডি: " . ($voterMatch[1] ?? 'নেই') . "\n";
            $txtContent .= "পিতা: " . trim($fatherMatch[1] ?? 'নেই') . "\n";
            $txtContent .= "মাতা: " . trim($motherMatch[1] ?? 'নেই') . "\n";
            $txtContent .= "জন্মতারিখ: " . ($dobMatch[1] ?? 'নেই') . "\n";
            $txtContent .= "পেশা: " . trim($occMatch[1] ?? 'নেই') . "\n";
            $txtContent .= "ঠিকানা: " . preg_replace('/\s+/', ' ', trim($address)) . "\n";
        } 
        // else {
        //     // ৫. যদি ডাটা না থাকে (যেমন ১৪। অনুপস্থিত)
        //     $txtContent .= "SL: --- (PDF SL: $originalSL)\n";
        //     $txtContent .= "অবস্থা: অনুপস্থিত / তথ্য নেই\n";
        // }
        $txtContent .= "------------------------------------\n";
    }

    file_put_contents($outputFile, $txtContent);
    echo "ফাইল তৈরি হয়েছে! ১৩ নম্বর ডাটা এবং ১৪ নম্বর অনুপস্থিতি—উভয়ই চেক করুন।\n";

} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}