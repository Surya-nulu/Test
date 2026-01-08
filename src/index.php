<?php
// 1. DATABASE CREDENTIALS
$host = 'db';  // Remember: In Docker, the host is the service name!
$user = 'root';
$pass = 'root';
$dbname = 'my_db';

// 2. CONNECT TO DATABASE
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 3. CREATE TABLE (Run only if it doesn't exist)
$sql = "CREATE TABLE IF NOT EXISTS visitors (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visit_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql);

// 4. INSERT DATA (Create a new row every time page loads)
$conn->query("INSERT INTO visitors (visit_time) VALUES (NOW())");

// 5. READ DATA (Fetch all rows to display)
$result = $conn->query("SELECT * FROM visitors ORDER BY id DESC");

?>

<!DOCTYPE html>
<html>
<head>
    <title>Docker PHP Test</title>
    <style>
        body { font-family: sans-serif; text-align: center; padding: 50px; }
        .box { border: 2px solid #333; padding: 20px; display: inline-block; }
        h1 { color: #2c3e50; }
        li { list-style: none; }
    </style>
</head>
<body>
    <div class="box">
        <h1>🚀 Docker + PHP + MySQL is Working!</h1>
        <p>Every time you refresh this page, a new entry is added to the database.</p>
        
        <h3>Visitor Log:</h3>
        <ul>
            <?php
            if ($result->num_rows > 0) {
                // Loop through all results
                while($row = $result->fetch_assoc()) {
                    echo "<li>Visitor #" . $row["id"] . " came at: " . $row["visit_time"] . "</li>";
                }
            } else {
                echo "0 results";
            }
            $conn->close();
            ?>
        </ul>
    </div>
</body>
</html>