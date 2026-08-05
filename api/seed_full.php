<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

try {
    $db = get_db_connection();
    echo "Starting full database seeding...\n";

    // Disable foreign keys to truncate safely
    $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $tables = ['submissions', 'assignments', 'questions', 'quizzes', 'lessons', 'modules', 'payments', 'students', 'parents', 'courses', 'users', 'messages', 'notifications'];
    foreach ($tables as $table) {
        $db->exec("TRUNCATE TABLE `$table`;");
        echo "Truncated table: $table\n";
    }
    $db->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // Helper to insert user
    function insert_user($db, $username, $email, $password, $role, $created_at = null) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        if ($created_at) {
            $stmt = $db->prepare("INSERT INTO users (username, email, password, role, is_active, created_at) VALUES (?, ?, ?, ?, 1, ?)");
            $stmt->execute([$username, $email, $hashed, $role, $created_at]);
        } else {
            $stmt = $db->prepare("INSERT INTO users (username, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
            $stmt->execute([$username, $email, $hashed, $role]);
        }
        return $db->lastInsertId();
    }

    // 1. Seed Users
    // Admin
    $admin_id = insert_user($db, 'Admin User', 'admin@kidsintech.school', '123456', 'admin');
    echo "Seeded Admin: admin@kidsintech.school (ID: $admin_id)\n";

    // Instructors
    $inst1_id = insert_user($db, 'Sarah Aliyu', 'instructor@kidsintech.school', '123456', 'instructor');
    $inst2_id = insert_user($db, 'Mustapha Lawal', 'mustapha@kidsintech.school', '123456', 'instructor');
    echo "Seeded Instructors (IDs: $inst1_id, $inst2_id)\n";

    // Parent
    $parent_user_id = insert_user($db, 'Fatima Hassan', 'parent@kidsintech.school', '123456', 'parent');
    $stmt = $db->prepare("INSERT INTO parents (user_id) VALUES (?)");
    $stmt->execute([$parent_user_id]);
    $parent_id = $db->lastInsertId();
    echo "Seeded Parent (ID: $parent_id)\n";

    // Students (User accounts with historical creation dates)
    $stud1_user_id = insert_user($db, 'KIT/26/001', 'student@kidsintech.school', '123456', 'student', '2026-03-10 10:00:00');
    $stud2_user_id = insert_user($db, 'KIT/26/002', 'student2@kidsintech.school', '123456', 'student', '2026-05-15 11:30:00');
    $stud3_user_id = insert_user($db, 'KIT/26/003', 'student3@kidsintech.school', '123456', 'student', '2026-06-18 10:00:00');

    // Students profiles
    $stmt = $db->prepare("INSERT INTO students (parent_id, user_id, name, age, programme_track) VALUES (?, ?, ?, ?, ?)");
    
    $stmt->execute([$parent_id, $stud1_user_id, 'Liam Hassan', 12, 'Scratch']);
    $student1_id = $db->lastInsertId();
    
    $stmt->execute([$parent_id, $stud2_user_id, 'Aisha Hassan', 9, 'Python']);
    $student2_id = $db->lastInsertId();

    $stmt->execute([$parent_id, $stud3_user_id, 'Mustapha Lawal Jr.', 14, 'Robotics']);
    $student3_id = $db->lastInsertId();

    echo "Seeded Students profiles (Liam: $student1_id, Aisha: $student2_id, Mustapha: $student3_id)\n";

    // 2. Seed Courses
    $stmt = $db->prepare("INSERT INTO courses (title, description, price, payment_type, instructor_id, is_published, thumbnail_url) VALUES (?, ?, ?, ?, ?, 1, ?)");
    
    $stmt->execute([
        'Robotics', 
        'Learn the fundamentals of hardware programming, building circuits, and controlling robots.', 
        20000.00, 
        'one_time', 
        $inst2_id,
        'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect width="100" height="100" fill="%234f46e5"/><text x="50" y="50" font-size="12" fill="white" text-anchor="middle" dominant-baseline="middle">Robotics</text></svg>'
    ]);
    $course1_id = $db->lastInsertId();

    $stmt->execute([
        'Scratch Programming', 
        'Visual block-based programming language for complete beginners. Create animations and interactive stories.', 
        15000.00, 
        'one_time', 
        $inst1_id,
        'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect width="100" height="100" fill="%2310b981"/><text x="50" y="50" font-size="12" fill="white" text-anchor="middle" dominant-baseline="middle">Scratch</text></svg>'
    ]);
    $course2_id = $db->lastInsertId();

    $stmt->execute([
        'Python Basics', 
        'Learn Python syntax, control structures, and build text-based mini-games. Perfect step up from block programming.', 
        25000.00, 
        'subscription', 
        $inst2_id,
        'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect width="100" height="100" fill="%233b82f6"/><text x="50" y="50" font-size="12" fill="white" text-anchor="middle" dominant-baseline="middle">Python</text></svg>'
    ]);
    $course3_id = $db->lastInsertId();

    echo "Seeded Courses (Robotics: $course1_id, Scratch: $course2_id, Python: $course3_id)\n";

    // 3. Seed Modules, Lessons, Quizzes, Questions, Assignments
    $module_stmt = $db->prepare("INSERT INTO modules (course_id, title, order_index) VALUES (?, ?, ?)");
    $lesson_stmt = $db->prepare("INSERT INTO lessons (module_id, title, content_type, youtube_url, body_content, order_index) VALUES (?, ?, ?, ?, ?, ?)");
    $quiz_stmt = $db->prepare("INSERT INTO quizzes (module_id, title) VALUES (?, ?)");
    $question_stmt = $db->prepare("INSERT INTO questions (quiz_id, question_text, question_type, correct_answer, options) VALUES (?, ?, 'mcq', ?, ?)");
    $assign_stmt = $db->prepare("INSERT INTO assignments (module_id, title, instructions, deadline) VALUES (?, ?, ?, ?)");

    // For Course 1: Robotics
    $module_stmt->execute([$course1_id, 'Introduction to Robotics', 0]);
    $mod1_id = $db->lastInsertId();
    
    $lesson_stmt->execute([$mod1_id, 'What is a Robot?', 'text', null, 'A robot is an autonomous machine capable of carrying out a complex series of actions automatically. In this lesson, we explore the definition and history of robots.', 0]);
    $lesson_stmt->execute([$mod1_id, 'Microcontrollers Explained', 'video', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'An introduction to microcontrollers like Arduino and Raspberry Pi. Watch the video to learn more.', 1]);

    $quiz_stmt->execute([$mod1_id, 'Robotics Basics Quiz']);
    $quiz1_id = $db->lastInsertId();
    $question_stmt->execute([$quiz1_id, 'Which of the following is an input device?', 'Sensor', json_encode(['Sensor', 'LED', 'Motor', 'Speaker'])]);
    $question_stmt->execute([$quiz1_id, 'What does a microcontroller act as in a robot?', 'Brain', json_encode(['Brain', 'Battery', 'Skeleton', 'Muscle'])]);

    $assign_stmt->execute([$mod1_id, 'First Robotics Build Blueprint', 'Draw a block diagram of your first robot identifying sensors, actuator, and microcontroller.', date('Y-m-d H:i:s', strtotime('+7 days'))]);
    $assign1_id = $db->lastInsertId();

    // For Course 2: Scratch Programming
    $module_stmt->execute([$course2_id, 'Scratch Interface & Commands', 0]);
    $mod2_id = $db->lastInsertId();

    $lesson_stmt->execute([$mod2_id, 'Navigating the Workspace', 'text', null, 'In this lesson, we will get familiar with the Scratch canvas, sprite library, block palette, and scripts area.', 0]);
    $lesson_stmt->execute([$mod2_id, 'Saying Hello! Sprite Motion', 'text', null, 'Use the motion and looks blocks to make your sprite walk and say hello.', 1]);

    $quiz_stmt->execute([$mod2_id, 'Scratch Interface Quiz']);
    $quiz2_id = $db->lastInsertId();
    $question_stmt->execute([$quiz2_id, 'Which color blocks control sprite motion?', 'Blue', json_encode(['Blue', 'Orange', 'Purple', 'Green'])]);
    $question_stmt->execute([$quiz2_id, 'What is the default sprite in Scratch?', 'Cat', json_encode(['Cat', 'Dog', 'Gobbo', 'Giga'])]);

    // For Course 3: Python Basics
    $module_stmt->execute([$course3_id, 'Python Syntax and Variables', 0]);
    $mod3_id = $db->lastInsertId();

    $lesson_stmt->execute([$mod3_id, 'Printing and Comments', 'text', null, 'Learn how to display text using the print() function and document your code using comments.', 0]);

    echo "Seeded Modules, Lessons, Quizzes, Questions, and Assignments.\n";

    // 4. Seed Submissions
    $sub_stmt = $db->prepare("INSERT INTO submissions (assignment_id, student_id, submission_type, content, feedback, grade) VALUES (?, ?, ?, ?, ?, ?)");
    $sub_stmt->execute([$assign1_id, $student1_id, 'text', 'Here is my submission: I have mapped out an ultrasonic sensor as input, an Arduino Uno as brain, and two DC motors as outputs.', 'Excellent block diagram design. Well labeled.', 'A+']);
    $sub_stmt->execute([$assign1_id, $student2_id, 'text', 'My robot plan has a light sensor, microcontroller, and LED lights.', 'Good, but please include labels for the motors/actuators.', 'B']);
    echo "Seeded Submissions.\n";

    // 5. Seed Payments
    $pay_stmt = $db->prepare("INSERT INTO payments (parent_id, student_id, amount, payment_type, status, paystack_ref, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    // Generate payments over last 6 months (Jan to Jun)
    $months = [
        '01' => 'Jan',
        '02' => 'Feb',
        '03' => 'Mar',
        '04' => 'Apr',
        '05' => 'May',
        '06' => 'Jun'
    ];

    $refs_count = 0;
    foreach ($months as $m_num => $m_name) {
        $year = '2026';
        // Subscriptions
        for ($i = 0; $i < 4; $i++) {
            $refs_count++;
            $day = str_pad(rand(1, 28), 2, '0', STR_PAD_LEFT);
            $pay_stmt->execute([
                $parent_id, 
                rand(1, 3), 
                15000.00, 
                'subscription', 
                'paid', 
                'PAY_SUB_' . $m_name . '_' . $refs_count,
                "$year-$m_num-$day 10:00:00"
            ]);
        }
        
        // One time
        for ($i = 0; $i < 2; $i++) {
            $refs_count++;
            $day = str_pad(rand(1, 28), 2, '0', STR_PAD_LEFT);
            $pay_stmt->execute([
                $parent_id, 
                rand(1, 3), 
                20000.00, 
                'one_time', 
                'paid', 
                'PAY_ONE_' . $m_name . '_' . $refs_count,
                "$year-$m_num-$day 12:30:00"
            ]);
        }
    }

    echo "Seeded " . $refs_count . " Payments across Jan - Jun.\n";

    // 6. Seed messages and notifications
    $msg_stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read, created_at) VALUES (?, ?, ?, ?, ?)");
    $msg_stmt->execute([$parent_user_id, $admin_id, 'Hello Admin, I just paid for Liam\'s new course.', 1, '2026-06-15 09:00:00']);
    $msg_stmt->execute([$admin_id, $parent_user_id, 'Thanks Mrs Hassan. His enrollment is now active.', 1, '2026-06-15 10:15:00']);
    $msg_stmt->execute([$inst1_id, $stud1_user_id, 'Liam, make sure you complete your Scratch project.', 0, '2026-06-18 08:00:00']);
    
    $notif_stmt = $db->prepare("INSERT INTO notifications (user_id, message, is_read) VALUES (?, ?, 0)");
    $notif_stmt->execute([$parent_user_id, 'Payment of 15000 NGN processed successfully.']);
    $notif_stmt->execute([$admin_id, 'New student enrollment: Liam Hassan in Scratch.']);

    echo "Seeded Messages and Notifications.\n";
    echo "Full database seeding completed successfully!\n";

} catch (Exception $e) {
    echo "Seeding failed: " . $e->getMessage() . "\n";
    exit(1);
}
