<?php
// --- PHP CRUD LOGIC ---
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/db_connect.php';

if (!isset($conn) || $conn->connect_error) {
    $dbError = "Database Connection Error: Failed to connect using \$conn. Please check your <code>../../includes/db_connect.php</code> file.";
}

// --- AJAX Request Handler ---
if (!empty($_REQUEST['action'])) {
    
    if (!isset($conn) || $conn->connect_error) {
         echo json_encode(['status' => 'error', 'message' => 'AJAX DB Connection Error. Check ../../includes/db_connect.php']);
         exit;
    }

    $action = $_REQUEST['action'];

    // --- FETCH ALL REFUNDS ---
    if ($action == 'get_all_refunds') {
        $refunds = [];
        $sql = "SELECT * FROM refunds ORDER BY date_received DESC, id DESC";
        $result = $conn->query($sql);
        if ($result) {
            $refunds = $result->fetch_all(MYSQLI_ASSOC);
        }
        echo json_encode(['data' => $refunds]);
        exit;
    }

    // --- CREATE REFUND ---
    if ($action == 'add_refund') {
        $sql = "INSERT INTO refunds (reference_no, shipping_lines, bl_no, container_no, receipt_no, amount, consignee, date_received, accounts_receivable, refunded, deducted, notes, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        
        $amount = (float)$_POST['amount'];
        // --- FIX: Stricter check for empty/invalid dates to force NULL ---
        $date_received = (empty($_POST['date_received']) || $_POST['date_received'] === '0000-00-00') ? null : $_POST['date_received'];
        $refunded = empty($_POST['refunded']) ? 0.00 : (float)$_POST['refunded'];
        $deducted = empty($_POST['deducted']) ? 0.00 : (float)$_POST['deducted'];
        $status = $_POST['status'];
        $notes = $_POST['notes']; 

        $stmt->bind_param("sssssdsdsddss",
            $_POST['reference_no'],
            $_POST['shipping_lines'],
            $_POST['bl_no'],
            $_POST['container_no'],
            $_POST['receipt_no'],
            $amount,
            $_POST['consignee'],
            $date_received, // Fixed variable
            $_POST['accounts_receivable'],
            $refunded,
            $deducted,
            $notes,
            $status
        );

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Refund record added!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }

    // --- UPDATE REFUND ---
    if ($action == 'update_refund') {
        $sql = "UPDATE refunds SET 
                reference_no = ?, shipping_lines = ?, bl_no = ?, container_no = ?, receipt_no = ?, 
                amount = ?, consignee = ?, date_received = ?, date_refunded = ?, accounts_receivable = ?, 
                refunded = ?, deducted = ?, notes = ?, status = ?
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);

        $amount = (float)$_POST['edit_amount'];
        // --- FIX: Stricter check for empty/invalid dates to force NULL ---
        $date_received = (empty($_POST['edit_date_received']) || $_POST['edit_date_received'] === '0000-00-00') ? null : $_POST['edit_date_received'];
        $date_refunded = (empty($_POST['edit_date_refunded']) || $_POST['edit_date_refunded'] === '0000-00-00') ? null : $_POST['edit_date_refunded'];
        $refunded = empty($_POST['edit_refunded']) ? 0.00 : (float)$_POST['edit_refunded'];
        $deducted = empty($_POST['edit_deducted']) ? 0.00 : (float)$_POST['edit_deducted'];
        $notes = $_POST['edit_notes'];

        $stmt->bind_param("sssssdsdssddssi",
            $_POST['edit_reference_no'],
            $_POST['edit_shipping_lines'],
            $_POST['edit_bl_no'],
            $_POST['edit_container_no'],
            $_POST['edit_receipt_no'],
            $amount,
            $_POST['edit_consignee'],
            $date_received, // Fixed variable
            $date_refunded, // Fixed variable
            $_POST['edit_accounts_receivable'],
            $refunded,
            $deducted,
            $notes,
            $_POST['edit_status'],
            $_POST['edit_refund_id']
        );

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Refund record updated!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }

    // --- DELETE REFUND ---
    if ($action == 'delete_refund') {
        $sql = "DELETE FROM refunds WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $_POST['id']);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Refund record deleted!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }

    // --- FETCH REFUND (for Edit Modal) ---
    if ($action == 'get_refund') {
        $sql = "SELECT * FROM refunds WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $_GET['id']);
        
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $refund = $result->fetch_assoc();
            if ($refund) {
                echo json_encode($refund);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Refund record not found.']);
            }
        } else {
             echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }
}
// --- END OF PHP LOGIC ---


// --- START OF HTML LAYOUT ---
$activePage = 'refund'; 
include 'header.php'; 
?>

<!-- Custom CSS (No changes) -->
<style>
    .table-sm-font th,
    .table-sm-font td {
        font-size: 0.875rem; /* 14px */
        white-space: nowrap;
        padding: 0.4rem 0.5rem;
    }
    .dataTables_wrapper .dataTables_filter {
        margin-bottom: 1.25rem !important;
    }
    .modern-toast.swal2-toast {
        border-radius: 0.5rem !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
        padding: 0.75rem 1.25rem !important;
        background: #fff !important;
    }
    .modern-toast .swal2-title {
        font-size: 0.95rem !important;
        font-weight: 500 !important;
        color: #495057 !important;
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
    .modern-toast .swal2-icon-success .swal2-icon-content { color: #28a745 !important; }
    .modern-toast .swal2-icon-warning .swal2-icon-content { color: #ffc107 !important; }
    .modern-toast .swal2-icon-error .swal2-icon-content { color: #dc3545 !important; }
    .text-end-dt {
        text-align: right !important;
    }
</style>

<!-- Main Content (No changes) -->
<main class="admin-main">
    <div class="container-fluid p-4 p-lg-5">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Refunds</h1>
                <p class="text-muted mb-0">Manage refund records.</p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRefundModal">
                    <i class="bi bi-plus-lg me-2"></i>
                    Add Refund
                </button>
            </div>
        </div>

        <?php if (isset($dbError)): ?>
            <div class="alert alert-danger"><?php echo $dbError; ?></div>
        <?php else: ?>
            <!-- Refunds Table Card -->
            <div class="card shadow-sm border-0 rounded-lg">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="refundsTable" class="table table-striped table-hover table-sm-font" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Reference No.</th>
                                    <th>Shipping Lines</th>
                                    <th>BL No.</th>
                                    <th>Container No.</th>
                                    <th>Receipt No.</th>
                                    <th>Amount</th>
                                    <th>Consignee</th>
                                    <th>Date Received</th>
                                    <th>Date Refunded</th>
                                    <th>Accts. Receivable</th>
                                    <th>Refunded</th>
                                    <th>Deducted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Add Refund Modal (No changes) -->
<div class="modal fade" id="addRefundModal" tabindex="-1" aria-labelledby="addRefundModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="addRefundForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="addRefundModalLabel">Add New Refund Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_refund">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="reference_no" class="form-label">Reference No.</label>
                            <input type="text" class="form-control" id="reference_no" name="reference_no">
                        </div>
                        <div class="col-md-6">
                            <label for="shipping_lines" class="form-label">Shipping Lines</label>
                            <input type="text" class="form-control" id="shipping_lines" name="shipping_lines">
                        </div>
                        <div class="col-md-6">
                            <label for="bl_no" class="form-label">BL No.</label>
                            <input type="text" class="form-control" id="bl_no" name="bl_no">
                        </div>
                        <div class="col-md-6">
                            <label for="container_no" class="form-label">Container No.</label>
                            <input type="text" class="form-control" id="container_no" name="container_no">
                        </div>
                        <div class="col-md-6">
                            <label for="receipt_no" class="form-label">Receipt No.</label>
                            <input type="text" class="form-control" id="receipt_no" name="receipt_no">
                        </div>
                        <div class="col-md-6">
                            <label for="amount" class="form-label">Amount</label>
                            <input type="number" class="form-control" id="amount" name="amount" step="0.01" required>
                        </div>
                         <div class="col-12">
                            <label for="consignee" class="form-label">Consignee</label>
                            <input type="text" class="form-control" id="consignee" name="consignee">
                        </div>
                         <div class="col-md-6">
                            <label for="date_received" class="form-label">Date Received</label>
                            <input type="date" class="form-control" id="date_received" name="date_received">
                        </div>
                        <div class="col-md-6">
                            <label for="accounts_receivable" class="form-label">Accounts Receivable</label>
                            <input type="text" class="form-control" id="accounts_receivable" name="accounts_receivable">
                        </div>
                        <div class="col-md-4">
                            <label for="refunded" class="form-label">Refunded</label>
                            <input type="number" class="form-control" id="refunded" name="refunded" step="0.01" placeholder="0.00">
                        </div>
                        <div class="col-md-4">
                            <label for="deducted" class="form-label">Deducted</label>
                            <input type="number" class="form-control" id="deducted" name="deducted" step="0.01" placeholder="0.00">
                        </div>
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Not Processed">Not Processed</option>
                                <option value="Received">Received</option>
                                <option value="Refunded">Refunded</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Add any relevant notes..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Refund Modal (No changes) -->
<div class="modal fade" id="editRefundModal" tabindex="-1" aria-labelledby="editRefundModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="editRefundForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="editRefundModalLabel">Edit Refund Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_refund">
                    <input type="hidden" id="edit_refund_id" name="edit_refund_id">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_reference_no" class="form-label">Reference No.</label>
                            <input type="text" class="form-control" id="edit_reference_no" name="edit_reference_no">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_shipping_lines" class="form-label">Shipping Lines</label>
                            <input type="text" class="form-control" id="edit_shipping_lines" name="edit_shipping_lines">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_bl_no" class="form-label">BL No.</label>
                            <input type="text" class="form-control" id="edit_bl_no" name="edit_bl_no">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_container_no" class="form-label">Container No.</label>
                            <input type="text" class="form-control" id="edit_container_no" name="edit_container_no">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_receipt_no" class="form-label">Receipt No.</label>
                            <input type="text" class="form-control" id="edit_receipt_no" name="edit_receipt_no">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_amount" class="form-label">Amount</label>
                            <input type="number" class="form-control" id="edit_amount" name="edit_amount" step="0.01" required>
                        </div>
                         <div class="col-12">
                            <label for="edit_consignee" class="form-label">Consignee</label>
                            <input type="text" class="form-control" id="edit_consignee" name="edit_consignee">
                        </div>
                         <div class="col-md-6">
                            <label for="edit_date_received" class="form-label">Date Received</label>
                            <input type="date" class="form-control" id="edit_date_received" name="edit_date_received">
                        </div>
                         <div class="col-md-6">
                            <label for="edit_date_refunded" class="form-label">Date Refunded</label>
                            <input type="date" class="form-control" id="edit_date_refunded" name="edit_date_refunded">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_accounts_receivable" class="form-label">Accounts Receivable</label>
                            <input type="text" class="form-control" id="edit_accounts_receivable" name="edit_accounts_receivable">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_refunded" class="form-label">Refunded</label>
                            <input type="number" class="form-control" id="edit_refunded" name="edit_refunded" step="0.01">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_deducted" class="form-label">Deducted</label>
                            <input type="number" class="form-control" id="edit_deducted" name="edit_deducted" step="0.01">
                        </div>
                        <div class="col-md-12">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-select" id="edit_status" name="edit_status" required>
                                <option value="Not Processed">Not Processed</option>
                                <option value="Received">Received</option>
                                <option value="Refunded">Refunded</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="edit_notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="edit_notes" name="edit_notes" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
include 'footer.php'; 
?>

<!-- Per-Page JavaScript -->
<script>
$(document).ready(function() {
    
    // 1. SweetAlert Toast Initialization (No changes)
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

    // Helper function to format currency (No changes)
    function formatCurrency(number) {
        if (isNaN(number) || number === null) {
            return '0.00';
        }
        return parseFloat(number).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    // 2. Initialize DataTables
    var table;
    if ($('#refundsTable').length > 0) {
        table = $('#refundsTable').DataTable({
            responsive: false, 
            scrollX: true,     
            ajax: {
                url: 'refund.php?action=get_all_refunds',
                dataSrc: 'data',
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error("DataTables AJAX Error: ", textStatus, errorThrown, jqXHR.responseText);
                    $('#refundsTable tbody').html(
                        '<tr><td colspan="14" class="text-center text-danger">' +
                        'Error loading data. Check console (F12) and Network tab for details.' +
                        '</td></tr>'
                    );
                }
            },
            language: {
                emptyTable: "No refund records found."
            },
            columns: [
                { 
                    data: 'status',
                    render: function(data, type, row) {
                        let statusColor = 'text-dark';
                        let statusBg = 'bg-light'; 
                        if (data == 'Refunded') {
                            statusColor = 'text-success-emphasis';
                            statusBg = 'bg-success-subtle';
                        } else if (data == 'Received') {
                            statusColor = 'text-primary-emphasis';
                            statusBg = 'bg-primary-subtle';
                        }
                        return `<span class='badge rounded-pill ${statusBg} ${statusColor} fw-semibold py-1 px-2'>${data}</span>`;
                    }
                },
                { data: 'reference_no' },
                { data: 'shipping_lines' },
                { data: 'bl_no' },
                { data: 'container_no' },
                { data: 'receipt_no' },
                { 
                    data: 'amount',
                    className: 'text-end-dt',
                    render: function(data, type, row) {
                        return formatCurrency(data);
                    }
                },
                { data: 'consignee' },
                { 
                    data: 'date_received',
                    // --- FIX: Show empty string if data is null or 0000-00-00 ---
                    render: function(data, type, row) { 
                        return (data && data !== '0000-00-00') ? data : ''; 
                    }
                },
                { 
                    data: 'date_refunded',
                    render: function(data, type, row) { 
                        return (data && data !== '0000-00-00') ? data : ''; 
                    }
                },
                { data: 'accounts_receivable' },
                { 
                    data: 'refunded',
                    className: 'text-end-dt',
                    render: function(data, type, row) {
                        return formatCurrency(data);
                    }
                },
                { 
                    data: 'deducted',
                    className: 'text-end-dt',
                    render: function(data, type, row) {
                        return formatCurrency(data);
                    }
                },
                { 
                    data: 'id',
                    orderable: false,
                    render: function(data, type, row) {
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

    // 3. Add Refund Form Submission (No changes)
    $('#addRefundForm').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();

        $.ajax({
            type: 'POST',
            url: 'refund.php', 
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    $('#addRefundModal').modal('hide');
                    $('#addRefundForm')[0].reset();
                    table.ajax.reload(null, false);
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

    // 4. Edit Refund - Show Modal and Fetch Data
    $('#refundsTable tbody').on('click', '.edit-btn', function() {
        var refundId = $(this).data('id');

        $.ajax({
            type: 'GET',
            url: 'refund.php',
            data: { action: 'get_refund', id: refundId },
            dataType: 'json',
            success: function(data) {
                if (data.status == 'error') {
                     Swal.fire('Error', data.message, 'error');
                     return;
                }
                
                // Populate the edit form
                $('#edit_refund_id').val(data.id);
                $('#edit_reference_no').val(data.reference_no);
                $('#edit_shipping_lines').val(data.shipping_lines);
                $('#edit_bl_no').val(data.bl_no);
                $('#edit_container_no').val(data.container_no);
                $('#edit_receipt_no').val(data.receipt_no);
                $('#edit_amount').val(data.amount);
                $('#edit_consignee').val(data.consignee);
                
                // --- FIX: Clean invalid dates before loading into modal ---
                $('#edit_date_received').val((data.date_received && data.date_received !== '0000-00-00') ? data.date_received : '');
                $('#edit_date_refunded').val((data.date_refunded && data.date_refunded !== '0000-00-00') ? data.date_refunded : '');
                
                $('#edit_accounts_receivable').val(data.accounts_receivable);
                $('#edit_refunded').val(data.refunded);
                $('#edit_deducted').val(data.deducted);
                $('#edit_status').val(data.status);
                $('#edit_notes').val(data.notes);
                
                $('#editRefundModal').modal('show');
            },
            error: function(jqXHR, textStatus, errorThrown) {
                Swal.fire('Error', 'Could not fetch refund data. Check console.', 'error');
                console.error("AJAX Error: ", textStatus, errorThrown, jqXHR.responseText);
            }
        });
    });

    // 5. Update Refund Form Submission (No changes)
    $('#editRefundForm').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();

        $.ajax({
            type: 'POST',
            url: 'refund.php',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.status == 'success') {
                    $('#editRefundModal').modal('hide');
                    table.ajax.reload(null, false);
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

    // 6. Delete Refund Confirmation (No changes)
    $('#refundsTable tbody').on('click', '.delete-btn', function() {
        var refundId = $(this).data('id');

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
                    url: 'refund.php',
                    data: { action: 'delete_refund', id: refundId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status == 'success') {
                            table.ajax.reload(null, false);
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
