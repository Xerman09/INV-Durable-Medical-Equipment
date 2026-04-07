<?php
require_once '../classes/DoctorManager.php';

session_start();
$manager = new DoctorManager();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['submit'])) {
            $manager->addDoctor($_POST);
        } elseif (isset($_POST['save'])) {
            $manager->editDoctor($_POST);
        } elseif (isset($_POST['delete'])) {
            $manager->deleteDoctor($_POST['id']);
        }
        header("Location: ../list/doctors.php");
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
