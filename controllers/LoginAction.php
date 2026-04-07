<?php
session_start();

// Load dependencies
require_once '../classes/LoginManager.php';

// Instantiate and run the login handler
$loginManager = new LoginManager();
$loginManager->handleLoginRequest();
