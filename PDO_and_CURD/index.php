<?php
// Database connection settings
$dsn = "mysql:host=localhost;dbname=college_attendance;charset=utf8mb4";
$username = "root"; // Replace with your MySQL username
$password = ""; // Replace with your MySQL password

try {
    // Initialize PDO with error mode set to exceptions
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
$message = ''; // Initialize message variable to avoid undefined variable notice

// Create a new student
if (isset($_POST['create'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $age = (int)$_POST['age'];
    $section = trim($_POST['section']);
    $roll_no = (int)($_POST['roll_no']);

    // Basic server-side validation
    if (empty($name) || empty($email) || empty($age) || empty($section) || empty($roll_no)) {
        $message = "Error: All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Error: Invalid email format.";
    } elseif ($age <= 0 || $age > 120) {
        $message = "Error: Age must be a positive number.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO students (name, email, age, section, roll_no) VALUES (:name, :email, :age, :section, :roll_no)");
            $stmt->bindValue(':name', $name);
            $stmt->bindValue(':email', $email);
            $stmt->bindValue(':age', $age);
            $stmt->bindValue(':section', $section);
            $stmt->bindValue(':roll_no', $roll_no);
            $stmt->execute();
            $message = "Student created successfully!";
            // Redirect to prevent form resubmission
            header("Location: index.php?message=" . urlencode($message));
            exit();
        } catch (PDOException $e) {
            $message = "Error creating student: " . $e->getMessage();
        }
    }
}

// Read all students
try {
    $stmt = $pdo->query("SELECT * FROM students ORDER BY id DESC"); // Order by ID for newest first
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "Error reading students: " . $e->getMessage();
}

// Update a student
if (isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $age = (int)$_POST['age'];
    $section = trim($_POST['section']);
    $roll_no = (int)$_POST['roll_no'];

    // Basic server-side validation
    if (empty($name) || empty($email) || empty($age) || empty($id) || empty($section) || empty($roll_no)) {
        $message = "Error: All fields and ID are required for update.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Error: Invalid email format.";
    } elseif ($age <= 0) {
        $message = "Error: Age must be a positive number.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE students SET name = :name, email = :email, age = :age, section = :section, roll_no = :roll_no WHERE id = :id");
            $stmt->execute(['id' => $id, 'name' => $name, 'email' => $email, 'age' => $age, 'section' => $section, 'roll_no' => $roll_no]);
            $message = "Student updated successfully!";
            // Redirect to prevent form resubmission
            header("Location: index.php?message=" . urlencode($message));
            exit();
        } catch (PDOException $e) {
            $message = "Error updating student: " . $e->getMessage();
        }
    }
}

// Delete a student
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    if (empty($id)) {
        $message = "Error: No student ID provided for deletion.";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $message = "Student deleted successfully!";
            // Redirect after deletion
            header("Location: index.php?message=" . urlencode($message));
            exit();
        } catch (PDOException $e) {
            $message = "Error deleting student: " . $e->getMessage();
        }
    }
}

// Fetch student for editing
$editStudent = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    if (empty($id)) {
        $message = "Error: No student ID provided for editing.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM students WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $editStudent = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$editStudent) {
                $message = "Error: Student not found for editing.";
            }
        } catch (PDOException $e) {
            $message = "Error fetching student: " . $e->getMessage();
        }
    }
}

// Display messages from redirects
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4CAF50;
            --primary-dark: #45a049;
            --secondary-color: #f44336;
            --text-color: #333;
            --bg-color: #f9f9f9;
            --border-color: #ddd;
            --shadow-color: rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 20px;
            background-color: var(--bg-color);
            color: var(--text-color);
            line-height: 1.6;
        }

        .container {
            max-width: 900px;
            margin: 30px auto;
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px var(--shadow-color);
        }

        h2, h3 {
            color: #333;
            text-align: center;
            margin-bottom: 25px;
        }

        .message {
            background-color: #e6ffe6; /* Light green */
            color: var(--primary-dark);
            padding: 10px 15px;
            border-radius: 5px;
            border: 1px solid var(--primary-dark);
            margin-bottom: 20px;
            text-align: center;
            animation: fadeOut 5s forwards;
        }

        .error {
            background-color: #ffe6e6; /* Light red */
            color: var(--secondary-color);
            padding: 10px 15px;
            border-radius: 5px;
            border: 1px solid var(--secondary-color);
            margin-bottom: 20px;
            text-align: center;
            animation: fadeOut 5s forwards;
        }

        @keyframes fadeOut {
            0% { opacity: 1; }
            80% { opacity: 1; }
            100% { opacity: 0; display: none; }
        }

        .form-container {
            background-color: #ffffff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .form-container label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }

        .form-container input[type="text"],
        .form-container input[type="email"],
        .form-container input[type="number"] {
            width: calc(100% - 22px); /* Account for padding and border */
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .form-container input[type="text"]:focus,
        .form-container input[type="email"]:focus,
        .form-container input[type="number"]:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.2);
        }

        .form-container button {
            background-color: var(--primary-color);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease, transform 0.2s ease;
            display: block;
            width: 100%;
            font-weight: bold;
        }

        .form-container button:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            overflow: hidden; /* Ensures rounded corners on table */
        }

        th, td {
            border: 1px solid var(--border-color);
            padding: 12px 15px;
            text-align: left;
        }

        th {
            background-color: var(--primary-color);
            color: white;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        tr:nth-child(even) {
            background-color: #f6f6f6;
        }

        tr:hover {
            background-color: #e9e9e9;
            transition: background-color 0.3s ease;
        }

        td a {
            color: var(--primary-color);
            text-decoration: none;
            margin-right: 10px;
            transition: color 0.3s ease;
        }

        td a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        td a.delete-link {
            color: var(--secondary-color);
        }

        td a.delete-link:hover {
            color: #d32f2f; /* Darker red */
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Student Management System</h2>
        
        <?php if (isset($message) && !empty($message)): ?>
            <p class="<?php echo strpos($message, 'Error') === false ? 'message' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>
        
        <div class="form-container">
            <h3><?php echo $editStudent ? 'Update Student' : 'Add New Student'; ?></h3>
            <form method="post"     >
                <?php if ($editStudent): ?>
                    <input type="hidden" name="id" value="<?php echo $editStudent['id']; ?>">
                <?php endif; ?>
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" value="<?php echo $editStudent ? htmlspecialchars($editStudent['name']) : ''; ?>" required>
                
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?php echo $editStudent ? htmlspecialchars($editStudent['email']) : ''; ?>" required>
                
                <label for="age">Age:</label>
                <input type="number" id="age" name="age" value="<?php echo $editStudent ? htmlspecialchars($editStudent['age']) : ''; ?>" required>

                <label for = "section">Section:</label>
                <input type="text" id="section" name="section" value="<?php echo $editStudent ? htmlspecialchars($editStudent['section']) : ''; ?>" required>

                <label for="roll_no">Roll No:</label>
                <input type="number" id="roll_no" name="roll_no" value="<?php echo $editStudent ? htmlspecialchars($editStudent['roll_no']) : ''; ?>" required>

                <button type="submit" name="<?php echo $editStudent ? 'update' : 'create'; ?>">
                    <?php echo $editStudent ? 'Update Student' : 'Create Student'; ?>
                </button>
            </form>
        </div>
        
        <h3>Student List</h3>
        <?php if (empty($students)): ?>
            <p style="text-align: center; margin-top: 30px; color: #777;">No students found. Add a new student above!</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Age</th>
                        <th>Section</th>
                        <th>Roll No</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['id']); ?></td>
                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                            <td><?php echo htmlspecialchars($student['age']); ?></td>
                            <td><?php echo htmlspecialchars($student['section']); ?></td>
                            <td><?php echo htmlspecialchars(($student['roll_no'])); ?></td>
                            <td>
                                <a href="?edit=<?php echo $student['id']; ?>">Edit</a>
                                <a href="?delete=<?php echo $student['id']; ?>" class="delete-link" onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($student['name']); ?>?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>