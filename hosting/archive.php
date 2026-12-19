<?php
if (PHP_SAPI !== 'cli' || !isset($out)) exit(1);
foreach (['emwebe/tests','emwebe/database/database.sqlite','public_html/assets/prototype-data.js','public_html/assets/portal.js','public_html/assets/site.js'] as $forbidden) {
    if (file_exists("$out/$forbidden")) throw new RuntimeException("Pilot data in staging: $forbidden");
}
if (iterator_count(new FilesystemIterator("$out/emwebe/storage/app/private")) !== 0) throw new RuntimeException('Private media must be empty');
$zip = new ZipArchive;
if ($zip->open("$root/dist/EmWeBe-hosting.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE)!==true) throw new RuntimeException('ZIP unavailable');
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($out,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST) as $file){
    $name=str_replace('\\','/',substr($file->getPathname(),strlen($out)+1));
    if($file->isDir()) $zip->addEmptyDir($name);
    else $zip->addFile($file->getPathname(),$name);
}
$zip->addFile(__DIR__.'/upgrade-m3.sql','upgrade-m3.sql');
$zip->addFile(__DIR__.'/README.md','README.md');
if (!$zip->close()) throw new RuntimeException('Archive failed');
echo "Ready: dist/EmWeBe-hosting.zip".PHP_EOL;
