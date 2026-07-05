<?php
require '../base.php';
auth('admin', 'staff');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_POST['user_id'] ?? null;
    $action = $_POST['action'] ?? null;

    if ($userId && $action) {
        if ($action === 'delete') {
            $stm = $_db->prepare('DELETE FROM "user" WHERE user_id = ?');
            if ($stm->execute([$userId])) {
                echo json_encode(['success' => true, 'message' => 'Student deleted successfully.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete student.']);
            }
        } else {
            $blocked = ($action === 'block') ? 1 : 0;
            $stm = $_db->prepare('UPDATE "user" SET blocked = ? WHERE user_id = ?');
            if ($stm->execute([$blocked, $userId])) {
                echo json_encode(['success' => true, 'message' => 'Student status updated successfully.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update student status.']);
            }
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    }
    exit;
}
// Handle AJAX request
if (isset($_GET['action']) && $_GET['action'] === 'load') {
    $blocked = ($_GET['blocked'] === 'block') ? 1 : 0;
    $search = $_GET['search'] ?? '';
    $sort = $_GET['sort'] ?? 'u.name';
    $order = $_GET['order'] ?? 'ASC';
    
    if (!in_array($sort, ['u.name', 'u.email', 's.student_id', 's.faculty'])) {
        $sort = 'u.name';
    }
    if (!in_array($order, ['ASC', 'DESC'])) {
        $order = 'ASC';
    }
    
    $sql = 'SELECT u.*, s.student_id
        FROM "user" u
        LEFT JOIN "student" s ON u.user_id = s.user_id
        WHERE u.role = ? AND u.blocked = ?';

    $params = ['student', $blocked];
    
    if (!empty($search)) {
        $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR s.student_id LIKE ?)';
        $searchTerm = '%' . $search . '%';
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    $sql .= ' ORDER BY ' . $sort . ' ' . $order;
    
    $stm = $_db->prepare($sql);
    $stm->execute($params);
    $users = $stm->fetchAll();

    // Generate the HTML table dynamically
    if ($users) {
        echo "<table border='1'>
            <tr>
              <th><a href='javascript:sortStudents(\"s.student_id\")' style='cursor: pointer; text-decoration: none; color: inherit;'>Student ID ↕</a></th>
              <th><a href='javascript:sortStudents(\"u.name\")' style='cursor: pointer; text-decoration: none; color: inherit;'>Name ↕</a></th>
              <th><a href='javascript:sortStudents(\"u.email\")' style='cursor: pointer; text-decoration: none; color: inherit;'>Email ↕</a></th>
              <th>Phone</th>
              <th>Role</th>
              <th>Block/Unblock</th>
              <th>Delete</th>

            </tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user->user_id) . "</td>";
            echo "<td>" . htmlspecialchars($user->name) . "</td>";
            echo "<td>" . htmlspecialchars($user->email) . "</td>";
            echo "<td>" . htmlspecialchars($user->phone ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($user->role) . "</td>";
            echo "<td><button onclick=\"toggleBlock('" . htmlspecialchars($user->user_id) . "', '" . (($user->blocked) ? 'unblock' : 'block') . "')\" style='background: #fbbf24; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer;'>" . (($user->blocked) ? 'Unblock' : 'Block') . "</button></td>";
            echo "<td><button onclick=\"deleteStudent('" . htmlspecialchars($user->user_id) . "')\" style='background: #ef4444; color: white; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer;'>🗑️ Delete</button></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No students found for the selected status.</p>";
    }
    exit; // Stop further execution since this is an AJAX request
}
?>
<?php
include '../head.php';
?>
    <script>
    function toggleBlock(userId, action) {
        const actionText = action === 'block' ? 'block' : 'unblock';
        if (!confirm(`Are you sure you want to ${actionText} this student?`)) return;

        var formData = new FormData();
        formData.append('user_id', userId);
        formData.append('action', action);

        fetch('memberlist.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert(data.message || 'Failed to update student status.');
            }
        })
        .catch(error => console.error('Error:', error));
    }

    function deleteStudent(userId) {
        if (!confirm('Are you sure you want to delete this student? This action cannot be undone.')) return;

        var formData = new FormData();
        formData.append('user_id', userId);
        formData.append('action', 'delete');

        fetch('memberlist.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert(data.message || 'Failed to delete student.');
            }
        })
        .catch(error => console.error('Error:', error));
    }
    </script>

    <script>
    function showUser(blocked) {
        if (blocked === "") {
            document.getElementById("txtHint").innerHTML = "<b>Please select a status to view students.</b>";
            return;
        }
        
        var searchTerm = document.getElementById('searchInput').value;
        loadStudents(blocked, searchTerm);
    }
    
    function loadStudents(blocked, searchTerm = '') {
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
        var url = "memberlist.php?action=load&blocked=" + blocked;
        if (searchTerm) {
            url += "&search=" + encodeURIComponent(searchTerm);
        }
        xmlhttp.open("GET", url, true);
        xmlhttp.send();
    }
    
    function searchStudent() {
        var blocked = document.getElementById('users').value;
        if (blocked === "") {
            alert("Please select a status first");
            return;
        }
        var searchTerm = document.getElementById('searchInput').value;
        loadStudents(blocked, searchTerm);
    }
    
    var currentSort = 'u.name';
    var currentOrder = 'ASC';
    
    function sortStudents(field) {
        if (currentSort === field) {
            currentOrder = currentOrder === 'ASC' ? 'DESC' : 'ASC';
        } else {
            currentSort = field;
            currentOrder = 'ASC';
        }
        var blocked = document.getElementById('users').value;
        var searchTerm = document.getElementById('searchInput').value;
        loadStudentsSorted(blocked, searchTerm, currentSort, currentOrder);
    }
    
    function loadStudentsSorted(blocked, searchTerm, sort, order) {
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
        var url = "memberlist.php?action=load&blocked=" + blocked + "&sort=" + sort + "&order=" + order;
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
        select, input { padding: 8px 12px; border: 1px solid #d4af37; border-radius: 4px; color: white; background: rgba(15, 20, 25, 0.9); }
        select option { background: #0f1419; color: white; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; background: rgba(26, 31, 46, 0.8); border-radius: 8px; overflow: hidden; }
        table th, table td { padding: 12px; text-align: left; border-bottom: 1px solid rgba(212, 175, 55, 0.2); }
        table th { background: linear-gradient(135deg, #d4af37, #e8c547); color: #0f1419; font-weight: 600; }
        table tr:hover { background: rgba(212, 175, 55, 0.1); }
        #txtHint { margin-top: 20px; }
    </style>
</head>
<body>
    <h1>Student Management</h1>

    <!-- Filter and Search -->
    <div style="display: flex; gap: 20px; align-items: center; margin-bottom: 20px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <label for="users" style="margin: 0; font-weight: 600;">Select Status:</label>
            <select name="users" id="users" onchange="showUser(this.value)" style="padding: 8px 12px; border: 1px solid #d4af37; border-radius: 4px; background: rgba(212, 175, 55, 0.1); color: white;">
                <option value="">Select a status...</option>
                <option value="block">Blocked</option>
                <option value="unblock">Active</option>
            </select>
        </div>
        <input type="text" id="searchInput" placeholder="Search by name, email, ID, or faculty..." onkeypress="if(event.key==='Enter') searchStudent()" style="flex: 1; padding: 8px 12px; border: 1px solid #d4af37; border-radius: 4px; background: rgba(212, 175, 55, 0.1); color: white;">
        <button onclick="searchStudent()" style="background: #10b981; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600;">🔍 Search</button>
    </div>
    
    <div id="txtHint"><b>Student information will be displayed here.</b></div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('searchInput').addEventListener('keyup', function() {
            var blocked = document.getElementById('users').value;
            if (blocked !== "") {
                searchStudent();
            }
        });
    });
    </script>
</body>
</html>