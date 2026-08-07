<?php
session_start();
include '../database/db.php';

// Check if user is logged in and has university_admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'university_admin') {
    header("Location: ../signin.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: students.php");
    exit();
}

$student_user_id = $_GET['id'];
$university_id = $_SESSION['university_id'];

try {
    // 0. Verify student belongs to this university
    $stmt = $pdo->prepare("SELECT user_id FROM students WHERE user_id = ? AND university_id = ?");
    $stmt->execute([$student_user_id, $university_id]);
    if (!$stmt->fetch()) {
        throw new Exception("Student not found or access denied.");
    }

    // Check for related records in other tables
    // We only delete if NOT present in major relational tables
    
    // 1. Check Applications
    $stmt = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? LIMIT 1");
    $stmt->execute([$student_user_id]);
    if ($stmt->fetch()) {
        throw new Exception("Cannot delete student: Active applications exist.");
    }
    
    // 2. Check Reports
    $stmt = $pdo->prepare("SELECT id FROM reports WHERE student_id = ? LIMIT 1");
    $stmt->execute([$student_user_id]);
    if ($stmt->fetch()) {
        throw new Exception("Cannot delete student: Training reports exist.");
    }
    
    // 3. Check Attendance
    $stmt = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? LIMIT 1");
    $stmt->execute([$student_user_id]);
    if ($stmt->fetch()) {
        throw new Exception("Cannot delete student: Attendance records exist.");
    }
    
    // If no relations, proceed with deletion
    $pdo->beginTransaction();
    
    // Delete from students table first (Foreign Key constraint usually handles this or prevents it)
    $stmt = $pdo->prepare("DELETE FROM students WHERE user_id = ?");
    $stmt->execute([$student_user_id]);
    
    // Delete from users table
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$student_user_id]);
    
    $pdo->commit();
    header("Location: students.php?msg=Student deleted successfully");
    exit();
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header("Location: students.php?msg=" . urlencode($e->getMessage()));
    exit();
}
?>
