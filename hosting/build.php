<?php
// Run locally. Only a fresh, allow-listed staging directory is packaged.
if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__);
$composer = realpath($argv[1] ?? 'composer.phar') ?: throw new RuntimeException('Pass the path to composer.phar.');
$out = $root.'/dist/'.date('Ymd-His');
if (file_exists($out)) throw new RuntimeException('Choose a fresh staging directory');
$core = $out.'/emwebe';
$public = $out.'/public_html';
function folder($path) {
    if (!is_dir($path) && !mkdir($path,0755,true)) throw new RuntimeException($path);
}
function transfer($src,$dest) {
    if (is_dir($src)) {
        folder($dest);
        foreach (scandir($src) as $name) {
            if ($name === '.' || $name === '..' || $name === '.gitignore') continue;
            transfer("$src/$name","$dest/$name");
        }
    } elseif (!copy($src,$dest)) throw new RuntimeException($src);
}
foreach (['bootstrap/cache','storage/framework/cache/data','storage/framework/views','storage/app/private','storage/framework/sessions','storage/logs','database','resources'] as $dir) folder("$core/$dir");
folder($public);
foreach (['app','config','routes','resources/views','database/migrations','database/seeders','lang','bootstrap/app.php','bootstrap/providers.php','composer.json','composer.lock','artisan'] as $path) transfer("$root/app/$path","$core/$path");
foreach (['.htaccess','portal.css','portal.js','favicon.ico'] as $path) transfer("$root/app/public/$path","$public/$path");
foreach (['emwebe_logo.png','erasmus-logo.png'] as $path) transfer("$root/$path","$public/$path");
folder("$public/assets");
foreach ([
    'activities.webp','play.webp','wellbeing.webp','workshop.webp','emwebe_logo_.png',
    'common.js','examples.js','gallery.js','paper.js',
    'site.css','gallery.css','motion.css','paper.css','portal.css',
    'fredoka-latin-wght-normal.woff2','fredoka-LICENSE.txt',
    'm-plus-rounded-1c-latin-800.woff2','m-plus-rounded-1c-latin-ext-800.woff2','m-plus-rounded-1c-greek-800.woff2','m-plus-rounded-1c-greek-500.woff2','m-plus-rounded-1c-LICENSE.txt',
    'nunito-latin-ext-wght-normal.woff2','nunito-latin-wght-normal.woff2','nunito-LICENSE.txt',
] as $file) {
    transfer("$root/assets/$file","$public/assets/$file");
}
$index = str_replace("__DIR__.'/../", "__DIR__.'/../emwebe/",file_get_contents("$root/app/public/index.php"));
$index = str_replace('$app->handleRequest', '$app->usePublicPath(__DIR__);'.PHP_EOL.'$app->handleRequest',$index);
file_put_contents("$public/index.php",$index);
file_put_contents("$core/.env",str_replace(['GENERATE_LOCALLY','GENERATE_SETUP_KEY','GENERATE_CRON_KEY'],['base64:'.base64_encode(random_bytes(32)),bin2hex(random_bytes(32)),bin2hex(random_bytes(32))],file_get_contents(__DIR__.'/production.env.example')));
echo $out.PHP_EOL;
$proc=proc_open([PHP_BINARY,$composer,'install','--no-dev','--no-scripts','--no-plugins','--prefer-dist','--no-progress','--no-interaction','--optimize-autoloader'],[STDIN,STDOUT,STDERR],$pipes,$core);
if (proc_close($proc)!==0) throw new RuntimeException('Composer failed');
require __DIR__.'/archive.php';
