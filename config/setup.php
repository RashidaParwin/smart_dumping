<?php
// config/setup.php
// Setup script to initialize and seed the database

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'smart_dumping';
$charset = 'utf8mb4';

echo "<h3>Smart Dumping Spot Reporter - Database Setup</h3>";

try {
    // 1. Connect to MySQL without database select
    $pdo_init = new PDO("mysql:host=$host;charset=$charset", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Create DB
    $pdo_init->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database `$db` created or already exists.<br>";
    
    // Connect to specific DB
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // 2. Read and execute schema.sql
    $schemaFile = __DIR__ . '/../sql/schema.sql';
    if (!file_exists($schemaFile)) {
        die("Error: schema.sql file not found at " . $schemaFile);
    }
    
    $sql = file_get_contents($schemaFile);
    
    // PDO exec can run multiple queries if query buffering is enabled, which it is by default.
    $pdo->exec($sql);
    echo "Schema tables verified and initialized successfully.<br>";
    
    // 3. Seed Waste Categories
    $categories = [
        'Plastic Waste',
        'Household Waste',
        'Construction Waste',
        'Medical Waste',
        'Electronic Waste',
        'Industrial Waste',
        'Organic Waste',
        'Other'
    ];
    
    foreach ($categories as $cat) {
        $stmt = $pdo->prepare("SELECT id FROM waste_categories WHERE name = :name");
        $stmt->execute(['name' => $cat]);
        if (!$stmt->fetch()) {
            $pdo->prepare("INSERT INTO waste_categories (name) VALUES (:name)")->execute(['name' => $cat]);
        }
    }
    echo "Waste categories seeded.<br>";
    
    // 4. Seed Default Users and Roles
    $defaultUsers = [
        [
            'email' => 'admin@dumping.lk',
            'password' => 'Admin@123',
            'name' => 'Super Administrator',
            'role' => 'Super Administrator'
        ],
        [
            'email' => 'officer@dumping.lk',
            'password' => 'Officer@123',
            'name' => 'Environmental Officer',
            'role' => 'Environmental Officer'
        ],
        [
            'email' => 'citizen@dumping.lk',
            'password' => 'Citizen@123',
            'name' => 'Amara Silva (Citizen)',
            'role' => 'Citizen'
        ],
        [
            'email' => 'leader@dumping.lk',
            'password' => 'Leader@123',
            'name' => 'Ruwan Perera (Team Leader)',
            'role' => 'Cleanup Team Leader'
        ],
        [
            'email' => 'member@dumping.lk',
            'password' => 'Member@123',
            'name' => 'Kusal Mendis (Team Member)',
            'role' => 'Cleanup Team Member'
        ]
    ];
    
    foreach ($defaultUsers as $u) {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $u['email']]);
        $userRow = $stmt->fetch();
        
        if (!$userRow) {
            $hash = password_hash($u['password'], PASSWORD_BCRYPT);
            $stmtInsert = $pdo->prepare("INSERT INTO users (email, password_hash, name, is_active) VALUES (:email, :hash, :name, 1)");
            $stmtInsert->execute([
                'email' => $u['email'],
                'hash' => $hash,
                'name' => $u['name']
            ]);
            $userId = $pdo->lastInsertId();
            
            // Get role ID
            $stmtRole = $pdo->prepare("SELECT id FROM roles WHERE name = :name");
            $stmtRole->execute(['name' => $u['role']]);
            $roleId = $stmtRole->fetchColumn();
            
            if ($roleId) {
                $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)")->execute([
                    'uid' => $userId,
                    'rid' => $roleId
                ]);
            }
        }
    }
    echo "Default user accounts verified and seeded.<br>";
    
    // 5. Seed Cleanup Teams and Members
    // Fetch leader
    $stmtLeader = $pdo->prepare("SELECT id FROM users WHERE email = 'leader@dumping.lk'");
    $stmtLeader->execute();
    $leaderId = $stmtLeader->fetchColumn();
    
    // Fetch member
    $stmtMember = $pdo->prepare("SELECT id FROM users WHERE email = 'member@dumping.lk'");
    $stmtMember->execute();
    $memberId = $stmtMember->fetchColumn();
    
    if ($leaderId && $memberId) {
        // Check if team exists
        $stmtTeamCheck = $pdo->prepare("SELECT id FROM cleanup_teams WHERE name = 'Colombo Central Cleaners'");
        $stmtTeamCheck->execute();
        $teamRow = $stmtTeamCheck->fetch();
        
        if (!$teamRow) {
            $stmtTeam = $pdo->prepare("INSERT INTO cleanup_teams (name, leader_id, contact_number, vehicle_number, address) VALUES (:name, :leader, :contact, :vehicle, :address)");
            $stmtTeam->execute([
                'name' => 'Colombo Central Cleaners',
                'leader' => $leaderId,
                'contact' => '+94771234567',
                'vehicle' => 'WP CAD-4567',
                'address' => '12, D. R. Wijewardena Mawatha, Colombo 10'
            ]);
            $teamId = $pdo->lastInsertId();
            
            // Add member to team_members
            $stmtMem = $pdo->prepare("INSERT INTO team_members (team_id, user_id, nic, contact_number, address) VALUES (:tid, :uid, :nic, :contact, :address)");
            $stmtMem->execute([
                'tid' => $teamId,
                'uid' => $memberId,
                'nic' => '199512345678',
                'contact' => '+94778901234',
                'address' => '45, Galle Road, Colombo 03'
            ]);
        }
    }
    echo "Default cleanup team and team member association seeded.<br>";
    
    // 6. Seed Site Settings
    $stmtSettingsCheck = $pdo->prepare("SELECT COUNT(*) FROM settings");
    $stmtSettingsCheck->execute();
    if ($stmtSettingsCheck->fetchColumn() == 0) {
        $stmtSettings = $pdo->prepare("INSERT INTO settings (site_name, logo_path, contact_info, email_settings, map_settings) VALUES (:name, :logo, :contact, :email, :map)");
        $stmtSettings->execute([
            'name' => 'Sri Lanka Environmental Protection Portal',
            'logo' => 'assets/images/logo.png',
            'contact' => json_encode([
                'phone' => '+94112345678',
                'email' => 'support@dumping.lk',
                'address' => 'Central Environmental Authority, Parisara Piyasa, Battaramulla, Sri Lanka.'
            ]),
            'email' => json_encode([
                'smtp_host' => 'smtp.dumping.lk',
                'smtp_port' => 587,
                'smtp_user' => 'notifications@dumping.lk'
            ]),
            'map' => json_encode([
                'default_lat' => 6.927179,
                'default_lng' => 79.861244,
                'default_zoom' => 12
            ])
        ]);
    }
    echo "Site settings seeded.<br>";
    
    // 7. Seed Articles (Environmental Awareness Section)
    $articles = [
        [
            'title' => 'Understanding Waste Management in Sri Lanka',
            'content' => 'Municipal solid waste management has become a critical environmental challenge in Sri Lanka. High urbanization, changes in consumer habits, and population growth contribute to rising dumping volumes. Proper segregation of organic, plastic, and electronic waste at the household level is key to minimizing landfill burdens and safeguarding natural ecosystems like the Kelani River.',
            'language' => 'en',
            'published_at' => date('Y-m-d')
        ],
        [
            'title' => 'The Hazard of Illegal Dumping Sites',
            'content' => 'Illegal garbage dumping creates breeding grounds for disease vectors like dengue-carrying mosquitoes, contaminates groundwater supplies, and clogs urban drainage networks, leading to flash floods. Citizens must play an active role by reporting these sites through the Environmental Monitoring Portal to enable swift cleanup operations.',
            'language' => 'en',
            'published_at' => date('Y-m-d')
        ],
        [
            'title' => 'ප්ලාස්ටික් ප්‍රතිචක්‍රීකරණය සහ එහි වැදගත්කම',
            'content' => 'ශ්‍රී ලංකාව තුළ ප්ලාස්ටික් භාවිතය දිනෙන් දින ඉහළ යමින් පවතී. නිසි ලෙස බැහැර නොකරන ප්ලාස්ටික් අපද්‍රව්‍ය පරිසර පද්ධතියට විශාල හානියක් සිදු කරයි. නිවස තුළදීම ප්ලාස්ටික් වෙන් කර ප්‍රතිචක්‍රීකරණය සඳහා ලබා දීමෙන් අපට මතු පරපුර උදෙසා සුන්දර ශ්‍රී ලංකාවක් ඉතිරි කළ හැකිය.',
            'language' => 'si',
            'published_at' => date('Y-m-d')
        ]
    ];
    
    foreach ($articles as $art) {
        $stmtArtCheck = $pdo->prepare("SELECT id FROM articles WHERE title = :title");
        $stmtArtCheck->execute(['title' => $art['title']]);
        if (!$stmtArtCheck->fetch()) {
            $stmtArt = $pdo->prepare("INSERT INTO articles (title, content, language, published_at) VALUES (:title, :content, :lang, :pub)");
            $stmtArt->execute([
                'title' => $art['title'],
                'content' => $art['content'],
                'lang' => $art['language'],
                'pub' => $art['published_at']
            ]);
        }
    }
    echo "Environmental awareness articles seeded.<br>";

    // 8. Seed Mock Complaints for Testing
    $citizenId = $pdo->query("SELECT id FROM users WHERE email = 'citizen@dumping.lk'")->fetchColumn();
    $plasticCatId = $pdo->query("SELECT id FROM waste_categories WHERE name = 'Plastic Waste'")->fetchColumn();
    $organicCatId = $pdo->query("SELECT id FROM waste_categories WHERE name = 'Organic Waste'")->fetchColumn();
    $medicalCatId = $pdo->query("SELECT id FROM waste_categories WHERE name = 'Medical Waste'")->fetchColumn();

    if ($citizenId) {
        $mockComplaints = [
            [
                'complaint_number' => 'CMP' . date('Ymd') . '0001',
                'user_id' => $citizenId,
                'title' => 'Plastic Bottles Accumulation near Viharamahadevi Park',
                'description' => 'A large pile of plastic bottles and food containers has been dumped at the edge of the park fence. It is attracts stray dogs and blocks the sidewalk.',
                'waste_category_id' => $plasticCatId,
                'address' => 'Viharamahadevi Park, Colombo 07',
                'latitude' => 6.9128,
                'longitude' => 79.8612,
                'status' => 'Pending',
                'priority' => 'Medium'
            ],
            [
                'complaint_number' => 'CMP' . date('Ymd') . '0002',
                'user_id' => $citizenId,
                'title' => 'Organic and Commercial Waste Dumped near School Road',
                'description' => 'Rotting organic waste dumped right next to the school gate. Severe bad smell and high risk of dengue. Needs immediate clean up.',
                'waste_category_id' => $organicCatId,
                'address' => 'School Road, Kandy',
                'latitude' => 7.2906,
                'longitude' => 80.6337,
                'status' => 'Verified',
                'priority' => 'High'
            ],
            [
                'complaint_number' => 'CMP' . date('Ymd') . '0003',
                'user_id' => $citizenId,
                'title' => 'Medical Waste Dumped near Local Hospital Entrance',
                'description' => 'Syringes, bandages, and expired medicine boxes dumped in a corner. Very critical biological hazard, close to children and public walk areas.',
                'waste_category_id' => $medicalCatId,
                'address' => 'Karapitiya Hospital Area, Galle',
                'latitude' => 6.0645,
                'longitude' => 80.2248,
                'status' => 'Completed',
                'priority' => 'Critical'
            ]
        ];

        foreach ($mockComplaints as $cmp) {
            $stmtCmpCheck = $pdo->prepare("SELECT id FROM complaints WHERE complaint_number = :num");
            $stmtCmpCheck->execute(['num' => $cmp['complaint_number']]);
            if (!$stmtCmpCheck->fetch()) {
                $stmtCmp = $pdo->prepare("INSERT INTO complaints (complaint_number, user_id, title, description, waste_category_id, address, latitude, longitude, status, priority) VALUES (:num, :uid, :title, :desc, :cat_id, :addr, :lat, :lng, :status, :priority)");
                $stmtCmp->execute([
                    'num' => $cmp['complaint_number'],
                    'uid' => $cmp['user_id'],
                    'title' => $cmp['title'],
                    'desc' => $cmp['description'],
                    'cat_id' => $cmp['waste_category_id'],
                    'addr' => $cmp['address'],
                    'lat' => $cmp['latitude'],
                    'lng' => $cmp['longitude'],
                    'status' => $cmp['status'],
                    'priority' => $cmp['priority']
                ]);
                $complaintId = $pdo->lastInsertId();

                // Add mock image before cleanup
                $stmtImg = $pdo->prepare("INSERT INTO complaint_images (complaint_id, image_path) VALUES (:cid, :path)");
                $stmtImg->execute([
                    'cid' => $complaintId,
                    'path' => 'complaints/mock_dumping.jpg'
                ]);

                // Create folder directories for files
                $uDir = __DIR__ . '/../uploads/complaints/';
                if (!is_dir($uDir)) {
                    mkdir($uDir, 0755, true);
                }
                $tDir = __DIR__ . '/../uploads/tasks/';
                if (!is_dir($tDir)) {
                    mkdir($tDir, 0755, true);
                }
                $pDir = __DIR__ . '/../uploads/profiles/';
                if (!is_dir($pDir)) {
                    mkdir($pDir, 0755, true);
                }

                // If completed, add mock feedback, tasks and verification
                if ($cmp['status'] === 'Completed') {
                    // Create task
                    $teamId = $pdo->query("SELECT id FROM cleanup_teams LIMIT 1")->fetchColumn();
                    if ($teamId) {
                        $pdo->prepare("INSERT INTO tasks (complaint_id, team_id, assigned_by, priority, status) VALUES (:cid, :tid, 2, :priority, 'Completed')")->execute([
                            'cid' => $complaintId,
                            'tid' => $teamId,
                            'priority' => $cmp['priority']
                        ]);
                        $taskId = $pdo->lastInsertId();
                        
                        // Add progress
                        $pdo->prepare("INSERT INTO task_progress (task_id, progress_percent, progress_note) VALUES (:tid, 100, 'Cleanup completed. All garbage collected and site disinfected.')")->execute(['tid' => $taskId]);
                        
                        // Add after image
                $pdo->prepare("INSERT INTO task_images (task_id, image_path) VALUES (:tid, :path)")->execute([
                    'tid' => $taskId,
                    'path' => 'tasks/mock_clean.jpg'
                ]);
                    }

                    // Create verification
                    $pdo->prepare("INSERT INTO officer_verifications (complaint_id, officer_id, verification_date, remarks) VALUES (:cid, 2, :vdate, 'Verified onsite biological hazard and verified cleanup crew assignees.')")->execute([
                        'cid' => $complaintId,
                        'vdate' => date('Y-m-d')
                    ]);

                    // Add feedback
                    $pdo->prepare("INSERT INTO feedback (complaint_id, user_id, rating, comment) VALUES (:cid, :uid, 5, 'Excellent cleanup! Very quick response and clean area now.')")->execute([
                        'cid' => $complaintId,
                        'uid' => $citizenId
                    ]);
                }
            }
        }
        echo "Mock testing complaints seeded successfully.<br>";
    }

    echo "<br><b style='color:green;'>Setup Complete! You can now log in using default user credentials.</b>";

} catch (PDOException $e) {
    die("Setup Error: " . $e->getMessage());
}
?>
