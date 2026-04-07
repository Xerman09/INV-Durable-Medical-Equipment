<?php
class DeliveryManager
{
    private $conn;

    public function __construct($dbConnection)
    {
        $this->conn = $dbConnection;
    }

    /**
     * Insert a new delivery record into barcodes table
     * Barcode will auto-increment starting from 24000000
     */
    public function insertBarcode($category, $orderTakenBy, $patientAcc, $deliverDate, $lastUpdateBy)
    {
        $updated = date('Y-m-d H:i:s'); // current date
        $status = 'Pending';

        $sql = "INSERT INTO barcodes (acc_no, category, order_taken_by, patient_acc, created_date, updated, deliver_date, status, last_update_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssiissssi", $_SESSION['business_info']['acc_no'], $category, $orderTakenBy, $patientAcc, $updated, $updated, $deliverDate, $status, $lastUpdateBy);

        if ($stmt->execute()) {
            $newBarcode = $stmt->insert_id; // Auto-increment value (starts at 24000000)
            $stmt->close();
            return [
                'success' => true,
                'barcode' => $newBarcode
            ];
        } else {
            $error = $stmt->error;
            $stmt->close();
            return [
                'success' => false,
                'error' => $error
            ];
        }
    }

    public function insertBarcodeItem($barcode, $qty, $hcpc, $description, $itemOption, $billed, $tax)
    {
        // Calculate total amount
        $amount = $billed + $tax;
        $createdAt = date('Y-m-d H:i:s');
        $updatedAt = date('Y-m-d H:i:s');

        $sql = "INSERT INTO items (barcode, qty, hcpc, description, item_option, billed, tax, amount, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'error' => $this->conn->error];
        }

        $stmt->bind_param(
            "iisssddsss",
            $barcode,
            $qty,
            $hcpc,
            $description,
            $itemOption,
            $billed,
            $tax,
            $amount,
            $createdAt,
            $updatedAt
        );

        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'Item added successfully'];
        } else {
            $error = $stmt->error;
            $stmt->close();
            return ['success' => false, 'error' => $error];
        }
    }

    public function getItemsByBarcode($barcode)
    {
        $sql = "SELECT * FROM items WHERE barcode = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return ['success' => false, 'error' => $this->conn->error];
        }

        $stmt->bind_param("i", $barcode);

        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $items = $result->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            return [
                'success' => true,
                'data' => $items
            ];
        } else {
            $error = $stmt->error;
            $stmt->close();

            return [
                'success' => false,
                'error' => $error
            ];
        }
    }

    public function getBarcodeInfo($id, $patientAcc = null)
    {
        if ($patientAcc === null) {
            // Only check by ID
            $sql = "SELECT * FROM barcodes WHERE barcode = ?";
            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                return ['success' => false, 'error' => $this->conn->error];
            }

            $stmt->bind_param("i", $id);
        } else {
            // Check by ID and patient_acc
            $sql = "SELECT * FROM barcodes WHERE barcode = ? AND patient_acc = ?";
            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                return ['success' => false, 'error' => $this->conn->error];
            }

            $stmt->bind_param("ii", $id, $patientAcc);
        }

        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $barcodeInfo = $result->fetch_assoc();
            $stmt->close();

            return [
                'success' => true,
                'data' => $barcodeInfo
            ];
        } else {
            $error = $stmt->error;
            $stmt->close();

            return [
                'success' => false,
                'error' => $error
            ];
        }
    }

    public function getDeliveryDetailsByBarcode($barcode, $acc_no)
    {
        $sql = $acc_no == 1
            ? "SELECT * FROM barcodes WHERE barcode = ?"
            : "SELECT * FROM barcodes WHERE barcode = ? AND acc_no = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("DEBUG: Prepare failed: " . $this->conn->error);
            return null;
        }

        ($acc_no == 1)
            ? $stmt->bind_param("i", $barcode)
            : $stmt->bind_param("ii", $barcode, $acc_no);


        $stmt->execute();
        $result = $stmt->get_result();
        $delivery = $result->fetch_assoc();
        $stmt->close();

        if (!$delivery) {
            error_log("DEBUG: No delivery record found for barcode = $barcode");
            return null;
        }

        if ($delivery['order_taken_by']) {
            $sql = "SELECT `username` FROM `users` WHERE `id` = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $delivery['order_taken_by']);
            $stmt->execute();
            $result = $stmt->get_result();
            $order_taken_by = $result->fetch_assoc();
            $delivery['order_taken_by'] = $order_taken_by['username'] ?? '';
            $stmt->close();
        }
        // ✅ Fetch patient details
        $sql = "SELECT id, acc_no, last_name, first_name, middle_name, birthdate, sex, height, weight,
                       mc, pa, mco, mco_no, phone, alt_phone, emergency_name, emergency_number, emergency_rel,
                       email, address, city, state, zip, ref_by, doctor, route,
                       created_time, modified_time, modified_by, status
                FROM patient_information WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $delivery['patient_acc']);
        $stmt->execute();
        $result = $stmt->get_result();
        $patient = $result->fetch_assoc();
        $stmt->close();

        // ✅ Fetch doctor details (if doctor exists)
        $doctor = null;
        if (!empty($patient['doctor'])) {
            $sql = "SELECT id, acc_no, last_name, first_name, middle_name, taxonomy, street_address, city,
                           state, zip, phone, fax, referring, rendering, initials, doctor_type,
                           email_add, upin, medicaid_no, npi, tax_id, other_id, qual, comments,
                           status, created_date, modified_date, modified_by
                    FROM doctors WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $patient['doctor']);
            $stmt->execute();
            $result = $stmt->get_result();
            $doctor = $result->fetch_assoc();
            $stmt->close();
        }

        $ref = null;
        if (!empty($patient['ref_by'])) {
            $sql = "SELECT `name` FROM `ref_by` WHERE `id` = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $patient['ref_by']);
            $stmt->execute();
            $result = $stmt->get_result();
            $ref = $result->fetch_assoc();
            $patient['ref_by'] = $ref['name'] ?? '';
            $stmt->close();
        }
        $business = null;
        if (!empty($patient['acc_no'])) {
            $sql = "SELECT * FROM business_information WHERE acc_no = ?";
            $stmt = $this->conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("i", $patient['acc_no']);
                $stmt->execute();
                $result = $stmt->get_result();
                $business = $result->fetch_assoc();
                $stmt->close();
            } else {
                error_log("DEBUG: Failed to prepare business_information query: " . $this->conn->error);
            }
        }
        $customer_id = 1;
        $customer_policy = null;
        if (!empty($patient['acc_no'])) {
            $sql = "SELECT `title`, `content` FROM `delivery_report_content` WHERE acc_no = ? AND id = ?";
            $stmt = $this->conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("ii", $patient['acc_no'], $customer_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $customer_policy = $result->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
            } else {
                error_log("DEBUG: Failed to prepare business_information query: " . $this->conn->error);
            }
        }
        $company_id = 2;
        $company_policy = null;
        if (!empty($patient['acc_no'])) {
            $sql = "SELECT `title`, `content` FROM `delivery_report_content` WHERE acc_no = ? AND id = ?";
            $stmt = $this->conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("ii", $patient['acc_no'], $company_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $company_policy = $result->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
            } else {
                error_log("DEBUG: Failed to prepare business_information query: " . $this->conn->error);
            }
        }

        $items = null;
        $items = $this->getItemsByBarcode($barcode);
        return [
            'delivery' => $delivery,
            'patient' => $patient,
            'doctor' => $doctor,
            'business' => $business,
            'items' => $items,
            'customer_policy' => $customer_policy,
            'company_policy' => $company_policy
        ];
    }
    public function repeatOrder($oldBarcode, $patientAcc)
    {
        // ✅ 1. Get old barcode info
        $oldOrder = $this->getBarcodeInfo($oldBarcode, $patientAcc);
        if (!$oldOrder['success'] || !$oldOrder['data']) {
            return ['success' => false, 'error' => 'Old order not found'];
        }

        $oldData = $oldOrder['data'];

        // ✅ 2. Create a new barcode (Pending + today)
        $category = $oldData['category'];
        $orderTakenBy = $oldData['order_taken_by'];
        //$deliverDate = date('Y-m-d'); // today
        $lastUpdateBy = $_SESSION['inv_user_id'] ?? 0;

        $newBarcodeData = $this->insertBarcode($category, $orderTakenBy, $patientAcc, NULL, $lastUpdateBy);
        if (!$newBarcodeData['success']) {
            return ['success' => false, 'error' => 'Failed to create new barcode'];
        }
        $newBarcode = $newBarcodeData['barcode'];

        // ✅ 3. Get old items
        $itemsResult = $this->getItemsByBarcode($oldBarcode);
        if (!$itemsResult['success']) {
            return ['success' => false, 'error' => 'Failed to retrieve old items'];
        }

        $items = $itemsResult['data'];

        // ✅ 4. Insert old items into new barcode
        foreach ($items as $item) {
            $insertItem = $this->insertBarcodeItem(
                $newBarcode,
                $item['qty'],
                $item['hcpc'],
                $item['description'],
                $item['item_option'],
                $item['billed'],
                $item['tax']
            );

            if (!$insertItem['success']) {
                return ['success' => false, 'error' => 'Failed to copy items: ' . $insertItem['error']];
            }
        }

        return [
            'success' => true,
            'message' => 'Order repeated successfully',
            'newBarcode' => $newBarcode
        ];
    }
}
