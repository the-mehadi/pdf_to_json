<?php
require_once __DIR__ . '/../vendor/autoload.php';

$parser = new \Smalot\PdfParser\Parser();

// set the path for the src and output folders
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
    $outputFileName = pathinfo($fileName, PATHINFO_FILENAME) . ".json";
    
    echo "Processing: $fileName ... ";

    try {
        $pdf = $parser->parseFile($filePath);
        $allText = "";
        foreach ($pdf->getPages() as $page) {
            $allText .= $page->getText() . "\n";
        }

        $cleanText = str_replace(['<>', '  '], ['', ' '], $allText);
        $blocks = preg_split('/(?=\n\s*\d+[\.।])/u', $cleanText);

        $finalData = [];

        foreach ($blocks as $block) {
            $block = trim($block);
            if (empty($block)) continue;

            // only process if the block contains the voter information
            if (strpos($block, 'ভোটার নং') !== false) {
                
                preg_match('/^\d+[\.।]\s*([^\n]+)/u', $block, $nameMatch);
                preg_match('/ভোটার নং:\s*(\d+)/u', $block, $voterMatch);
                preg_match('/পিতা:\s*([^\n]+)/u', $block, $fatherMatch);
                preg_match('/মাতা:\s*([^\n]+)/u', $block, $motherMatch);
                preg_match('/জন্মতারিখ:\s*([\d\/]+)/u', $block, $dobMatch);
                preg_match('/পেশা:\s*(.*?)(?=\s*ঠিকানা:|$)/u', $block, $occMatch);
                preg_match('/ঠিকানা:\s*(.*)/us', $block, $addrMatch);
                
                $address = $addrMatch[1] ?? 'নেই';
                $address = preg_replace('/(\n\d+[\.।].*|পৃষ্ঠা\s*\d+.*|শহীদ রমিজ.*)/u', '', $address);

                // save the only the main information in JSON except SL and serial number
                $finalData[] = [
                    'name'          => trim($nameMatch[1] ?? 'N/A'),
                    'voter_id'      => $voterMatch[1] ?? 'নেই',
                    'father_name'   => trim($fatherMatch[1] ?? 'নেই'),
                    'mother_name'   => trim($motherMatch[1] ?? 'নেই'),
                    'date_of_birth' => $dobMatch[1] ?? 'নেই',
                    'occupation'    => trim($occMatch[1] ?? 'নেই'),
                    'address'       => preg_replace('/\s+/', ' ', trim($address))
                ];
            }
        }

        // save the file in the outputs folder with the same name
        // file_put_contents(
        //     $outputDir . $outputFileName, 
        //     json_encode($finalData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        // );
        file_put_contents(
            $outputDir . $outputFileName, 
            json_encode($finalData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
        
        echo "Done! (Total: " . count($finalData) . " entries)\n";

    } catch (\Exception $e) {
        echo "Failed! Error: " . $e->getMessage() . "\n";
    }
}

echo "\nAll JSON files have been created in the 'outputs' folder.\n";