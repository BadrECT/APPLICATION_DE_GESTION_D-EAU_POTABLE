<?php
require_once 'config/db.php';

// 1. Get Douar ID for Teznirin
$stmt = $pdo->prepare("SELECT id, name_ar FROM douars WHERE name_ar LIKE '%تزنيرين%' OR name_ar LIKE '%تزنرين%'");
$stmt->execute();
$douar = $stmt->fetch();

if (!$douar) {
    die("Error: Douar 'Teznirin' not found checking DB.");
}

echo "Checking Douar: " . $douar['name_ar'] . " (ID: " . $douar['id'] . ")\n";
echo "---------------------------------------------------\n";

// 2. Fetch current subscribers
$currentSubs = $pdo->prepare("SELECT id, full_name_ar FROM subscribers WHERE douar_id = ?");
$currentSubs->execute([$douar['id']]);
$dbSubscribers = $currentSubs->fetchAll(PDO::FETCH_ASSOC);

function normalize($str) {
    $str = str_replace(['أ', 'إ', 'آ'], 'ا', $str);
    $str = str_replace('ة', 'ه', $str);
    $str = str_replace('ى', 'ي', $str);
    $str = trim($str);
    return $str;
}

// 3. User List
$userList = [
    "ايت مبارك ابراهيم 1",
    "ايت مبارك ابراهيم 2",
    "ايت مبارك ابراهيم 3",
    "ايت مبارك حسن",
    "ايت مبارك حسن ايت عمر",
    "المباركي الطيب",
    "ايت مبارك عبد الرحمان",
    "ايت مبارك عمر",
    "ايت مبارك عزيز",
    "ايت مبارك سعيد",
    "المباركي المختار",
    "المباركي براهيم 1",
    "المباركي براهيم 2",
    "المباركي الحسين بن محمد",
    "المباركي عمر بن حمد",
    "المباركي حسن بن حمد",
    "المباركي محمد 1",
    "المباركي محمد 2",
    "المباركي سعيد 1",
    "المباركي سعيد 2",
    "المباركي الحسن",
    "ايت مبارك بحسين 1",
    "ايت مبارك بحسين 2",
    "ايت مبارك علي بن لحسين",
    "ايت مبارك اسماعيل",
    "اوفقير حسن",
    "ايت مبارك محمد بن حماد",
    "المباركي جمال",
    "المباركي رضوان",
    "ايت مبارک عمر بن علي",
    "ايت مبارک حمد بن الحاج 1",
    "ايت مبارک حمد بن الحاج 2",
    "ايت مبارك سي محمد بن الحاج",
    "ايت مبارک عبد الرحمان",
    "المباركي ابراهيم لامين",
    "المباركي عمر الأمين",
    "المباركي الحسين الأمين",
    "المباركي الحسن بن مالك",
    "المباركي سعيد بن محمد",
    "المباركي حسن الامين",
    "المباركي الحسين الرومي",
    "المباركي العربي بن بوجمعة",
    "اوفقير براهيم",
    "اوفقير محمد",
    "المباركي ادريس بن لامين",
    "المباركي علي بن براهيم",
    "المباركي براهيم بن حمد",
    "ايت مبارك عبد الله",
    "تزمرين بحسين",
    "تزمرين محمد",
    "تزمرين العربي بن محمد",
    "اوفقير الحسين",
    "ايت مبارك لحسن بن لحاج",
    "المباركي عبد الرحمن بن براهيم",
    "المباركي عمر بن براهيم 1",
    "المباركي حسن بن براهيم",
    "المباركي رضوان", // Note: Appeared twice in user list (29 and 58).
    "المباركي عادل",
    "مسجد تزنيرين", // Simplified "ساكنة تزنيرين، مسجد"
    "مدرسة تزنيرين"
];

$foundIds = [];
$missing = [];
$foundList = [];

// Track duplicate occurrences in user list
$nameCounts = array_count_values(array_map('normalize', $userList));

// Track DB usage to handle strict one-to-one mapping if needed? 
// For now simple check.

foreach ($userList as $targetName) {
    $isFound = false;
    $bestMatch = "";
    $normTarget = normalize($targetName);
    
    foreach ($dbSubscribers as $dbSub) {
        $normDb = normalize($dbSub['full_name_ar']);
        
        // Exact match or contains
        if ($normDb === $normTarget || mb_strpos($normDb, $normTarget) !== false) {
             // Avoid claiming the same DB ID multiple times if possible, 
             // but user might have duplicates in DB too.
             if (in_array($dbSub['id'], $foundIds)) {
                 // Already used this DB subscriber for another entry?
                 // If the name is exactly the same, it's fine (e.g. 2 subscribers with same name).
             }
             
             $isFound = true;
             $bestMatch = $dbSub['full_name_ar'];
             $foundIds[] = $dbSub['id']; // mark as found
             break;
        }
    }

    if ($isFound) {
        $foundList[] = "✅ '$targetName' found as '$bestMatch'";
    } else {
        $missing[] = "❌ '$targetName' NOT FOUND";
    }
}

// EXTRAS
$extras = [];
foreach ($dbSubscribers as $dbSub) {
    if (!in_array($dbSub['id'], $foundIds)) {
        $extras[] = $dbSub['full_name_ar'];
    }
}

echo "--- MISSING ---\n";
foreach ($missing as $m) echo $m . "\n";

echo "\n--- EXTRAS IN DB ---\n";
foreach ($extras as $e) echo $e . "\n";
?>
