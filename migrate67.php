<?php
$root = dirname(__DIR__);
$_SERVER['argv'] = ['spark', 'migrate'];
$_SERVER['argc'] = 2;
$GLOBALS['argv'] = $_SERVER['argv'];
$GLOBALS['argc'] = 2;
require $root . '/spark';
