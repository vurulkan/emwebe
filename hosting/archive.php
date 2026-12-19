<?php
if (PHP_SAPI !== 'cli' || !isset($out)) exit(1);
$zip = new ZipArchive;
if ($zip->open("$root/dist/EmWeBe-hosting.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE)!==true) throw new RuntimeException('ZIP unavailable');
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($out,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST) as $file){
    $name=str_replace('\\','/',substr($file->getPathname(),strlen($out)+1));
    if($file->isDir()) $zip->addEmptyDir($name);
    else $zip->addFile($file->getPathname(),$name);
}
$zip->addFile(__DIR__.'/install.sql','install.sql');
$zip->addFile(__DIR__.'/upgrade-m3.sql','upgrade-m3.sql');
$hash=password_hash(bin2hex(random_bytes(32)),PASSWORD_BCRYPT);
$zip->addFromString('first-admin.sql',"-- Replace both values before running once in phpMyAdmin. Set password via /forgot.\nSET @admin_email='CHANGE_EMAIL';\nINSERT INTO users (name,email,password,admin,active,created_at,updated_at) SELECT 'Admin Name',@admin_email,'$hash',1,1,NOW(),NOW() WHERE @admin_email LIKE '%@%' AND NOT EXISTS (SELECT 1 FROM users WHERE admin=1);\n");
$zip->addFile(__DIR__.'/README.md','README.md');
if (!$zip->close()) throw new RuntimeException('Archive failed');
echo "Ready: dist/EmWeBe-hosting.zip".PHP_EOL;
