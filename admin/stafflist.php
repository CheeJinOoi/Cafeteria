<?php
require '../base.php';
auth('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_POST['user_id'] ?? null;
    $action = $_POST['action'] ?? null;

    if ($userId && $action === 'delete') {
        $stm = $_db->prepare('DELETE FROM "user" WHERE user_id = ?');
        if ($stm->execute([$userId])) {
            echo json_encode(['success' => true, 'message' => 'Staff deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete staff.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    }
    exit;
}
// Handle AJAX request
if (isset($_GET['action']) && $_GET['action'] === 'load') {
    $search = $_GET['search'] ?? '';
    $sort = $_GET['sort'] ?? 'u.name';
    $order = $_GET['order'] ?? 'ASC';
    
    if (!in_array($sort, ['u.name', 'u.email', 's.staff_id', 's.department'])) {
        $sort = 'u.name';
    }
    if (!in_array($order, ['ASC', 'DESC'])) {
        $order = 'ASC';
    }
    
    $sql = 'SELECT u.*, s.staff_id, s.department FROM "user" u LEFT JOIN "staff" s ON u.user_id = s.user_id WHERE u.role = ?';
    $params = ['staff'];
    
    if (!empty($search)) {
        $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR s.staff_id LIKE ? OR s.department LIKE ?)';
        $searchTerm = '%' . $search . '%';
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    $sql .= ' ORDER BY ' . $sort . ' ' . $order;
    
    $stm = $_db->prepare($sql);
    $stm->execute($params);
    $users = $stm->fetchAll();

    // Generate the HTML table dynamically
    if ($users) {
        echo "<table border='1'>
            <tr>
              <th><a href='javascript:sortStaff(\"s.staff_id\")' style='cursor: pointer; text-decoration: none; color: inherit;'>Staff ID ↕</a></th>
              <th><a href='javascript:sortStaff(\"u.name\")' style='cursor: pointer; text-decoration: none; color: inherit;'>Name ↕</a></th>
              <th><a href='javascript:sortStaff(\"s.department\")' style='cursor: pointer; text-decoration: none; color: inherit;'>Department ↕</a></th>
              <th><a href='javascript:sortStaff(\"u.email\")' style='cursor: pointer; text-decoration: none; color: inherit;'>Email ↕</a></th>
              <th>Phone</th>
              <th>Role</th>
              <th>Delete</th>

            </tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user->user_id) . "</td>";
            echo "<td>" . htmlspecialchars($user->name) . "</td>";
            echo "<td>" . htmlspecialchars($user->department) . "</td>";
            echo "<td>" . htmlspecialchars($user->email) . "</td>";
            echo "<td>" . htmlspecialchars($user->phone ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($user->role) . "</td>";
            echo "<td><button onclick=\"deleteStaff('" . htmlspecialchars($user->user_id) . "')\" style='background: #ef4444; color: white; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer;'>🗑️ Delete</button></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No staff found.</p>";
    }
    exit; // Stop further execution since this is an AJAX request
}
?>
<?php
include '../head.php';
?>
    <script>
    function deleteStaff(userId) {
        if (!confirm('Are you sure you want to delete this staff member? This action cannot be undone.')) return;

        var formData = new FormData();
        formData.append('user_id', userId);
        formData.append('action', 'delete');

        fetch('stafflist.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert(data.message || 'Failed to delete staff.');
            }
        })
        .catch(error => console.error('Error:', error));
    }
    </script>

    <script>
    function loadStaff(searchTerm = '') {
        var xmlhttp = new XMLHttpRequest();
        xmlhttp.onreadystatechange = function () {
            if (this.readyState === 4) {
                if (this.status === 200) {
                    document.getElementById("txtHint").innerHTML = this.responseText;
                } else {
                    document.getElementById("txtHint").innerHTML = "<b>Error loading data. Please try again later.</b>";
                }
            }
        };
        var url = "stafflist.php?action=load";
        if (searchTerm) {
            url += "&search=" + encodeURIComponent(searchTerm);
        }
        xmlhttp.open("GET", url, true);
        xmlhttp.send();
    }
    
    function searchStaff() {
        var searchInput = document.getElementById('searchInput').value;
        loadStaff(searchInput);
    }
    
    var currentSort = 'u.name';
    var currentOrder = 'ASC';
    
    function sortStaff(field) {
        if (currentSort === field) {
            currentOrder = currentOrder === 'ASC' ? 'DESC' : 'ASC';
        } else {
            currentSort = field;
            currentOrder = 'ASC';
        }
        var searchTerm = document.getElementById('searchInput').value;
        loadStaffSorted(searchTerm, currentSort, currentOrder);
    }
    
    function loadStaffSorted(searchTerm, sort, order) {
        var xmlhttp = new XMLHttpRequest();
        xmlhttp.onreadystatechange = function () {
            if (this.readyState === 4) {
                if (this.status === 200) {
                    document.getElementById("txtHint").innerHTML = this.responseText;
                } else {
                    document.getElementById("txtHint").innerHTML = "<b>Error loading data. Please try again later.</b>";
                }
            }
        };
        var url = "stafflist.php?action=load&sort=" + sort + "&order=" + order;
        if (searchTerm) {
            url += "&search=" + encodeURIComponent(searchTerm);
        }
        xmlhttp.open("GET", url, true);
        xmlhttp.send();
    }
    </script>

    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: linear-gradient(135deg, #0a0e1a 0%, #15192b 50%, #0f1419 100%); color: white; }
        h1 { color: #d4af37; margin-bottom: 20px; }
        form { margin-bottom: 20px; }
        select, input { padding: 8px 12px; border: 1px solid #d4af37; border-radius: 4px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; background: rgba(26, 31, 46, 0.8); border-radius: 8px; overflow: hidden; }
        table th, table td { padding: 12px; text-align: left; border-bottom: 1px solid rgba(212, 175, 55, 0.2); }
        table th { background: linear-gradient(135deg, #d4af37, #e8c547); color: #0f1419; font-weight: 600; }
        table tr:hover { background: rgba(212, 175, 55, 0.1); }
        #txtHint { margin-top: 20px; }
    </style>
</head>
<body>
    <h1>Staff Management</h1>

    <!-- Search and Add Staff -->
    <div style="display: flex; gap: 20px; align-items: center; margin-bottom: 20px;">
        <input type="text" id="searchInput" placeholder="Search by name, email, staff ID, or department..." onkeypress="if(event.key==='Enter') searchStaff()" style="flex: 1; padding: 10px 12px; border: 1px solid #d4af37; border-radius: 4px; background: rgba(212, 175, 55, 0.1); color: white;">
        <button onclick="searchStaff()" style="background: #10b981; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600;">🔍 Search</button>
        <a href="addStaff.php" style="background: #d4af37; color: #0f1419; padding: 10px 20px; border-radius: 4px; text-decoration: none; font-weight: 600; cursor: pointer;">+ Add Staff</a>
    </div>
    
    <div id="txtHint"><b>Staff information will be displayed here.</b></div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        loadStaff();
        
        document.getElementById('searchInput').addEventListener('keyup', function() {
            searchStaff();
        });
    });
    </script>
</body>
</html>