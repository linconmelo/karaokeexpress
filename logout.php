<?php
require_once __DIR__ . '/funcoes.php';
session_destroy();
header('Location: login.php');
