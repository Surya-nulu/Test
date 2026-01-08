<?php
$host = 'db';
$user = 'root';
$pass = 'root';
$dbname = 'my_db';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    die('DB connection failed');
}

$sql = "CREATE TABLE IF NOT EXISTS visitors (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visit_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    name VARCHAR(50) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!$conn->query($sql)) {
    http_response_code(500);
    die('Table creation failed');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        $data = $_POST;
    }
    $nameInput = isset($data['username']) ? trim((string)$data['username']) : '';

    if ($nameInput !== '') {
        $stmt = $conn->prepare('INSERT INTO visitors (name) VALUES (?)');
        if ($stmt) {
            $stmt->bind_param('s', $nameInput);
            $stmt->execute();
            $stmt->close();
        } else {
            echo json_encode(['ok' => false, 'error' => 'prepare_failed']);
            exit;
        }
    } else {
        $conn->query('INSERT INTO visitors () VALUES ()');
    }

    $id = $conn->insert_id;
    $row = null;
    if ($id > 0) {
        $res = $conn->query('SELECT id, visit_time, name FROM visitors WHERE id = ' . (int)$id);
        if ($res && $res->num_rows === 1) {
            $row = $res->fetch_assoc();
        }
        $res && $res->free();
    }

    echo json_encode(['ok' => true, 'row' => $row]);
    $conn->close();
    exit;
}

$rows = [];
$result = $conn->query('SELECT id, visit_time, name FROM visitors ORDER BY id DESC');
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $rows[] = [
            'id' => (int)$r['id'],
            'visit_time' => $r['visit_time'],
            'name' => $r['name'],
        ];
    }
    $result->free();
}
$conn->close();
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
        form { margin-bottom: 20px; }
    </style>
    <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
</head>
<body>
    <div id="app">
        <div>
            <form @submit.prevent="submit">
                <input type="text" name="username" placeholder="Enter your name" v-model="name">
                <button type="submit" :disabled="submitting">{{ submitting ? 'Saving…' : 'Submit' }}</button>
            </form>
        </div>
        <div class="box">
            <h1>🚀 Docker + PHP + MySQL is Working!</h1>
            <p>Submit your name to add it to the visitor log.</p>

            <h3>Visitor Log:</h3>
            <ul>
                <li v-if="rows.length === 0">No visits yet.</li>
                <li v-for="row in rows" :key="row.id">
                    Visitor #{{ row.id }} at: {{ row.visit_time }}<span v-if="row.name"> — {{ row.name }}</span>
                </li>
            </ul>
        </div>
    </div>

    <script id="initial-rows" type="application/json"><?php echo htmlspecialchars(json_encode($rows, JSON_UNESCAPED_UNICODE), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></script>
    <script>
        const { createApp } = Vue;
        createApp({
            data() {
                return { name: '', rows: [], submitting: false };
            },
            methods: {
                async submit() {
                    this.submitting = true;
                    try {
                        const res = await fetch('', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ username: this.name })
                        });
                        const data = await res.json();
                        if (data && data.ok && data.row) {
                            this.rows.unshift(data.row);
                            localStorage.setItem('name', this.name);
                        } else {
                            alert('Save failed');
                        }
                    } catch (e) {
                        alert('Network or server error');
                    } finally {
                        this.submitting = false;
                    }
                }
            },
            mounted() {
                const el = document.getElementById('initial-rows');
                try {
                    this.rows = JSON.parse(el.textContent || '[]');
                } catch { this.rows = []; }
                this.name = localStorage.getItem('name') || '';
            }
        }).mount('#app');
    </script>
</body>
</html>