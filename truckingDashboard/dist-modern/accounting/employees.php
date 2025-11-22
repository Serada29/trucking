<?php
// --- PHP CRUD LOGIC ---
// This block must run before any HTML to handle AJAX requests.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// --- FIX: Correct path to db_connect.php (up two levels) ---
require_once '../includes/db_connect.php';

// --- (PDO -> mysqli) Connection Check ---
if (!isset($conn) || $conn->connect_error) {
    // This will run if the main page load fails
    $dbError = "Database Connection Error: Failed to connect using \$conn. Please check your <code>../../includes/db_connect.php</code> file.";
}

// This block handles AJAX requests from our JavaScript
if (!empty($_REQUEST['action'])) {
    
    // Double-check connection for AJAX requests
    if (!isset($conn) || $conn->connect_error) {
         // This JSON error will now be sent correctly
         echo json_encode(['status' => 'error', 'message' => 'AJAX DB Connection Error. Check ../../includes/db_connect.php']);
         exit;
    }

    $action = $_REQUEST['action'];

    // --- FETCH ALL EMPLOYEES (for DataTables) ---
    if ($action == 'get_all_employees') {
        $employees = [];
        $sql = "SELECT * FROM employees ORDER BY name ASC";
        $result = $conn->query($sql);
        if ($result) {
            $employees = $result->fetch_all(MYSQLI_ASSOC);
        }
        // DataTables expects data in a 'data' object
        echo json_encode(['data' => $employees]);
        exit;
    }

    // --- CREATE EMPLOYEE ---
    if ($action == 'add_employee') {
        $sql = "INSERT INTO employees (name, position, birthday, contact_no, address, sss, philhealth, pagibig, tin, starting_date, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssss",
            $_POST['name'],
            $_POST['position'],
            $_POST['birthday'],
            $_POST['contact_no'],
            $_POST['address'],
            $_POST['sss'],
            $_POST['philhealth'],
            $_POST['pagibig'],
            $_POST['tin'],
            $_POST['starting_date']
        );

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Employee added successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }

    // --- UPDATE EMPLOYEE ---
    if ($action == 'update_employee') {
        $sql = "UPDATE employees SET 
                name = ?, position = ?, birthday = ?, contact_no = ?, address = ?, 
                sss = ?, philhealth = ?, pagibig = ?, tin = ?, starting_date = ?, 
                resigned_date = ?, status = ?
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $resigned_date = empty($_POST['edit_resigned_date']) ? null : $_POST['edit_resigned_date'];
        $stmt->bind_param("ssssssssssssi",
            $_POST['edit_name'],
            $_POST['edit_position'],
            $_POST['edit_birthday'],
            $_POST['edit_contact_no'],
            $_POST['edit_address'],
            $_POST['edit_sss'],
            $_POST['edit_philhealth'],
            $_POST['edit_pagibig'],
            $_POST['edit_tin'],
            $_POST['edit_starting_date'],
            $resigned_date,
            $_POST['edit_status'],
            $_POST['edit_employee_id']
        );

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Employee updated successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }

    // --- DELETE EMPLOYEE ---
    if ($action == 'delete_employee') {
        $sql = "DELETE FROM employees WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $_POST['id']);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Employee deleted successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }

    // --- FETCH EMPLOYEE (for Edit Modal) ---
    if ($action == 'get_employee') {
        $sql = "SELECT * FROM employees WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $_GET['id']);
        
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $employee = $result->fetch_assoc();

            if ($employee) {
                echo json_encode($employee);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Employee not found.']);
            }
        } else {
             echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }
}
// --- END OF PHP LOGIC ---


// --- START OF HTML LAYOUT (Matches default.php) ---
$activePage = 'employees';
include 'header.php'; 
?>

<!-- Custom CSS for smaller font, no wrapping, and modern toast -->
<style>
    .table-sm-font th,
    .table-sm-font td {
        font-size: 0.875rem; /* 14px */
        white-space: nowrap;
        padding: 0.4rem 0.5rem;
    }
    .dataTables_wrapper .dataTables_filter {
        margin-bottom: 1.25rem !important; /* Add space for search bar */
    }

    /* --- Modern Toast Styles --- */
    .modern-toast.swal2-toast {
        border-radius: 0.5rem !important; /* 8px */
        box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
        padding: 0.75rem 1.25rem !important;
        background: #fff !important;
    }
    .modern-toast .swal2-title {
        font-size: 0.95rem !important; /* 15px */
        font-weight: 500 !important;
        color: #495057 !important; /* Darker text */
        margin: 0 !important;
    }
    .modern-toast .swal2-icon {
        width: 1.5em !important;
        height: 1.5em !important;
        margin: 0 0.5rem 0 0 !important;
        align-self: center !important;
    }
    .modern-toast .swal2-icon .swal2-icon-content {
        font-size: 1.25em !important;
    }
    .modern-toast .swal2-icon-success .swal2-icon-content {
        color: #28a745 !important;
    }
    .modern-toast .swal2-icon-warning .swal2-icon-content {
         color: #ffc107 !important;
    }
    .modern-toast .swal2-icon-error .swal2-icon-content {
         color: #dc3545 !important;
    }
</style>

<!-- Main Content -->
<main class="admin-main">
    <div class="container-fluid p-4 p-lg-5">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Employees</h1>
                <p class="text-muted mb-0">Manage employee records.</p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                    <i class="bi bi-plus-lg me-2"></i>
                    Add Employee
                </button>
            </div>
        </div>

        <?php if (isset($dbError)): ?>
            <!-- Show DB Error if it exists -->
            <div class="alert alert-danger"><?php echo $dbError; ?></div>
        <?php else: ?>
            <!-- Employees Table Card -->
            <div class="card shadow-sm border-0 rounded-lg">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="employeesTable" class="table table-striped table-hover table-sm-font" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Position</th>
                                    <th>Birthday</th>
                                    <th>Contact No.</th>
                                    <th>Address</th>
                                    <th>SSS</th>
                                    <th>PhilHealth</th>
                                    <th>Pag-ibig</th>
                                    <th>TIN</th>
                                    <th>Starting Date</th>
                                    <th>Resigned</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <!-- Data will be loaded by DataTables AJAX -->
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; // End DB error check ?>
    </div>
</main>

<!-- Add Employee Modal (No changes) -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1" aria-labelledby="addEmployeeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="addEmployeeForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="addEmployeeModalLabel">Add New Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_employee">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="position" class="form-label">Position</label>
                            <input type="text" class="form-control" id="position" name="position" required>
                        </div>
                        <div class="col-md-6">
                            <label for="birthday" class="form-label">Birthday</label>
                            <input type="date" class="form-control" id="birthday" name="birthday" required>
                        </div>
                        <div class="col-md-6">
                            <label for="contact_no" class="form-label">Contact No.</label>
                            <input type="text" class="form-control" id="contact_no" name="contact_no">
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label">Address</label>
                            <input type="text" class="form-control" id="address" name="address">
                        </div>
                        <div class="col-md-6">
                            <label for="sss" class="form-label">SSS No.</label>
                            <input type="text" class="form-control" id="sss" name="sss">
                        </div>
                        <div class="col-md-6">
                            <label for="philhealth" class="form-label">PhilHealth No.</label>
                            <input type="text" class="form-control" id="philhealth" name="philhealth">
                        </div>
                        <div class="col-md-6">
                            <label for="pagibig" class="form-label">Pag-ibig No.</label>
                            <input type="text" class="form-control" id="pagibig" name="pagibig">
                        </div>
                        <div class="col-md-6">
                            <label for="tin" class="form-label">TIN</LAbel>
                            <input type="text" class="form-control" id="tin" name="tin">
                        </div>
                         <div class="col-md-6">
                            <label for="starting_date" class="form-label">Starting Date</label>
                            <input type="date" class="form-control" id="starting_date" name="starting_date" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Employee Modal (No changes) -->
<div class="modal fade" id="editEmployeeModal" tabindex="-1" aria-labelledby="editEmployeeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="editEmployeeForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="editEmployeeModalLabel">Edit Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_employee">
                    <input type="hidden" id="edit_employee_id" name="edit_employee_id">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="edit_name" name="edit_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_position" class="form-label">Position</label>
                            <input type="text" class="form-control" id="edit_position" name="edit_position" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_birthday" class="form-label">Birthday</label>
                            <input type="date" class="form-control" id="edit_birthday" name="edit_birthday" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_contact_no" class="form-label">Contact No.</label>
                            <input type="text" class="form-control" id="edit_contact_no" name="edit_contact_no">
                        </div>
                        <div class="col-12">
                            <label for="edit_address" class="form-label">Address</label>
                            <input type="text" class="form-control" id="edit_address" name="edit_address">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_sss" class="form-label">SSS No.</label>
                            <input type="text" class="form-control" id="edit_sss" name="edit_sss">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_philhealth" class="form-label">PhilHealth No.</label>
                            <input type="text" class="form-control" id="edit_philhealth" name="edit_philhealth">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_pagibig" class="form-label">Pag-ibig No.</label>
                            <input type="text" class="form-control" id="edit_pagibig" name="edit_pagibig">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_tin" class="form-label">TIN</LAbel>
                            <input type="text" class="form-control" id="edit_tin" name="edit_tin">
                        </div>
                         <div class="col-md-6">
                            <label for="edit_starting_date" class="form-label">Starting Date</label>
                            <input type="date" class="form-control" id="edit_starting_date" name="edit_starting_date" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_resigned_date" class="form-label">Resigned Date</label>
                            <input type="date" class="form-control" id="edit_resigned_date" name="edit_resigned_date">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-select" id="edit_status" name="edit_status" required>
                                <option value="Active">Active</option>
                                <option value="Resigned">Resigned</option>
                                <option value="On Leave">On Leave</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
// We include footer.php, which should have jQuery, Bootstrap JS, DataTables, SweetAlert2
include 'footer.php'; 
?>

<!-- Per-Page JavaScript (Goes after footer.php) -->
<script>
$(document).ready(function() {
    
    // 1. SweetAlert Toast Initialization
    const Toast = Swal.mixin({
        toast: true,
        position: 'bottom-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: false,
        customClass: {
            popup: 'modern-toast'
        },
        didOpen: (toast) => {
            toast.onmouseenter = Swal.stopTimer;
            toast.onmouseleave = Swal.resumeTimer;
        }
    });

    // 2. Initialize DataTables
    var table;
    if ($('#employeesTable').length > 0) {
        table = $('#employeesTable').DataTable({
            responsive: false, 
            scrollX: true,     
            
            // --- Load data via AJAX ---
            ajax: {
                // --- FIX: The URL is correct. 'employees.php' is relative to the current file. ---
                url: 'employees.php?action=get_all_employees',
                dataSrc: 'data',
                // --- FIX: Add error handling for the AJAX call itself ---
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error("DataTables AJAX Error: ", textStatus, errorThrown, jqXHR.responseText);
                    // Show a more user-friendly error in the table
                    $('#employeesTable tbody').html(
                        '<tr><td colspan="13" class="text-center text-danger">' +
                        'Error loading data. Check console (F12) and Network tab for details.' +
                        '</td></tr>'
                    );
                }
            },
            // --- FIX: Add a message for when the table is empty ---
            language: {
                emptyTable: "No employees found in the database."
            },
            // --- Map JSON data to table columns ---
            columns: [
                { data: 'name' },
                { data: 'position' },
                { data: 'birthday' },
                { data: 'contact_no' },
                { data: 'address' },
                { data: 'sss' },
                { data: 'philhealth' },
                { data: 'pagibig' },
                { data: 'tin' },
                { data: 'starting_date' },
                { 
                    data: 'resigned_date',
                    render: function(data, type, row) {
                        return data ? data : ''; // Show empty string if null
                    }
                },
                { 
                    data: 'status',
                    render: function(data, type, row) {
                        let statusColor = 'text-muted';
                        if (data == 'Active') {
                            statusColor = 'text-success';
                        } else if (data == 'Resigned') {
                            statusColor = 'text-danger';
                        } else if (data == 'On Leave') {
                            statusColor = 'text-warning';
                        }
                        return `<span class='fw-bold ${statusColor}'>• ${data}</span>`;
                    }
                },
                { 
                    data: 'id',
                    orderable: false, // Don't allow sorting on the action column
                    render: function(data, type, row) {
                        // Create action buttons
                        return `
                            <button class="btn btn-sm btn-warning edit-btn" title="Edit" data-id="${data}">
                                <i class="bi bi-pencil-fill"></i>
                            </button>
                            <button class="btn btn-sm btn-danger delete-btn" title="Delete" data-id="${data}">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        `;
                    }
                }
            ]
        });
    }

    // 3. Add Employee Form Submission
    $('#addEmployeeForm').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();

        $.ajax({
            type: 'POST',
            url: 'employees.php', 
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    $('#addEmployeeModal').modal('hide');
                    $('#addEmployeeForm')[0].reset();
                    
                    table.ajax.reload(null, false); // Reload table
                    
                    Toast.fire({
                        icon: 'success',
                        title: response.message
                    });
                } else {
                    Swal.fire('Error', response.message || 'An unknown error occurred.', 'error');
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                Swal.fire('Error', 'Could not connect to server. Check console for details.', 'error');
                console.error("AJAX Error: ", textStatus, errorThrown, jqXHR.responseText);
            }
        });
    });

    // 4. Edit Employee - Show Modal and Fetch Data
    $('#employeesTable tbody').on('click', '.edit-btn', function() {
        var employeeId = $(this).data('id');

        $.ajax({
            type: 'GET',
            url: 'employees.php',
            data: { action: 'get_employee', id: employeeId },
            dataType: 'json',
            success: function(data) {
                if (data.status == 'error') {
                     Swal.fire('Error', data.message, 'error');
                     return;
                }
                
                // Populate the edit form
                $('#edit_employee_id').val(data.id);
                $('#edit_name').val(data.name);
                $('#edit_position').val(data.position);
                $('#edit_birthday').val(data.birthday);
                $('#edit_contact_no').val(data.contact_no);
                $('#edit_address').val(data.address);
                $('#edit_sss').val(data.sss);
                $('#edit_philhealth').val(data.philhealth);
                $('#edit_pagibig').val(data.pagibig);
                $('#edit_tin').val(data.tin);
                $('#edit_starting_date').val(data.starting_date);
                $('#edit_resigned_date').val(data.resigned_date);
                $('#edit_status').val(data.status);
                
                // Show the modal
                $('#editEmployeeModal').modal('show');
            },
            error: function(jqXHR, textStatus, errorThrown) {
                Swal.fire('Error', 'Could not fetch employee data. Check console.', 'error');
                console.error("AJAX Error: ", textStatus, errorThrown, jqXHR.responseText);
            }
        });
    });

    // 5. Update Employee Form Submission
    $('#editEmployeeForm').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();

        $.ajax({
            type: 'POST',
            url: 'employees.php',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    $('#editEmployeeModal').modal('hide');
                    
                    table.ajax.reload(null, false); // Reload table
                    
                    Toast.fire({
                        icon: 'success',
                        title: response.message
                    });
                } else {
                    Swal.fire('Error', response.message || 'An unknown error occurred.', 'error');
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                Swal.fire('Error', 'Could not connect to server. Check console.', 'error');
                console.error("AJAX Error: ", textStatus, errorThrown, jqXHR.responseText);
            }
        });
    });

    // 6. Delete Employee Confirmation
    $('#employeesTable tbody').on('click', '.delete-btn', function() {
        var employeeId = $(this).data('id');

        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    type: 'POST',
                    url: 'employees.php',
                    data: { action: 'delete_employee', id: employeeId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status == 'success') {
                           
                            table.ajax.reload(null, false); // Reload table
                            
                             Toast.fire({
                                icon: 'success',
                                title: response.message
                            });
                        } else {
                            Swal.fire('Error', response.message || 'An unknown error occurred.', 'error');
                        }
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        Swal.fire('Error', 'Could not connect to server. Check console.', 'error');
                        console.error("AJAX Error: ", textStatus, errorThrown, jqXHR.responseText);
                    }
                });
            }
        });
    });

});
</script>
