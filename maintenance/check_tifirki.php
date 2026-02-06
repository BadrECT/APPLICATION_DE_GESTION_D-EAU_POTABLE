<?php
require_once 'config/db.php';

// 1. Get Douar ID for Tifirki
$stmt = $pdo->prepare("SELECT id, name_ar FROM douars WHERE name_ar LIKE '%تفركي%'");
$stmt->execute();
$douar = $stmt->fetch();

if (!$douar) {
    die("Error: Douar 'Tifirki' not found in database.");
}

echo "Checking Douar: " . $douar['name_ar'] . " (ID: " . $douar['id'] . ")\n";
echo "---------------------------------------------------\n";

// 2. Fetch current subscribers in DB
$currentSubs = $pdo->prepare("SELECT id, full_name_ar FROM subscribers WHERE douar_id = ?");
$currentSubs->execute([$douar['id']]);
$dbSubscribers = $currentSubs->fetchAll(PDO::FETCH_ASSOC);

// Normalize helper
function normalize($str) {
    $str = str_replace(['أ', 'إ', 'آ'], 'ا', $str);
    $str = str_replace('ة', 'ه', $str);
    $str = str_replace('ى', 'ي', $str);
    $str = str_replace(['ک', 'ك'], 'ك', $str);
    $str = preg_replace('/\s+/', ' ', $str);
    return trim($str);
}

// 3. User Provided List
$userList = [
    "ابريلو احمد",
    "محمد بكريم بن المختار",
    "بوسعيد بكريم",
    "اوبريم محمد",
    "بيوسف ابراهيم",
    "بيوسف محمد",
    "بيوسف حسن",
    "الحسين بكريم",
    "محمد بكريم المقدم 1",
    "محمد بكريم المقدم 2",
    "بكريم سعيد",
    "بوكريم الحاج احمد",
    "بكريم علي بن المختار",
    "ابريلو العربي",
    "ابريلو علي",
    "ابريلو عبد الرحيم",
    "عنيية عمر",
    "ابريلو حسن",
    "ابريلو عمر",
    "ابريلو حميد",
    "بكريم براهيم",
    "بكريم محمد بن سي عمر",
    "مسجد تفركي",
    "مدرسة تفركي",
    "بكريم حسن بن المختار"
];

$foundIds = [];
$missing = [];
$foundList = [];

foreach ($userList as $targetName) {
    $isFound = false;
    $bestMatch = "";
    $normTarget = normalize($targetName);

    foreach ($dbSubscribers as $dbSub) {
        $normDb = normalize($dbSub['full_name_ar']);
        
        if ($normDb === $normTarget || mb_strpos($normDb, $normTarget) !== false || mb_strpos($normTarget, $normDb) !== false) {
            $isFound = true;
            $bestMatch = $dbSub['full_name_ar'];
            $foundIds[] = $dbSub['id'];
            break; 
        }
    }

    if ($isFound) {
        $foundList[] = "✅ '$targetName' found as '$bestMatch'";
    } else {
        $missing[] = "❌ '$targetName' NOT FOUND";
    }
}

// Check for extras in DB
$extras = [];
foreach ($dbSubscribers as $dbSub) {
    if (!in_array($dbSub['id'], $foundIds)) {
        $extras[] = $dbSub['full_name_ar'];
    }
}

// OUTPUT REPORT
echo "--- ANALYSIS REPORT ---\n";
echo "Total in User List: " . count($userList) . "\n";
echo "Total in Database: " . count($dbSubscribers) . "\n\n";

echo "--- MISSING (TO ADD) ---\n";
if (empty($missing)) {
    echo "None. All names in your list exist in DB.\n";
} else {
    foreach ($missing as $m) echo $m . "\n";
}

echo "\n--- EXTRA IN DB (NOT IN YOUR LIST) ---\n";
if (empty($extras)) {
    echo "None.\n";
} else {
    foreach ($extras as $e) echo "❓ Extra in DB: $e\n";
}

echo "\n--- MATCHED DETAILS ---\n";
foreach ($foundList as $f) echo $f . "\n";
?>
