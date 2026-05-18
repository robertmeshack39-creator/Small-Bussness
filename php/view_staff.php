<?php
include "auth.php";
include "../config/db.php";

// Check if user is admin
if ($_SESSION['role'] != 'admin') {
    echo "Access denied";
    exit;
}

// Get all staff from staff table
$sql = "SELECT * FROM staff ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

// Get statistics
$total_staff = mysqli_num_rows($result);

// Gender counts
$male_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM staff WHERE gender='M'"))['total'];
$female_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM staff WHERE gender='F'"))['total'];

// Average age
$avg_age = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(age) as avg FROM staff"))['avg'];

// Total salary
$total_salary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(salary) as total FROM staff"))['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Staff - Admin Panel</title>

    <!-- BOOTSTRAP -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- FONT AWESOME -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- DATA TABLES -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #0f172a;
            color: #e5e7eb;
            font-family: 'Inter', 'Segoe UI', sans-serif;
            padding: 30px;
        }

        /* Header */
        .page-header {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border-radius: 20px;
            padding: 25px 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #334155;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .back-btn {
            background: #334155;
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            transition: all 0.3s;
            text-decoration: none;
        }

        .back-btn:hover {
            background: #38bdf8;
            transform: translateX(-3px);
            color: white;
        }

        .page-header h2 {
            margin: 0;
            color: white;
            font-size: 28px;
            font-weight: 600;
        }

        .page-header h2 i {
            color: #38bdf8;
            margin-right: 10px;
            background: rgba(56,189,248,0.1);
            padding: 10px;
            border-radius: 12px;
        }

        .add-btn {
            background: #22c55e;
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            font-weight: 500;
            border: 1px solid #16a34a;
        }

        .add-btn:hover {
            background: #16a34a;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(34,197,94,0.3);
            color: white;
        }

        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px;
            border: 1px solid #334155;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: #38bdf8;
            box-shadow: 0 10px 20px rgba(56,189,248,0.2);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: rgba(56,189,248,0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: #38bdf8;
        }

        .stat-info h4 {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
            color: white;
        }

        .stat-info p {
            margin: 5px 0 0;
            color: #94a3b8;
            font-size: 14px;
        }

        /* Table Container */
        .table-container {
            background: #1e293b;
            border-radius: 20px;
            padding: 25px;
            border: 1px solid #334155;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #334155;
        }

        .table-header h3 {
            margin: 0;
            color: white;
            font-size: 20px;
        }

        .table-header h3 i {
            color: #38bdf8;
            margin-right: 10px;
        }

        .table-info {
            color: #94a3b8;
            font-size: 14px;
        }

        /* Table Styling */
        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table thead th {
            background: #334155;
            color: white;
            padding: 15px;
            font-weight: 500;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
        }

        .table tbody td {
            padding: 15px;
            color: #0e0d0d8a;
            border-bottom: 1px solid #334155;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: #2d3b4f;
        }

        /* Profile Info */
        .profile-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .profile-avatar {
            width: 40px;
            height: 40px;
            background: #334155;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #38bdf8;
            font-size: 20px;
        }

        .profile-name {
            font-weight: 600;
            color: black;
        }

        /* Gender Badges */
        .gender-badge {
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .gender-male {
            background: rgba(59, 130, 246, 0.2);
            color: #3b82f6;
        }

        .gender-female {
            background: rgba(236, 72, 153, 0.2);
            color: #ec4899;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .view-btn {
            background: #3b82f6;
            color: white;
        }

        .view-btn:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }

        .edit-btn {
            background: #f59e0b;
            color: white;
        }

        .edit-btn:hover {
            background: #d97706;
            transform: translateY(-2px);
        }

        .delete-btn {
            background: #ef4444;
            color: white;
        }

        .delete-btn:hover {
            background: #b91c1c;
            transform: translateY(-2px);
        }

        /* Salary Format */
        .salary {
            font-weight: 600;
            color: #22c55e;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 80px;
            color: #334155;
            margin-bottom: 20px;
        }

        .empty-state h4 {
            color: white;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #94a3b8;
        }

        /* Modal Styling */
        .modal-content {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 16px;
        }

        .modal-header {
            border-bottom: 1px solid #334155;
            padding: 20px;
        }

        .modal-header h5 {
            color: white;
        }

        .modal-header .btn-close {
            filter: invert(1);
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            border-top: 1px solid #334155;
            padding: 20px;
        }

        .detail-row {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #334155;
        }

        .detail-label {
            width: 120px;
            color: #94a3b8;
        }

        .detail-value {
            flex: 1;
            color: white;
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .page-header {
                flex-direction: column;
                gap: 15px;
            }

            .header-left {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>

    <!-- Header with Back Button -->
    <div class="page-header">
        <div class="header-left">
            <a href="admin_dashboard.php" class="back-btn" title="Back to Dashboard">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h2>
                <i class="fas fa-users"></i>
                Staff Management
            </h2>
        </div>
        <a href="add_staff.php" class="add-btn">
            <i class="fas fa-user-plus"></i>
            Add New Staff
        </a>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h4><?= $total_staff ?></h4>
                <p>Total Staff</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-mars"></i>
            </div>
            <div class="stat-info">
                <h4><?= $male_count ?></h4>
                <p>Male</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-venus"></i>
            </div>
            <div class="stat-info">
                <h4><?= $female_count ?></h4>
                <p>Female</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <h4><?= round($avg_age) ?> yrs</h4>
                <p>Average Age</p>
            </div>
        </div>
    </div>

    <!-- Staff Table -->
    <div class="table-container">
        <div class="table-header">
            <h3>
                <i class="fas fa-list"></i>
                All Staff Members
            </h3>
            <div class="table-info">
                <i class="fas fa-database"></i> Total: <?= $total_staff ?> staff
                <?php if($total_salary > 0): ?>
                · <i class="fas fa-coins"></i> TSh <?= number_format($total_salary) ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if (mysqli_num_rows($result) > 0): ?>
        <div class="table-responsive">
            <table class="table" id="staffTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Staff Name</th>
                        <th>Gender</th>
                        <th>Age</th>
                        <th>Position</th>
                        <th>Salary (TSh)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                    <tr>
                        <td><strong>#<?= $row['id'] ?></strong></td>
                        <td>
                            <div class="profile-info">
                                <div class="profile-avatar">
                                    <i class="fas fa-user-circle"></i>
                                </div>
                                <span class="profile-name"><?= htmlspecialchars($row['full_name']) ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="gender-badge <?= $row['gender'] == 'M' ? 'gender-male' : 'gender-female' ?>">
                                <i class="fas fa-<?= $row['gender'] == 'M' ? 'mars' : 'venus' ?>"></i>
                                <?= $row['gender'] == 'M' ? 'Male' : 'Female' ?>
                            </span>
                        </td>
                        <td><?= $row['age'] ?></td>
                        <td><?= htmlspecialchars($row['position']) ?></td>
                        <td><span class="salary">TSh <?= number_format($row['salary'], 0) ?></span></td>
                        <td>
                            <div class="action-buttons">
                                <!-- View Button with Modal -->
                                <button type="button" class="action-btn view-btn" 
                                        onclick="viewStaff(<?= $row['id'] ?>, '<?= $row['full_name'] ?>', '<?= $row['gender'] ?>', <?= $row['age'] ?>, '<?= $row['position'] ?>', <?= $row['salary'] ?>)"
                                        title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>

                                <!-- Edit Button -->
                                <a href="update_staff.php?id=<?= $row['id'] ?>" class="action-btn edit-btn" title="Edit Staff">
                                    <i class="fas fa-edit"></i>
                                </a>

                                <!-- Delete Button -->
                                <a href="delete_staff.php?id=<?= $row['id'] ?>" 
                                   class="action-btn delete-btn" 
                                   title="Delete Staff"
                                   onclick="return confirmDelete('<?= $row['full_name'] ?>')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-users-slash"></i>
            <h4>No Staff Found</h4>
            <p>Click the "Add New Staff" button to get started.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- View Staff Modal -->
    <div class="modal fade" id="viewStaffModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-circle me-2" style="color: #38bdf8;"></i>
                        Staff Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="detail-row">
                        <div class="detail-label">ID:</div>
                        <div class="detail-value" id="modal_id"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Full Name:</div>
                        <div class="detail-value" id="modal_name"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Gender:</div>
                        <div class="detail-value" id="modal_gender"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Age:</div>
                        <div class="detail-value" id="modal_age"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Position:</div>
                        <div class="detail-value" id="modal_position"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Salary:</div>
                        <div class="detail-value" id="modal_salary"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="#" id="modal_edit_btn" class="btn btn-warning">
                        <i class="fas fa-edit"></i> Edit Staff
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Required Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#staffTable').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                order: [[0, 'desc']],
                language: {
                    search: "Search staff:",
                    lengthMenu: "Show _MENU_ staff",
                    info: "Showing _START_ to _END_ of _TOTAL_ staff",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                }
            });
        });

        // View Staff Function
        function viewStaff(id, name, gender, age, position, salary) {
            document.getElementById('modal_id').innerHTML = '#' + id;
            document.getElementById('modal_name').innerHTML = name;
            document.getElementById('modal_gender').innerHTML = gender == 'M' ? 
                '<span class="gender-badge gender-male"><i class="fas fa-mars"></i> Male</span>' : 
                '<span class="gender-badge gender-female"><i class="fas fa-venus"></i> Female</span>';
            document.getElementById('modal_age').innerHTML = age + ' years';
            document.getElementById('modal_position').innerHTML = position;
            document.getElementById('modal_salary').innerHTML = 'TSh ' + new Intl.NumberFormat().format(salary);
            
            // Set edit button link
            document.getElementById('modal_edit_btn').href = 'update_staff.php?id=' + id;
            
            // Show modal
            new bootstrap.Modal(document.getElementById('viewStaffModal')).show();
        }

        // Confirm Delete Function
        function confirmDelete(name) {
            return confirm('⚠️ Are you sure you want to delete staff member?\n\nName: ' + name + '\n\nThis action cannot be undone!');
        }

        // Success/Error messages from URL
        const urlParams = new URLSearchParams(window.location.search);
        if(urlParams.has('success')) {
            if(urlParams.get('success') == 'added') {
                alert('✅ Staff added successfully!');
            } else if(urlParams.get('success') == 'updated') {
                alert('✅ Staff updated successfully!');
            } else if(urlParams.get('success') == 'deleted') {
                alert('✅ Staff deleted successfully!');
            }
        }
    </script>

    <!-- Custom CSS for DataTables -->
    <style>
        /* DataTables Customization */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            color: #e5e7eb !important;
            margin: 10px 0;
        }

        .dataTables_wrapper .dataTables_filter input {
            background: #334155;
            border: 1px solid #475569;
            color: white;
            border-radius: 8px;
            padding: 8px 12px;
            margin-left: 10px;
        }

        .dataTables_wrapper .dataTables_filter input:focus {
            outline: none;
            border-color: #38bdf8;
        }

        .dataTables_wrapper .dataTables_length select {
            background: #334155;
            border: 1px solid #475569;
            color: white;
            border-radius: 8px;
            padding: 8px 12px;
            margin: 0 5px;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            color: #e5e7eb !important;
            border: 1px solid #334155 !important;
            border-radius: 8px !important;
            margin: 0 3px;
            padding: 8px 12px !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #38bdf8 !important;
            color: white !important;
            border-color: #38bdf8 !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #38bdf8 !important;
            color: white !important;
            border-color: #38bdf8 !important;
        }

        .dataTables_wrapper .dataTables_info {
            color: #94a3b8 !important;
        }
    </style>

</body>
</html>