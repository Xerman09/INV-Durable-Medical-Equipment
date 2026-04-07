<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="assets/css/style.css?key=<?php echo time(); ?>" type="text/css" rel="stylesheet" />
    <!-- Remove cache to css -->
    <title>Document</title>
    <style>
        /* Drop Down Style */
        .drop-section {
            padding: 1px;
        }

        .drop-header,
        .drop-body {
            padding: 0.75rem 1rem;
            border: 1px solid black;
        }

        .drop-body {
            height: 10rem;
            display: none;
        }

        .drop-active {
            display: block;
        }

        .triangle {
            display: inline-block;
            width: 1.2em;
            text-align: center;
            margin-right: 0.5em;
        }

        .grid-cols-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .drop-body-1 {
            border: 1px solid black;
            padding: 0.5rem;
        }

        /*INPUT TYPE 1*/
        .input-container-1 {
            display: flex;
            flex-direction: column;
            margin-bottom: 1rem;
        }

        .input-container-1 label {
            margin-bottom: 0.5rem;
            font-size: 0.75rem;
        }

        .input-container-1 input {
            padding: 0.5rem;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .input-container-1 input:focus {
            border-color: #007bff;
            outline: none;
            background-color: rgb(204, 228, 248);
        }
    </style>
</head>

<body>
    <h1>PATIENTS INFORMATION</h1>

    <div id="myModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                PATIENT INFORMATION
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body">
                <!-- Patient Details Section -->
                <div class="drop-section">
                    <div class="drop-header" onclick="showDropBody('patient-details')">
                        <span class="triangle" id="triangle-patient-details">&#9654;</span>
                        Patient Details
                    </div>
                    <div class="drop-body drop-active" id="patient-details">
                        <div class="grid cols-2">
                            <div class="drop-body-1">
                                <div class="input-container-1">
                                    <label for="patient-name">Patient Name:</label>
                                    <input type="text" id="patient-name" name="patient-name" value="John Doe">
                                </div>
                            </div>
                            <div class="drop-body-1">

                            </div>
                        </div>
                    </div>
                </div>
                <!-- Primary Insurance Section -->
                <div class="drop-section">
                    <div class="drop-header" onclick="showDropBody('primary-insurance')">
                        <span class="triangle" id="triangle-primary-insurance">&#9654;</span>
                        Primary Insurance
                    </div>
                    <div class="drop-body" id="primary-insurance">
                        <p>Insurance Name: ABC Insurance</p>
                        <p>Policy Number: 123456789</p>
                    </div>
                </div>
                <!-- Secondary Insurance Section -->
                <div class="drop-section">
                    <div class="drop-header" onclick="showDropBody('secondary-insurance')">
                        <span class="triangle" id="triangle-secondary-insurance">&#9654;</span>
                        Secondary Insurance
                    </div>
                    <div class="drop-body" id="secondary-insurance">
                    </div>
                </div>
                <!-- Rentals/Recurrings Section-->
                <div class="drop-section">
                    <div class="drop-header" onclick="showDropBody('rentals-recurrings')">
                        <span class="triangle" id="triangle-rentals-recurrings">&#9654;</span>
                        Rentals/Recurrings
                    </div>
                    <div class="drop-body" id="rentals-recurrings">
                    </div>
                </div>
                <!-- Patient Notes Section -->
                <div class="drop-section">
                    <div class="drop-header" onclick="showDropBody('patient-notes')">
                        <span class="triangle" id="triangle-patient-notes">&#9654;</span>
                        Patient Notes
                    </div>
                    <div class="drop-body" id="patient-notes">
                        <!-- Add content for Patient Notes here -->
                    </div>
                </div>
                <!-- A/R History Section -->
                <div class="drop-section">
                    <div class="drop-header" onclick="showDropBody('ar-history')">
                        <span class="triangle" id="triangle-ar-history">&#9654;</span>
                        A/R History
                    </div>
                    <div class="drop-body" id="ar-history">
                        <!-- Add content for A/R History here -->
                    </div>
                </div>
            </div>
            <div class="modal-footer">

            </div>
        </div>
    </div>
    <button onclick="openModal()">Open Modal</button>
    <script>
        function showDropBody(id) {
            // Get all elements with class 'drop-body'
            const allBodies = document.querySelectorAll('.drop-body');
            allBodies.forEach(body => {
                const triangle = document.getElementById('triangle-' + body.id);
                if (body.id === id) {
                    body.classList.add('drop-active');
                    if (triangle) triangle.innerHTML = '&#9660;'; // ▼
                } else {
                    body.classList.remove('drop-active');
                    if (triangle) triangle.innerHTML = '&#9654;'; // ▶
                }
            });
        }

        // Initialize triangles on page load
        document.addEventListener('DOMContentLoaded', function () {
            const allBodies = document.querySelectorAll('.drop-body');
            allBodies.forEach(body => {
                const triangle = document.getElementById('triangle-' + body.id);
                if (body.classList.contains('drop-active')) {
                    if (triangle) triangle.innerHTML = '&#9660;';
                } else {
                    if (triangle) triangle.innerHTML = '&#9654;';
                }
            });
        });

        function openModal() {
            document.getElementById('myModal').style.display = 'block';
        }
        function closeModal() {
            document.getElementById('myModal').style.display = 'none';
        }
        //Close modal when clicking outside content
        window.onclick = function (event) {
            const modal = document.getElementById('myModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>

</html>