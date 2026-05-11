<?php
// fix_sync.php
$source = "/home/codingrim-thinkpad-t580-1/Downloads/mou/";
$dest = "/var/www/html/mou/";
if (is_dir($dest)) {
    exec("cp -r $source* $dest");
    echo "Synced Downloads/mou to /var/www/html/mou";
} else {
    echo "No /var/www/html/mou found. You might be running from Downloads/mou directly.";
}
