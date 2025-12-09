<?php
include '../../config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

// Delete patient if requested
if (isset($_GET['delete'])) {
    $id = $conn->real_escape_string($_GET['delete']);
    $sql = "DELETE FROM patients WHERE patient_id = $id";
    if ($conn->query($sql) === TRUE) {
        header("Location: patient_list.php");
        exit();
    }
}

// Search patients for AJAX
if (isset($_GET['search_patients']) && !empty($_GET['search_term'])) {
    $search_term = $conn->real_escape_string($_GET['search_term']);
    $search_sql = "SELECT p.patient_id, p.calling_name, p.full_name, p.nic, p.hospital_number, p.clinic_number,
                          wa.admission_id, wa.admission_status
                   FROM patients p
                   LEFT JOIN ward_admissions wa ON p.patient_id = wa.patient_id AND wa.admission_status = 'Active'
                   WHERE p.calling_name LIKE '%$search_term%' 
                      OR p.nic LIKE '%$search_term%' 
                      OR p.hospital_number LIKE '%$search_term%' 
                      OR p.clinic_number LIKE '%$search_term%'
                   ORDER BY p.calling_name LIMIT 10";
    $search_result = $conn->query($search_sql);
    
    $patients = array();
    while ($row = $search_result->fetch_assoc()) {
        $patients[] = $row;
    }
    
    header('Content-Type: application/json');
    echo json_encode($patients);
    exit();
}

// Add nursing officer column if it doesn't exist
$check_column = "SHOW COLUMNS FROM patients LIKE 'assigned_nursing_officer'";
$column_exists = $conn->query($check_column);
if ($column_exists->num_rows == 0) {
    $alter_sql = "ALTER TABLE patients ADD COLUMN assigned_nursing_officer INT NULL";
    $conn->query($alter_sql);
}

// Search functionality
$search = '';
$sql = "SELECT p.*, no.nursing_name 
        FROM patients p 
        LEFT JOIN nursing_officers no ON p.assigned_nursing_officer = no.nursing_id";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    $sql .= " WHERE p.calling_name LIKE '%$search%' OR p.full_name LIKE '%$search%' OR p.nic LIKE '%$search%' OR p.hospital_number LIKE '%$search%' OR p.clinic_number LIKE '%$search%' OR p.contact_number LIKE '%$search%' OR no.nursing_name LIKE '%$search%'";
}

$sql .= " ORDER BY created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients Management</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
        }
        
        .navbar {
            background: rgba(44, 62, 80, 0.95);
            backdrop-filter: blur(10px);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .navbar h1 {
            font-size: 1.5rem;
            margin: 0;
        }
        
        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        
        .nav-links a:hover {
            background-color: #34495e;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 2.5rem;
            overflow: hidden;
        }
        
        .card h2 {
            color: #2c3e50;
            margin: 0 0 2rem 0;
            font-size: 2rem;
            font-weight: 600;
            border-bottom: 3px solid #3498db;
            padding-bottom: 1rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
        }
        
        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(243, 156, 18, 0.3);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        }
        
        .btn-info {
            background-color: #3498db;
            color: white;
            padding: 0;
            font-size: 0.9rem;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2rem;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        table thead {
            background: linear-gradient(135deg, #34495e, #2c3e50);
            color: white;
        }
        
        table th, table td {
            padding: 1rem 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
            font-size: 0.95rem;
        }
        
        table tbody tr:hover {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            transform: scale(1.01);
            transition: all 0.3s ease;
        }
        
        .btn-group {
            display: flex;
            gap: 0.25rem;
            justify-content: center;
            flex-wrap: nowrap;
        }
        
        .btn-sm {
            padding: 0.4rem 0.6rem;
            font-size: 0.75rem;
            min-width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Tooltip styles */
        .btn[title] {
            position: relative;
        }
        
        .btn[title]:hover::after {
            content: attr(title);
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 0.5rem;
            border-radius: 4px;
            white-space: nowrap;
            font-size: 0.875rem;
            z-index: 1000;
            margin-bottom: 5px;
        }
        
        .btn[title]:hover::before {
            content: '';
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            border: 5px solid transparent;
            border-top-color: rgba(0, 0, 0, 0.8);
            z-index: 1000;
        }
        
        /* Column width optimizations */
        table th:nth-child(6), table td:nth-child(6) { /* DOB column */
            width: 100px;
            white-space: nowrap;
        }
        
        table th:nth-child(7), table td:nth-child(7) { /* Age column */
            width: 70px;
            text-align: center;
        }
        
        .search-box {
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
        }
        
        .search-box input {
            padding: 0.75rem;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            flex: 1;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
            background: white;
        }
        
        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .search-container {
            position: relative;
        }
        
        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        
        .search-item {
            padding: 0.5rem;
            border-bottom: 1px solid #eee;
            cursor: pointer;
        }
        
        .search-item:hover {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🏥 Patient Management System</h1>
        <div class="nav-links">
            <a href="../../index.php">Dashboard</a>
            <a href="../../logout.php">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="page-header" style="background: white; border-radius: 12px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 4px 20px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2 style="color: #2c3e50; margin: 0; font-size: 2rem; font-weight: 600;">👥 Patient Management</h2>
                <p style="margin: 0.5rem 0 0 0; color: #7f8c8d;">Manage patient records and information</p>
            </div>
            <a href="patient_form.php" class="btn btn-primary">➕ Add New Patient</a>
        </div>
        
        <div class="search-section" style="background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
            <form style="margin: 0;">
                <div class="search-box" style="margin: 0;">
                    <div class="search-container" style="position: relative; flex: 1;">
                        <input type="text" id="patient_search" name="search" placeholder="🔍 Search by patient name, NIC, Hospital Number, Clinic Number..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" autocomplete="off">
                        <div class="search-results" id="search_results" style="position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #ddd; border-top: none; max-height: 200px; overflow-y: auto; z-index: 1000; display: none;"></div>
                    </div>
                    <button type="submit" class="btn btn-primary">🔍 Search</button>
                    <?php if (!empty($search)): ?>
                        <a href="patient_list.php" class="btn btn-secondary">✖️ Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <div class="data-section" style="background: white; border-radius: 12px; padding: 2rem; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
            <div class="section-header" style="margin-bottom: 1.5rem;">
                <h3 style="color: #2c3e50; margin: 0; font-size: 1.25rem; font-weight: 600;">📋 Patient Records (<?php echo $result->num_rows; ?> patients)</h3>
            </div>
            <div class="table-container" style="overflow-x: auto;">
                <?php if ($result->num_rows > 0): ?>
                    <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>NIC</th>
                            <th>Hospital #</th>
                            <th>Clinic #</th>
                            <th>DOB</th>
                            <th>Age</th>
                            <th>Gender</th>
                            <th>Blood Group</th>
                            <th>Contact</th>
                            <th>Nursing Officer</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($patient = $result->fetch_assoc()): 
                            // Calculate age
                            $birthDate = new DateTime($patient['date_of_birth']);
                            $today = new DateTime();
                            $age = $today->diff($birthDate);
                            $ageString = $age->y . 'y';
                            if ($age->m > 0) {
                                $ageString .= ' ' . $age->m . 'm';
                            }
                        ?>
                            <tr>
                                <td><span style="background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 0.25rem 0.5rem; border-radius: 4px; font-weight: 600;"><?php echo $patient['patient_id']; ?></span></td>
                                <td>
                                    <div style="font-weight: 600; color: #2c3e50;"><?php echo $patient['calling_name']; ?></div>
                                    <div style="font-size: 0.875rem; color: #7f8c8d;"><?php echo $patient['full_name']; ?></div>
                                </td>
                                <td><span style="font-family: monospace; background: #f8f9fa; padding: 0.25rem 0.5rem; border-radius: 4px;"><?php echo $patient['nic']; ?></span></td>
                                <td><?php echo $patient['hospital_number'] ? '<span style="background: #e8f5e8; color: #2d6a2d; padding: 0.25rem 0.5rem; border-radius: 4px; font-weight: 500;">' . $patient['hospital_number'] . '</span>' : '<span style="color: #999;">-</span>'; ?></td>
                                <td><?php echo $patient['clinic_number'] ? '<span style="background: #e3f2fd; color: #1565c0; padding: 0.25rem 0.5rem; border-radius: 4px; font-weight: 500;">' . $patient['clinic_number'] . '</span>' : '<span style="color: #999;">-</span>'; ?></td>
                                <td style="font-size: 0.875rem; color: #555;"><?php echo date('M j, Y', strtotime($patient['date_of_birth'])); ?></td>
                                <td style="text-align: center;"><span style="color: #2c3e50; font-weight: 600; font-size: 0.875rem;"><?php echo $ageString; ?></span></td>
                                <td><?php echo $patient['sex']; ?></td>
                                <td><?php echo $patient['blood_group'] ? '<span style="background: #ffebee; color: #c62828; padding: 0.25rem 0.5rem; border-radius: 4px; font-weight: 600;">' . $patient['blood_group'] . '</span>' : '<span style="color: #999;">-</span>'; ?></td>
                                <td><span style="color: #2c3e50; font-weight: 500;"><?php echo $patient['contact_number']; ?></span></td>
                                <td>
                                    <?php if ($patient['nursing_name']): ?>
                                        <span style="background: linear-gradient(135deg, #e8f5e8, #c3e6cb); color: #2d6a2d; padding: 0.3rem 0.6rem; border-radius: 4px; font-size: 0.85rem; font-weight: 600;">
                                            <?php echo htmlspecialchars($patient['nursing_name']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #999; font-style: italic;">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="patient_view.php?id=<?php echo $patient['patient_id']; ?>" class="btn btn-info btn-sm" title="View">👁️</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; color: #6c757d;">
                    <h3>👥 No Patients Found</h3>
                    <p style="margin: 1rem 0;">Start by registering your first patient.</p>
                    <a href="patient_form.php" class="btn btn-primary" style="margin-top: 1rem;">➕ Register First Patient</a>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('patient_search');
            const searchResults = document.getElementById('search_results');
            
            let searchTimeout;
            
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.trim();
                
                clearTimeout(searchTimeout);
                
                if (searchTerm.length < 2) {
                    searchResults.style.display = 'none';
                    return;
                }
                
                searchTimeout = setTimeout(function() {
                    fetch(`patient_list.php?search_patients=1&search_term=${encodeURIComponent(searchTerm)}`)
                        .then(response => response.json())
                        .then(patients => {
                            displaySearchResults(patients);
                        })
                        .catch(error => {
                            console.error('Search error:', error);
                        });
                }, 300);
            });
            
            function displaySearchResults(patients) {
                if (patients.length === 0) {
                    searchResults.innerHTML = '<div class="search-item">No patients found</div>';
                } else {
                    searchResults.innerHTML = patients.map(patient => 
                        `<div class="search-item" onclick="selectPatient('${patient.calling_name}')">
                            <strong>${patient.calling_name}</strong> (${patient.full_name})<br>
                            <small>NIC: ${patient.nic} | PHN: ${patient.hospital_number || 'Not assigned'} | Clinic: ${patient.clinic_number || 'Not assigned'}</small>
                        </div>`
                    ).join('');
                }
                searchResults.style.display = 'block';
            }
            
            // Hide search results when clicking outside
            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                    searchResults.style.display = 'none';
                }
            });
        });
        
        function selectPatient(callingName) {
            document.getElementById('patient_search').value = callingName;
            document.getElementById('search_results').style.display = 'none';
            
            // Auto-submit the search form
            document.querySelector('form').submit();
        }
    </script>
</body>
</html>
