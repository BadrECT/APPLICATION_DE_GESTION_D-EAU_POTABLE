<?php
require_once 'config/db.php';

// 1. Get Douar ID for Adia
$stmt = $pdo->prepare("SELECT id, name_ar FROM douars WHERE name_ar LIKE '%أديا%' OR name_ar LIKE '%الديا%' OR name_ar LIKE '%اديا%'");
$stmt->execute();
$douar = $stmt->fetch();

if (!$douar) {
    die("Error: Douar 'Adia' not found.");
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
    $str = str_replace(['ک', 'ك'], 'ك', $str);
    $str = preg_replace('/\s+/', ' ', $str);
    return trim($str);
}

// 3. User Provided List (37 entries)
$userList = [
    "بن الفقير عمر كعنون", "كاعنون سعيد", "كاعنون عمر", "كاعنون عبد الرحمان", "كاعنون الحسن", 
    "كاعنون حسن بن الحاج", "كاعنون عبد الله بن الفقير 1", "كاعنون عبد الله بن الفقير 2", "كاعنون علي", "كاعنون براهيم", 
    "كاعنون احمد", "اصور بحسين", "اصور الحسين", "الحسين اوما", "كاعنون الحسين", 
    "بوسكيف الحسين", "بوسكيف سعيد", "بوسكيف براهيم", "بوسكيف عبد الله 1", "بوسكيف عبد الله 2", 
    "بوسكيف حسن", "مسجد الديا", "كاعنون الحاج حمد", "كاعنون محمد بن علي", "كاعنون الحاج محمد 1", 
    "كاعنون الحاج محمد 2", "كاعنون براهيم بن علي", "كاعنون حسن بن علي 1", "كاعنون حسن بن علي 2", "غطا عزيز", 
    "الحداد محمد", "الحداد حسن", "هنين محمد", "هنين عبد الله", "سكناء ايت كاعنون", 
    "الحداد الحسن", "الحداد عمر"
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
        if ($normDb === $normTarget) {
            if (!in_array($dbSub['id'], $foundIds)) {
                $isFound = true;
                $bestMatch = $dbSub['full_name_ar'];
                $foundIds[] = $dbSub['id'];
                break;
            }
        }
    }
    
    if (!$isFound) {
        foreach ($dbSubscribers as $dbSub) {
            if (in_array($dbSub['id'], $foundIds)) continue;
            $normDb = normalize($dbSub['full_name_ar']);
            if (mb_strpos($normDb, $normTarget) !== false || mb_strpos($normTarget, $normDb) !== false) {
                $isFound = true;
                $bestMatch = $dbSub['full_name_ar'];
                $foundIds[] = $dbSub['id'];
                break;
            }
        }
    }

    if ($isFound) {
        $foundList[] = "✅ '$targetName' -> '$bestMatch'";
    } else {
        $missing[] = "❌ '$targetName' NOT FOUND";
    }
}

$extras = [];
foreach ($dbSubscribers as $dbSub) {
    if (!in_array($dbSub['id'], $foundIds)) {
        $extras[] = $dbSub['full_name_ar'];
    }
}

echo "--- ANALYSIS REPORT ---\n";
echo "Total in User List: " . count($userList) . "\n";
echo "Total in Database: " . count($dbSubscribers) . "\n\n";

echo "--- MISSING ---\n";
if (empty($missing)) echo "None.\n"; else foreach ($missing as $m) echo $m . "\n";

echo "\n--- EXTRAS IN DB ---\n";
if (empty($extras)) echo "None.\n"; else foreach ($extras as $e) echo "❓ Extra: $e\n";
?>
