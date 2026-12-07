<?php
// proses.php - ALL processing: setup, helpers, validation, save to Session/Cookies/MySQL, delete, clear.
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lab_usage');

const LABS = ['Biology Lab', 'Chemistry Lab', 'Physics Lab', 'Computer Lab', 'Electronics Lab'];
const FIELDS = ['name','matric_staff_no','department','phone','email','laboratory',
                'usage_date','start_time','end_time','num_users','supervisor','purpose'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Connect to MySQL; creates the database and table automatically if missing.
function db() {
    static $conn = null;
    if ($conn) return $conn;
    mysqli_report(MYSQLI_REPORT_OFF);
    $c = @new mysqli(DB_HOST, DB_USER, DB_PASS);
    if ($c->connect_error) return null;
    $c->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`");
    $c->select_db(DB_NAME);
    $c->query("CREATE TABLE IF NOT EXISTS lab_applications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        matric_staff_no VARCHAR(30) NOT NULL,
        department VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        email VARCHAR(100) NOT NULL,
        laboratory VARCHAR(50) NOT NULL,
        usage_date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        num_users INT NOT NULL,
        supervisor VARCHAR(100) NOT NULL,
        purpose TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    return $conn = $c;
}

function flash() {
    foreach (['success' => 'success', 'error' => 'danger'] as $k => $cls) {
        if (!empty($_SESSION['flash_' . $k])) {
            $msgs = (array)$_SESSION['flash_' . $k];
            echo '<div class="alert alert-' . $cls . '">' . implode('<br>', array_map('e', $msgs)) . '</div>';
            unset($_SESSION['flash_' . $k]);
        }
    }
}

// Table used by the Session, Cookies and MySQL views.
function render_table(array $rows, $source, $useId = false) {
    if (!$rows) { echo '<div class="alert alert-info">No applications stored here yet.</div>'; return; }
    echo '<div class="table-responsive"><table class="table table-bordered table-striped bg-white align-middle">
    <thead class="table-primary"><tr><th>#</th><th>Name</th><th>Matric/Staff No.</th><th>Department</th>
    <th>Phone</th><th>Email</th><th>Laboratory</th><th>Date</th><th>Start</th><th>End</th>
    <th>Users</th><th>Supervisor</th><th>Purpose</th><th></th></tr></thead><tbody>';
    foreach (array_values($rows) as $i => $r) {
        echo '<tr><td>' . ($i + 1) . '</td>';
        foreach (FIELDS as $f) echo '<td>' . e($r[$f] ?? '') . '</td>';
        $key = $useId ? $r['id'] : $i;
        echo '<td><form action="proses.php" method="post" onsubmit="return confirm(\'Delete this record?\')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="source" value="' . e($source) . '">
              <input type="hidden" name="key" value="' . e($key) . '">
              <button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>';
    }
    echo '</tbody></table></div>';
}

// ---------- Handle actions only when this file itself receives a POST ----------
if (basename($_SERVER['SCRIPT_FILENAME']) === 'proses.php') {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

    $action = $_POST['action'] ?? '';
    $source = $_POST['source'] ?? '';
    $COOKIE_NAME = 'lab_applications';
    $COOKIE_LIFE = time() + 7 * 24 * 3600;

    // ===== SUBMIT =====
    if ($action === 'submit') {
        $d = [];
        foreach (FIELDS as $f) $d[$f] = trim($_POST[$f] ?? '');

        // Validation
        $errors = [];
        foreach (array_diff(FIELDS, ['purpose']) as $f) {
            if ($d[$f] === '') $errors[] = ucwords(str_replace('_', ' ', $f)) . ' is required.';
        }
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email is not valid.';
        if ($d['phone'] !== '' && !preg_match('/^[0-9+\-\s]{9,15}$/', $d['phone'])) $errors[] = 'Phone number is not valid.';
        if ($d['laboratory'] !== '' && !in_array($d['laboratory'], LABS, true)) $errors[] = 'Please choose a valid laboratory.';
        if ($d['num_users'] !== '' && (!ctype_digit($d['num_users']) || (int)$d['num_users'] < 1)) $errors[] = 'Number of users must be at least 1.';
        if ($d['start_time'] !== '' && $d['end_time'] !== '' && $d['end_time'] <= $d['start_time']) $errors[] = 'End time must be after start time.';
        if ($d['usage_date'] !== '' && $d['usage_date'] < date('Y-m-d')) $errors[] = 'Date cannot be in the past.';

        if ($errors) {
            $_SESSION['flash_error'] = $errors;
            $_SESSION['old'] = $d;
            header('Location: index.php');
            exit;
        }

        // 1. SESSION
        $_SESSION['applications'][] = $d;

        // 2. COOKIES (latest 5 only, cookie size limit ~4KB)
        $cookieRows = json_decode($_COOKIE[$COOKIE_NAME] ?? '[]', true) ?: [];
        $cookieRows[] = $d;
        setcookie($COOKIE_NAME, json_encode(array_slice($cookieRows, -5)), $COOKIE_LIFE, '/');

        // 3. MySQL
        $savedDb = false;
        if ($conn = db()) {
            $stmt = $conn->prepare("INSERT INTO lab_applications
                (name, matric_staff_no, department, phone, email, laboratory, usage_date, start_time, end_time, num_users, supervisor, purpose)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
            $n = (int)$d['num_users'];
            $stmt->bind_param('sssssssssiss', $d['name'], $d['matric_staff_no'], $d['department'], $d['phone'],
                $d['email'], $d['laboratory'], $d['usage_date'], $d['start_time'], $d['end_time'], $n,
                $d['supervisor'], $d['purpose']);
            $savedDb = $stmt->execute();
        }

        if ($savedDb) {
            $_SESSION['flash_success'] = 'Application submitted and saved to Session, Cookies and MySQL.';
        } else {
            $_SESSION['flash_success'] = 'Application saved to Session and Cookies.';
            $_SESSION['flash_error'] = 'MySQL could not be reached. Start MySQL and check the settings at the top of proses.php.';
        }
        header('Location: index.php');
        exit;
    }

    // ===== DELETE ONE RECORD =====
    if ($action === 'delete') {
        $key = $_POST['key'] ?? '';
        if ($source === 'session') {
            unset($_SESSION['applications'][(int)$key]);
            $_SESSION['applications'] = array_values($_SESSION['applications'] ?? []);
        } elseif ($source === 'cookies') {
            $rows = json_decode($_COOKIE[$COOKIE_NAME] ?? '[]', true) ?: [];
            unset($rows[(int)$key]);
            setcookie($COOKIE_NAME, json_encode(array_values($rows)), $COOKIE_LIFE, '/');
        } elseif ($source === 'mysql' && ($conn = db())) {
            $stmt = $conn->prepare("DELETE FROM lab_applications WHERE id = ?");
            $id = (int)$key;
            $stmt->bind_param('i', $id);
            $stmt->execute();
        }
        header('Location: index.php?view=' . urlencode($source));
        exit;
    }

    // ===== CLEAR ALL =====
    if ($action === 'clear') {
        if ($source === 'session') {
            unset($_SESSION['applications']);
        } elseif ($source === 'cookies') {
            setcookie($COOKIE_NAME, '', time() - 3600, '/');
        } elseif ($source === 'mysql' && ($conn = db())) {
            $conn->query("TRUNCATE TABLE lab_applications");
        }
        header('Location: index.php?view=' . urlencode($source));
        exit;
    }

    header('Location: index.php');
    exit;
}