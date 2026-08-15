<?php
// fix_passwords.php - Diagnostic and fix script for login issues
// Run this in your browser: http://localhost/smart_dumping/fix_passwords.php

require_once __DIR__ . '/config/db.php';

echo "<h2>🔍 Smart Dumping - Login Diagnostic & Fix</h2>";
echo "<hr>";

// Step 1: Check if users exist
echo "<h3>Step 1: Checking users table...</h3>";
$stmt = $pdo->query("SELECT id, email, password_hash, name, is_active FROM users");
$users = $stmt->fetchAll();

if (empty($users)) {
    echo "<p style='color:red;font-weight:bold;'>❌ No users found in the database! The users table is empty.</p>";
    echo "<p>This means the database was likely recreated from schema.sql which doesn't include user data.</p>";
    echo "<p style='color:blue;'>🔧 Running setup to re-seed users...</p>";
    
    // We'll re-seed below
} else {
    echo "<p style='color:green;'>✅ Found " . count($users) . " users in the database.</p>";
    echo "<table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse;'>";
    echo "<tr><th>ID</th><th>Email</th><th>Name</th><th>Active</th><th>Hash Prefix</th><th>Hash Length</th></tr>";
    foreach ($users as $u) {
        $hashPrefix = substr($u['password_hash'], 0, 10) . '...';
        $hashLen = strlen($u['password_hash']);
        $activeIcon = $u['is_active'] ? '✅' : '❌';
        echo "<tr><td>{$u['id']}</td><td>{$u['email']}</td><td>{$u['name']}</td><td>{$activeIcon}</td><td><code>{$hashPrefix}</code></td><td>{$hashLen}</td></tr>";
    }
    echo "</table>";
}

// Step 2: Check PHP version and password hashing
echo "<h3>Step 2: PHP Environment Check</h3>";
echo "<p><strong>PHP Version:</strong> " . PHP_VERSION . "</p>";
echo "<p><strong>PASSWORD_BCRYPT constant:</strong> " . PASSWORD_BCRYPT . "</p>";
echo "<p><strong>PASSWORD_DEFAULT algorithm:</strong> " . PASSWORD_DEFAULT . "</p>";

// Step 3: Test password hashing
echo "<h3>Step 3: Password Hash/Verify Test</h3>";
$testPassword = 'Admin@123';
$testHash = password_hash($testPassword, PASSWORD_BCRYPT);
echo "<p>Generated hash for 'Admin@123': <code>{$testHash}</code></p>";
$verifyResult = password_verify($testPassword, $testHash);
echo "<p>password_verify('Admin@123', newly_generated_hash): " . ($verifyResult ? '<span style="color:green;">✅ PASS</span>' : '<span style="color:red;">❌ FAIL</span>') . "</p>";

// Step 4: Test against existing hashes in DB
if (!empty($users)) {
    echo "<h3>Step 4: Testing known passwords against stored hashes</h3>";
    $knownPasswords = [
        'admin@dumping.lk'   => 'Admin@123',
        'officer@dumping.lk' => 'Officer@123',
        'citizen@dumping.lk' => 'Citizen@123',
        'leader@dumping.lk'  => 'Leader@123',
        'member@dumping.lk'  => 'Member@123',
    ];
    
    $failCount = 0;
    echo "<table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse;'>";
    echo "<tr><th>Email</th><th>Password</th><th>Verify Result</th></tr>";
    foreach ($users as $u) {
        $expectedPassword = $knownPasswords[$u['email']] ?? '(unknown)';
        if ($expectedPassword !== '(unknown)') {
            $result = password_verify($expectedPassword, $u['password_hash']);
            $icon = $result ? '<span style="color:green;">✅ PASS</span>' : '<span style="color:red;">❌ FAIL</span>';
            if (!$result) $failCount++;
        } else {
            $icon = '<span style="color:gray;">⚠️ Unknown password (user-registered account)</span>';
        }
        echo "<tr><td>{$u['email']}</td><td>{$expectedPassword}</td><td>{$icon}</td></tr>";
    }
    echo "</table>";
    
    if ($failCount > 0) {
        echo "<p style='color:red;font-weight:bold;'>⚠️ {$failCount} password(s) failed verification!</p>";
        echo "<p>The stored password hashes don't match the expected passwords.</p>";
        echo "<p>This can happen if:</p>";
        echo "<ul>";
        echo "<li>The database was imported from a dump generated on a different PHP version</li>";
        echo "<li>The passwords were changed manually in the database</li>";
        echo "<li>The hashes were corrupted or truncated during import</li>";
        echo "</ul>";
    }
}

// Step 5: Fix - Re-hash all default user passwords
echo "<hr>";
echo "<h3>🔧 Fix: Re-hash Default User Passwords</h3>";

$defaultUsers = [
    ['email' => 'admin@dumping.lk',   'password' => 'Admin@123',   'name' => 'Super Administrator',          'role' => 'Super Administrator'],
    ['email' => 'officer@dumping.lk', 'password' => 'Officer@123', 'name' => 'Environmental Officer',        'role' => 'Environmental Officer'],
    ['email' => 'citizen@dumping.lk', 'password' => 'Citizen@123', 'name' => 'Amara Silva (Citizen)',         'role' => 'Citizen'],
    ['email' => 'leader@dumping.lk',  'password' => 'Leader@123',  'name' => 'Ruwan Perera (Team Leader)',    'role' => 'Cleanup Team Leader'],
    ['email' => 'member@dumping.lk',  'password' => 'Member@123',  'name' => 'Kusal Mendis (Team Member)',    'role' => 'Cleanup Team Member'],
];

foreach ($defaultUsers as $u) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->execute(['email' => $u['email']]);
    $existing = $stmt->fetch();
    
    $newHash = password_hash($u['password'], PASSWORD_BCRYPT);
    
    if ($existing) {
        // Update password hash
        $stmtUpdate = $pdo->prepare("UPDATE users SET password_hash = :hash, is_active = 1 WHERE email = :email");
        $stmtUpdate->execute(['hash' => $newHash, 'email' => $u['email']]);
        echo "<p>✅ Updated password hash for <strong>{$u['email']}</strong></p>";
    } else {
        // Insert user
        $stmtInsert = $pdo->prepare("INSERT INTO users (email, password_hash, name, is_active) VALUES (:email, :hash, :name, 1)");
        $stmtInsert->execute(['email' => $u['email'], 'hash' => $newHash, 'name' => $u['name']]);
        $newUserId = $pdo->lastInsertId();
        
        // Assign role
        $stmtRole = $pdo->prepare("SELECT id FROM roles WHERE name = :name");
        $stmtRole->execute(['name' => $u['role']]);
        $roleId = $stmtRole->fetchColumn();
        
        if ($roleId) {
            $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)")->execute([
                'uid' => $newUserId,
                'rid' => $roleId
            ]);
        }
        echo "<p>✅ Created user <strong>{$u['email']}</strong> with role <strong>{$u['role']}</strong></p>";
    }
}

// Step 6: Verify fix
echo "<hr>";
echo "<h3>✅ Verification After Fix</h3>";
foreach ($defaultUsers as $u) {
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE email = :email");
    $stmt->execute(['email' => $u['email']]);
    $row = $stmt->fetch();
    if ($row) {
        $verified = password_verify($u['password'], $row['password_hash']);
        $icon = $verified ? '<span style="color:green;">✅ PASS</span>' : '<span style="color:red;">❌ STILL FAILING</span>';
        echo "<p>{$u['email']} → {$icon}</p>";
    }
}

echo "<hr>";
echo "<h3 style='color:green;'>🎉 Done! Try logging in now.</h3>";
echo "<p><strong>Default credentials:</strong></p>";
echo "<table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse;'>";
echo "<tr><th>Email</th><th>Password</th><th>Role</th></tr>";
foreach ($defaultUsers as $u) {
    echo "<tr><td>{$u['email']}</td><td>{$u['password']}</td><td>{$u['role']}</td></tr>";
}
echo "</table>";
echo "<br><p><a href='login.php' style='font-size:18px;'>→ Go to Login Page</a></p>";
?>
