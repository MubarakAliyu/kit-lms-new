<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

try {
    $db = get_db_connection();
    echo "Seeding database 'api_db'...\n";

    // Disable foreign keys to truncate safely
    $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $db->exec("TRUNCATE TABLE students;");
    $db->exec("TRUNCATE TABLE parents;");
    $db->exec("TRUNCATE TABLE users;");
    $db->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "Cleared existing user/student/parent records.\n";

    // Helper to insert a user
    function insert_user($db, $username, $email, $password, $role) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (username, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute([$username, $email, $hashed, $role]);
        return $db->lastInsertId();
    }

    // 1. Seed Admin
    $admin_id = insert_user($db, 'Admin User', 'admin@kidsintech.school', 'KIT@admin2025', 'admin');
    echo "Seeded Admin User (ID: $admin_id)\n";

    // 2. Seed Instructor
    $instructor_id = insert_user($db, 'Sarah Aliyu', 'instructor@kidsintech.school', 'KIT@teach2025', 'instructor');
    echo "Seeded Instructor (ID: $instructor_id)\n";

    // 3. Seed Parent
    $parent_user_id = insert_user($db, 'Mrs. Fatima Hassan', 'parent@kidsintech.school', 'KIT@parent2025', 'parent');
    $stmt = $db->prepare("INSERT INTO parents (user_id) VALUES (?)");
    $stmt->execute([$parent_user_id]);
    $parent_id = $db->lastInsertId();
    echo "Seeded Parent (User ID: $parent_user_id, Parent ID: $parent_id)\n";

    // 4. Seed Student (Liam Hassan)
    $student_user_id = insert_user($db, 'KIT/26/001', 'student@kidsintech.school', 'KIT@learn2025', 'student');
    $stmt = $db->prepare("INSERT INTO students (parent_id, user_id, name, age, programme_track) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$parent_id, $student_user_id, 'Liam Hassan', 12, 'Scratch']);
    $student_id = $db->lastInsertId();
    echo "Seeded Student (User ID: $student_user_id, Student ID: $student_id, Username: KIT/26/001)\n";

    // 5. Seed Force-Reset Demo Student (Amina)
    $amina_user_id = insert_user($db, 'Amina', 'amina@gmail.com', 'default1234', 'student');
    $stmt = $db->prepare("INSERT INTO students (parent_id, user_id, name, age, programme_track) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$parent_id, $amina_user_id, 'Aisha Hassan', 9, 'Python']);
    $amina_student_id = $db->lastInsertId();
    echo "Seeded Force-Reset Demo Student (User ID: $amina_user_id, Student ID: $amina_student_id, Email: amina@gmail.com)\n";

    echo "Database seeding completed successfully!\n";

} catch (PDOException $e) {
    echo "Seeding failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>
