<?php
$path = "cms/controllers/curl.controller.php";
$content = file_get_contents($path);
$search = <<<'TXT'
        $cleanResponse = trim($response);

        if($cleanResponse === ''){
TXT;
$replace = <<<'TXT'
        $cleanResponse = trim($response);

        // If the payload starts with warnings or HTML, try to isolate the JSON portion
        if ($cleanResponse !== 'null' && strlen($cleanResponse) > 0 && !in_array($cleanResponse[0], ['{', '['])) {
            $bracePos   = strpos($cleanResponse, '{');
            $bracketPos = strpos($cleanResponse, '[');
            $positions  = array_filter([$bracePos, $bracketPos], function ($pos) { return $pos !== false; });
            if (!empty($positions)) {
                sort($positions);
                $cleanResponse = substr($cleanResponse, $positions[0]);
            }
        }
        if ($cleanResponse !== 'null') {
            $lastBrace   = strrpos($cleanResponse, '}');
            $lastBracket = strrpos($cleanResponse, '[');
            $endPos = max($lastBrace !== false ? $lastBrace : -INF, $lastBracket !== false ? $lastBracket : -INF);
