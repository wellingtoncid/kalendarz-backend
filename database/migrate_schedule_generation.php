<?php
require_once __DIR__ . '/../vendor/autoload.php';
use Kalendarz\Core\Database;

echo "=== Schedule Generation Migration ===\n\n";

$db = Database::getConnection();

// 1. schedule_groups
echo "1. Creating schedule_groups table...\n";
$db->exec("CREATE TABLE IF NOT EXISTS schedule_groups (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    ministry_id INT NOT NULL,
    frequency VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    generation_rules JSON,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ministry_id) REFERENCES ministries(id),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "   ✓ schedule_groups created\n";

// 2. schedules.schedule_group_id
echo "2. Adding schedule_group_id to schedules...\n";
try {
    $db->exec("ALTER TABLE schedules ADD COLUMN schedule_group_id INT NULL AFTER id");
    $db->exec("ALTER TABLE schedules ADD CONSTRAINT fk_schedule_group FOREIGN KEY (schedule_group_id) REFERENCES schedule_groups(id) ON DELETE SET NULL");
    echo "   ✓ schedule_group_id added\n";
} catch (Exception $e) {
    echo "   ℹ Already exists\n";
}

// 3. availability_requests
echo "3. Creating availability_requests table...\n";
$db->exec("CREATE TABLE IF NOT EXISTS availability_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    ministry_id INT NOT NULL,
    schedule_group_id INT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    expires_at DATETIME NULL,
    status ENUM('active', 'expired', 'closed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ministry_id) REFERENCES ministries(id),
    FOREIGN KEY (schedule_group_id) REFERENCES schedule_groups(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "   ✓ availability_requests created\n";

// 4. availability_responses
echo "4. Creating availability_responses table...\n";
$db->exec("CREATE TABLE IF NOT EXISTS availability_responses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    availability_request_id INT NOT NULL,
    volunteer_id INT NOT NULL,
    event_date DATE NOT NULL,
    status ENUM('available', 'unavailable', 'maybe') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_request_volunteer_date (availability_request_id, volunteer_id, event_date),
    FOREIGN KEY (availability_request_id) REFERENCES availability_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (volunteer_id) REFERENCES volunteers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "   ✓ availability_responses created\n";

// 5. schedules.end_time
echo "5. Adding end_time to schedules...\n";
try {
    $db->exec("ALTER TABLE schedules ADD COLUMN end_time TIME NULL AFTER event_time");
    echo "   ✓ end_time added\n";
} catch (Exception $e) {
    echo "   ℹ Already exists\n";
}

// 6. schedule_roles (per-group custom roles)
echo "6. Creating schedule_roles table...\n";
$db->exec("CREATE TABLE IF NOT EXISTS schedule_roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    schedule_group_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    skill_keyword VARCHAR(100) NULL,
    max_people INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (schedule_group_id) REFERENCES schedule_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "   ✓ schedule_roles created\n";

// 7. schedule_assignments.schedule_role_id
echo "7. Adding schedule_role_id to schedule_assignments...\n";
try {
    $db->exec("ALTER TABLE schedule_assignments ADD COLUMN schedule_role_id INT NULL AFTER role_id");
    $db->exec("ALTER TABLE schedule_assignments ADD CONSTRAINT fk_schedule_role FOREIGN KEY (schedule_role_id) REFERENCES schedule_roles(id) ON DELETE SET NULL");
    echo "   ✓ schedule_role_id added\n";
} catch (Exception $e) {
    echo "   ℹ Already exists\n";
}

// 8. Make role_id nullable
echo "8. Making role_id nullable...\n";
try {
    $db->exec("ALTER TABLE schedule_assignments MODIFY COLUMN role_id INT NULL");
    echo "   ✓ role_id is now nullable\n";
} catch (Exception $e) {
    echo "   ℹ Already nullable\n";
}

echo "\n✅ Migration completed!\n";
