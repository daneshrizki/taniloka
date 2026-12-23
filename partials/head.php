<?php
$page_title = isset($page_title) ? $page_title : 'TaniLoka';
$tl_v = @filemtime(TL_ROOT . '/assets/css/app.css');
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?> &middot; TaniLoka</title>
<link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/app.css?v=<?= (int)$tl_v ?>">
<?php if (isset($head_extra)) { echo $head_extra; } ?>
</head>
