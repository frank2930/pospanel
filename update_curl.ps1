
$path = 'cms/controllers/curl.controller.php';
$content = Get-Content -Raw $path;
$content = $content -replace "`r`n", "`n";
