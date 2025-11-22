<?php
// gatepass.php
// --- PHP code remains the same as your previous version ---
require_once '../includes/db_connect.php';


// Handle AJAX requests (JSON responses)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    header('Content-Type: application/json; charset=utf-8');

    // GET GATEPASSES (by status)
    if ($action === 'get_gatepasses') {
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['Active', 'Pending', 'Finished'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid status']);
            exit;
        }

        // Updated query to LEFT JOIN containers and get counts
        $stmt = $conn->prepare("
            SELECT
                g.*,
                COUNT(c.id) AS total_containers,
                SUM(CASE WHEN c.status = 'Pending' THEN 1 ELSE 0 END) AS pending_containers
            FROM
                gatepass g
            LEFT JOIN
                containers c ON g.id = c.gatepass_id
            WHERE
                g.status = ?
            GROUP BY
                g.id
            ORDER BY
                g.id DESC
        ");

        $stmt->bind_param("s", $status);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($r = $res->fetch_assoc()) $rows[] = $r;
        echo json_encode(['success' => true, 'gatepasses' => $rows]);
        exit;
    }

    // ADD GATEPASS (MODIFIED: Added selectivity)
    if ($action === 'add_gatepass') {
        $shipment = trim($_POST['shipment'] ?? '');
        $entry = trim($_POST['entry'] ?? '');
        $sl = trim($_POST['sl'] ?? '');
        $bl = trim($_POST['bl'] ?? '');
        $sto = trim($_POST['sto'] ?? '');
        $cro = trim($_POST['cro'] ?? '');
        $selectivity = trim($_POST['selectivity'] ?? ''); // Added selectivity
        $status = 'Pending';

        if ($shipment === '' || $entry === '' || $sl === '' || $bl === '') {
            echo json_encode(['success' => false, 'message' => 'Please fill required fields (Shipment, Entry, S/L, BL).']);
            exit;
        }

        // Modified query and bind_param
        $stmt = $conn->prepare("INSERT INTO gatepass (shipment, entry_no, sl_no, bl_no, sto_no, cro_no, selectivity, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssssssss", $shipment, $entry, $sl, $bl, $sto, $cro, $selectivity, $status);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Gatepass added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'DB Error: ' . $conn->error]);
        }
        exit;
    }

    // GET SINGLE GATEPASS (MODIFIED: Select selectivity)
    if ($action === 'get_gatepass') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("SELECT * FROM gatepass WHERE id = ?"); // Selects all columns including selectivity
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        if ($result) {
            echo json_encode(['success' => true, 'gatepass' => $result]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Not found']);
        }
        exit;
    }

    // UPDATE GATEPASS (MODIFIED: Added selectivity)
    if ($action === 'update_gatepass') {
        $id = intval($_POST['id'] ?? 0);
        $shipment = trim($_POST['shipment'] ?? '');
        $entry = trim($_POST['entry'] ?? '');
        $sl = trim($_POST['sl'] ?? '');
        $bl = trim($_POST['bl'] ?? '');
        $sto = trim($_POST['sto'] ?? '');
        $cro = trim($_POST['cro'] ?? '');
        $selectivity = trim($_POST['selectivity'] ?? ''); // Added selectivity

        if ($id <= 0 || $shipment === '' || $entry === '' || $sl === '' || $bl === '') {
            echo json_encode(['success' => false, 'message' => 'Invalid input (Shipment, Entry, S/L, BL required).']);
            exit;
        }

        // Modified query and bind_param
        $stmt = $conn->prepare("UPDATE gatepass SET shipment = ?, entry_no = ?, sl_no = ?, bl_no = ?, sto_no = ?, cro_no = ?, selectivity = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("sssssssi", $shipment, $entry, $sl, $bl, $sto, $cro, $selectivity, $id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Gatepass updated']);
            } else {
                // Return success=false if no rows affected to prevent misleading success message
                echo json_encode(['success' => false, 'message' => 'No changes made or gatepass not found']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'DB Error: ' . $conn->error]);
        }
        exit;
    }

    // DELETE GATEPASS
    if ($action === 'delete_gatepass') {
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid id']);
            exit;
        }
        $conn->begin_transaction(); // Use transaction to ensure containers are deleted too
        try {
             // Delete containers first
            $stmt_cont = $conn->prepare("DELETE FROM containers WHERE gatepass_id = ?");
            if (!$stmt_cont) throw new Exception("Prepare container delete failed: " . $conn->error);
            $stmt_cont->bind_param("i", $id);
            if (!$stmt_cont->execute()) throw new Exception("Execute container delete failed: " . $stmt_cont->error);

             // Delete gatepass
            $stmt = $conn->prepare("DELETE FROM gatepass WHERE id = ?");
            if (!$stmt) throw new Exception("Prepare gatepass delete failed: " . $conn->error);
            $stmt->bind_param("i", $id);
            if (!$stmt->execute()) throw new Exception("Execute gatepass delete failed: " . $stmt->error);

            if ($stmt->affected_rows > 0) {
                $conn->commit();
                echo json_encode(['success' => true, 'message' => 'Gatepass and associated containers deleted']);
            } else {
                 $conn->rollback(); // Rollback if gatepass wasn't found/deleted
                echo json_encode(['success' => false, 'message' => 'Gatepass not found']);
            }
        } catch (Exception $e) {
             $conn->rollback();
             echo json_encode(['success' => false, 'message' => 'DB Error during delete: ' . $e->getMessage()]);
        }
        exit;
    }

    // GET containers
    if ($action === 'get_containers') {
        $gatepass_id = intval($_POST['gatepass_id']);
        $stmt = $conn->prepare("SELECT * FROM containers WHERE gatepass_id = ? ORDER BY id ASC");
        $stmt->bind_param("i", $gatepass_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($r = $result->fetch_assoc()) $rows[] = $r;
        echo json_encode(['success' => true, 'containers' => $rows]);
        exit;
    }

    // ADD container
    if ($action === 'add_container') {
        $gatepass_id = intval($_POST['gatepass_id'] ?? 0);
        $bulk_containers = trim($_POST['bulk_containers'] ?? '');

        if ($gatepass_id <= 0 || $bulk_containers === '') {
            echo json_encode(['success' => false, 'message' => 'No container data provided.']);
            exit;
        }

        $lines = explode("\n", $bulk_containers);
        $added_count = 0;

        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare("INSERT INTO containers (gatepass_id, container_no, description, reference, status) VALUES (?, ?, ?, ?, 'Pending')");

            foreach ($lines as $index => $line) {
                $line = trim($line);
                if (empty($line)) continue;

                $line = preg_replace('/^\d+\.\s*/', '', $line);
                $parts = array_map('trim', explode(" - ", $line, 3));

                $container_no = '';
                $description = '';
                $reference = '';

                if (count($parts) === 3) {
                    $container_no = $parts[0];
                    $description = $parts[1];
                    $reference = $parts[2];
                } elseif (count($parts) === 2) {
                    $container_no = $parts[0];
                    $reference = $parts[1];
                } else {
                    throw new Exception("Invalid format on line " . ($index + 1) . ": Expected 'Container - Description - Reference' OR 'Container - Reference'");
                }

                if (empty($container_no) || empty($reference)) {
                     throw new Exception("Missing data on line " . ($index + 1) . ". 'Container' and 'Reference' are required.");
                }

                $stmt->bind_param("isss", $gatepass_id, $container_no, $description, $reference);
                if (!$stmt->execute()) {
                    // Check for duplicate container error specifically
                    if ($conn->errno == 1062) { // MySQL error code for duplicate entry
                         throw new Exception("Duplicate entry error on line " . ($index + 1) . ": Container '$container_no' might already exist for this gatepass.");
                    } else {
                         throw new Exception("Database error on line " . ($index + 1) . ": " . $stmt->error);
                    }
                }
                $added_count++;
            }
            $stmt->close();

            if ($added_count > 0) {
                // UPDATE Gatepass status to Active only if it's currently Pending
                $updateStmt = $conn->prepare("UPDATE gatepass SET status = 'Active', updated_at = NOW() WHERE id = ? AND status = 'Pending'");
                if (!$updateStmt) throw new Exception("Prepare gatepass update failed: " . $conn->error);
                $updateStmt->bind_param("i", $gatepass_id);
                if (!$updateStmt->execute()) throw new Exception("Execute gatepass update failed: " . $updateStmt->error);
                $updateStmt->close();
            }

            $conn->commit();
            echo json_encode(['success' => true, 'message' => "$added_count containers added successfully. Gatepass activated (if previously pending)."]);

        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    // DELETE CONTAINER
    if ($action === 'delete_container') {
        $id = intval($_POST['id'] ?? 0);
         $gatepass_id_to_check = 0; // Variable to store the gatepass ID for later status check

        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid container ID']);
            exit;
        }

        $conn->begin_transaction();
        try {
             // First, get the gatepass_id associated with this container
            $stmt_get_gp = $conn->prepare("SELECT gatepass_id FROM containers WHERE id = ?");
            if (!$stmt_get_gp) throw new Exception("Prepare get gatepass ID failed: " . $conn->error);
            $stmt_get_gp->bind_param("i", $id);
            if (!$stmt_get_gp->execute()) throw new Exception("Execute get gatepass ID failed: " . $stmt_get_gp->error);
            $result = $stmt_get_gp->get_result()->fetch_assoc();
            $gatepass_id_to_check = $result['gatepass_id'] ?? 0;
            $stmt_get_gp->close();

             // Now, delete the container
            $stmt = $conn->prepare("DELETE FROM containers WHERE id = ?");
            if (!$stmt) throw new Exception("Prepare container delete failed: " . $conn->error);
            $stmt->bind_param("i", $id);
            if (!$stmt->execute()) throw new Exception("Execute container delete failed: " . $stmt->error);

            if ($stmt->affected_rows > 0) {
                 $conn->commit(); // Commit the delete first

                 // Check and potentially update gatepass status AFTER successful commit
                 if ($gatepass_id_to_check > 0) {
                      // Implement _checkAndUpdateGatepassStatus or similar logic here if needed
                 }

                echo json_encode(['success' => true, 'message' => 'Container deleted']);

            } else {
                 $conn->rollback(); // Rollback if container wasn't found/deleted
                echo json_encode(['success' => false, 'message' => 'Container not found']);
            }
        } catch (Exception $e) {
             $conn->rollback();
             echo json_encode(['success' => false, 'message' => 'DB Error during delete container: ' . $e->getMessage()]);
        }
        exit;
    }


    // Unknown action
    echo json_encode(['success' => false, 'message' => 'Unknown action']);
    exit;
}
?>

<?php $activePage = 'gatepass'; ?>
<?php include 'header.php'; ?>

<main class="admin-main">
    <div class="container-fluid p-4 p-lg-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Gatepass Management</h1>
                <p class="text-muted mb-0">Manage gatepasses and container lists</p>
            </div>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGatepassModal">
                    <i class="bi bi-plus-lg me-2"></i>Add Gatepass
                </button>
            </div>
        </div>

        <ul class="nav nav-tabs" id="gatepassTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-active" data-bs-toggle="tab" data-bs-target="#tabActive" type="button">Active</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-pending" data-bs-toggle="tab" data-bs-target="#tabPending" type="button">Pending</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-finished" data-bs-toggle="tab" data-bs-target="#tabFinished" type="button">Delivered</button>
            </li>
        </ul>

        <div class="tab-content pt-3">
            <div class="tab-pane fade show active" id="tabActive" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <table id="activeTable" class="table table-hover table-bordered" style="width:100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Shipment</th>
                                    <th>Entry</th>
                                    <th>S/L</th>
                                    <th>BL</th>
                                    <th>STO</th>
                                    <th>CRO</th>
                                    <th>Containers</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tabPending" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <table id="pendingTable" class="table table-hover table-bordered" style="width:100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Shipment</th>
                                    <th>Entry</th>
                                    <th>S/L</th>
                                    <th>BL</th>
                                    <th>STO</th>
                                    <th>CRO</th>
                                    <th>Containers</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tabFinished" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <table id="finishedTable" class="table table-hover table-bordered" style="width:100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Shipment</th>
                                    <th>Entry</th>
                                    <th>S/L</th>
                                    <th>BL</th>
                                    <th>STO</th>
                                    <th>CRO</th>
                                    <th>Containers</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="addGatepassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Add Gatepass</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="addGatepassForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Shipment *</label>
                        <input type="text" name="shipment" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Entry *</label>
                        <input type="text" name="entry" class="form-control" required>
                    </div>
                     <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">S/L *</label>
                            <input type="text" name="sl" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">BL *</label>
                            <input type="text" name="bl" class="form-control" required>
                        </div>
                    </div>
                     <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">STO</label>
                            <input type="text" name="sto" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">CRO</label>
                            <input type="text" name="cro" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Selectivity</label>
                        <input type="text" name="selectivity" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Gatepass</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editGatepassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Edit Gatepass</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="editGatepassForm">
                <input type="hidden" name="id" id="editGatepassId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Shipment *</label>
                        <input type="text" name="shipment" id="editShipment" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Entry *</label>
                        <input type="text" name="entry" id="editEntry" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">S/L *</label>
                            <input type="text" name="sl" id="editSl" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">BL *</label>
                            <input type="text" name="bl" id="editBl" class="form-control" required>
                        </div>
                    </div>
                     <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">STO</label>
                            <input type="text" name="sto" id="editSto" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">CRO</label>
                            <input type="text" name="cro" id="editCro" class="form-control">
                        </div>
                    </div>
                     <div class="mb-3">
                        <label class="form-label">Selectivity</label>
                        <input type="text" name="selectivity" id="editSelectivity" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="saveEditGatepass" class="btn btn-info">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="containerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered"> <div class="modal-content rounded-4">
      <div class="modal-header bg-secondary text-white">
        <h5 class="modal-title">Gatepass Containers - ID: <span id="gatepassContainerId"></span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="addContainerForm" class="row g-2 mb-3">
          <input type="hidden" id="gatepassIdForContainer" name="gatepass_id">
          <div class="col-12">
            <label for="bulkContainerInput" class="form-label">Bulk Add Containers</label>
            <textarea class="form-control" id="bulkContainerInput" name="bulk_containers" rows="10" placeholder="One container per line. Format:&#10;ContainerNo - Description - ReferenceNo&#10;OR&#10;ContainerNo - ReferenceNo (Description will be blank)"></textarea>
            <div class="form-text">
                Example (with desc): HASU4219930 - URINARY - 1404786848<br>
                Example (no desc): TCNU1234567 - 1404786849
            </div>
          </div>
          <div class="col-12 text-end">
            <button type="submit" class="btn btn-success">Add Containers</button>
          </div>
        </form>
        <table class="table table-bordered table-sm" id="containerTable">
          <thead class="table-light">
            <tr>
              <th>Container No.</th>
              <th>Description</th>
              <th>Reference</th>
              <th>Status</th>
              <th>Actions</th>
             </tr>
          </thead>
          <tbody>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // DataTables references
    let dtActive, dtPending, dtFinished;

    // --- NEW: Helper function to get style based on selectivity ---
    function getSelectivityStyle(selectivity) {
        if (!selectivity) return ''; // No style if empty

        const lowerSelectivity = selectivity.toLowerCase();
        switch (lowerSelectivity) {
            case 'orange':
                return 'style="color: orange; font-weight: bold;"';
            case 'yellow':
                return 'style="color: #CCCC00; font-weight: bold;"'; // Darker yellow often better
            case 'red':
                return 'style="color: red; font-weight: bold;"';
            case 'green':
                return 'style="color: green; font-weight: bold;"';
            default:
                return ''; // Default style for unknown values
        }
    }
    // --- END NEW HELPER ---

    function initTable(tableSelector, status) {
        if ($.fn.DataTable.isDataTable(tableSelector)) {
            $(tableSelector).DataTable().clear().destroy();
            $(tableSelector).find('tbody').empty();
        }

        return fetch('gatepass.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'get_gatepasses', status })
        })
        .then(r => {
             if (!r.ok) throw new Error(`HTTP error! status: ${r.status}`);
             return r.json();
         })
        .then(res => {
            if (!res.success) {
                Swal.fire('Error', res.message || 'Could not load data', 'error');
                return;
            }

            // MODIFIED: Apply style to Shipment based on selectivity
            const data = res.gatepasses.map(row => {
                 const shipmentStyle = getSelectivityStyle(row.selectivity); // Get style
                 return [
                    row.created_at, // Index 0
                    `<span ${shipmentStyle}>${escapeHtml(row.shipment)}</span>`, // Index 1 - Apply style here
                    escapeHtml(row.entry_no), // Index 2
                    escapeHtml(row.sl_no),    // Index 3
                    escapeHtml(row.bl_no),     // Index 4
                    escapeHtml(row.sto_no ?? ''), // Index 5
                    escapeHtml(row.cro_no ?? ''),  // Index 6
                    `<span class="badge bg-info">${row.pending_containers ?? 0} / ${row.total_containers ?? 0}</span>`, // Index 7
                    `<button class="btn btn-sm text-dark view-btn" data-id="${row.id}" title="View Containers">
                        <i class="bi bi-eye text-dark fs-5"></i>
                    </button>
                    <button class="btn btn-sm text-warning edit-btn" data-id="${row.id}" title="Edit Gatepass">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button class="btn btn-sm text-danger delete-btn" data-id="${row.id}" title="Delete Gatepass">
                        <i class="bi bi-trash"></i>
                    </button>` // Index 8
                 ];
             });


            const dt = $(tableSelector).DataTable({
                data,
                destroy: true,
                columns: [
                    { title: "Date" },
                    { title: "Shipment" }, // Title remains the same
                    { title: "Entry" },
                    { title: "S/L" },
                    { title: "BL" },
                    { title: "STO" },
                    { title: "CRO" },
                    { title: "Containers", orderable: false, searchable: false, className: 'text-center' },
                    { title: "Actions", orderable: false, searchable: false, className: 'text-center' }
                ],
                order: [[0, 'desc']],
                pageLength: 10,
                lengthChange: false,
                responsive: true
            });

            // Re-attach event listeners
             $(tableSelector + ' tbody').off('click').on('click', '.view-btn', function() {
                const id = $(this).data('id');
                openContainerModal(id);
            }).on('click', '.edit-btn', function() {
                 const id = $(this).data('id');
                openEditModal(id);
            }).on('click', '.delete-btn', function() {
                const id = $(this).data('id');
                confirmDelete(id);
            });

            return dt;
        })
        .catch(err => {
            Swal.fire('Error', 'Failed to load data: ' + err.message, 'error');
            console.error(err);
        });
    }

    // Initial load
    initTable('#activeTable', 'Active');
    initTable('#pendingTable', 'Pending');
    initTable('#finishedTable', 'Finished');

    function escapeHtml(str) {
        if (!str) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '/': '&#x2F;', '`': '&#x60;', '=': '&#x3D;' };
        return String(str).replace(/[&<>"'`=\/]/g, function(s) { return map[s]; });
    }

    // Add Gatepass
    $('#addGatepassForm').on('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'add_gatepass');

        fetch('gatepass.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    Swal.fire('Saved', res.message, 'success');
                    bootstrap.Modal.getInstance($('#addGatepassModal')).hide();
                    $(this)[0].reset();
                    initTable('#pendingTable', 'Pending'); // Refresh pending table
                } else {
                    Swal.fire('Error', res.message || 'Failed to save', 'error');
                }
            })
            .catch(err => Swal.fire('Error', 'Request failed: ' + err.message, 'error'));
    });

    // Open Edit Modal
    function openEditModal(id) {
        fetch('gatepass.php', { method: 'POST', body: new URLSearchParams({ action: 'get_gatepass', id }) })
            .then(r => r.json())
            .then(res => {
                if (!res.success) {
                    Swal.fire('Error', res.message || 'Not found', 'error');
                    return;
                }
                const g = res.gatepass;
                $('#editGatepassId').val(g.id);
                $('#editShipment').val(g.shipment);
                $('#editEntry').val(g.entry_no);
                $('#editSl').val(g.sl_no);
                $('#editBl').val(g.bl_no);
                $('#editSto').val(g.sto_no);
                $('#editCro').val(g.cro_no);
                $('#editSelectivity').val(g.selectivity);
                new bootstrap.Modal($('#editGatepassModal')).show();
            })
             .catch(err => Swal.fire('Error', 'Could not load data for editing: ' + err.message, 'error'));
    }

    // Save Edit
     $('#editGatepassForm').on('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'update_gatepass');
        const modalInstance = bootstrap.Modal.getInstance($('#editGatepassModal'));

        fetch('gatepass.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    Swal.fire('Updated', res.message, 'success');
                    if (modalInstance) modalInstance.hide();
                    initTable('#activeTable', 'Active');
                    initTable('#pendingTable', 'Pending');
                    initTable('#finishedTable', 'Finished');
                } else {
                    Swal.fire('Update Failed', res.message || 'Failed to update', 'warning');
                }
            })
            .catch(err => Swal.fire('Error', 'Request failed: ' + err.message, 'error'));
    });


    // Confirm Delete
    function confirmDelete(id) {
        Swal.fire({
            title: 'Delete gatepass?',
            text: 'This will also delete ALL associated containers! This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then(result => {
            if (result.isConfirmed) {
                fetch('gatepass.php', { method: 'POST', body: new URLSearchParams({ action: 'delete_gatepass', id }) })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            Swal.fire('Deleted!', res.message, 'success');
                            initTable('#activeTable', 'Active');
                            initTable('#pendingTable', 'Pending');
                            initTable('#finishedTable', 'Finished');
                        } else {
                            Swal.fire('Error', res.message || 'Failed to delete', 'error');
                        }
                    })
                    .catch(err => Swal.fire('Error', 'Request failed: ' + err.message, 'error'));
            }
        });
    }

    // Tab refresh
    document.querySelectorAll('#gatepassTabs button[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', (e) => {
            const targetTableId = e.target.getAttribute('data-bs-target');
            const tableSelector = targetTableId.replace('#tab', '').toLowerCase() + 'Table'; // Corrected selector generation
            const status = targetTableId.replace('#tab','');

            // Find the correct table instance to potentially redraw
            let tableInstance;
             if (tableSelector === 'activeTable') tableInstance = dtActive;
             else if (tableSelector === 'pendingTable') tableInstance = dtPending;
             else if (tableSelector === 'finishedTable') tableInstance = dtFinished;

             // Only initialize if it hasn't been initialized yet for this tab
            if (!$.fn.DataTable.isDataTable(`#${tableSelector}`)) {
                 initTable(`#${tableSelector}`, status);
            }
             // Optional: If you always want to refresh data on tab switch, even if initialized:
             // else { $(`#${tableSelector}`).DataTable().ajax.reload(); }
        });
    });


    // --- Container Modal Logic ---
    const containerModalEl = document.getElementById('containerModal');
    const containerModal = new bootstrap.Modal(containerModalEl);
    const containerTbody = document.querySelector('#containerTable tbody');
    const addContainerForm = document.getElementById('addContainerForm');

    function loadContainers(gatepass_id) {
        containerTbody.innerHTML = `<tr><td colspan="5">Loading...</td></tr>`;
        fetch('gatepass.php', { method: 'POST', body: new URLSearchParams({ action: 'get_containers', gatepass_id: gatepass_id }) })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                containerTbody.innerHTML = '';
                if (res.containers.length === 0) {
                     containerTbody.innerHTML = `<tr><td colspan="5">No containers added yet.</td></tr>`;
                     return;
                }
                res.containers.forEach(c => {
                    containerTbody.innerHTML += `
                        <tr>
                            <td>${escapeHtml(c.container_no)}</td>
                            <td>${escapeHtml(c.description)}</td>
                            <td>${escapeHtml(c.reference)}</td>
                            <td><span class="badge ${c.status == 'Done' ? 'bg-success' : 'bg-warning text-dark'}">${escapeHtml(c.status)}</span></td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-danger delete-container-btn" data-id="${c.id}" title="Delete Container">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>`;
                });
            } else {
                containerTbody.innerHTML = `<tr><td colspan="5">Error loading containers.</td></tr>`;
                Swal.fire('Error', res.message || 'Could not load containers', 'error');
            }
        })
        .catch(err => {
             containerTbody.innerHTML = `<tr><td colspan="5">Error loading containers.</td></tr>`;
             Swal.fire('Error', 'Failed to load containers: ' + err.message, 'error');
        });
    }

    function openContainerModal(id) {
        document.getElementById('gatepassContainerId').textContent = id;
        document.getElementById('gatepassIdForContainer').value = id;
        loadContainers(id);
        containerModal.show();
    }

    addContainerForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(addContainerForm);
        formData.append('action', 'add_container');
        const gatepass_id = document.getElementById('gatepassIdForContainer').value;

        fetch('gatepass.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                Swal.fire('Added!', res.message, 'success');
                document.getElementById('bulkContainerInput').value = '';
                loadContainers(gatepass_id);
                initTable('#activeTable', 'Active');
                initTable('#pendingTable', 'Pending');
            } else {
                Swal.fire('Error', res.message || 'Failed to add container(s)', 'error');
            }
        })
         .catch(err => Swal.fire('Error', 'Request failed: ' + err.message, 'error'));
    });

    containerModalEl.addEventListener('click', (e) => {
        const deleteBtn = e.target.closest('.delete-container-btn');
        if (deleteBtn) {
            const container_id = deleteBtn.dataset.id;
            const gatepass_id = document.getElementById('gatepassIdForContainer').value;

            Swal.fire({
                title: 'Delete this container?', text: 'This action cannot be undone.', icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Yes, delete it'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('gatepass.php', { method: 'POST', body: new URLSearchParams({ action: 'delete_container', id: container_id }) })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            Swal.fire('Deleted!', res.message, 'success');
                            loadContainers(gatepass_id);
                            initTable('#activeTable', 'Active');
                            initTable('#pendingTable', 'Pending');
                            initTable('#finishedTable', 'Finished');
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    })
                     .catch(err => Swal.fire('Error', 'Request failed: ' + err.message, 'error'));
                }
            });
        }
    });

    containerModalEl.addEventListener('hidden.bs.modal', () => {
        initTable('#activeTable', 'Active');
        initTable('#pendingTable', 'Pending');
        initTable('#finishedTable', 'Finished');
    });

});
</script>
<?php include 'footer.php'; ?>