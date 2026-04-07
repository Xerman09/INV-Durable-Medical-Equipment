<?php
session_start();

    if($_SESSION['role'] == 'superadmin'){
        if(isset($_GET['acc_no'])){
            $targetAccNo = $_GET['acc_no'];
            if($targetAccNo === '1'){
                echo 'haha';
                $_SESSION['business_info'] = [
                    'acc_no'     => 1,
                    'name'       => 'DM3',
                    'image'      => '',
                    'street_add' => '',
                    'city'       => '',
                    'state'      => '',
                    'zip'        => '',
                    'phone'      => '',
                    'email'      => '',
                    'fax'        => '',
                    'created_by' => '',
                    'status'     => 'active',
                    'theme'      => 'default'
                    
                ];
            }else{
                require_once '../classes/BusinessManager.php';

                $manager = new BusinessManager();
            
                // Refresh session if needed
                if (!isset($_SESSION['list_of_business']) || count($_SESSION['list_of_business']) != $manager->getNumberOfBusinesses()) {
                    $_SESSION['list_of_business'] = $manager->getAllBusinesses();
                }
    
                $businessList = $_SESSION['list_of_business'];
                $newBusArray = array_filter($businessList, function($business) use ($targetAccNo) {
                    return $business['acc_no'] == $targetAccNo;
                });
                
                // Reindex and get the first matched element
                $newBus = !empty($newBusArray) ? array_values($newBusArray)[0] : null;
    
                $_SESSION['business_info'] = [
                    'acc_no'     => $newBus['acc_no'],
                    'name'       => $newBus['name'],
                    'image'      => $newBus['image'],
                    'street_add' => $newBus['street_add'],
                    'city'       => $newBus['city'],
                    'state'      => $newBus['state'],
                    'zip'        => $newBus['zip'],
                    'phone'      => $newBus['phone'],
                    'email'      => $newBus['email'],
                    'fax'        => $newBus['fax'],
                    'created_by' => $newBus['created_by'],
                    'status'     => $newBus['business_status'],
                    'theme'      => $newBus['theme']
                ];
            }

            $_SESSION['change_business'] = 'confirm_';
            header('location: ../dashboard.php');

        }
    }else{
        header('location: ../dashboard.php');
        echo 'error';
        exit();
    }
