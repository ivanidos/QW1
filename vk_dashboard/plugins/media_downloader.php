<?php
// Media Downloader Plugin for VK Dashboard
class MediaDownloaderPlugin {
    public static function getName() {
        return "Media Downloader";
    }
    
    public static function getDescription() {
        return "Download photos and videos from VK";
    }
    
    public static function render() {
        echo '<!-- Media Downloader Plugin UI -->';
    }
}

// Register this plugin
if (!isset($registered_plugins)) {
    $registered_plugins = [];
}
$registered_plugins[] = [
    'name' => MediaDownloaderPlugin::getName(),
    'description' => MediaDownloaderPlugin::getDescription(),
    'class' => 'MediaDownloaderPlugin'
];
?>